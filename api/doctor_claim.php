<?php
// =====================================================================
// api/doctor_claim.php — endpoints for the doctor claim / list-me flow.
//
//   POST ?action=send_otp     body: { phone }
//                              → issues a 6-digit code for verification
//
//   POST ?action=verify_otp   body: { phone, code }
//                              → marks the phone as verified (modal advances)
//
//   POST ?action=submit       multipart/form-data:
//                                type, directory_doctor_id?, full_name, phone,
//                                clinic_name, city, state, specialty,
//                                email?, reg_number?, reg_council?, message?,
//                                document (file)?
//                              → creates the doctor_claim_requests row.
//                                Requires the phone to be OTP-verified first
//                                (a row in doctor_otp_codes with consumed_at).
//
// All responses are JSON. Files saved under storage/claims/.
// =====================================================================

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../partials/db.php';
require_once __DIR__ . '/../partials/sms.php';

set_exception_handler(function (Throwable $e) {
    error_log('[api/doctor_claim] ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error']);   // details stay in the log
    exit;
});

const DOC_OTP_TTL_SECONDS      = 600;
const DOC_OTP_MAX_ATTEMPTS     = 5;
const DOC_OTP_RESEND_SECONDS   = 30;
const DOC_VERIFIED_SECONDS     = 3600;   // time to fill in the details after verifying the phone
const DOC_DOC_MAX_BYTES        = 5 * 1024 * 1024;   // 5 MB upload cap

function out(int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function input_json(): array {
    $raw = file_get_contents('php://input') ?: '';
    if ($raw !== '' && str_starts_with(trim($raw), '{')) {
        $j = json_decode($raw, true);
        if (is_array($j)) return $j;
    }
    return $_POST;
}

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$db = ecp_db();
if (!$db) out(503, ['ok' => false, 'error' => 'db_unavailable']);

// ---------------------------------------------------------------------
// send_otp
// ---------------------------------------------------------------------
if ($action === 'send_otp') {
    if ($method !== 'POST') out(405, ['ok' => false, 'error' => 'method_not_allowed']);

    $in    = input_json();
    $phone = ecp_normalize_phone((string) ($in['phone'] ?? ''));
    if ($phone === '' || strlen($phone) < 8) {
        out(400, ['ok' => false, 'error' => 'invalid_phone']);
    }

    // Throttle re-issue.
    $stmt = $db->prepare(
        'SELECT created_at FROM doctor_otp_codes
         WHERE phone = :p AND purpose = "claim" AND consumed_at IS NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['p' => $phone]);
    $last = $stmt->fetchColumn();
    if ($last) {
        $age = time() - strtotime((string) $last);
        if ($age < DOC_OTP_RESEND_SECONDS) {
            out(429, ['ok' => false, 'error' => 'resend_too_soon',
                      'retry_after' => DOC_OTP_RESEND_SECONDS - $age]);
        }
    }

    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hash('sha256', $code);

    $db->prepare(
        'INSERT INTO doctor_otp_codes (phone, purpose, code_hash, expires_at)
         VALUES (:p, "claim", :h, DATE_ADD(NOW(), INTERVAL :ttl SECOND))'
    )->execute(['p' => $phone, 'h' => $hash, 'ttl' => DOC_OTP_TTL_SECONDS]);

    $sent = ecp_sms_send_otp($phone, $code);
    out(200, [
        'ok'       => $sent['ok'],
        'mode'     => $sent['mode'],
        'phone'    => $phone,
        'dev_code' => $sent['dev_code'],   // null in live mode
        'error'    => $sent['error'],
    ]);
}

// ---------------------------------------------------------------------
// verify_otp — only marks the phone as verified for THIS submission.
//              Doesn't create the request yet; that happens in 'submit'.
// ---------------------------------------------------------------------
if ($action === 'verify_otp') {
    if ($method !== 'POST') out(405, ['ok' => false, 'error' => 'method_not_allowed']);

    $in    = input_json();
    $phone = ecp_normalize_phone((string) ($in['phone'] ?? ''));
    $code  = preg_replace('/\D/', '', (string) ($in['code'] ?? '')) ?? '';

    if ($phone === '' || strlen($code) !== 6) {
        out(400, ['ok' => false, 'error' => 'invalid_input']);
    }

    $stmt = $db->prepare(
        'SELECT id, code_hash, expires_at, attempts
         FROM doctor_otp_codes
         WHERE phone = :p AND purpose = "claim" AND consumed_at IS NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['p' => $phone]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row)                                              out(410, ['ok' => false, 'error' => 'no_code_issued']);
    if (strtotime((string) $row['expires_at']) < time())    out(410, ['ok' => false, 'error' => 'expired']);
    if ((int) $row['attempts'] >= DOC_OTP_MAX_ATTEMPTS)     out(429, ['ok' => false, 'error' => 'too_many_attempts']);

    $db->prepare('UPDATE doctor_otp_codes SET attempts = attempts + 1 WHERE id = :id')
       ->execute(['id' => $row['id']]);

    if (!hash_equals((string) $row['code_hash'], hash('sha256', $code))) {
        out(400, ['ok' => false, 'error' => 'invalid_code']);
    }
    $db->prepare('UPDATE doctor_otp_codes SET consumed_at = NOW() WHERE id = :id')
       ->execute(['id' => $row['id']]);

    out(200, ['ok' => true, 'phone' => $phone]);
}

// ---------------------------------------------------------------------
// submit — final form submission. Requires a recently-verified phone.
// ---------------------------------------------------------------------
if ($action === 'submit') {
    if ($method !== 'POST') out(405, ['ok' => false, 'error' => 'method_not_allowed']);

    if (ecp_post_too_large()) {
        out(413, ['ok' => false, 'error' => 'file_too_large', 'max_mb' => ecp_upload_max_mb(DOC_DOC_MAX_BYTES)]);
    }

    // Form-encoded because we have a file upload.
    $type        = (string) ($_POST['type'] ?? '');
    $directoryId = (int)    ($_POST['directory_doctor_id'] ?? 0);
    $fullName    = trim((string) ($_POST['full_name']   ?? ''));
    $phoneRaw    = (string) ($_POST['phone']            ?? '');
    $phone       = ecp_normalize_phone($phoneRaw);
    $email       = trim((string) ($_POST['email']       ?? '')) ?: null;
    $clinicName  = trim((string) ($_POST['clinic_name'] ?? '')) ?: null;
    $city        = trim((string) ($_POST['city']        ?? '')) ?: null;
    $state       = trim((string) ($_POST['state']       ?? '')) ?: null;
    $specialty   = trim((string) ($_POST['specialty']   ?? '')) ?: null;
    $regNumber   = trim((string) ($_POST['reg_number']  ?? '')) ?: null;
    $regCouncil  = trim((string) ($_POST['reg_council'] ?? '')) ?: null;
    $message     = trim((string) ($_POST['message']     ?? '')) ?: null;

    if (!in_array($type, ['claim', 'new_listing'], true)) {
        out(400, ['ok' => false, 'error' => 'invalid_type']);
    }
    if ($type === 'claim' && $directoryId <= 0) {
        out(400, ['ok' => false, 'error' => 'directory_doctor_id_required']);
    }
    if ($fullName === '' || $phone === '' || $specialty === null || $city === null || $clinicName === null) {
        out(400, ['ok' => false, 'error' => 'missing_required_fields']);
    }
    if ($email !== null && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        out(400, ['ok' => false, 'error' => 'invalid_email']);
    }
    // Cut to the column sizes: imported clinic names can be longer than the
    // column, and MySQL would refuse the whole request.
    $cut = static fn (?string $v, int $max): ?string => $v === null ? null : mb_substr($v, 0, $max);
    $fullName   = (string) $cut($fullName, 120);
    $email      = $cut($email, 160);
    $clinicName = $cut($clinicName, 180);
    $city       = $cut($city, 80);
    $state      = $cut($state, 80);
    $specialty  = $cut($specialty, 80);
    $regNumber  = $cut($regNumber, 60);
    $regCouncil = $cut($regCouncil, 80);
    $message    = $cut($message, 2000);

    // Phone must have been OTP-verified recently (DOC_VERIFIED_SECONDS).
    $stmt = $db->prepare(
        'SELECT consumed_at FROM doctor_otp_codes
         WHERE phone = :p AND purpose = "claim" AND consumed_at IS NOT NULL
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute(['p' => $phone]);
    $consumed = $stmt->fetchColumn();
    if (!$consumed || strtotime((string) $consumed) < time() - DOC_VERIFIED_SECONDS) {
        out(403, ['ok' => false, 'error' => 'phone_not_verified']);
    }

    // Optional document upload.
    $docPath = null;
    $uploadError = ecp_upload_error($_FILES['document'] ?? null);
    if ($uploadError !== null) {
        out(400, ['ok' => false, 'error' => $uploadError, 'max_mb' => ecp_upload_max_mb(DOC_DOC_MAX_BYTES)]);
    }
    if (!empty($_FILES['document']['tmp_name']) && is_uploaded_file($_FILES['document']['tmp_name'])) {
        $f = $_FILES['document'];
        if ((int) $f['size'] > DOC_DOC_MAX_BYTES) {
            out(413, ['ok' => false, 'error' => 'file_too_large', 'max_mb' => ecp_upload_max_mb(DOC_DOC_MAX_BYTES)]);
        }
        $mime = mime_content_type($f['tmp_name']) ?: '';
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (!in_array($mime, $allowed, true)) {
            out(415, ['ok' => false, 'error' => 'file_type_not_allowed', 'allowed' => $allowed]);
        }
        $ext = match ($mime) {
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        };
        $dir = __DIR__ . '/../storage/claims';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $name = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            out(500, ['ok' => false, 'error' => 'upload_failed']);
        }
        $docPath = 'storage/claims/' . $name;
    }

    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
    $ip = $ip ? substr(explode(',', (string) $ip)[0], 0, 45) : null;

    $ins = $db->prepare(
        'INSERT INTO doctor_claim_requests
            (type, directory_doctor_id, full_name, phone, phone_verified_at,
             email, clinic_name, city, state, specialty, reg_number,
             reg_council, document_path, message, status, ip, user_agent)
         VALUES
            (:type, :did, :name, :phone, NOW(),
             :email, :clinic, :city, :state, :spec, :reg,
             :council, :doc, :msg, "phone_verified", :ip, :ua)'
    );
    $ins->execute([
        'type'    => $type,
        'did'     => $type === 'claim' ? $directoryId : null,
        'name'    => $fullName,
        'phone'   => $phone,
        'email'   => $email,
        'clinic'  => $clinicName,
        'city'    => $city,
        'state'   => $state,
        'spec'    => $specialty,
        'reg'     => $regNumber,
        'council' => $regCouncil,
        'doc'     => $docPath,
        'msg'     => $message,
        'ip'      => $ip,
        'ua'      => $ua ?: null,
    ]);

    $requestId = (int) $db->lastInsertId();

    // Alert the platform admin that a new claim is waiting for review.
    // Best-effort: a mail problem must never fail the doctor's submission.
    try {
        require_once __DIR__ . '/../partials/mailer.php';
        $adminEmail = trim(ecp_env('PLATFORM_ADMIN_EMAIL', 'eclinicpro.com@gmail.com'));
        if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $appUrl = rtrim(ecp_env('APP_URL', 'https://app.eclinicpro.com'), '/');
            $loc = trim($city . ($state ? ', ' . $state : ''));
            $rows = [
                'Type'      => $type === 'claim' ? 'Claim existing listing' : 'New listing',
                'Clinic'    => $clinicName ?: '—',
                'Doctor'    => $fullName ?: '—',
                'Phone'     => $phone ?: '—',
                'Email'     => $email ?: '—',
                'Location'  => $loc ?: '—',
                'Specialty' => $specialty ?: '—',
            ];
            $body = '<p>A new listing request from the website needs review.</p><table cellpadding="4">';
            foreach ($rows as $k => $v) {
                $body .= '<tr><td><strong>' . htmlspecialchars($k) . '</strong></td><td>' . htmlspecialchars((string) $v) . '</td></tr>';
            }
            $body .= '</table><p><a href="' . htmlspecialchars($appUrl . '/admin/claims/' . $requestId) . '">Review in admin →</a></p>';
            ecp_send_mail(
                $adminEmail,
                'New listing request: ' . ($clinicName ?: 'a clinic') . ' (website)',
                ecp_email_template('New listing request', $body),
                'eClinicPro Admin',
                $email ?: null,   // Reply-To the applicant so admin can respond directly
            );
        }
    } catch (\Throwable $e) {
        error_log('[api/doctor_claim] admin notify failed: ' . $e->getMessage());
    }

    // Written confirmation for the doctor, when they gave an email. Best-effort too.
    if ($email !== null) {
        try {
            require_once __DIR__ . '/../partials/mailer.php';
            $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
            ecp_send_mail(
                $email,
                'We received your eClinicPro listing request',
                ecp_email_template('Your request is in', '<p>Hi ' . $h($fullName) . ',</p>'
                    . '<p>Thanks. We received your request ' . ($type === 'claim' ? 'to claim the listing for ' : 'to list ')
                    . '<strong>' . $h((string) $clinicName) . '</strong>. Our team will review it within 1–2 business days and contact you on '
                    . $h($phone) . '.</p><p>Your reference number is <strong>#' . $requestId . '</strong>.</p>'),
                $fullName,
            );
        } catch (\Throwable $e) {
            error_log('[api/doctor_claim] applicant mail failed: ' . $e->getMessage());
        }
    }

    out(200, ['ok' => true, 'request_id' => $requestId]);
}

out(400, ['ok' => false, 'error' => 'unknown_action']);
