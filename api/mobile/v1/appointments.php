<?php
// =====================================================================
// api/mobile/v1/appointments.php — appointments + booking facade.
//
// TWO WAYS TO BOOK, exactly like the website's profile page. Always call
// booking_options first and follow its `mode`:
//   mode "slots"   → a joined clinic: pick a doctor, day and free time slot.
//                    slots → book_slot (PublicBookingService::book(), the same
//                    call the website makes; the clinic sees it straight away).
//   mode "request" → a doctor who hasn't joined: preferred day + time.
//                    book (ecp_lead_create(), the website's request flow).
// Calling `book` for a "slots" clinic returns 409 use_slot_booking: joined
// clinics don't see those requests, so the booking would be lost.
//
//   GET  ?action=list             (Bearer) → { upcoming, past, pending_leads }
//   GET  ?action=booking_options&doctor_id=           → { mode, … }
//   GET  ?action=slots&doctor_id=&clinic_doctor_id=&date=YYYY-MM-DD → { slots }
//   POST ?action=book_slot        (Bearer)
//        { doctor_id, clinic_doctor_id, scheduled_at:"YYYY-MM-DD HH:MM:SS" (slot.datetime),
//          reason?, family_member_id? }
//   POST ?action=book             (Bearer)
//        { doctor_id, preferred_date:"YYYY-MM-DD", preferred_time:"HH:MM", reason? }
//   POST ?action=track       (Bearer optional)  { doctor_id, type:"view"|"call" }
//
// Not available on the website either: cancel, reschedule, video, paying for a visit.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../../partials/patient_appointments.php';
require_once __DIR__ . '/../../../partials/directory_leads.php';
require_once __DIR__ . '/_booking.php';

$action = $_GET['action'] ?? 'list';

switch ($action) {

    // ----- unified booking list (appointments + pending leads) ----------
    case 'list': {
        $me   = ecp_m_require_patient();
        $data = ecp_patient_bookings((int) $me['id']);   // SAME as web /api/patient_bookings
        ecp_m_ok([
            'count' => [
                'upcoming' => count($data['upcoming']),
                'past'     => count($data['past']),
                'pending'  => count($data['pending_leads']),
            ],
            'upcoming'      => $data['upcoming'],
            'past'          => $data['past'],
            'pending_leads' => $data['pending_leads'],
        ]);
        break;
    }

    // ----- how can this doctor be booked? (public) ----------------------
    case 'booking_options': {
        ecp_m_require_method('GET');
        $row = ecp_mb_listing((int) ($_GET['doctor_id'] ?? 0));
        if ($row === null) ecp_m_err('not_found', 404);
        ecp_m_ok(ecp_mb_options($row));
        break;
    }

    // ----- free time slots at a joined clinic (public, like the website) -
    case 'slots': {
        ecp_m_require_method('GET');
        if (!ecp_rate_limit('m_slots', 120, 300)) ecp_m_err('too_many_requests', 429, ['retry_after' => 300]);
        [$clinic, $docId] = ecp_mb_clinic_and_doctor((int) ($_GET['doctor_id'] ?? 0), (int) ($_GET['clinic_doctor_id'] ?? 0));
        $date = (string) ($_GET['date'] ?? '');
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) ecp_m_err('invalid_date', 400);

        $slots = \App\Services\PublicBookingService::slots((int) $clinic['id'], $docId, $date);
        ecp_m_ok([
            'date'      => $date,
            'in_window' => \App\Services\PublicBookingService::isWithinBookingWindow((int) $clinic['id'], $date),
            'slots'     => array_map(static fn (array $s): array => [
                'datetime'  => (string) $s['datetime'],          // send back unchanged as scheduled_at
                'label'     => date('h:i A', (int) strtotime((string) $s['datetime'])),
                'available' => !empty($s['available']),
            ], $slots),
        ]);
        break;
    }

    // ----- book a time slot at a joined clinic ---------------------------
    case 'book_slot': {
        ecp_m_require_method('POST');
        $me = ecp_m_require_patient();
        ecp_m_limit('book_slot', 10, 3600, $me);
        $in = ecp_m_input();
        [$clinic, $docId] = ecp_mb_clinic_and_doctor((int) ($in['doctor_id'] ?? 0), (int) ($in['clinic_doctor_id'] ?? 0));
        $at = (string) ($in['scheduled_at'] ?? '');
        $dt = DateTime::createFromFormat('!Y-m-d H:i:s', $at);
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $at) ecp_m_err('invalid_slot', 400);

        try {
            // Only these fields are passed on. The name and phone come from the signed-in
            // account, and the family member is checked against it, inside book().
            $res = \App\Services\PublicBookingService::book((int) $clinic['id'], [
                'doctor_id'        => $docId,
                'scheduled_at'     => $at,
                'name'             => (string) ($me['name'] ?? ''),
                'phone'            => (string) ($me['phone'] ?? ''),
                'family_member_id' => (int) ($in['family_member_id'] ?? 0),
                'chief_complaint'  => mb_substr(trim((string) ($in['reason'] ?? '')), 0, 500),
            ]);
        } catch (PDOException $e) {
            throw $e;                                            // database error: logged, plain 500
        } catch (RuntimeException $e) {
            ecp_m_err('cannot_book', 409, ['message' => $e->getMessage()]);   // "Selected slot is no longer available." etc.
        }

        $a  = $res['appointment'];
        $ts = (int) strtotime((string) ($a['scheduled_at'] ?? $at));
        ecp_m_ok([
            'appointment' => [
                'id'           => (int) ($a['id'] ?? 0),
                'status'       => $a['status'] ?? 'scheduled',
                'when_iso'     => date('c', $ts),
                'when_label'   => date('d M Y, h:i A', $ts),
                'patient_name' => $res['patient']['name'] ?? null,
                'doctor_name'  => $res['doctor']['name'] ?? null,
                'clinic_name'  => $clinic['name'] ?? null,
                'clinic_phone' => $clinic['phone'] ?? null,
            ],
            'message' => 'Your booking request has been sent to the clinic.',
        ], 201);
        break;
    }

    // ----- book (= submit an appointment request / lead) ----------------
    case 'book': {
        ecp_m_require_method('POST');
        $me = ecp_m_require_patient();

        $in            = ecp_m_input();
        $doctorId      = (int)    ($in['doctor_id'] ?? 0);
        $preferredDate = (string) ($in['preferred_date'] ?? '');
        $preferredTime = (string) ($in['preferred_time'] ?? '');
        $reason        = (string) ($in['reason'] ?? '');

        if ($doctorId <= 0)        ecp_m_err('doctor_id_required', 400);
        if ($preferredDate === '') ecp_m_err('date_required', 400);
        if ($preferredTime === '') ecp_m_err('time_required', 400);

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $preferredTime)) ecp_m_err('invalid_time', 400);

        $row = ecp_mb_listing($doctorId);
        if ($row === null) ecp_m_err('not_found', 404);
        if (ecp_mb_uses_slots($row)) {
            ecp_m_err('use_slot_booking', 409, [
                'message' => 'This clinic takes bookings by time slot. Please update the app, or book on eclinicpro.com.',
                'web_url' => ecp_site_url(ecp_directory_profile_url($row) . '#book'),
            ]);
        }

        // Same date rules as the website.
        $dateError = ecp_lead_date_error($doctorId, $preferredDate);
        if ($dateError !== null) ecp_m_err($dateError, 400);

        // Same spam guard: max 5 book_submitted per identity per hour.
        $db = ecp_db();
        if ($db) {
            $g = $db->prepare(
                'SELECT COUNT(*) FROM directory_leads
                 WHERE patient_identity_id = :iid AND type = "book_submitted"
                   AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)'
            );
            $g->execute(['iid' => (int) $me['id']]);
            if ((int) $g->fetchColumn() >= 5) ecp_m_err('too_many_requests', 429);
        }

        // THE shared booking call. Do not reimplement — this fires the
        // doctor alert through the same channel/quota/cron pipeline as web.
        $res = ecp_lead_create($doctorId, $me, 'book_submitted', [
            'preferred_date' => $preferredDate,
            'preferred_time' => $preferredTime,
            'reason'         => $reason,
            'source'         => 'app',
        ]);
        if (!$res['ok']) ecp_m_err($res['error'] ?? 'lead_failed', 400);

        ecp_m_ok([
            'lead_id'    => $res['lead_id'],
            'sms_status' => $res['sms_status'],
            'message'    => match ($res['sms_status']) {
                'sent'              => "We've notified the clinic. They'll call you within 24 hours.",
                'suppressed_quota'  => "Request recorded. The clinic will see it next time they sign in.",
                'suppressed_quiet'  => "Request recorded. The clinic will be notified after 8 AM.",
                'suppressed_paused' => "Request recorded. Note: this clinic has paused notifications.",
                'not_applicable'    => "Booking request received.",
                default             => "Request recorded.",
            },
        ]);
        break;
    }

    // ----- lightweight tracking (view/call) — auth optional -------------
    case 'track': {
        ecp_m_require_method('POST');
        $in       = ecp_m_input();
        $doctorId = (int) ($in['doctor_id'] ?? 0);
        $type     = (string) ($in['type'] ?? 'view');
        if (!in_array($type, ['view', 'call'], true)) ecp_m_err('invalid_type', 400);
        if (!ecp_rate_limit('lead_track', 120, 600)) ecp_m_ok(['sms_status' => null]);   // quietly ignore floods
        $me  = ecp_m_current();   // may be null — fine for 'view'
        $res = ecp_lead_create($doctorId, $me, $type, []);
        ecp_m_ok(['sms_status' => $res['sms_status'] ?? null]);
        break;
    }

    default:
        ecp_m_err('unknown_action', 400);
}
