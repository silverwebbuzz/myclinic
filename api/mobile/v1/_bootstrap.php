<?php
// =====================================================================
// api/mobile/v1/_bootstrap.php
// Shared bootstrap for the mobile (Flutter patient app) API facade.
//
// DESIGN PRINCIPLE — thin transport, shared brain:
//   Every route under api/mobile/v1/ is a THIN adapter. It parses input,
//   calls the SAME ecp_* business functions the website already uses
//   (in partials/), and re-emits the result. It must NOT re-implement
//   booking/OTP/wishlist/notification logic. That way the web and the app
//   behave identically and future changes (SMS/WhatsApp cron, quotas,
//   templates) reflect in the app with zero app updates.
//
// WHAT THIS FILE PROVIDES:
//   - Clean JSON error handling (never leak HTML).
//   - Uniform envelope helpers: ecp_m_ok() / ecp_m_err().
//   - Bearer-token auth that REUSES the existing patient_sessions token
//     (the same 64-char token the web sets in the ecp_pid cookie).
//   - JSON/form body reader.
//
// AUTH MODEL (v1):
//   The web already issues a 64-char session token (patient_sessions.id)
//   in the httpOnly ecp_pid cookie. The app sends that SAME kind of token as
//   `Authorization: Bearer <token>`. The browser cookie is NOT accepted here,
//   so another website can't make a signed-in visitor's browser call this API.
//   A session lasts 30 days from the last use, and 1 year at most.
// =====================================================================

declare(strict_types=1);

// Never print PHP warnings/notices into the JSON body. Errors go to log.
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../../../partials/patient_auth.php';

// Turn any uncaught throwable into a clean 500 JSON response.
set_exception_handler(function (Throwable $e): void {
    error_log('[api/mobile/v1] uncaught: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
});

/** Emit JSON on success and stop. Envelope: { ok:true, ...payload }. */
function ecp_m_ok(array $payload = [], int $status = 200): void {
    http_response_code($status);
    echo json_encode(['ok' => true] + $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Emit JSON on failure and stop. Envelope: { ok:false, error, ...extra }. */
function ecp_m_err(string $code, int $status = 400, array $extra = []): void {
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $code] + $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Read a JSON body, falling back to form-encoded POST. */
function ecp_m_input(): array {
    $raw = file_get_contents('php://input') ?: '';
    if ($raw !== '' && str_starts_with(trim($raw), '{')) {
        $j = json_decode($raw, true);
        if (is_array($j)) return $j;
    }
    return $_POST;
}

/** The HTTP method, uppercased. */
function ecp_m_method(): string {
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

/** Require a specific method or 405. */
function ecp_m_require_method(string $method): void {
    if (ecp_m_method() !== strtoupper($method)) {
        ecp_m_err('method_not_allowed', 405);
    }
}

/**
 * Extract the mobile Bearer token, if present and well-formed.
 * The token is the same 64-char hex value stored in patient_sessions.id.
 */
function ecp_m_bearer_token(): string {
    $hdr = '';

    // Apache strips the Authorization header from PHP by default; different
    // stacks expose it in different places. Check every known location so a
    // valid Bearer token is never silently dropped (this exact issue made
    // authed endpoints return login_required despite a good token).
    $candidates = [
        $_SERVER['HTTP_AUTHORIZATION']          ?? '',   // ideal (with .htaccess forwarding)
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '',   // Apache rewrite fallback
    ];
    foreach ($candidates as $c) {
        if ($c !== '') { $hdr = $c; break; }
    }

    // Last resort: apache_request_headers()/getallheaders() reads the raw
    // request headers directly, bypassing the $_SERVER stripping entirely.
    if ($hdr === '' && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) { $hdr = (string) $v; break; }
        }
    }

    if ($hdr !== '' && preg_match('/Bearer\s+([0-9a-f]{64})/i', $hdr, $m)) {
        return strtolower($m[1]);
    }
    return '';
}

/**
 * Current logged-in patient for a mobile request, or null.
 *
 * Only `Authorization: Bearer` counts. The token goes through the website's
 * own session lookup (ecp_patient_current() and the portal's booking code
 * both read it from $_COOKIE), so validation and expiry stay in one place.
 */
function ecp_m_current(): ?array {
    static $extended = false;
    $token = ecp_m_bearer_token();
    if ($token === '') {
        unset($_COOKIE[ECP_PAT_COOKIE]);
    } else {
        $_COOKIE[ECP_PAT_COOKIE] = $token;
    }
    $me = ecp_patient_current();

    // Keep active app users signed in: renew in the last 23 days of the 30.
    if ($me && !$extended) {
        $extended = true;
        try {
            ecp_db()?->prepare(
                'UPDATE patient_sessions
                 SET expires_at = LEAST(DATE_ADD(NOW(), INTERVAL ' . ECP_PAT_SESSION_DAYS . ' DAY), DATE_ADD(created_at, INTERVAL 365 DAY))
                 WHERE id = :id AND expires_at < DATE_ADD(NOW(), INTERVAL 23 DAY)
                   AND expires_at < DATE_ADD(created_at, INTERVAL 365 DAY)'
            )->execute(['id' => $token]);
        } catch (Throwable $e) {
            error_log('[api/mobile/v1] session renew: ' . $e->getMessage());
        }
    }

    return $me;
}

/** Per-account limit for actions that cost storage or alert a clinic, else 429. */
function ecp_m_limit(string $bucket, int $max, int $windowSec, array $me): void {
    if (!ecp_rate_limit('m_' . $bucket, $max, $windowSec, 'identity:' . (int) $me['id'])) {
        ecp_m_err('too_many_requests', 429, ['message' => 'Too many attempts. Please try again a little later.', 'retry_after' => $windowSec]);
    }
}

/** Require a logged-in patient or 401. Returns the identity array. */
function ecp_m_require_patient(): array {
    $me = ecp_m_current();
    if (!$me) {
        ecp_m_err('login_required', 401);
    }
    return $me;
}

/** Shape an identity for client output (never leak internal columns). */
function ecp_m_shape_patient(array $i): array {
    return [
        'id'         => (int) $i['id'],
        'name'       => $i['name'] ?? null,
        'first_name' => $i['first_name'] ?? null,
        'phone'      => $i['phone'] ?? null,
        'email'      => $i['email'] ?? null,
    ];
}
