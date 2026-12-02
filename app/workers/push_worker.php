<?php

declare(strict_types=1);

// Cron: every minute — php workers/push_worker.php
//   --check          tests the Firebase key file and sign-in (sends nothing)
//   --test=PHONE     sends a test notification to that account's app, e.g. --test=+919998010029
//
// Queues appointment reminders, then sends app_push_outbox to Firebase (FCM
// HTTP v1). Rules and wording: partials/app_push.php.
//
// app/.env:  FCM_CREDENTIALS_FILE=/home/USER/private/firebase.json
// This file is a secret key. Keep it OUTSIDE public_html, with permissions 600.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__, 2) . '/partials/app_push.php';

use Firebase\JWT\JWT;

const PUSH_MAX_ATTEMPTS = 6;
const PUSH_RUN_SECONDS = 45;

$fail = static function (string $why): never {
    fwrite(STDERR, 'push_worker: ' . $why . "\n");
    exit(1);
};

/** @return array{code:int, body:array<string,mixed>, retry_after:int} code 0 = no connection */
$post = static function (string $url, string $payload, array $headers): array {
    static $ch = null;
    $ch ??= curl_init();
    $retryAfter = 0;
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HEADERFUNCTION => static function ($c, string $h) use (&$retryAfter): int {
            if (preg_match('/^retry-after:\s*(\d+)/i', $h, $m) === 1) {
                $retryAfter = min(3600, (int) $m[1]);
            }

            return strlen($h);
        },
    ]);
    $raw = curl_exec($ch);
    $body = is_string($raw) ? json_decode($raw, true) : null;

    return [
        'code' => is_string($raw) ? (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE) : 0,
        'body' => is_array($body) ? $body : [],
        'retry_after' => $retryAfter,
    ];
};

/** Reads the key file and signs in to Google. @return array{0:string,1:string} project id, access token */
$signIn = static function () use ($post, $fail): array {
    $file = ecp_env('FCM_CREDENTIALS_FILE');
    if ($file === '') {
        $fail('FCM_CREDENTIALS_FILE is not set in app/.env');
    }
    $real = realpath($file);
    if ($real === false || !is_readable($real)) {
        $fail('the Firebase key file was not found or cannot be read');
    }
    if (str_starts_with($real, realpath(dirname(__DIR__, 2)) . DIRECTORY_SEPARATOR)
        || preg_match('#/(public_html|www|htdocs)/#', $real) === 1) {
        $fail('the Firebase key file is inside the website folder. Move it outside public_html, then create a new key in Firebase and delete the old one');
    }
    $key = json_decode((string) file_get_contents($real), true);
    foreach (['project_id', 'client_email', 'private_key'] as $f) {
        if (!is_array($key) || !is_string($key[$f] ?? null) || $key[$f] === '') {
            $fail('the Firebase key file is not a service account key (' . $f . ' is missing)');
        }
    }
    if (preg_match('/^[a-z0-9\-]+$/', $key['project_id']) !== 1) {
        $fail('the project_id in the Firebase key file is not valid');
    }
    $url = 'https://oauth2.googleapis.com/token';   // fixed on purpose, not read from the file
    try {
        $jwt = JWT::encode([
            'iss' => $key['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => $url,
            'iat' => time(),
            'exp' => time() + 3600,
        ], $key['private_key'], 'RS256');
    } catch (Throwable) {
        $fail('the private key in the Firebase key file could not be used');   // never print the key
    }
    $res = $post($url, http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $jwt]),
        ['Content-Type: application/x-www-form-urlencoded']);
    if ($res['code'] !== 200 || !is_string($res['body']['access_token'] ?? null)) {
        $fail('Google sign-in failed (HTTP ' . $res['code'] . '). Check the key and the server clock. Messages stay queued');
    }

    return [$key['project_id'], $res['body']['access_token']];
};

$args = array_slice($argv, 1);
if (in_array('--check', $args, true)) {
    [$project] = $signIn();
    echo "OK: signed in to Firebase project {$project}. Nothing was sent.\n";
    exit(0);
}

$db = ecp_db();
if (!$db) {
    $fail('database unavailable');
}
if (!ecp_push_ready($db)) {
    echo "app_push_outbox missing — run 2026_12_03_app_push.sql\n";
    exit(0);
}
if (ecp_env('FCM_CREDENTIALS_FILE') === '') {
    echo "Push is off: FCM_CREDENTIALS_FILE is not set.\n";
    exit(0);
}

foreach ($args as $arg) {
    if (!str_starts_with($arg, '--test=')) {
        $fail('unknown option ' . $arg);
    }
    $st = $db->prepare('SELECT id FROM patient_identities WHERE phone = :p AND is_active = 1 LIMIT 1');
    $st->execute(['p' => substr($arg, 7)]);
    $id = (int) $st->fetchColumn();
    if ($id === 0) {
        $fail('no open account has that number. Use the full number, e.g. +919998010029');
    }
    $n = ecp_push_queue($db, $id, 'test', 'test:' . $id . ':' . time(), 'test', 'Test notification',
        'Notifications are working on this phone.', ['type' => 'test'], time() + 600);
    echo $n > 0 ? "Test queued for {$n} device(s).\n" : "That account has no registered device. Open the app, sign in and allow notifications first.\n";
}

// One worker at a time: a slow run must not overlap the next one and send twice.
if ((int) $db->query("SELECT GET_LOCK('ecp_push_worker', 0)")->fetchColumn() !== 1) {
    echo "Another push worker is still running.\n";
    exit(0);
}

$reminders = 0;
try {
    $reminders = ecp_push_queue_reminders($db);
} catch (Throwable $e) {
    error_log('[push_worker] reminders: ' . $e->getMessage());   // still send the rest
}

// Clean up: devices whose sign-in has ended, expired messages, old rows.
$db->exec("UPDATE app_push_outbox SET status = 'skipped', error = 'expired' WHERE status = 'queued' AND expires_at <= NOW()");
$db->exec('DELETE FROM app_push_outbox WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
$dead = $db->query(
    'SELECT d.id FROM app_push_devices d
      WHERE NOT EXISTS (SELECT 1 FROM patient_sessions s
                         WHERE s.identity_id = d.identity_id AND s.expires_at > NOW()
                           AND UNHEX(SHA2(s.id, 256)) = d.session_hash)
      LIMIT 500'
)->fetchAll(PDO::FETCH_COLUMN);
$dropDevice = $db->prepare('DELETE FROM app_push_devices WHERE id = :id');
foreach ($dead as $deviceId) {
    $dropDevice->execute(['id' => (int) $deviceId]);
}

$rows = $db->query(
    "SELECT * FROM app_push_outbox WHERE status = 'queued' AND next_attempt_at <= NOW() ORDER BY id LIMIT 300"
)->fetchAll(PDO::FETCH_ASSOC);

$done = $db->prepare('UPDATE app_push_outbox SET status = :s, error = :e, sent_at = :at, attempts = :a WHERE id = :id');
$retry = $db->prepare('UPDATE app_push_outbox SET attempts = :a, next_attempt_at = :n, error = :e WHERE id = :id');
// The device must still belong to the same person, signed in, at the moment of sending.
$device = $db->prepare(
    'SELECT d.fcm_token, d.token_hash FROM app_push_devices d
       JOIN patient_sessions s ON s.identity_id = d.identity_id AND UNHEX(SHA2(s.id, 256)) = d.session_hash
       JOIN patient_identities pi ON pi.id = d.identity_id
      WHERE d.id = :d AND d.identity_id = :i AND s.expires_at > NOW() AND pi.is_active = 1'
);
// Only if the app hasn't sent us a newer token in the meantime.
$dropToken = $db->prepare('DELETE FROM app_push_devices WHERE id = :id AND fcm_token = :f');

$project = $access = '';
$start = time();
$sent = $failed = $skipped = $later = 0;
$problem = null;

foreach ($rows as $row) {
    if (time() - $start >= PUSH_RUN_SECONDS) {
        break;
    }
    $id = (int) $row['id'];
    $attempts = (int) $row['attempts'];
    $finish = static function (string $status, ?string $error) use ($done, $id, $attempts): void {
        $done->execute(['s' => $status, 'e' => $error !== null ? mb_substr($error, 0, 200) : null,
            'at' => $status === 'sent' ? date('Y-m-d H:i:s') : null, 'a' => min(255, $attempts + 1), 'id' => $id]);
    };

    $device->execute(['d' => (int) $row['device_id'], 'i' => (int) $row['identity_id']]);
    $d = $device->fetch(PDO::FETCH_ASSOC);
    $device->closeCursor();
    $ttl = (int) strtotime((string) $row['expires_at']) - time();
    $why = match (true) {
        !$d => 'signed out',
        $ttl <= 0 => 'expired',
        in_array($row['category'], ECP_PUSH_CATEGORIES, true)
            && !ecp_push_prefs($db, (int) $row['identity_id'])[$row['category']] => 'switched off',
        !ecp_push_still_true($db, (string) $row['event_key']) => 'no longer true',
        default => null,
    };
    if ($why !== null) {
        $finish('skipped', $why);
        $skipped++;
        continue;
    }

    if ($access === '') {
        [$project, $access] = $signIn();   // on failure it stops here and everything stays queued
    }
    $data = json_decode((string) $row['data'], true);
    $message = ['message' => [
        'token' => $d['fcm_token'],
        'notification' => ['title' => $row['title'], 'body' => $row['body']],
        'data' => (object) (is_array($data) ? $data : []),
        'android' => [
            'priority' => 'HIGH',
            'ttl' => $ttl . 's',
            'notification' => [
                'channel_id' => $row['category'] === 'orders' ? 'orders' : 'appointments',
                'tag' => $row['tag'],
                'visibility' => 'PRIVATE',
            ],
        ],
        'apns' => [
            'headers' => [
                'apns-priority' => '10',
                'apns-expiration' => (string) (time() + $ttl),
                'apns-collapse-id' => $row['tag'],
            ],
            'payload' => ['aps' => ['sound' => 'default', 'thread-id' => $row['category']]],
        ],
    ]];
    $res = $post('https://fcm.googleapis.com/v1/projects/' . $project . '/messages:send',
        json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        ['Content-Type: application/json', 'Authorization: Bearer ' . $access]);

    $code = $res['code'];
    $fcm = '';
    foreach ((array) ($res['body']['error']['details'] ?? []) as $detail) {
        if (is_array($detail) && is_string($detail['errorCode'] ?? null)) {
            $fcm = $detail['errorCode'];
        }
    }
    $label = 'HTTP ' . $code . ($fcm !== '' ? ' ' . $fcm : '');

    if ($code === 200) {
        $finish('sent', null);
        $sent++;
        continue;
    }
    if ($fcm === 'UNREGISTERED') {
        // The app was removed or got a new token. This is the ONLY error that removes a
        // device: the others can come from a wrong key file and would wipe everyone's.
        $dropToken->execute(['id' => (int) $row['device_id'], 'f' => $d['fcm_token']]);
        $finish('failed', $label);
        $failed++;
        continue;
    }
    if ($fcm === 'THIRD_PARTY_AUTH_ERROR') {
        $finish('failed', $label);   // iPhones only: retrying doesn't help, and Android can still be sent
        $failed++;
        $problem = 'Apple refused the notification: check the APNs key in Firebase → Project settings → Cloud Messaging';
        continue;
    }
    if ($code === 401 || ($code === 403 && $fcm !== 'SENDER_ID_MISMATCH') || ($code === 404 && $fcm === '')) {
        // Our setup is wrong, not this message: keep everything queued and stop.
        $problem = $label . ': check the key file, its permissions and that the Firebase Cloud Messaging API (V1) is on';
        break;
    }
    if ($code === 0 || $code === 429 || $code >= 500) {
        if ($attempts + 1 >= PUSH_MAX_ATTEMPTS) {
            $finish('failed', $label);
            $failed++;
        } else {
            $wait = max($res['retry_after'], 60 * (2 ** $attempts) + random_int(0, 20));
            $retry->execute(['a' => $attempts + 1, 'n' => date('Y-m-d H:i:s', time() + $wait), 'e' => $label, 'id' => $id]);
            $later++;
        }
        if ($code === 0 || $code === 429 || $code === 503) {
            $problem = $label . ': stopped, will try again later';   // don't push harder on a busy service
            break;
        }
        continue;
    }
    // 400 (bad message or token) or a token from another Firebase project.
    $finish('failed', $label);
    $failed++;
    $problem = $label . ': check that the app and the key file use the same Firebase project';
}

$db->query("SELECT RELEASE_LOCK('ecp_push_worker')")->fetchColumn();
if ($sent + $failed + $skipped + $later + $reminders > 0 || $args !== []) {
    echo "Push: {$sent} sent, {$failed} failed, {$skipped} skipped, {$later} to retry, {$reminders} reminder(s) queued.\n";
}
if ($problem !== null) {
    $fail($problem);
}
