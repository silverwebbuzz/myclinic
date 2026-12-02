<?php
// =====================================================================
// api/mobile/v1/push.php — push notifications on this device. Bearer.
//
//   GET  ?action=settings    → { registered, appointments, orders }
//   POST ?action=settings    { appointments?:bool, orders?:bool } → same
//   POST ?action=register    { token, platform:"android"|"ios", app_version? }
//        Call after sign-in once the phone allows notifications, on each app
//        launch, and whenever Firebase gives the app a new token.
//   POST ?action=unregister  Call BEFORE auth.php?action=logout.
//
// The device belongs to this sign-in: when the session ends, so do its
// messages. Settings belong to the account. Rules: partials/app_push.php.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../../partials/app_push.php';

$me = ecp_m_require_patient();
$identityId = (int) $me['id'];
$session = ecp_m_bearer_token();
$db = ecp_db();
if (!$db) ecp_m_err('db_unavailable', 503);
if (!ecp_push_enabled($db)) ecp_m_err('not_available', 503);

switch ((string) ($_GET['action'] ?? '')) {

    case 'settings': {
        $prefs = ecp_push_prefs($db, $identityId);
        if (ecp_m_method() === 'POST') {
            ecp_m_limit('push', 60, 3600, $me);
            $in = ecp_m_input();
            foreach (ECP_PUSH_CATEGORIES as $c) {
                if (!array_key_exists($c, $in)) continue;
                $on = is_scalar($in[$c]) ? filter_var($in[$c], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null;
                if ($on === null) ecp_m_err('invalid_setting', 400, ['field' => $c]);
                $prefs[$c] = $on;
            }
            ecp_push_save_prefs($db, $identityId, $prefs);
        } else {
            ecp_m_require_method('GET');
        }
        ecp_m_ok(['registered' => ecp_push_is_registered($db, $identityId, $session)] + $prefs);
        break;
    }

    case 'register': {
        ecp_m_require_method('POST');
        ecp_m_limit('push', 60, 3600, $me);
        $in = ecp_m_input();
        $token = is_string($in['token'] ?? null) ? trim($in['token']) : '';
        $platform = $in['platform'] ?? '';
        $version = is_string($in['app_version'] ?? null) ? mb_substr(trim($in['app_version']), 0, 20) : '';
        if (preg_match('/^[\x21-\x7E]{20,512}$/D', $token) !== 1) ecp_m_err('invalid_token', 400);
        if (!in_array($platform, ['android', 'ios'], true)) ecp_m_err('invalid_platform', 400);

        ecp_push_register($db, $identityId, $session, $token, $platform, $version !== '' ? $version : null);
        ecp_m_ok(['registered' => true] + ecp_push_prefs($db, $identityId));
        break;
    }

    case 'unregister': {
        ecp_m_require_method('POST');
        ecp_push_unregister($db, $identityId, $session);
        ecp_m_ok(['registered' => false]);
        break;
    }

    default:
        ecp_m_err('unknown_action', 400);
}
