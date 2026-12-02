<?php
// =====================================================================
// partials/request_guard.php — the visitor's real IP + small rate limits.
//
// Used by the sign-in endpoints (web + app), the mobile API and the store.
// No table needed: counters are small locked files in the system temp dir.
// =====================================================================

declare(strict_types=1);

/** Cloudflare's published edge ranges (https://www.cloudflare.com/ips/). */
const ECP_CLOUDFLARE_RANGES = [
    '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
    '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
    '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
    '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
    '2a06:98c0::/29', '2c0f:f248::/32',
];

function ecp_ip_in_range(string $ip, string $cidr): bool
{
    [$net, $bits] = explode('/', $cidr, 2);
    $a = @inet_pton($ip);
    $b = @inet_pton($net);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) {
        return false;
    }
    $bits = (int) $bits;
    $bytes = intdiv($bits, 8);
    if (substr($a, 0, $bytes) !== substr($b, 0, $bytes)) {
        return false;
    }
    $rest = $bits % 8;
    if ($rest === 0) {
        return true;
    }
    $mask = (0xFF << (8 - $rest)) & 0xFF;

    return (ord($a[$bytes]) & $mask) === (ord($b[$bytes]) & $mask);
}

/**
 * The visitor's IP, or '' if it can't be known safely.
 *
 * CF-Connecting-IP is believed only when the connection really came from
 * Cloudflare (or a proxy on this server that says it did). X-Forwarded-For's
 * FIRST value is never used: anyone can send a fake one to dodge a limit.
 */
function ecp_client_ip(): string
{
    $public = static fn (string $ip): bool => filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;

    $peer = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if (!$public($peer)) {
        // A proxy on this server (e.g. nginx → Apache): it appends the real peer LAST.
        $xff = array_map('trim', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')));
        $peer = (string) end($xff);
        if (!$public($peer)) {
            return '';
        }
    }
    foreach (ECP_CLOUDFLARE_RANGES as $range) {
        if (ecp_ip_in_range($peer, $range)) {
            $cf = trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));

            return $public($cf) ? $cf : '';   // never count a shared Cloudflare address as one visitor
        }
    }

    return $peer;
}

/**
 * True while $key is under $max hits in the last $windowSec seconds (this hit included).
 * $key null = the visitor's IP (IPv6: their /64, since one person owns all of it).
 * Unknown IP or unwritable temp dir → true, so a server problem can't lock everyone out.
 */
function ecp_rate_limit(string $bucket, int $max, int $windowSec, ?string $key = null): bool
{
    if ($key === null) {
        $key = ecp_client_ip();
        if ($key === '') {
            return true;
        }
        if (str_contains($key, ':')) {
            $key = bin2hex(substr((string) inet_pton($key), 0, 8));
        }
    }
    $file = rtrim(sys_get_temp_dir(), '/') . '/ecp_store_rl_' . hash('sha256', $bucket . '|' . $key);
    $fh = @fopen($file, 'c+');
    if ($fh === false) {
        error_log('[ecp_rate_limit] cannot write to ' . sys_get_temp_dir() . ' — limits are off');

        return true;
    }
    $now = time();
    flock($fh, LOCK_EX);
    $hits = json_decode((string) stream_get_contents($fh), true);
    $hits = array_values(array_filter(is_array($hits) ? $hits : [], static fn ($t) => (int) $t > $now - $windowSec));
    $ok = count($hits) < $max;
    if ($ok) {
        $hits[] = $now;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, (string) json_encode($hits));
    flock($fh, LOCK_UN);
    fclose($fh);

    return $ok;
}

/**
 * Per-visitor limits on the patient sign-in endpoints (web and app). These sit on top
 * of the per-phone lockout and stop one machine from trying many numbers. They are
 * generous because many people can share one mobile-network IP.
 */
function ecp_auth_rate_ok(string $step): bool
{
    return $step === 'send'
        ? ecp_rate_limit('otp_send_10m', 20, 600) && ecp_rate_limit('otp_send_day', 150, 86400)
        : ecp_rate_limit('otp_verify_10m', 40, 600);
}
