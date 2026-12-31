<?php
// =====================================================================
// patient_auth.php — passwordless patient authentication.
//
// Two-step flow:
//   1) send_otp(phone)              -> writes patient_otp_codes row, sends WhatsApp OTP
//   2) verify_otp(phone, code, name?) -> creates or returns patient_identities,
//                                         opens a patient_sessions row,
//                                         sets the ecp_pid cookie
//
// On every patient-aware page, call ecp_patient_current() to get the
// logged-in identity row (or null).
//
// Cookie: ecp_pid    (httpOnly, secure in production, 30-day rolling expiry)
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/sms.php';
require_once __DIR__ . '/request_guard.php';

const ECP_PAT_COOKIE          = 'ecp_pid';
const ECP_PAT_SESSION_DAYS    = 30;
const ECP_PAT_OTP_TTL_SECONDS = 600;   // 10 minutes
const ECP_PAT_OTP_MAX_ATTEMPTS = 5;
const ECP_PAT_OTP_RESEND_SECONDS = 30; // throttle re-issue

// Store test data (app/database/seeds/store_test_seed.php) uses +91 90000 00000–00099.
// With STORE_TEST_OTP=1 in app/.env, a number in that range that has NO account yet
// or a seeded TEST account (email test.patientNN@example.com) signs in with the fixed
// code below and never gets a real WhatsApp. A REAL account in that range, or any
// number while the flag is off, goes through the normal WhatsApp OTP.
const ECP_TEST_PHONE_PREFIX = '+9190000000';
const ECP_TEST_OTP_CODE     = '123456';

function ecp_test_otp_applies(PDO $db, string $normalizedPhone): bool {
    if (ecp_env('STORE_TEST_OTP') !== '1'
        || strlen($normalizedPhone) !== 13 || !str_starts_with($normalizedPhone, ECP_TEST_PHONE_PREFIX)) {
        return false;
    }
    $st = $db->prepare('SELECT email FROM patient_identities WHERE phone = :p LIMIT 1');
    $st->execute(['p' => $normalizedPhone]);
    $email = $st->fetchColumn();

    return $email === false || preg_match('/^test\.patient\d+@example\.com$/', (string) $email) === 1;
}

/**
 * Google Play / App Store reviewers can't receive our WhatsApp code, so ONE number signs
 * in with a fixed code. Both come from app/.env and it is off unless both are valid:
 *   REVIEW_LOGIN_PHONE=0XXXXXXXXX   10 digits starting with 0
 *   REVIEW_LOGIN_CODE=XXXXXX        6 random digits, never committed
 * Indian mobiles start with 6-9, so a number starting with 0 can't be a real person's:
 * even a wrong setting can't open a patient's account. The code also confirms deleting
 * that account (reviewers test it), but never a change of number.
 *
 * @return string|null the fixed code, or null for the normal WhatsApp OTP
 */
function ecp_review_login_code(string $normalizedPhone, string $intent): ?string {
    if (!in_array($intent, ['signin', 'signup', 'account_delete'], true)
        || preg_match('/^\+910\d{9}$/D', $normalizedPhone) !== 1) {
        return null;
    }
    $code = ecp_env('REVIEW_LOGIN_CODE');
    if (preg_match('/^\d{6}$/D', $code) !== 1
        || ecp_normalize_phone(ecp_env('REVIEW_LOGIN_PHONE')) !== $normalizedPhone) {
        return null;
    }

    return $code;
}

/**
 * Platform reCAPTCHA config (same keys as /admin/recaptcha).
 *
 * @return array{enabled: bool, site_key: string, secret_key: string}
 */
function ecp_recaptcha_config(): array
{
    $db = ecp_db();
    if (!$db) {
        return ['enabled' => false, 'site_key' => '', 'secret_key' => ''];
    }
    $s = ecp_platform_settings($db, ['recaptcha_enabled', 'recaptcha_site_key', 'recaptcha_secret_key']);
    $site = trim((string) ($s['recaptcha_site_key'] ?? ''));
    $secret = trim((string) ($s['recaptcha_secret_key'] ?? ''));
    $enabled = ($s['recaptcha_enabled'] ?? '0') === '1' && $site !== '' && $secret !== '';

    return ['enabled' => $enabled, 'site_key' => $site, 'secret_key' => $secret];
}

function ecp_recaptcha_verify(?string $token, ?string $remoteIp = null): bool
{
    $cfg = ecp_recaptcha_config();
    if (!$cfg['enabled']) {
        return true;
    }
    $token = trim((string) $token);
    if ($token === '') {
        return false;
    }
    $post = [
        'secret' => $cfg['secret_key'],
        'response' => $token,
    ];
    if ($remoteIp !== null && $remoteIp !== '') {
        $post['remoteip'] = $remoteIp;
    }
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_POSTFIELDS => http_build_query($post),
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    if (!is_string($response) || $response === '') {
        return false;
    }
    $json = json_decode($response, true);

    return is_array($json) && !empty($json['success']);
}

// ---------------------------------------------------------------------
// OTP issue
// ---------------------------------------------------------------------

/**
 * Issue an OTP for a phone number. Returns the same shape as
 * ecp_sms_send_otp() plus a `phone` field with the normalized number.
 *
 *   ['ok' => bool, 'phone' => '+91...', 'mode' => 'dev'|'live',
 *    'dev_code' => string|null, 'error' => string|null]
 *
 * profile_change / account_delete codes are tied to $ownerId (see
 * ecp_patient_otp_handle()), so they can't be used to sign in, or by anyone else.
 */
function ecp_patient_send_otp(string $rawPhone, string $intent = 'signin', int $ownerId = 0): array {
    $phone = ecp_normalize_phone($rawPhone);
    if ($phone === '' || strlen($phone) < 8) {
        return ['ok' => false, 'phone' => $phone, 'mode' => 'n/a',
                'dev_code' => null, 'error' => 'invalid_phone'];
    }
    $intent = in_array($intent, ['signin', 'signup', 'profile_change', 'account_delete'], true) ? $intent : 'signin';
    $handle = ecp_patient_otp_handle($phone, $intent, $ownerId);

    $db = ecp_db();
    if (!$db) {
        return ['ok' => false, 'phone' => $phone, 'mode' => 'n/a',
                'dev_code' => null, 'error' => 'db_unavailable'];
    }
    $reviewCode = ecp_review_login_code($phone, $intent);
    $fixedCode  = $reviewCode ?? (ecp_test_otp_applies($db, $phone) ? ECP_TEST_OTP_CODE : null);

    // No message is sent for the reviewer, so the per-number send lock doesn't apply: a few
    // sign-ins in a row must not lock Google out. The 30-second wait, the 5 guesses per code
    // and the per-visitor limits still do.
    $lock = $reviewCode !== null ? ['ok' => true] : ecp_patient_otp_lock_check($db, $phone, $intent);
    if (!$lock['ok']) {
        return ['ok' => false, 'phone' => $phone, 'mode' => 'n/a',
                'dev_code' => null, 'error' => 'otp_locked',
                'retry_after' => $lock['retry_after'] ?? null];
    }

    // Throttle: don't allow another OTP for this handle within RESEND_SECONDS.
    $stmt = $db->prepare(
        'SELECT created_at FROM patient_otp_codes
         WHERE handle = :h AND consumed_at IS NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['h' => $handle]);
    $last = $stmt->fetchColumn();
    if ($last) {
        $age = time() - strtotime((string) $last);
        if ($age < ECP_PAT_OTP_RESEND_SECONDS) {
            return ['ok' => false, 'phone' => $phone, 'mode' => 'n/a',
                    'dev_code' => null, 'error' => 'resend_too_soon',
                    'retry_after' => ECP_PAT_OTP_RESEND_SECONDS - $age];
        }
    }

    // Generate, hash, store.
    $code = $fixedCode ?? str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hash('sha256', $code);

    $ins = $db->prepare(
        'INSERT INTO patient_otp_codes (handle, channel, code_hash, expires_at)
         VALUES (:h, "whatsapp", :hash, DATE_ADD(NOW(), INTERVAL :ttl SECOND))'
    );
    $ins->execute([
        'h'    => $handle,
        'hash' => $hash,
        'ttl'  => ECP_PAT_OTP_TTL_SECONDS,
    ]);

    // Send WhatsApp OTP only (not for the store reviewer or store test accounts, see above).
    $sent = $fixedCode !== null
        ? ['ok' => true, 'mode' => 'test', 'message_id' => null, 'dev_code' => null, 'error' => null]
        : ecp_whatsapp_send_otp($phone, $code);
    if (!empty($sent['ok']) && $reviewCode === null) {
        ecp_patient_otp_lock_record($db, $phone, $intent);
    }

    return [
        'ok'       => $sent['ok'],
        'phone'    => $phone,
        'mode'     => $sent['mode'],
        'dev_code' => $sent['dev_code'],   // only set in dev mode
        'error'    => $sent['error'],
    ];
}

/**
 * @return array{attempts:int,lockout_minutes:int}
 */
function ecp_patient_otp_policy(PDO $db): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = ['attempts' => 2, 'lockout_minutes' => 60];
    try {
        $stmt = $db->query("SELECT setting_key, setting_value FROM platform_settings WHERE setting_key IN ('patient_otp_attempts','patient_otp_lockout_minutes')");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $k = (string) ($row['setting_key'] ?? '');
            $v = (int) ($row['setting_value'] ?? 0);
            if ($k === 'patient_otp_attempts' && $v > 0) {
                $cache['attempts'] = max(1, min(10, $v));
            }
            if ($k === 'patient_otp_lockout_minutes' && $v > 0) {
                $cache['lockout_minutes'] = max(1, min(1440, $v));
            }
        }
    } catch (\Throwable $e) {
        // keep defaults
    }

    return $cache;
}

function ecp_patient_otp_lock_table(PDO $db): void
{
    static $ready = false;
    if ($ready) {
        return;
    }
    try {
        $db->exec(
            'CREATE TABLE IF NOT EXISTS patient_otp_rate_limits (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                phone VARCHAR(32) NOT NULL,
                intent VARCHAR(16) NOT NULL,
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                window_started_at DATETIME NOT NULL,
                locked_until DATETIME NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_phone_intent (phone, intent)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
        $ready = true;
    } catch (\Throwable $e) {
        // ignore; lock check will fail open
    }
}

/**
 * @return array{ok:bool,retry_after?:int}
 */
function ecp_patient_otp_lock_check(PDO $db, string $phone, string $intent): array
{
    ecp_patient_otp_lock_table($db);
    if (!ecp_patient_otp_limits_enabled($db)) {
        return ['ok' => true];
    }
    $policy = ecp_patient_otp_policy($db);
    try {
        $stmt = $db->prepare(
            'SELECT attempts, window_started_at, locked_until
             FROM patient_otp_rate_limits
             WHERE phone = :p AND intent = :i
             LIMIT 1'
        );
        $stmt->execute(['p' => $phone, 'i' => $intent]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['ok' => true];
        }
        $now = time();
        $lockedUntil = !empty($row['locked_until']) ? strtotime((string) $row['locked_until']) : null;
        if ($lockedUntil !== null && $lockedUntil > $now) {
            return ['ok' => false, 'retry_after' => max(1, $lockedUntil - $now)];
        }
        $windowAt = strtotime((string) ($row['window_started_at'] ?? ''));
        $windowSeconds = $policy['lockout_minutes'] * 60;
        if ($windowAt > 0 && ($now - $windowAt) > $windowSeconds) {
            $db->prepare(
                'UPDATE patient_otp_rate_limits
                 SET attempts = 0, window_started_at = NOW(), locked_until = NULL
                 WHERE phone = :p AND intent = :i'
            )->execute(['p' => $phone, 'i' => $intent]);
            return ['ok' => true];
        }
        if ((int) ($row['attempts'] ?? 0) >= $policy['attempts']) {
            $db->prepare(
                'UPDATE patient_otp_rate_limits
                 SET locked_until = DATE_ADD(NOW(), INTERVAL :mins MINUTE)
                 WHERE phone = :p AND intent = :i'
            )->execute(['mins' => $policy['lockout_minutes'], 'p' => $phone, 'i' => $intent]);
            return ['ok' => false, 'retry_after' => $windowSeconds];
        }
    } catch (\Throwable $e) {
        return ['ok' => true];
    }

    return ['ok' => true];
}

function ecp_patient_otp_lock_record(PDO $db, string $phone, string $intent): void
{
    ecp_patient_otp_lock_table($db);
    if (!ecp_patient_otp_limits_enabled($db)) {
        return;
    }
    $policy = ecp_patient_otp_policy($db);
    try {
        $stmt = $db->prepare(
            'INSERT INTO patient_otp_rate_limits (phone, intent, attempts, window_started_at, locked_until)
             VALUES (:p, :i, 1, NOW(), NULL)
             ON DUPLICATE KEY UPDATE
                 attempts = attempts + 1,
                 locked_until = CASE
                     WHEN (attempts + 1) >= :max_attempts THEN DATE_ADD(NOW(), INTERVAL :mins MINUTE)
                     ELSE locked_until
                 END'
        );
        $stmt->execute([
            'p' => $phone,
            'i' => $intent,
            'max_attempts' => $policy['attempts'],
            'mins' => $policy['lockout_minutes'],
        ]);
    } catch (\Throwable $e) {
        // ignore lock counter failures
    }
}

function ecp_patient_otp_limits_enabled(PDO $db): bool
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $v = $db->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'patient_otp_limits_enabled' LIMIT 1")
            ->fetchColumn();
        if ($v === false || $v === null || $v === '') {
            return $cached = true;
        }
        return $cached = ($v === '1');
    } catch (\Throwable $e) {
        return $cached = true;
    }
}

// ---------------------------------------------------------------------
// OTP verify (and session start)
// ---------------------------------------------------------------------

/**
 * What an OTP is for. Sign-in codes are stored against the phone; codes that
 * change or delete an account are stored against purpose + account + phone.
 */
function ecp_patient_otp_handle(string $phone, string $intent = 'signin', int $ownerId = 0): string {
    return in_array($intent, ['profile_change', 'account_delete'], true)
        ? $intent . ':' . $ownerId . ':' . $phone
        : $phone;
}

/**
 * Check a code and use it up. The attempt is counted in one atomic UPDATE, so
 * sending many guesses at the same moment can't beat the limit. A correct code
 * also cancels every older code for the same handle.
 *
 * @return array{ok:bool, error?:string}
 */
function ecp_patient_otp_consume(PDO $db, string $handle, string $code): array {
    $stmt = $db->prepare(
        'SELECT id, code_hash, expires_at
         FROM patient_otp_codes
         WHERE handle = :h AND consumed_at IS NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['h' => $handle]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'error' => 'no_code_issued'];
    }
    if (strtotime((string) $row['expires_at']) < time()) {
        return ['ok' => false, 'error' => 'expired'];
    }

    $try = $db->prepare(
        'UPDATE patient_otp_codes SET attempts = attempts + 1
         WHERE id = :id AND consumed_at IS NULL AND attempts < ' . ECP_PAT_OTP_MAX_ATTEMPTS
    );
    $try->execute(['id' => $row['id']]);
    if ($try->rowCount() !== 1) {
        return ['ok' => false, 'error' => 'too_many_attempts'];
    }
    if (!hash_equals((string) $row['code_hash'], hash('sha256', $code))) {
        return ['ok' => false, 'error' => 'invalid_code'];
    }

    $use = $db->prepare('UPDATE patient_otp_codes SET consumed_at = NOW() WHERE id = :id AND consumed_at IS NULL');
    $use->execute(['id' => $row['id']]);
    if ($use->rowCount() !== 1) {
        return ['ok' => false, 'error' => 'no_code_issued'];   // the same code was used a moment ago
    }
    $db->prepare('UPDATE patient_otp_codes SET consumed_at = NOW() WHERE handle = :h AND consumed_at IS NULL AND id < :id')
       ->execute(['h' => $handle, 'id' => $row['id']]);

    return ['ok' => true];
}

/**
 * Verify a code, create/load the identity, start a session.
 *
 * On success returns ['ok' => true, 'identity' => array, 'is_new' => bool,
 *                     'token' => string, 'restored' => bool]
 * restored = signing in cancelled a pending account deletion.
 * On failure returns ['ok' => false, 'error' => 'invalid_code'|'expired'|...]
 *
 * $name is only used when creating a brand-new identity (first sign-in for
 * this phone). Existing identities ignore it — they update via the profile
 * page, not at sign-in time.
 */
function ecp_patient_verify_otp(string $rawPhone, string $code, ?string $name = null): array {
    $phone = ecp_normalize_phone($rawPhone);
    $code  = preg_replace('/\D/', '', $code) ?? '';

    if ($phone === '' || strlen($code) !== 6) {
        return ['ok' => false, 'error' => 'invalid_input'];
    }

    $db = ecp_db();
    if (!$db) {
        return ['ok' => false, 'error' => 'db_unavailable'];
    }

    $used = ecp_patient_otp_consume($db, $phone, $code);
    if (!$used['ok']) {
        return $used;
    }

    // Get-or-create identity.
    // (Family members live in family_member_identities, never here, so a member
    // record can't be matched as a login — no special guard needed.)
    $find = $db->prepare('SELECT * FROM patient_identities WHERE phone = :p LIMIT 1');
    $find->execute(['p' => $phone]);
    $identity = $find->fetch(PDO::FETCH_ASSOC);
    $isNew = false;
    $restored = false;

    if ($identity && (int) $identity['is_active'] !== 1) {
        // Closed account. The owner's own deletion request can still be cancelled by
        // signing in during the waiting period; an account closed by admin can't.
        require_once __DIR__ . '/patient_account.php';
        if (!ecp_acc_cancel_deletion((int) $identity['id'])) {
            return ['ok' => false, 'error' => 'account_disabled'];
        }
        $find->execute(['p' => $phone]);
        $identity = $find->fetch(PDO::FETCH_ASSOC);
        $restored = true;
    }

    if (!$identity) {
        $displayName = mb_substr(trim((string) $name), 0, 120);
        if ($displayName === '') $displayName = 'Patient';
        $ins = $db->prepare(
            'INSERT INTO patient_identities (phone, name, source, phone_verified_at)
             VALUES (:p, :n, "self_signup", NOW())'
        );
        $ins->execute(['p' => $phone, 'n' => $displayName]);
        $id = (int) $db->lastInsertId();
        $find->execute(['p' => $phone]);
        $identity = $find->fetch(PDO::FETCH_ASSOC);
        $isNew = true;
    } else {
        // Stamp phone_verified_at on first successful OTP if not set.
        if (empty($identity['phone_verified_at'])) {
            $db->prepare('UPDATE patient_identities SET phone_verified_at = NOW() WHERE id = :id')
               ->execute(['id' => $identity['id']]);
        }
    }

    // Record messaging opt-in. A verified OTP proves the person controls this
    // number and chose to use the service — the strongest consent basis for
    // business-initiated WhatsApp (Meta Acceptable Use). Best-effort.
    if (function_exists('ecp_record_optin')) {
        ecp_record_optin($phone, 'otp_verify', (int) $identity['id']);
    } else {
        require_once __DIR__ . '/notify.php';
        ecp_record_optin($phone, 'otp_verify', (int) $identity['id']);
    }

    // Backfill: link any existing clinic charts (`patients` rows) that share
    // this phone but have no identity yet. This is how a doctor's walk-in
    // patient gets connected to their global identity the moment they
    // sign up on /patient.
    ecp_patient_backfill_clinic_charts((int) $identity['id'], $phone);

    // Start session.
    $token = ecp_patient_session_start((int) $identity['id']);

    return ['ok' => true, 'identity' => $identity, 'is_new' => $isNew, 'token' => $token, 'restored' => $restored];
}

/**
 * Find all clinic `patients` rows that share this phone but have no
 * identity_id yet, and link them. Safe to re-run.
 */
function ecp_patient_backfill_clinic_charts(int $identityId, string $normalizedPhone): void {
    if ($identityId <= 0 || $normalizedPhone === '') return;
    $db = ecp_db();
    if (!$db) return;

    // Clinics type phones in different shapes (9374249829, 0 9374…, +91 9374…), so
    // compare digits against every form this number can take. Never match on "the
    // last 10 digits" alone: +1 9374249829 is a different person from
    // +91 9374249829, and would be shown the other person's clinic records.
    $forms = ecp_phone_match_forms($normalizedPhone);
    if ($forms === []) return;
    $params = ['iid' => $identityId];
    foreach ($forms as $n => $f) $params['f' . $n] = $f;

    // COLLATE pins the bound literal so a mixed server/column collation default
    // never raises "#1267 Illegal mix of collations".
    try {
        $stmt = $db->prepare(
            'UPDATE patients
             SET identity_id = :iid
             WHERE identity_id IS NULL
               AND REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, " ", ""), "-", ""), "+", ""), "(", ""), ")", "")
                   COLLATE utf8mb4_unicode_ci IN (:f' . implode(', :f', array_keys($forms)) . ')'
        );
        $stmt->execute($params);
    } catch (\Throwable $e) {
        error_log('[ecp_patient_backfill_clinic_charts] ' . $e->getMessage());
    }
}

/**
 * Every digits-only form of the SAME number. Indian numbers also match without the
 * country code (how clinics type them); other countries must match in full.
 * Keep in step with App\Services\PatientIdentityAuthService::phoneForms().
 *
 * @return list<string>
 */
function ecp_phone_match_forms(string $normalizedPhone): array {
    $digits = preg_replace('/\D/', '', $normalizedPhone) ?? '';
    if (strlen($digits) < 10) return [];
    if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
        $local = substr($digits, 2);
        return [$digits, $local, '0' . $local, '00' . $digits];
    }
    return [$digits, '00' . $digits];
}

/**
 * Canonical phone key for cross-layer identity matching: the last 10 significant
 * digits (drops +, spaces, and a leading country code like 91/0). Returns '' if
 * fewer than 10 digits are present.
 */
function ecp_phone_last10(string $phone): string {
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    if (strlen($digits) < 10) return '';
    return substr($digits, -10);
}

// ---------------------------------------------------------------------
// Sessions
// ---------------------------------------------------------------------

function ecp_patient_session_start(int $identityId): string {
    $db = ecp_db();
    if (!$db) return '';

    $token = bin2hex(random_bytes(32));   // 64 chars, fits CHAR(64)
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $ip = ecp_client_ip() ?: null;

    $stmt = $db->prepare(
        'INSERT INTO patient_sessions (id, identity_id, user_agent, ip, expires_at)
         VALUES (:id, :iid, :ua, :ip, DATE_ADD(NOW(), INTERVAL :days DAY))'
    );
    $stmt->execute([
        'id'   => $token,
        'iid'  => $identityId,
        'ua'   => $ua ?: null,
        'ip'   => $ip,
        'days' => ECP_PAT_SESSION_DAYS,
    ]);

    ecp_patient_set_cookie($token);
    return $token;
}

function ecp_patient_set_cookie(string $token): void {
    // Detect HTTPS — CloudFlare/proxies terminate SSL so $_SERVER['HTTPS']
    // is often empty even on https://. Check the proxy header too.
    $secure = ($_SERVER['HTTPS'] ?? '') === 'on'
           || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
           || (($_SERVER['SERVER_PORT'] ?? '') == '443');

    $expires = time() + ECP_PAT_SESSION_DAYS * 86400;

    if (headers_sent($file, $line)) {
        error_log("[ecp_patient_set_cookie] headers already sent at $file:$line — cookie NOT set");
        return;
    }

    $domain = ecp_patient_cookie_domain();

    // Drop legacy host-only cookie so it cannot shadow the shared-domain session
    // when patients move between eclinicpro.com and app.eclinicpro.com.
    if ($domain !== '') {
        ecp_patient_clear_host_cookie($secure);
    }

    // Use the array form on PHP 7.3+ (supports SameSite). Fall back to the
    // legacy 6-arg form on older PHP, which doesn't support SameSite but
    // at least sets the cookie.
    $ok = false;
    if (PHP_VERSION_ID >= 70300) {
        $opts = [
            'expires'  => $expires,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        if ($domain !== '') {
            $opts['domain'] = $domain;
        }
        $ok = setcookie(ECP_PAT_COOKIE, $token, $opts);
    } else {
        // 6-arg legacy form: name, value, expires, path, domain, secure, httponly
        $ok = setcookie(ECP_PAT_COOKIE, $token, $expires, '/; SameSite=Lax', $domain, $secure, true);
    }

    if (!$ok) {
        error_log('[ecp_patient_set_cookie] setcookie() returned false');
    }
}

/** Expire the host-only ecp_pid cookie (no Domain attribute). */
function ecp_patient_clear_host_cookie(?bool $secure = null): void {
    if (headers_sent()) {
        return;
    }
    if ($secure === null) {
        $secure = ($_SERVER['HTTPS'] ?? '') === 'on'
               || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
               || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    }
    if (PHP_VERSION_ID >= 70300) {
        setcookie(ECP_PAT_COOKIE, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        setcookie(ECP_PAT_COOKIE, '', time() - 3600, '/; SameSite=Lax', '', $secure, true);
    }
}

function ecp_patient_cookie_domain(): string {
    $explicit = trim(ecp_env('PATIENT_COOKIE_DOMAIN'));
    if ($explicit !== '') {
        return $explicit;
    }
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    if (preg_match('/(^|\.)eclinicpro\.com$/', $host)) {
        return '.eclinicpro.com';
    }
    if (preg_match('/(^|\.)silverwebbuzz\.com$/', $host)) {
        return '.silverwebbuzz.com';
    }
    return '';
}

function ecp_patient_clear_cookie(): void {
    if (headers_sent()) return;
    $secure = ($_SERVER['HTTPS'] ?? '') === 'on'
           || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
           || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    $domain = ecp_patient_cookie_domain();
    ecp_patient_clear_host_cookie($secure);
    if (PHP_VERSION_ID >= 70300) {
        $opts = [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        if ($domain !== '') {
            $opts['domain'] = $domain;
        }
        setcookie(ECP_PAT_COOKIE, '', $opts);
    } else {
        setcookie(ECP_PAT_COOKIE, '', time() - 3600, '/; SameSite=Lax', $domain, $secure, true);
    }
}

/**
 * Returns the logged-in identity row (assoc array) or null.
 * Cached per request via a static so repeated calls are free.
 */
function ecp_patient_current(): ?array {
    static $cached = null;
    static $resolved = false;
    if ($resolved) return $cached;
    $resolved = true;

    $token = $_COOKIE[ECP_PAT_COOKIE] ?? '';
    if ($token === '' || strlen($token) !== 64 || !ctype_xdigit($token)) {
        return $cached = null;
    }

    $db = ecp_db();
    if (!$db) return $cached = null;

    $stmt = $db->prepare(
        'SELECT pi.*
         FROM patient_sessions ps
         JOIN patient_identities pi ON pi.id = ps.identity_id
         WHERE ps.id = :id AND ps.expires_at > NOW() AND pi.is_active = 1
         LIMIT 1'
    );
    $stmt->execute(['id' => $token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        if ($token !== '') {
            ecp_patient_clear_host_cookie();
        }

        return $cached = null;
    }

    // Touch last_seen_at (cheap update, lets us prune stale sessions later).
    $db->prepare('UPDATE patient_sessions SET last_seen_at = NOW() WHERE id = :id')
       ->execute(['id' => $token]);

    return $cached = $row;
}

/** Sign this account out everywhere except the current device. Returns how many sessions ended. */
function ecp_patient_end_other_sessions(int $identityId): int {
    $db = ecp_db();
    if (!$db || $identityId <= 0) return 0;
    $stmt = $db->prepare('DELETE FROM patient_sessions WHERE identity_id = :iid AND id <> :cur');
    $stmt->execute(['iid' => $identityId, 'cur' => (string) ($_COOKIE[ECP_PAT_COOKIE] ?? '')]);
    return $stmt->rowCount();
}

function ecp_patient_logout(): void {
    $token = $_COOKIE[ECP_PAT_COOKIE] ?? '';
    if ($token !== '' && strlen($token) === 64 && ctype_xdigit($token)) {
        $db = ecp_db();
        if ($db) {
            $db->prepare('DELETE FROM patient_sessions WHERE id = :id')
               ->execute(['id' => $token]);
        }
    }
    ecp_patient_clear_cookie();
}

/**
 * Convenience for templates: first name of the logged-in patient,
 * or 'Patient' if unknown. Used by the header greeting.
 */
function ecp_patient_first_name(?array $identity = null): string {
    $i = $identity ?? ecp_patient_current();
    if (!$i) return 'Patient';
    if (!empty($i['first_name']))   return (string) $i['first_name'];
    if (!empty($i['preferred_name'])) return (string) $i['preferred_name'];
    $n = trim((string) ($i['name'] ?? ''));
    if ($n === '') return 'Patient';
    return preg_split('/\s+/', $n)[0] ?: 'Patient';
}

function ecp_patient_initials(?array $identity = null): string {
    $i = $identity ?? ecp_patient_current();
    if (!$i) return 'P';
    $n = trim((string) ($i['name'] ?? ''));
    if ($n === '') return 'P';
    $parts = preg_split('/\s+/', $n) ?: [''];
    $first = strtoupper(mb_substr($parts[0] ?? '', 0, 1)) ?: 'P';
    $last  = count($parts) > 1 ? strtoupper(mb_substr($parts[count($parts) - 1], 0, 1)) : '';
    return $first . $last;
}
