<?php
// =====================================================================
// api/mobile/v1/_booking.php — which way a doctor can be booked.
//
// Same decision as the website's profile page (ecp_profile_booking_context()
// in partials/book_bridge.php): a claimed listing whose clinic is active uses
// real time slots; every other listing sends an appointment request.
// Include-only. Used by appointments.php and doctors.php.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/../../../partials/find_doctor_search.php';
require_once __DIR__ . '/../../../partials/directory_leads.php';
require_once __DIR__ . '/../../../partials/book_bridge.php';

/** Preferred times for a request (same as partials/views/profile-lead-widget.php). */
const ECP_MB_REQUEST_TIMES = ['09:00', '10:00', '11:00', '12:00', '15:00', '16:00', '17:00', '18:00', '19:00'];

/** A public directory listing + its clinic (if claimed and active), or null. @return array<string,mixed>|null */
function ecp_mb_listing(int $directoryDoctorId): ?array
{
    $db = ecp_db();
    if (!$db) ecp_m_err('db_unavailable', 503);
    if ($directoryDoctorId <= 0) return null;
    $st = $db->prepare(
        "SELECT dd.*, t.slug AS tenant_slug, t.logo_path, t.phone AS tenant_phone, t.address AS tenant_address,
                sc.working_hours AS tenant_hours
         FROM directory_doctors dd
         LEFT JOIN tenants t ON t.id = dd.claimed_tenant_id AND t.is_active = 1
         LEFT JOIN specialty_configs sc ON sc.clinic_id = t.id
         WHERE dd.id = :id AND dd.is_active = 1 AND dd.status = 'OPERATIONAL' LIMIT 1"
    );
    $st->execute(['id' => $directoryDoctorId]);

    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function ecp_mb_uses_slots(array $row): bool
{
    return !empty($row['is_claimed']) && !empty($row['tenant_slug']);
}

/** Load the portal's booking code, or answer 503 in JSON. */
function ecp_mb_boot(): void
{
    if (!is_file(__DIR__ . '/../../../app/vendor/autoload.php')) {
        ecp_m_err('booking_unavailable', 503, ['message' => 'Online booking is temporarily unavailable. Please try again soon.']);
    }
    ecp_book_bootstrap();
}

/**
 * The clinic behind a listing + one of ITS doctors, else a JSON error.
 *
 * @return array{0: array<string,mixed>, 1: int}
 */
function ecp_mb_clinic_and_doctor(int $directoryDoctorId, int $clinicDoctorId): array
{
    $row = ecp_mb_listing($directoryDoctorId);
    if ($row === null) ecp_m_err('not_found', 404);
    if (!ecp_mb_uses_slots($row)) ecp_m_err('slots_not_available', 409, ['message' => 'Please send this doctor an appointment request instead.']);
    ecp_mb_boot();
    $clinic = \App\Services\PublicBookingService::clinicBySlug((string) $row['tenant_slug']);
    if ($clinic === null) ecp_m_err('not_found', 404);
    $ids = array_map(static fn (array $d): int => (int) $d['id'], \App\Services\PublicBookingService::doctors((int) $clinic['id']));
    if (!in_array($clinicDoctorId, $ids, true)) ecp_m_err('clinic_doctor_not_found', 404);

    return [$clinic, $clinicDoctorId];
}

/** Everything the booking screen needs. @return array<string,mixed> */
function ecp_mb_options(array $row): array
{
    $day = static fn (array $d): array => [
        'date' => $d['date'], 'weekday' => $d['weekday'], 'day' => $d['day'], 'month' => $d['month'], 'is_today' => $d['is_today'],
    ];

    if (!ecp_mb_uses_slots($row)) {
        $id = (int) $row['id'];
        $days = array_filter(ecp_book_build_lead_days(7), static fn (array $d): bool => ecp_lead_date_error($id, (string) $d['date']) === null);

        return [
            'mode'  => 'request',
            'days'  => array_values(array_map($day, $days)),
            'times' => array_map(static fn (string $t): array => ['value' => $t, 'label' => date('h:i A', (int) strtotime('2000-01-01 ' . $t))], ECP_MB_REQUEST_TIMES),
            'note'  => 'The clinic will confirm the exact time when they call you.',
        ];
    }

    ecp_mb_boot();
    $clinic = \App\Services\PublicBookingService::clinicBySlug((string) $row['tenant_slug']);
    if ($clinic === null) ecp_m_err('not_found', 404);
    $clinicId = (int) $clinic['id'];
    $window = \App\Services\PublicBookingService::bookingWindowDays($clinicId);

    return [
        'mode'    => 'slots',
        'clinic'  => ['name' => (string) $clinic['name'], 'phone' => $clinic['phone'] ?? null, 'address' => $clinic['address'] ?? null],
        // Only public fields. A row from users also holds the password hash, email, etc.
        'doctors' => array_map(static fn (array $d): array => [
            'id'             => (int) $d['id'],                  // clinic_doctor_id
            'name'           => (string) ($d['name'] ?? ''),
            'specialization' => $d['specialization'] ?? null,
            'qualification'  => $d['qualification'] ?? null,
        ], \App\Services\PublicBookingService::doctors($clinicId)),
        'window_days' => $window,
        'days'        => array_map($day, ecp_book_build_week_days($window, \App\Services\SlotService::clinicTimezone($clinicId))),
        // Signed-in only: book for someone else with family.php?action=list → member id.
        'family_booking' => true,
    ];
}
