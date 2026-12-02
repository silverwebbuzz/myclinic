<?php
// =====================================================================
// api/mobile/v1/home.php — dashboard aggregate for the app's Home screen.
//
// ONE call so the app doesn't fan out into a request waterfall on launch.
// Returns only the patient-owned, fast-to-compute data:
//   - patient (greeting)
//   - next_appointment (soonest upcoming, from the same booking source)
//   - counts (upcoming, pending requests, saved doctors)
//   - work_health (show the Work health screen? + how many links need an answer)
//
// Deliberately does NOT proxy blogs/tips here: those live on a SEPARATE
// WordPress server (see document 10). The app fetches the blog list and
// today's tip directly from the WP REST API so this endpoint stays fast
// and never blocks the dashboard on a cross-server call.
//
//   GET /api/mobile/v1/home.php   (Bearer)
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../../partials/patient_appointments.php';
require_once __DIR__ . '/../../../partials/work_health.php';

ecp_m_require_method('GET');
$me = ecp_m_require_patient();
$identityId = (int) $me['id'];

// Bookings — same unified source the appointments list uses.
$bookings = ecp_patient_bookings($identityId);
$nextAppointment = $bookings['upcoming'][0] ?? null;   // already sorted soonest-first

// Saved doctors count (wishlist).
$savedCount = 0;
$db = ecp_db();
if ($db) {
    $stmt = $db->prepare('SELECT COUNT(*) FROM patient_wishlist WHERE identity_id = :iid');
    $stmt->execute(['iid' => $identityId]);
    $savedCount = (int) $stmt->fetchColumn();
}

$work = ecp_wh_list($identityId);

ecp_m_ok([
    'patient'          => ecp_m_shape_patient($me),
    'next_appointment' => $nextAppointment,
    'counts'           => [
        'upcoming'         => count($bookings['upcoming']),
        'pending_requests' => count(array_filter($bookings['pending_leads'], static fn (array $l): bool => $l['status'] !== 'confirmed')),
        'saved_doctors'    => $savedCount,
    ],
    'work_health' => [
        'show_tab' => $work !== [],
        'pending'  => count(array_filter($work, static fn (array $w): bool => $w['link_status'] === 'pending')),
    ],
    // Hints for the app; content itself is fetched from the WP REST API.
    'content_sources'  => [
        'blogs' => 'wordpress_rest',
        'tips'  => 'wordpress_rest',
    ],
]);
