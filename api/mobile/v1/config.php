<?php
// =====================================================================
// api/mobile/v1/config.php — app settings. Public.
//
//   GET → { features, specialty_groups, links, support, limits }
//
// Call on launch, cache it, and use the saved copy when offline. Lets links,
// specialties and on/off switches change without an app update. Never put
// keys or private settings here: anyone can read this.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';
require_once __DIR__ . '/../../../partials/helpers.php';
require_once __DIR__ . '/../../../partials/wellness_comments.php';
require_once __DIR__ . '/../../../partials/wellness_alerts.php';
require_once __DIR__ . '/../../../partials/health_tips.php';
require_once __DIR__ . '/../../../partials/wellness_events.php';
require_once __DIR__ . '/../../../partials/patient_account.php';
require_once __DIR__ . '/../../../partials/patient_family.php';
require_once __DIR__ . '/../../../partials/app_push.php';

ecp_m_require_method('GET');

$db = ecp_db();
if (!$db) ecp_m_err('db_unavailable', 503);

header('Cache-Control: public, max-age=300');   // the same for everyone; replaces no-store

$set = ecp_platform_settings($db, ['store_enabled']);
$specialties = require __DIR__ . '/../../../partials/find-doctor-data.php';

ecp_m_ok([
    'features' => [
        'store'            => ($set['store_enabled'] ?? '0') === '1',
        'comments'         => wh_c_enabled($db),
        'camp_alerts'      => ecp_wa_enabled(),          // email only
        'saved_posts'      => ecp_ht_saves_enabled(),
        'account_deletion' => ecp_acc_enabled($db),
        'push'             => ecp_push_enabled($db),     // push.php; ask for permission only if true
    ],
    // [{label, items:[{id, label, icon}]}] — send `id` as doctors.php?action=search&spec=
    'specialty_groups' => $specialties['specialty_groups'],
    // Reasons for wellness.php?action=report_post
    'post_report_reasons' => ECP_WE_POST_REPORT_REASONS,
    'links' => [
        'website'          => ecp_site_url('/'),
        'about'            => ecp_site_url('/about'),
        'contact'          => ecp_site_url('/contact'),
        'terms'            => ecp_site_url('/terms'),
        'privacy'          => ecp_site_url('/privacy-policy'),
        'refund_policy'    => ecp_site_url('/refund-policy'),
        'delete_account'   => ecp_site_url('/delete-account'),
        'creator_studio'   => ecp_portal_url('/creator/login'),   // open in the browser
        // Thyrocare's booking page, as on the website's "Book lab test" tab.
        'lab_booking'      => ECP_LAB_BOOKING_URL,
    ],
    'support' => ['email' => 'hello@eclinicpro.com', 'phone' => '+919998010029'],
    'limits'  => [
        'otp_length'         => 6,
        'otp_resend_seconds' => ECP_PAT_OTP_RESEND_SECONDS,
        'otp_valid_minutes'  => intdiv(ECP_PAT_OTP_TTL_SECONDS, 60),
        'family_members'     => ECP_FAM_MAX_MEMBERS,
        'saved_doctors'      => 5,
    ],
]);
