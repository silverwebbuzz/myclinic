<?php
// =====================================================================
// api/mobile/v1/account.php — devices and account deletion. Bearer.
//
//   GET  ?action=sessions                → { sessions:[{device, last_seen_at, is_current}] }
//   POST ?action=logout_others           → { signed_out }
//   GET  ?action=delete_info             → what is deleted / kept, warnings, wait in days
//   POST ?action=delete_send_otp         → WhatsApp OTP to the account's own number
//   POST ?action=delete_confirm { code, reason? } → { erase_after }
//        The account closes at once and every token stops working: clear the
//        app's storage and go to Login. Signing in before erase_after cancels it.
//
// Rules: partials/patient_account.php. The app stores require this screen.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../../partials/patient_account.php';

$me = ecp_m_require_patient();
$identityId = (int) $me['id'];
$db = ecp_db();
if (!$db) ecp_m_err('db_unavailable', 503);

$action = (string) ($_GET['action'] ?? '');
if (str_starts_with($action, 'delete_') && !ecp_acc_enabled($db)) {
    ecp_m_err('not_available', 503);
}

switch ($action) {

    case 'sessions': {
        ecp_m_require_method('GET');
        $st = $db->prepare(
            'SELECT id, user_agent, last_seen_at FROM patient_sessions
             WHERE identity_id = :i AND expires_at > NOW() ORDER BY last_seen_at DESC LIMIT 20'
        );
        $st->execute(['i' => $identityId]);
        $token = ecp_m_bearer_token();
        // The session id IS the sign-in token, so it must never be sent back.
        ecp_m_ok(['sessions' => array_map(static fn (array $s): array => [
            'device'          => ecp_ma_device((string) $s['user_agent']),
            'last_seen_at'    => date('c', (int) strtotime((string) $s['last_seen_at'])),
            'last_seen_label' => date('d M Y, h:i A', (int) strtotime((string) $s['last_seen_at'])),
            'is_current'      => hash_equals((string) $s['id'], $token),
        ], $st->fetchAll(PDO::FETCH_ASSOC))]);
        break;
    }

    case 'logout_others': {
        ecp_m_require_method('POST');
        ecp_m_ok(['signed_out' => ecp_patient_end_other_sessions($identityId)]);
        break;
    }

    case 'delete_info': {
        ecp_m_require_method('GET');
        ecp_m_ok([
            'wait_days' => ECP_ACC_GRACE_DAYS,
            'deleted'   => ECP_ACC_DELETED,
            'kept'      => ECP_ACC_KEPT,
            'warnings'  => ecp_acc_warnings($db, $identityId),
            'phone'     => ecp_ma_mask((string) $me['phone']),
        ]);
        break;
    }

    case 'delete_send_otp': {
        ecp_m_require_method('POST');
        if (!ecp_auth_rate_ok('send')) ecp_m_err('otp_locked', 429, ['retry_after' => 600]);
        $res = ecp_patient_send_otp((string) $me['phone'], 'account_delete', $identityId);
        if (!$res['ok']) {
            ecp_m_err((string) $res['error'], match ($res['error']) {
                'invalid_phone'                 => 400,
                'resend_too_soon', 'otp_locked' => 429,
                default                         => 503,
            }, ['retry_after' => $res['retry_after'] ?? null]);
        }
        ecp_m_ok(['phone' => ecp_ma_mask((string) $me['phone']), 'dev_code' => $res['dev_code']]);
        break;
    }

    case 'delete_confirm': {
        ecp_m_require_method('POST');
        if (!ecp_auth_rate_ok('verify')) ecp_m_err('too_many_attempts', 429);
        $in = ecp_m_input();
        $code = preg_replace('/\D/', '', (string) ($in['code'] ?? '')) ?? '';
        if (strlen($code) !== 6) ecp_m_err('invalid_code', 400);
        $used = ecp_patient_otp_consume($db, ecp_patient_otp_handle((string) $me['phone'], 'account_delete', $identityId), $code);
        if (!$used['ok']) {
            ecp_m_err((string) $used['error'], match ($used['error']) {
                'invalid_code'      => 400,
                'too_many_attempts' => 429,
                default             => 410,
            });
        }
        $res = ecp_acc_request_deletion($identityId, (string) ($in['reason'] ?? ''));
        if (!$res['ok']) {
            ecp_m_err((string) $res['error'], $res['error'] === 'not_found' ? 404 : 503);
        }
        $label = date('d M Y, h:i A', (int) strtotime((string) $res['erase_after']));
        ecp_ma_mail($me, $label);
        ecp_m_ok([
            'erase_after'       => date('c', (int) strtotime((string) $res['erase_after'])),
            'erase_after_label' => $label,
            'message'           => 'Your account is closed. Your data will be deleted after ' . $label . '. If you change your mind, sign in again before then.',
        ]);
        break;
    }

    default:
        ecp_m_err('unknown_action', 400);
}

// ---------------------------------------------------------------------

/** "+91 ••••••0029" */
function ecp_ma_mask(string $phone): string
{
    return substr($phone, 0, 3) . ' ' . str_repeat('•', max(0, strlen($phone) - 7)) . substr($phone, -4);
}

function ecp_ma_device(string $ua): string
{
    foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows computer', 'Macintosh' => 'Mac', 'Dart/' => 'eClinicPro app'] as $needle => $name) {
        if (stripos($ua, $needle) !== false) return $name;
    }

    return 'Another device';
}

/** Confirmation email, only if the account has an email address. Best effort. */
function ecp_ma_mail(array $me, string $label): void
{
    $email = (string) ($me['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return;
    try {
        require_once __DIR__ . '/../../../partials/mailer.php';
        $name = htmlspecialchars(ecp_patient_first_name($me), ENT_QUOTES, 'UTF-8');
        ecp_send_mail($email, 'Your eClinicPro account is closed', ecp_email_template('Your account is closed',
            '<p>Hi ' . $name . ',</p><p>As you asked, we’ve closed your eClinicPro account. Your data will be deleted after <strong>' . $label . '</strong>.</p>'
            . '<p>If you change your mind, or if this wasn’t you, sign in with your mobile number before then to keep your account.</p>'));
    } catch (Throwable $e) {
        error_log('[mobile account mail] ' . $e->getMessage());
    }
}
