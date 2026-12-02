<?php
// =====================================================================
// api/patient_auth.php — JSON endpoints for the patient login modal.
//
// All endpoints return JSON. They never throw HTML errors at the user.
//
//   POST ?action=send_otp     body: { phone }
//   POST ?action=verify_otp   body: { phone, code, name? }
//   POST ?action=logout       body: {}
//   GET  ?action=me           — returns currently logged-in identity (or null)
//
// Front-end fetches with credentials: 'same-origin' so the cookie flows.
// =====================================================================

declare(strict_types=1);

// Make absolutely sure PHP doesn't print warnings/notices into our JSON body.
// Errors still go to the server log via error_log() (so we can debug),
// but the client only ever sees clean JSON.
ini_set('display_errors', '0');
error_reporting(E_ALL);

// Header MUST be sent before any output, even an accidental BOM.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../partials/patient_auth.php';

// Creator Studio (app.eclinicpro.com/creator) signs in through this same API so
// it shares the account, lockout rules and ecp_pid cookie (.eclinicpro.com).
// CORS is allowed for that ONE origin only (APP_URL), never a wildcard.
(function (): void {
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') {
        return;
    }
    $app = parse_url(ecp_env('APP_URL', 'https://app.eclinicpro.com'));
    $allowed = ($app['scheme'] ?? 'https') . '://' . ($app['host'] ?? '') . (isset($app['port']) ? ':' . $app['port'] : '');
    if (empty($app['host']) || !hash_equals($allowed, $origin)) {
        return;
    }
    header('Access-Control-Allow-Origin: ' . $allowed);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
        header('Access-Control-Allow-Methods: GET, POST');
        header('Access-Control-Allow-Headers: Content-Type');
        header('Access-Control-Max-Age: 600');
        http_response_code(204);
        exit;
    }
})();

// Turn any uncaught exception into a clean 500 JSON response.
set_exception_handler(function (Throwable $e) {
    error_log('[api/patient_auth] uncaught: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'ok'    => false,
        'error' => 'server_error',
    ]);
    exit;
});

/** Quick helper: emit JSON and stop. */
function ecp_api_out(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Read JSON body OR fall back to form-encoded POST. */
function ecp_api_input(): array {
    $raw = file_get_contents('php://input') ?: '';
    if ($raw !== '' && str_starts_with(trim($raw), '{')) {
        $j = json_decode($raw, true);
        if (is_array($j)) return $j;
    }
    return $_POST;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($action) {

    // -----------------------------------------------------------------
    case 'send_otp': {
        if ($method !== 'POST') ecp_api_out(405, ['ok' => false, 'error' => 'method_not_allowed']);

        $in     = ecp_api_input();
        $phone  = (string) ($in['phone'] ?? '');
        // intent: 'signin' | 'signup' | '' (legacy — no check). Tells us
        // whether to reject if the phone is unexpectedly known/unknown.
        $intent = (string) ($in['intent'] ?? '');
        if ($phone === '') ecp_api_out(400, ['ok' => false, 'error' => 'phone_required']);

        if (!ecp_auth_rate_ok('send')) {
            ecp_api_out(429, ['ok' => false, 'error' => 'otp_locked', 'retry_after' => 600]);
        }

        // Look up identity BEFORE sending so we can reject mismatched intent.
        $normalized = ecp_normalize_phone($phone);
        $exists = false;
        if ($normalized !== '') {
            $db = ecp_db();
            if ($db) {
                $stmt = $db->prepare(
                    'SELECT id FROM patient_identities WHERE phone = :p LIMIT 1'
                );
                $stmt->execute(['p' => $normalized]);
                if ($stmt->fetchColumn() !== false) {
                    $exists = true;
                }
            }
        }

        if ($intent === 'signin' && !$exists) {
            ecp_api_out(404, ['ok' => false, 'error' => 'account_not_found']);
        }
        if ($intent === 'signup' && $exists) {
            ecp_api_out(409, ['ok' => false, 'error' => 'account_exists']);
        }

        $captchaToken = (string) ($in['g-recaptcha-response'] ?? $in['captcha_token'] ?? '');
        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
        if (!ecp_recaptcha_verify($captchaToken !== '' ? $captchaToken : null, is_string($remoteIp) ? $remoteIp : null)) {
            ecp_api_out(400, ['ok' => false, 'error' => 'captcha_failed']);
        }

        $res = ecp_patient_send_otp($phone, $intent);

        if (!$res['ok']) {
            $status = match ($res['error']) {
                'invalid_phone'    => 400,
                'resend_too_soon'  => 429,
                'otp_locked'       => 429,
                'db_unavailable'   => 503,
                default            => 500,
            };
            ecp_api_out($status, [
                'ok'          => false,
                'error'       => $res['error'],
                'retry_after' => $res['retry_after'] ?? null,
            ]);
        }

        ecp_api_out(200, [
            'ok'       => true,
            'phone'    => $res['phone'],
            'mode'     => $res['mode'],
            'exists'   => $exists,         // tells the modal whether to ask for name
            'name_hint' => null,           // never: a name must not be shown for a typed-in number
            // dev_code is null in live mode. The modal shows it when present
            // so testers don't need to tail a log file.
            'dev_code' => $res['dev_code'],
            'message'  => $res['mode'] === 'dev'
                ? 'OTP printed to storage/logs/otp.log (dev mode)'
                : 'OTP sent on WhatsApp. Check your WhatsApp messages.',
        ]);
    }

    // -----------------------------------------------------------------
    case 'verify_otp': {
        if ($method !== 'POST') ecp_api_out(405, ['ok' => false, 'error' => 'method_not_allowed']);

        $in    = ecp_api_input();
        $phone = (string) ($in['phone'] ?? '');
        $code  = (string) ($in['code']  ?? '');
        $name  = isset($in['name']) ? (string) $in['name'] : null;

        if ($phone === '' || $code === '') {
            ecp_api_out(400, ['ok' => false, 'error' => 'phone_and_code_required']);
        }

        $captchaToken = (string) ($in['g-recaptcha-response'] ?? $in['captcha_token'] ?? '');
        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
        if (!ecp_recaptcha_verify($captchaToken !== '' ? $captchaToken : null, is_string($remoteIp) ? $remoteIp : null)) {
            ecp_api_out(400, ['ok' => false, 'error' => 'captcha_failed']);
        }

        if (!ecp_auth_rate_ok('verify')) {
            ecp_api_out(429, ['ok' => false, 'error' => 'too_many_attempts']);
        }
        $res = ecp_patient_verify_otp($phone, $code, $name);
        if (!$res['ok']) {
            $status = match ($res['error']) {
                'account_disabled'              => 403,
                'invalid_code', 'invalid_input' => 400,
                'expired', 'no_code_issued'     => 410,
                'too_many_attempts'             => 429,
                'db_unavailable'                => 503,
                default                         => 500,
            };
            ecp_api_out($status, ['ok' => false, 'error' => $res['error']]);
        }

        // Shape the identity for the client (don't leak everything).
        $i = $res['identity'];
        if ($res['is_new']) {
            // Refer & Earn: typed code, else the /r/{code} cookie.
            require_once __DIR__ . '/../store/_app.php';
            store_referral_capture((int) $i['id'], isset($in['referral_code']) ? (string) $in['referral_code'] : null);
            // Sign-up source (Wellness Hub Phase 3): which action brought them in. Best effort.
            $src = strtolower((string) ($in['signup_source'] ?? ''));
            if (preg_match('/^[a-z_]{2,40}$/', $src)) {
                try {
                    $srcDb = ecp_db();
                    if ($srcDb) {
                        $srcDb->prepare('UPDATE patient_identities SET signup_source = :s WHERE id = :id AND signup_source IS NULL')
                              ->execute(['s' => $src, 'id' => (int) $i['id']]);
                    }
                } catch (Throwable $e) {
                    // column not added yet (Phase 3 patch) — ignore
                }
            }
        }
        ecp_api_out(200, [
            'ok'      => true,
            'is_new'  => $res['is_new'],
            'patient' => [
                'id'         => (int) $i['id'],
                'name'       => $i['name'],
                'first_name' => $i['first_name'] ?? null,
                'phone'      => $i['phone'],
                'email'      => $i['email'] ?? null,
            ],
        ]);
    }

    // -----------------------------------------------------------------
    case 'me': {
        $i = ecp_patient_current();
        if (!$i) ecp_api_out(200, ['ok' => true, 'patient' => null]);
        ecp_api_out(200, [
            'ok' => true,
            'patient' => [
                'id'         => (int) $i['id'],
                'name'       => $i['name'],
                'first_name' => $i['first_name'] ?? null,
                'phone'      => $i['phone'],
                'email'      => $i['email'] ?? null,
            ],
        ]);
    }

    // -----------------------------------------------------------------
    case 'logout': {
        if ($method !== 'POST') ecp_api_out(405, ['ok' => false, 'error' => 'method_not_allowed']);
        ecp_patient_logout();
        ecp_api_out(200, ['ok' => true]);
    }

    // -----------------------------------------------------------------
    default:
        ecp_api_out(400, ['ok' => false, 'error' => 'unknown_action']);
}
