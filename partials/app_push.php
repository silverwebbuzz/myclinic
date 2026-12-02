<?php
// =====================================================================
// partials/app_push.php — push notifications for the patient app.
//
// Shared by the main site, the app API and the portal (App\Services\AppPush).
// Nothing here talks to Firebase. These functions only add rows to
// app_push_outbox; app/workers/push_worker.php sends them every minute, so a
// slow Firebase can't hold up a booking or a payment.
//
// RULES
//   - Best effort: queueing never throws into the booking / payment code.
//   - Lock screens are public. Never put a doctor, clinic, specialty, reason,
//     patient or product name in a title or body. Only dates, times and order
//     numbers are allowed. The app loads the details after it opens.
//   - A device gets a message only while its sign-in session is alive.
//   - Only booking and order updates. Offers would need a separate opt-in.
//
// Tables: app/database/patches/2026_12_03_app_push.sql
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** The switches a patient can turn on and off. */
const ECP_PUSH_CATEGORIES = ['appointments', 'orders'];

/** Store updates: event => [title, text after "Order ECS…"]. */
const ECP_PUSH_ORDER_EVENTS = [
    'paid'             => ['Order confirmed', 'We’ve received your payment.'],
    'expired'          => ['Order not paid', 'The order has expired because payment wasn’t completed.'],
    'shipped'          => ['Package shipped', 'A package from your order is on its way.'],
    'out_for_delivery' => ['Out for delivery', 'A package from your order is out for delivery.'],
    'delivered'        => ['Package delivered', 'A package from your order was delivered.'],
    'refund'           => ['Items cancelled', 'Open the app to see the cancelled items and your refund.'],
    'return_approved'  => ['Return approved', 'Open the app to see the next steps.'],
    'return_rejected'  => ['Return update', 'Your return wasn’t accepted. Open the app to see why.'],
    'return_refunded'  => ['Refund started', 'Your refund for this return has been started.'],
];

/** Has the SQL patch been run? */
function ecp_push_ready(PDO $db): bool
{
    static $on = null;
    if ($on === null) {
        try {
            $on = $db->query("SHOW TABLES LIKE 'app_push_outbox'")->fetchColumn() !== false;
        } catch (Throwable $e) {
            $on = false;
        }
    }

    return $on;
}

/** Patch run AND a Firebase key set in app/.env, so the app may register devices. */
function ecp_push_enabled(PDO $db): bool
{
    return ecp_env('FCM_CREDENTIALS_FILE') !== '' && ecp_push_ready($db);
}

// ---------------------------------------------------------------------
// Devices and settings (api/mobile/v1/push.php)
// ---------------------------------------------------------------------

/** Link this signed-in app to its Firebase token. Calling it again replaces the old token. */
function ecp_push_register(PDO $db, int $identityId, string $sessionToken, string $fcmToken, string $platform, ?string $appVersion): void
{
    $sess = hash('sha256', $sessionToken);
    $tok = hash('sha256', $fcmToken);
    $now = date('Y-m-d H:i:s');

    // Same phone, different sign-in (maybe another person): the earlier one stops now.
    $db->prepare('DELETE FROM app_push_devices WHERE token_hash = UNHEX(:t) AND session_hash <> UNHEX(:s)')
       ->execute(['t' => $tok, 's' => $sess]);
    $db->prepare(
        'INSERT INTO app_push_devices
            (identity_id, session_hash, token_hash, fcm_token, platform, app_version, created_at, updated_at)
         VALUES (:i, UNHEX(:s), UNHEX(:t), :f, :p, :v, :c, :u)
         ON DUPLICATE KEY UPDATE
            identity_id = VALUES(identity_id), session_hash = VALUES(session_hash), token_hash = VALUES(token_hash),
            fcm_token = VALUES(fcm_token), platform = VALUES(platform), app_version = VALUES(app_version),
            updated_at = VALUES(updated_at)'
    )->execute(['i' => $identityId, 's' => $sess, 't' => $tok, 'f' => $fcmToken, 'p' => $platform,
        'v' => $appVersion, 'c' => $now, 'u' => $now]);
}

function ecp_push_unregister(PDO $db, int $identityId, string $sessionToken): void
{
    $db->prepare('DELETE FROM app_push_devices WHERE identity_id = :i AND session_hash = UNHEX(:s)')
       ->execute(['i' => $identityId, 's' => hash('sha256', $sessionToken)]);
}

function ecp_push_is_registered(PDO $db, int $identityId, string $sessionToken): bool
{
    $st = $db->prepare('SELECT 1 FROM app_push_devices WHERE identity_id = :i AND session_hash = UNHEX(:s)');
    $st->execute(['i' => $identityId, 's' => hash('sha256', $sessionToken)]);

    return $st->fetchColumn() !== false;
}

/** @return array{appointments:bool, orders:bool} */
function ecp_push_prefs(PDO $db, int $identityId): array
{
    $st = $db->prepare('SELECT appointments, orders FROM app_push_prefs WHERE identity_id = :i');
    $st->execute(['i' => $identityId]);
    $r = $st->fetch(PDO::FETCH_ASSOC) ?: ['appointments' => 1, 'orders' => 1];

    return ['appointments' => (bool) $r['appointments'], 'orders' => (bool) $r['orders']];
}

/** @param array{appointments:bool, orders:bool} $prefs */
function ecp_push_save_prefs(PDO $db, int $identityId, array $prefs): void
{
    $db->prepare(
        'INSERT INTO app_push_prefs (identity_id, appointments, orders, updated_at) VALUES (:i, :a, :o, :u)
         ON DUPLICATE KEY UPDATE appointments = VALUES(appointments), orders = VALUES(orders), updated_at = VALUES(updated_at)'
    )->execute(['i' => $identityId, 'a' => (int) $prefs['appointments'], 'o' => (int) $prefs['orders'], 'u' => date('Y-m-d H:i:s')]);
}

// ---------------------------------------------------------------------
// Queue
// ---------------------------------------------------------------------

/**
 * Devices that may get a message right now (session alive, account open).
 *
 * @return list<int>
 */
function ecp_push_device_ids(PDO $db, int $identityId): array
{
    $st = $db->prepare(
        'SELECT d.id
           FROM app_push_devices d
           JOIN patient_sessions s ON s.identity_id = d.identity_id AND UNHEX(SHA2(s.id, 256)) = d.session_hash
           JOIN patient_identities pi ON pi.id = d.identity_id
          WHERE d.identity_id = :i AND s.expires_at > NOW() AND pi.is_active = 1
          ORDER BY d.updated_at DESC LIMIT 10'
    );
    $st->execute(['i' => $identityId]);

    return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
}

/**
 * Queue one notification for each of a person's devices. Never throws.
 *
 * The read is a plain SELECT (not INSERT … SELECT) on purpose: this can run
 * inside a booking or order transaction and must not lock patient_sessions.
 *
 * @param array<string, string|int> $data extra values for the app, e.g. appointment_id
 * @return int rows added (0 = no device, switched off, or already queued)
 */
function ecp_push_queue(PDO $db, int $identityId, string $category, string $eventKey, string $tag, string $title, string $body, array $data, int $expiresAt): int
{
    try {
        if ($identityId <= 0 || $expiresAt <= time() || !ecp_push_ready($db)) {
            return 0;
        }
        $devices = ecp_push_device_ids($db, $identityId);
        if ($devices === []) {
            return 0;
        }
        if (in_array($category, ECP_PUSH_CATEGORIES, true) && !ecp_push_prefs($db, $identityId)[$category]) {
            return 0;
        }
        $now = date('Y-m-d H:i:s');
        $ins = $db->prepare(
            'INSERT IGNORE INTO app_push_outbox
                (device_id, identity_id, category, event_key, tag, title, body, data, next_attempt_at, expires_at, created_at)
             VALUES (:d, :i, :cat, :k, :tag, :t, :b, :j, :n, :x, :c)'
        );
        $added = 0;
        foreach ($devices as $deviceId) {
            $ins->execute([
                'd' => $deviceId, 'i' => $identityId, 'cat' => $category, 'k' => $eventKey, 'tag' => $tag,
                't' => $title, 'b' => $body,
                'j' => json_encode(array_map('strval', $data), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'n' => $now, 'x' => date('Y-m-d H:i:s', $expiresAt), 'c' => $now,
            ]);
            $added += $ins->rowCount();
        }

        return $added;
    } catch (Throwable $e) {
        error_log('[app_push] ' . $eventKey . ': ' . $e->getMessage());

        return 0;
    }
}

/** Clinic wall-clock time ("2026-12-14 10:30:00") in the clinic's timezone → Unix time, or 0. */
function ecp_push_time(string $wall, ?string $zone): int
{
    try {
        return (new DateTimeImmutable($wall, new DateTimeZone((string) $zone !== '' ? (string) $zone : 'Asia/Kolkata')))->getTimestamp();
    } catch (Throwable $e) {
        return 0;
    }
}

/** "14 Dec 2026, 10:30 AM", exactly as the clinic entered it. */
function ecp_push_when(string $wall): string
{
    return date('d M Y, h:i A', (int) strtotime($wall));
}

/**
 * Appointment at a joined clinic.
 *
 * @param string $event booked | moved | cancelled | r24 | r2
 */
function ecp_push_appointment(PDO $db, int $appointmentId, string $event): int
{
    try {
        if (!ecp_push_ready($db)) {
            return 0;
        }
        // Same link the app's bookings list uses (patients.identity_id).
        $st = $db->prepare(
            'SELECT a.id, a.scheduled_at, a.status, a.type, a.source, p.identity_id, t.timezone
               FROM appointments a
               JOIN patients p ON p.id = a.patient_id
               JOIN tenants t ON t.id = a.clinic_id
              WHERE a.id = :id AND p.identity_id IS NOT NULL'
        );
        $st->execute(['id' => $appointmentId]);
        $a = $st->fetch(PDO::FETCH_ASSOC);
        if (!$a) {
            return 0;
        }
        $at = (string) $a['scheduled_at'];
        $ts = ecp_push_time($at, $a['timezone']);
        if ($ts <= time()) {
            return 0;   // already past: walk-ins, or the clinic tidying up old bookings
        }
        $active = in_array($a['status'], ['scheduled', 'confirmed'], true);
        if ($event === 'cancelled' ? $a['status'] !== 'cancelled' : !$active) {
            return 0;
        }
        if ($a['type'] === 'walkin' && $event !== 'cancelled') {
            return 0;   // they're already at the clinic
        }

        $when = ecp_push_when($at);
        [$title, $body] = match ($event) {
            // The clinic hasn't replied to an online booking yet, so don't call it confirmed.
            'booked'    => $a['source'] === 'website'
                ? ['Booking sent to the clinic', $when . '. Open the app for details.']
                : ['Appointment booked', $when . '. Open the app for details.'],
            'moved'     => ['Appointment changed', 'Now on ' . $when . '. Open the app for details.'],
            'cancelled' => ['Appointment cancelled', 'Your appointment on ' . $when . ' was cancelled.'],
            'r24'       => ['Appointment reminder', $when . '. Open the app for details.'],
            'r2'        => ['Your appointment is coming up', $when . '. Open the app for details.'],
            default     => throw new InvalidArgumentException('unknown event ' . $event),
        };
        // The time is part of the key, so a new time gets its own reminders. "moved"
        // also has the current time, because A → B → A → B are four real changes.
        $key = 'appt:' . $appointmentId . ':' . $event . ':' . date('YmdHis', (int) strtotime($at))
            . ($event === 'moved' ? ':' . time() : '');

        return ecp_push_queue($db, (int) $a['identity_id'], 'appointments', $key, 'appt-' . $appointmentId, $title, $body,
            ['type' => 'appointment_' . (str_starts_with($event, 'r') ? 'reminder' : $event), 'appointment_id' => $appointmentId],
            min($ts, time() + 86400));
    } catch (Throwable $e) {
        error_log('[app_push] appointment ' . $appointmentId . ' ' . $event . ': ' . $e->getMessage());

        return 0;
    }
}

/**
 * Booking request (a doctor who hasn't joined) that the doctor has confirmed.
 *
 * @param string $event confirmed | r24 | r2
 */
function ecp_push_request(PDO $db, int $leadId, string $event): int
{
    try {
        if (!ecp_push_ready($db)) {
            return 0;
        }
        $st = $db->prepare(
            "SELECT id, patient_identity_id, preferred_date, preferred_time FROM directory_leads
              WHERE id = :id AND type = 'book_confirmed' AND patient_identity_id IS NOT NULL"
        );
        $st->execute(['id' => $leadId]);
        $l = $st->fetch(PDO::FETCH_ASSOC);
        if (!$l) {
            return 0;
        }
        $wall = !empty($l['preferred_date']) && !empty($l['preferred_time'])
            ? $l['preferred_date'] . ' ' . $l['preferred_time'] : null;
        $ts = $wall !== null ? ecp_push_time($wall, null) : 0;   // request times are India time
        if ($ts === 0) {
            $wall = null;
        }
        $expires = time() + 86400;
        if ($wall !== null) {
            $expires = min($expires, $ts);
        } elseif ($event !== 'confirmed') {
            return 0;
        }
        $details = ($wall !== null ? ecp_push_when($wall) . '. ' : '') . 'Open the app for details.';
        $title = match ($event) {
            'confirmed' => 'Booking confirmed',
            'r24'       => 'Appointment reminder',
            'r2'        => 'Your appointment is coming up',
            default     => throw new InvalidArgumentException('unknown event ' . $event),
        };

        return ecp_push_queue($db, (int) $l['patient_identity_id'], 'appointments', 'request:' . $leadId . ':' . $event,
            'request-' . $leadId, $title, $details,
            ['type' => $event === 'confirmed' ? 'request_confirmed' : 'request_reminder', 'request_id' => $leadId], $expires);
    } catch (Throwable $e) {
        error_log('[app_push] request ' . $leadId . ' ' . $event . ': ' . $e->getMessage());

        return 0;
    }
}

/**
 * Store order update (see ECP_PUSH_ORDER_EVENTS).
 *
 * @param array<string, mixed> $order store_orders row (identity_id, order_no)
 * @param string               $ref   what the update is about, e.g. "shipment-12", so it's sent once
 */
function ecp_push_order(PDO $db, array $order, string $event, string $ref): int
{
    $orderNo = (string) ($order['order_no'] ?? '');
    $text = ECP_PUSH_ORDER_EVENTS[$event] ?? null;
    if ($orderNo === '' || $text === null) {
        return 0;
    }

    return ecp_push_queue($db, (int) ($order['identity_id'] ?? 0), 'orders', 'order:' . $event . ':' . $ref, 'order-' . $ref,
        $text[0], 'Order ' . $orderNo . ': ' . $text[1],
        ['type' => 'order_' . $event, 'order_no' => $orderNo], time() + 86400);
}

/**
 * Queue appointment reminders about a day and about 2 hours before (called by
 * the worker). Only people with a registered device are looked up.
 */
function ecp_push_queue_reminders(PDO $db): int
{
    $n = 0;
    $now = time();
    // NOW() is server time but scheduled_at is the clinic's local time, so fetch a
    // wide range here and compare exactly below.
    $rows = $db->query(
        "SELECT a.id, a.scheduled_at, a.created_at, a.status, t.timezone
           FROM (SELECT DISTINCT identity_id FROM app_push_devices) d
           JOIN patients p ON p.identity_id = d.identity_id
           JOIN appointments a ON a.patient_id = p.id
           JOIN tenants t ON t.id = a.clinic_id
          WHERE a.status IN ('scheduled', 'confirmed') AND a.type <> 'walkin'
            AND a.scheduled_at BETWEEN DATE_SUB(NOW(), INTERVAL 18 HOUR) AND DATE_ADD(NOW(), INTERVAL 34 HOUR)"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $a) {
        $event = ecp_push_reminder_due(ecp_push_time((string) $a['scheduled_at'], $a['timezone']), (int) strtotime((string) $a['created_at']), $now);
        // "confirmed" is also what reception sets when someone arrives early.
        if ($event !== null && !($event === 'r2' && $a['status'] === 'confirmed')) {
            $n += ecp_push_appointment($db, (int) $a['id'], $event);
        }
    }

    $rows = $db->query(
        "SELECT l.id, l.preferred_date, l.preferred_time, l.confirmed_at
           FROM (SELECT DISTINCT identity_id FROM app_push_devices) d
           JOIN directory_leads l ON l.patient_identity_id = d.identity_id
          WHERE l.type = 'book_confirmed' AND l.preferred_time IS NOT NULL
            AND l.preferred_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 2 DAY)"
    )->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $l) {
        $event = ecp_push_reminder_due(ecp_push_time($l['preferred_date'] . ' ' . $l['preferred_time'], null), (int) strtotime((string) $l['confirmed_at']), $now);
        if ($event !== null) {
            $n += ecp_push_request($db, (int) $l['id'], $event);
        }
    }

    return $n;
}

/** "r24" 22–24 hours before, "r2" 15 minutes–2 hours before, unless it was only just booked. */
function ecp_push_reminder_due(int $at, int $bookedAt, int $now): ?string
{
    $left = $at - $now;
    if ($left > 22 * 3600 && $left <= 24 * 3600 && $bookedAt <= $now - 2 * 3600) {
        return 'r24';
    }
    if ($left > 15 * 60 && $left <= 2 * 3600 && $bookedAt <= $now - 3600) {
        return 'r2';
    }

    return null;
}

/** Just before sending: is an appointment message still true? (It may have moved or been cancelled.) */
function ecp_push_still_true(PDO $db, string $eventKey): bool
{
    if (preg_match('/^appt:(\d+):(booked|moved|cancelled|r24|r2):(\d{14})/', $eventKey, $m) !== 1) {
        return true;
    }
    $st = $db->prepare('SELECT status, scheduled_at FROM appointments WHERE id = :id');
    $st->execute(['id' => (int) $m[1]]);
    $a = $st->fetch(PDO::FETCH_ASSOC);
    if (!$a) {
        return false;
    }
    if ($m[2] === 'cancelled') {
        return $a['status'] === 'cancelled';
    }

    return in_array($a['status'], ['scheduled', 'confirmed'], true)
        && date('YmdHis', (int) strtotime((string) $a['scheduled_at'])) === $m[3];
}
