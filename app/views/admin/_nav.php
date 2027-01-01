<?php
// Admin left sidebar — grouped, collapsible, icon nav. Self-contained: each
// admin page does `require _nav.php` right after <body>, then renders its own
// <main>. We render a FIXED sidebar and shift the page's <main> over via CSS
// so no per-page markup changes are needed.

// Pending claims badge (compute if the parent view didn't pass it).
if (!isset($pendingClaimCount)) {
    try {
        $pendingClaimCount = \App\Services\DoctorClaimService::pendingCount();
    } catch (\Throwable $e) {
        $pendingClaimCount = 0;
    }
}

// Health Tips posts waiting for review (0 until the patch is run).
$healthTipsPending = \App\Services\HealthTipAdminService::pendingCount();
// Wellness Hub: creator permission requests + badge requests (0 until the patch is run).
$wellnessPending = \App\Services\Wellness\CreatorAdminService::pendingCount();
$wellnessEventsPending = \App\Services\Wellness\EventService::pendingCount();
$wellnessReports = \App\Services\Wellness\EventService::openReportCount();
$wellnessComments = array_sum(\App\Services\Wellness\Comments::adminCounts());
// Doctors waiting in the support chat (0 until the patch is run).
$supportQueue = \App\Services\SupportChatService::queueCounts();

// Admin pages are standalone (own <head><meta name="viewport" content="width=device-width, initial-scale=1">, no clinic shell): pull in shared UI
// helpers + token stylesheet. Neutral slate brand for the .ui-* colors.
require_once dirname(__DIR__) . '/components/ui.php';

// Active-link detection from the current path.
$adminPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';

/**
 * Nav groups. Each item: [href, label, svg-icon-path-d, optional badge].
 * `match` = path prefixes that mark the item active.
 */
$navGroups = [
    'Overview' => [
        ['/admin/dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
        ['/admin/support-chats', 'Support chats', 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2zM8 9h8M8 13h5', (int) $supportQueue['waiting'], 'chat live agent help doctors support'],
    ],
    'Clinics & doctors' => [
        ['/admin/clinics', 'Clinics', 'M3 21V8l9-5 9 5v13M9 21v-6h6v6', 0, 'tenants subscribers'],
        ['/admin/directory', 'Directory listings', 'M4 6h16M4 12h16M4 18h16M8 6v12', 0, 'find a doctor hide show'],
        ['/admin/claims', 'Profile claims', 'M9 12l2 2 4-4M7 3h10l2 4v13H5V7z', (int) ($pendingClaimCount ?? 0), 'claim listing'],
        ['/admin/leads', 'Booking leads', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8z', 0, 'enquiries appointments non-joined'],
        ['/admin/reviews', 'Doctor reviews', 'M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7z', 0, 'ratings moderation'],
    ],
    'Patients' => [
        ['/admin/patients', 'Patients', 'M17 21v-2a4 4 0 00-4-4H7a4 4 0 00-4 4v2M12 3a4 4 0 100 8 4 4 0 000-8z', 0, 'charts'],
        ['/admin/signups', 'Online signups', 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 3a4 4 0 100 8 4 4 0 000-8zM19 8v6M22 11h-6', 0, 'identities accounts otp'],
        ['/admin/misc', 'Booking limits', 'M4 7h16M4 12h16M4 17h10', 0, 'misc daily appointments per day'],
    ],
    'Plans & billing' => [
        ['/admin/plans', 'Plans', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2', 0, 'pricing subscription'],
        ['/admin/discounts', 'Plan discounts', 'M9 14l6-6M9.5 8.5h.01M14.5 13.5h.01M5 3h14a2 2 0 012 2v14l-3-2-3 2-3-2-3 2-3-2-3 2V5a2 2 0 012-2z', 0, 'coupon offer'],
        ['/admin/payments', 'Payments', 'M1 4h22v16H1zM1 10h22M5 15h4', 0, 'transactions razorpay invoices'],
        ['/admin/payment-gateway', 'Payment gateway', 'M1 4h22v16H1zM1 10h22', 0, 'razorpay keys sandbox'],
    ],
    'WhatsApp & SMS' => [
        ['/admin/messaging', 'WhatsApp & SMS setup', 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z', 0, 'messaging meta msg91 templates webhook api keys'],
        ['/admin/rx-whatsapp', 'Rx WhatsApp packs', 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M9 15l2 2 4-4', 0, 'prescription allowance'],
        ['/admin/lead-settings', 'Lead SMS alerts', 'M22 16.92v3a2 2 0 01-2.18 2A19.8 19.8 0 013 4.18 2 2 0 015 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L9 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0122 16.92z', 0, 'doctor alert cap text'],
    ],
    'Email' => [
        ['/admin/email', 'Email setup (SMTP)', 'M4 4h16v16H4zM4 8l8 5 8-5', 0, 'mail smtp mailbox sender'],
        ['/admin/email-templates', 'Email templates', 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h4', 0, 'mail'],
    ],
    'Doctor outreach' => [
        ['/admin/outreach', 'Outreach worklist', 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z', 0, 'campaign export csv'],
        ['/admin/marketing', 'Doctor list', 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2zM8 9h8M8 13h5', 0, 'marketing whatsapp drafts'],
        ['/admin/marketing/templates', 'Outreach messages', 'M4 4h16v16H4zM8 8h8M8 12h8M8 16h4', 0, 'marketing message templates whatsapp drafts'],
    ],
    'Lab tests' => [
        ['/admin/lab/orders', 'Bookings', 'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11', 0, 'thyrocare orders'],
        ['/admin/lab/products', 'Tests & packages', 'M9 3h6v2l-1 1v4.586l4.707 4.707A2 2 0 0117.293 19H6.707a2 2 0 01-1.414-3.707L10 10.586V6L9 5V3z', 0, 'thyrocare catalog'],
        ['/admin/lab/categories', 'Categories', 'M4 6h16M4 10h16M4 14h10M4 18h10', 0, 'lab'],
        ['/admin/lab/coupons', 'Discount coupons', 'M9 5H7a2 2 0 00-2 2v3a2 2 0 010 4v3a2 2 0 002 2h2M9 5h8a2 2 0 012 2v3a2 2 0 000 4v3a2 2 0 01-2 2H9M9 5v14', 0, 'lab'],
    ],
    'Wellness Hub' => [
        ['/admin/wellness/creators', 'Health Creators', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 3a4 4 0 100 8 4 4 0 000-8zM20 8v6M23 11h-6', $wellnessPending, 'wellness creators verify badge doctor camps'],
        ['/admin/wellness/events', 'Camps & events', 'M8 7V3m8 4V3M3 11h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z', $wellnessEventsPending, 'wellness health camps events expo review'],
        ['/admin/wellness/comments', 'Comments & questions', 'M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z', $wellnessComments, 'wellness comments questions moderation held reported'],
        ['/admin/wellness/billing', 'Billing & credits', 'M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6', 0, 'wellness credits packs gst invoices revenue razorpay'],
        ['/admin/wellness/reports', 'Reports', 'M3 21V4m0 0h13l-2 4 2 4H3', $wellnessReports, 'wellness report listing flag'],
    ],
    'Content & SEO' => [
        ['/admin/specialties', 'Specialties', 'M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0016.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 002 8.5c0 2.29 1.51 4.04 3 5.5l7 7 7-7z'],
        ['/admin/locations', 'States & cities', 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1112 6.5a2.5 2.5 0 010 5z', 0, 'locations'],
        ['/admin/symptom-promotions', 'Symptom pages', 'M22 12h-4l-3 9L9 3l-3 9H2', 0, 'symptoms promotions'],
        ['/admin/rx-templates', 'Rx templates', 'M9 2h6v4H9zM4 6h16v16H4zM8 12h8M8 16h5', 0, 'prescription master'],
        ['/admin/health-tips', 'Health Tips review', 'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11', $healthTipsPending, 'recipes exercises queue'],
        ['/admin/health-tips/contributors', 'Health Tips contributors', 'M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 3a4 4 0 100 8 4 4 0 000-8zM20 8v6M23 11h-6', 0, 'creators'],
        ['/admin/wordpress-doctors', 'Blog access', 'M12 20h9M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4L16.5 3.5z', 0, 'wordpress doctors'],
        ['/admin/wordpress-settings', 'Blog (WordPress) setup', 'M12 20h9M16.5 3.5a2.12 2.12 0 013 3L7 19l-4 1 1-4L16.5 3.5z', 0, 'wordpress'],
    ],
    'Partners' => [
        ['/admin/partners', 'Partners', 'M17 21v-2a4 4 0 00-3-3.87M9 21v-2a4 4 0 013-3.87M12 7a4 4 0 100 8 4 4 0 000-8z', 0, 'affiliates growth'],
        ['/admin/partner-payouts', 'Partner payouts', 'M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6', 0, 'commission'],
    ],
    'Workforce Health' => [
        ['/admin/corporate/companies', 'Companies', 'M3 21h18M5 21V7l7-4 7 4v14M9 9h1M9 13h1M9 17h1M14 9h1M14 13h1M14 17h1', \App\Services\Corporate\CorpAdminService::pendingCount(), 'corporate'],
        ['/admin/corporate/templates', 'Screening templates', 'M9 5h10M9 12h10M9 19h10M5 5h.01M5 12h.01M5 19h.01', 0, 'corporate'],
        ['/admin/corporate/questionnaires', 'Questionnaires', 'M9 12h6M9 16h6M8 3h8l3 3v15H5V3h3zM9 8h3', 0, 'corporate'],
        ['/admin/corporate/providers', 'Clinics & doctors', 'M3 21h18M6 21V5h12v16M10 9h4M12 7v4', \App\Services\OccHealth\ProviderAdminService::pendingCount(), 'corporate providers'],
        ['/admin/corporate/geo', 'Countries & industries', 'M12 2a10 10 0 100 20 10 10 0 000-20zM2 12h20M12 2a15 15 0 010 20M12 2a15 15 0 000 20', 0, 'corporate'],
        ['/admin/corporate/settings', 'Settings & team', 'M12 15a3 3 0 100-6 3 3 0 000 6zM4 12h2M18 12h2M12 4v2M12 18v2', 0, 'corporate'],
    ],
    'System' => [
        ['/admin/feature-flags', 'Feature flags', 'M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1zM4 22v-7', 0, 'toggles'],
        ['/admin/app-versions', 'Mobile app versions', 'M7 2h10a2 2 0 012 2v16a2 2 0 01-2 2H7a2 2 0 01-2-2V4a2 2 0 012-2zM11 18h2', 0, 'flutter android ios force update'],
        ['/admin/recaptcha', 'reCAPTCHA', 'M12 2a10 10 0 100 20 10 10 0 000-20zm1 14h-2v-2h2v2zm2.07-7.75l-.9.92A3.49 3.49 0 0013 12h-2v-.5c0-.83.34-1.58.88-2.12l1.24-1.26a1.99 1.99 0 10-3.4-1.41H7.72a4 4 0 117.35 2.54z', 0, 'captcha spam bots'],
    ],
];

// The Store (marketplace) has its own menu: main admin shows ONE "Store" link;
// inside /admin/store/* the sidebar switches to the store's menu.
$vendorsPending = $productsPending = 0;
try {
    $vendorsPending = \App\Services\Store\VendorService::pendingReviewCount();
    $productsPending = \App\Services\Store\ProductService::pendingReviewCount();
} catch (\Throwable) {
}
$storePending = $vendorsPending + $productsPending;
$inStore = $adminPath === '/admin/store' || str_starts_with($adminPath, '/admin/store/');
if ($inStore) {
    $navGroups = [
        'Store' => [
            ['/admin/store/dashboard', 'Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['/admin/store/reports', 'Reports', 'M3 3v18h18M7 14l4-4 4 4 5-6'],
        ],
        'Orders & money' => [
            ['/admin/store/orders', 'Orders', 'M9 11l3 3L22 4M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11'],
            ['/admin/store/returns', 'Returns', 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5'],
            ['/admin/store/payouts', 'Seller payouts', 'M12 1v22M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6'],
            ['/admin/store/disputes', 'Charge disputes', 'M12 9v4M12 17h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z'],
            ['/admin/store/gst', 'GST register', 'M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8zM14 2v6h6M8 13h8M8 17h8'],
            ['/admin/store/accounts', 'Accounts (for CA)', 'M4 4h16v16H4zM4 9h16M9 9v11'],
        ],
        'Sellers & catalog' => [
            ['/admin/store/vendors', 'Sellers', 'M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6', $vendorsPending],
            ['/admin/store/products', 'Products', 'M21 16V8a2 2 0 00-1-1.73l-7-4a2 2 0 00-2 0l-7 4A2 2 0 003 8v8a2 2 0 001 1.73l7 4a2 2 0 002 0l7-4A2 2 0 0021 16zM3.3 7L12 12l8.7-5M12 22V12', $productsPending],
            ['/admin/store/categories', 'Categories', 'M4 6h16M4 10h16M4 14h10M4 18h10'],
            ['/admin/store/hsn', 'HSN codes & GST', 'M4 7h16M4 12h16M4 17h10M17 17l2 2 3-4'],
            ['/admin/store/brands', 'Brands', 'M20.59 13.41l-7.17 7.17a2 2 0 01-2.83 0L2 12V2h10l8.59 8.59a2 2 0 010 2.82zM7 7h.01'],
        ],
        'Marketing' => [
            ['/admin/store/coupons', 'Coupons', 'M9 14l6-6M9.5 8.5h.01M14.5 13.5h.01M5 3h14a2 2 0 012 2v14l-3-2-3 2-3-2-3 2-3-2-3 2V5a2 2 0 012-2z'],
            ['/admin/store/rewards', 'Points & referrals', 'M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7zM12 8v5'],
            ['/admin/store/banners', 'Banners', 'M3 5h18v14H3zM3 15l5-5 4 4 3-3 6 6'],
            ['/admin/store/reviews', 'Reviews', 'M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7z'],
        ],
        'Setup' => [
            ['/admin/store/policies/seller_terms', 'Seller terms', 'M9 12l2 2 4-4M12 3l7 4v5c0 5-3.5 8-7 9-3.5-1-7-4-7-9V7z'],
            ['/admin/store/email', 'Store email', 'M4 4h16v16H4zM4 6l8 7 8-7'],
            ['/admin/store/email-templates', 'Email templates', 'M4 4h16v16H4zM8 9h8M8 13h8M8 17h5'],
            ['/admin/store/settings', 'Store settings', 'M12 15a3 3 0 100-6 3 3 0 000 6zM4 12h2M18 12h2M12 4v2M12 18v2'],
        ],
    ];
} else {
    // Entry into the Store's own menu (the header switch does the same).
    $navGroups['Overview'][] = ['/admin/store/dashboard', 'Store (marketplace)', 'M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6', $storePending, 'shop ecommerce sellers orders products marketplace'];
}

// Non-super team roles (country admin / billing / support) only see Workforce Health.
$isSuperAdmin = \App\Services\Corporate\PlatformAdminScope::isSuper(\App\Core\RequestContext::superAdmin());
if (!$isSuperAdmin) {
    $wh = array_values(array_filter($navGroups['Workforce Health'] ?? [], static fn ($i) => $i[0] !== '/admin/corporate/settings'));
    $navGroups = ['Workforce Health' => $wh];
}

// Current item: exact match, else the longest parent path (/admin/store/orders/12 → Orders).
$activeHref = null;
$crumbs = [];
foreach ($navGroups as $group => $items) {
    foreach ($items as $item) {
        $href = $item[0];
        if (($adminPath === $href || str_starts_with($adminPath, $href . '/')) && ($activeHref === null || strlen($href) > strlen($activeHref))) {
            $activeHref = $href;
            $crumbs = [$group, $item[1]];
        }
    }
}
$crumbs = array_merge([$inStore ? 'Store admin' : 'Admin'], $crumbs);
$activeGroup = $crumbs[1] ?? null;
$sa = \App\Core\RequestContext::superAdmin() ?? [];
$adminName = trim((string) ($sa['name'] ?? '')) ?: 'Super admin';
$navAdminEmail = (string) ($sa['email'] ?? '');
$adminInitials = strtoupper(implode('', array_map(static fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', $adminName) ?: [], 0, 2)))) ?: 'A';
?>
<?php require dirname(__DIR__) . '/components/ui_tokens.php'; ?>
<?php
// The sidebar needs Alpine, and _nav.php is the single global loader for every
// admin page (per-page Alpine tags were removed). PHP constant guards against
// double-injection if _nav is ever included twice in one render.
if (!defined('ECP_ADMIN_ALPINE_LOADED')) {
    define('ECP_ADMIN_ALPINE_LOADED', true);
    echo '<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>';
    // Date boxes show 06-10-2026 on desktop; phones keep their own date wheel (file lives on the main site).
    echo '<script defer src="https://eclinicpro.com/assets/js/ecp-datepicker.js?v=20261007"></script>';
}
?>
<script>
    // Sidebar open state (phones only) in a global Alpine store so the top-bar
    // toggle can flip it without relying on Alpine internals.
    document.addEventListener('alpine:init', () => {
        Alpine.store('adminNav', { open: false });
    });
</script>
<?php if (!defined('ECP_ADMIN_SKIN_EMITTED')): define('ECP_ADMIN_SKIN_EMITTED', true); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300..900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
    /* ============================================================
       Admin skin — same console look as the seller portal
       (store_vendor/_layout.php): Inter 13px, slate neutrals, 10px
       cards, emerald accent, dark 244px sidebar + 56px top bar.
       Pages keep their own markup; this only re-skins it.
       ============================================================ */
    :root {
        --brand: #059669; --brand-dark: #047857; --brand-light: #ecfdf5; --brand-soft: #f8fafc;
        --ui-border: #e4e7ec; --ui-shadow-card: none;
    }
    body {
        background: #f5f6f8 !important; color: #0f172a;
        font-family: Inter, ui-sans-serif, system-ui, sans-serif; font-size: 13px;
        font-feature-settings: 'tnum' 1, 'cv11' 1; -webkit-font-smoothing: antialiased;
        /* Reserve the fixed sidebar's width on <body>, not <main>: pages render
           <main class="mx-auto max-w-6xl">, and Tailwind's .mx-auto would beat a
           bare `body > main` margin rule. */
        padding-left: 244px;
    }
    @media (max-width: 767px) { body { padding-left: 0; } }
    [x-cloak] { display: none !important; }
    .font-mono, code { font-family: "JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace; }

    /* Page area: left-aligned, 20px gutter like the seller console. List pages
       (5xl and wider) use the full width; form pages keep their reading width. */
    body > main { margin-left: 0 !important; margin-right: 0 !important; padding: 20px !important; }
    body > main.max-w-5xl, body > main.max-w-6xl, body > main.max-w-7xl { max-width: none !important; }
    @media (max-width: 767px) { body > main { padding: 12px !important; } }

    /* Page title + section titles */
    body > main h1 { font-size: 22px; line-height: 1.3; font-weight: 600; letter-spacing: -.015em; }
    body > main h1 ~ p:is(.text-slate-500, .text-slate-600, .text-gray-500) { font-size: 13px; color: #64748b; }
    body > main h2 { font-size: 14px; line-height: 1.4; font-weight: 600; letter-spacing: 0; }
    body > main h3 { font-size: 13px; font-weight: 600; }
    body > main .text-2xl, body > main .text-3xl { font-size: 19px; line-height: 1.35; font-weight: 600; letter-spacing: -.02em; }
    body > main .ui-card > p.text-xs:first-child { color: #475569; }

    /* Cards / panels: flat, hairline border, 10px radius */
    .ui-card { border-radius: 10px; border-color: #e4e7ec; box-shadow: none; }
    body > main .rounded-xl, body > main .rounded-2xl { border-radius: 10px; }
    body > main .shadow-sm, body > main .shadow { box-shadow: none; }
    body > main .border-slate-200, body > main .border-slate-100, body > main .border-gray-200 { border-color: #e4e7ec; }
    body > main .border:not([class*="border-"]) { border-color: #e4e7ec; }
    body > main .divide-y > :not([hidden]) ~ :not([hidden]) { border-color: #eef0f3; }

    /* White panels get the hairline border even when the page only gave them a shadow */
    body > main :is(div, section, form).bg-white[class*="rounded"]:not(.rounded-full) {
        border: 1px solid #e4e7ec; border-radius: 10px;
    }

    /* Tables: 13px rows, quiet sentence-case header strip, hairline row rules */
    body > main table { font-size: 13px; }
    body > main thead, body > main thead tr, body > main thead th { background: #f8fafc !important; border-color: #eef0f3; }
    body > main thead th {
        color: #64748b !important; font-size: 12px !important; font-weight: 500 !important; text-transform: none !important; letter-spacing: 0 !important;
        padding-top: 8px !important; padding-bottom: 8px !important; white-space: nowrap;
    }
    body > main .ui-card td, body > main td { font-size: 13px; }
    body > main td { padding-top: 10px; padding-bottom: 10px; }
    body > main td.py-1, body > main td.py-1\.5, body > main td.py-2 { padding-top: 8px; padding-bottom: 8px; }
    body > main tbody tr { border-color: #eef0f3; transition: background .15s ease; }
    body > main tbody tr:hover { background: #f8fafc; }

    /* Status badges (small tinted spans): 22px, 6px radius, seller-console tones */
    body > main span.text-xs[class*="bg-"][class*="px-"], body > main span.text-\[11px\][class*="bg-"][class*="px-"] {
        display: inline-flex; align-items: center; min-height: 22px; padding-top: 0; padding-bottom: 0;
        border-radius: 6px; font-weight: 500; white-space: nowrap;
    }
    body > main span.bg-emerald-100, body > main span.bg-emerald-50, body > main span.bg-green-100, body > main span.bg-green-50, body > main span.bg-teal-100 { background: #ecfdf5 !important; color: #047857 !important; }
    body > main span.bg-amber-100, body > main span.bg-amber-50, body > main span.bg-yellow-100, body > main span.bg-orange-100, body > main span.bg-orange-50 { background: #fffbeb !important; color: #b45309 !important; }
    body > main span.bg-red-100, body > main span.bg-red-50, body > main span.bg-rose-100, body > main span.bg-rose-50 { background: #fef2f2 !important; color: #b91c1c !important; }
    body > main span.bg-sky-100, body > main span.bg-sky-50, body > main span.bg-blue-100, body > main span.bg-blue-50, body > main span.bg-indigo-100, body > main span.bg-cyan-100 { background: #eff6ff !important; color: #1d4ed8 !important; }
    body > main span.bg-violet-100, body > main span.bg-purple-100, body > main span.bg-fuchsia-100 { background: #f5f3ff !important; color: #6d28d9 !important; }
    body > main span.bg-slate-100, body > main span.bg-slate-200, body > main span.bg-gray-100, body > main span.bg-gray-200 { background: #f1f5f9 !important; color: #475569 !important; }

    /* Row actions (text links/buttons in a table's last column) become compact outline buttons */
    body > main td:last-child:not(:first-child) a:not([class*="bg-"]),
    body > main td:last-child:not(:first-child) button:not([class*="bg-"]) {
        display: inline-flex; align-items: center; height: 28px; padding: 0 10px; margin: 2px 0;
        border: 1px solid #e4e7ec; border-radius: 7px; background: #fff;
        font-size: 12.5px; font-weight: 500; text-decoration: none !important; white-space: nowrap;
    }
    body > main td:last-child:not(:first-child) a:not([class*="bg-"]):not([class*="text-"]),
    body > main td:last-child:not(:first-child) a.text-slate-700, body > main td:last-child:not(:first-child) a.text-slate-600 { color: #0f172a; }
    body > main td:last-child:not(:first-child) a:not([class*="bg-"]):hover,
    body > main td:last-child:not(:first-child) button:not([class*="bg-"]):hover { background: #f8fafc; }
    body > main td:last-child.space-x-3 > * + *, body > main td:last-child.space-x-2 > * + * { margin-left: 6px; }

    /* Notices / flash boxes: tinted with a matching hairline border, 10px radius */
    body > main :is(p, div)[class*="px-"].bg-emerald-50 { border: 1px solid rgb(4 120 87 / .2); color: #047857; border-radius: 10px; background: #ecfdf5 !important; }
    body > main :is(p, div)[class*="px-"].bg-amber-50 { border: 1px solid rgb(180 83 9 / .2); color: #b45309; border-radius: 10px; }
    body > main :is(p, div)[class*="px-"]:is(.bg-red-50, .bg-rose-50) { border: 1px solid rgb(185 28 28 / .2); color: #b91c1c; border-radius: 10px; }
    body > main :is(p, div)[class*="px-"]:is(.bg-sky-50, .bg-blue-50) { border: 1px solid rgb(29 78 216 / .2); color: #1d4ed8; border-radius: 10px; }

    /* Generic text links in page content pick up the accent */
    body > main a.underline, body > main a.hover\:underline:not([class*="text-"]) { color: #065f46; }

    /* Form controls: 7px radius, hairline border, emerald focus ring */
    input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"]):not([type="hidden"]):not([type="submit"]):not([type="button"]),
    select, textarea {
        border-color: #e4e7ec; border-radius: 7px; background-color: #fff;
    }
    input:not([type="checkbox"]):not([type="radio"]):not([type="range"]):not([type="color"]):not([type="file"]):focus,
    select:focus, textarea:focus {
        outline: none; border-color: #059669; box-shadow: 0 0 0 3px rgb(5 150 105 / .15);
    }
    input[type="checkbox"], input[type="radio"] { accent-color: #059669; }

    /* Primary actions: the old dark-slate buttons become the emerald accent */
    .bg-slate-700, .bg-slate-800, .bg-slate-900 { background-color: #059669; }
    .hover\:bg-slate-700:hover, .hover\:bg-slate-800:hover, .hover\:bg-slate-900:hover { background-color: #047857; }
    .bg-slate-700, .bg-slate-800, .bg-slate-900, .ui-btn { border-radius: 7px; }
    /* …except selected filter pills/tabs, which use the soft accent like the seller portal */
    a.rounded-full.bg-slate-800, a.rounded-full.bg-slate-900, button.rounded-full.bg-slate-800, button.rounded-full.bg-slate-900,
    a.rounded-lg.bg-slate-800, a.rounded-lg.bg-slate-900 {
        background-color: #ecfdf5; color: #065f46; font-weight: 600; border-radius: 6px;
    }
    a.rounded-full:not(.bg-slate-800):not(.bg-slate-900).bg-white { border: 1px solid #e4e7ec; border-radius: 6px; color: #475569; }
    a.rounded-full:not(.bg-slate-800):not(.bg-slate-900).bg-white:hover { background: #f8fafc; }

    /* List filter bar (see the script below) */
    .adm-fbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 12px 0; }
    .adm-fbar.in-card { margin: 0; padding: 10px 16px; border-bottom: 1px solid #eef0f3; }
    .adm-fbar .adm-fsearch { position: relative; flex: 1 1 220px; max-width: 320px; }
    .adm-fbar .adm-fsearch svg { position: absolute; left: 9px; top: 50%; width: 14px; height: 14px; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .adm-fbar input.adm-fq { width: 100%; height: 32px; padding: 0 10px 0 30px !important; font-size: 13px !important; border: 1px solid #e4e7ec; border-radius: 7px; background: #fff; }
    .adm-fbar select { height: 32px; padding: 0 28px 0 10px; font-size: 13px !important; border: 1px solid #e4e7ec; border-radius: 7px; background-color: #fff; color: #0f172a; max-width: 200px; }
    .adm-fbar select.on { border-color: #059669; background-color: #ecfdf5; color: #065f46; font-weight: 500; }
    .adm-fbar .adm-fclear { height: 32px; padding: 0 10px; font-size: 12.5px; font-weight: 500; color: #475569; border-radius: 7px; }
    .adm-fbar .adm-fclear:hover { background: #f1f5f9; }
    .adm-fbar .adm-fcount { margin-left: auto; font-size: 12px; color: #64748b; white-space: nowrap; }
    .adm-fnone td, li.adm-fnone, div.adm-fnone { padding: 28px 16px !important; text-align: center; color: #64748b; }
    .adm-f-hide { display: none !important; }
</style>
<script>
/*
 * Admin list filter bar — search + dropdown filters for any listing.
 *   <table data-filter="Status,Plan">          dropdown per named column (matched on header text)
 *   <div data-filter="status:Status">          card list: rows are [data-filter-row] (or direct children),
 *     <div data-filter-row data-f-status="Active">  each facet value read from data-f-<key>
 *   data-filter=""                             search only
 * A cell can override its filter value with data-f="…" (default: first line of its text).
 * Filters only what is already on the page — for paginated lists use the server search.
 */
(function () {
    const norm = (s) => (s || '').replace(/\s+/g, ' ').trim();
    const firstLine = (el) => norm(((el.dataset && el.dataset.f) ?? (el.innerText || el.textContent) ?? '').split('\n').map(norm).find(Boolean) || '');
    // Row text for search: visible text plus what editable rows hold in their fields.
    const textOf = (r) => norm((r.innerText || r.textContent) + ' ' + [...r.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), textarea, select')]
        .map((f) => (f.tagName === 'SELECT' ? (f.selectedOptions[0] || {}).text || '' : f.value)).join(' ')).toLowerCase();
    const ICON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>';

    function rowsOf(box) {
        if (box.tagName === 'TABLE') {
            return [...box.tBodies].flatMap((tb) => [...tb.rows]);
        }
        const marked = box.querySelectorAll('[data-filter-row]');
        return marked.length ? [...marked] : [...box.children].filter((c) => c.tagName !== 'TEMPLATE' && !c.classList.contains('adm-fnone'));
    }
    // A single colspan cell row (edit form, details, empty state) belongs to the row above it.
    const isAttached = (r) => r.tagName === 'TR' && r.cells.length === 1 && r.cells[0].colSpan > 1;

    function init(box, idx) {
        if (box.dataset.filterReady) {
            return;
        }
        const isTable = box.tagName === 'TABLE';
        const main = () => rowsOf(box).filter((r) => !isAttached(r));
        if (main().length < 2) {
            return; // nothing worth filtering (yet)
        }
        box.dataset.filterReady = '1';

        const heads = isTable && box.tHead ? [...box.tHead.rows[box.tHead.rows.length - 1].cells].map((th) => norm(th.textContent).toLowerCase()) : [];
        const facets = (box.dataset.filter || '').split(',').map(norm).filter(Boolean).map((spec) => {
            const [a, b] = spec.includes(':') ? spec.split(':') : [null, spec];
            const label = norm(b);
            const col = a ? -1 : heads.indexOf(label.toLowerCase());
            const val = a
                ? (r) => norm(r.getAttribute('data-f-' + norm(a)))
                : (r) => (col >= 0 && r.cells[col] ? firstLine(r.cells[col]) : '');
            return { label, val, ok: !!a || col >= 0 };
        }).filter((f) => f.ok);

        const bar = document.createElement('div');
        bar.className = 'adm-fbar';
        bar.innerHTML = '<label class="adm-fsearch">' + ICON + '<input type="search" class="adm-fq" placeholder="Search this list…" aria-label="Search this list"></label>';
        const q = bar.querySelector('input');
        const selects = facets.map((f) => {
            const values = [...new Set(main().map(f.val).filter(Boolean))].sort((x, y) => x.localeCompare(y, 'en', { numeric: true }));
            const s = document.createElement('select');
            s.setAttribute('aria-label', 'Filter by ' + f.label);
            s.innerHTML = '<option value="">All · ' + f.label + '</option>' + values.map((v) => '<option></option>').join('');
            values.forEach((v, i) => { s.options[i + 1].value = v; s.options[i + 1].textContent = v; });
            bar.appendChild(s);
            return s;
        });
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'adm-fclear';
        clear.textContent = 'Clear';
        clear.hidden = true;
        bar.appendChild(clear);
        const count = document.createElement('span');
        count.className = 'adm-fcount';
        bar.appendChild(count);

        // Place the bar above the table's own scroll wrapper; inside a card it becomes the card's toolbar strip.
        let anchor = box;
        if (isTable && box.parentElement && /overflow-x-auto|overflow-auto/.test(box.parentElement.className) && box.parentElement.children.length === 1) {
            anchor = box.parentElement;
        }
        const card = anchor.parentElement && anchor.parentElement.closest('.ui-card, .bg-white');
        const anchorIsCard = anchor.matches('.ui-card, .bg-white');
        if (card && !anchorIsCard && card.closest('main')) {
            bar.classList.add('in-card');
        }
        anchor.parentElement.insertBefore(bar, anchor);

        // "No matches" row/item
        let none;
        if (isTable) {
            none = document.createElement('tr');
            none.className = 'adm-fnone adm-f-hide';
            none.innerHTML = '<td colspan="99">No rows match these filters.</td>';
            (box.tBodies[box.tBodies.length - 1] || box).appendChild(none);
        } else {
            none = document.createElement('div');
            none.className = 'adm-fnone adm-f-hide';
            none.textContent = 'Nothing matches these filters.';
            box.appendChild(none);
        }

        const key = 'admf:' + location.pathname + ':' + idx;
        function apply(save) {
            const term = norm(q.value).toLowerCase();
            const picks = selects.map((s) => s.value);
            let shown = 0, total = 0, lastVisible = true;
            rowsOf(box).forEach((r) => {
                if (r === none) {
                    return;
                }
                if (isAttached(r)) {
                    r.classList.toggle('adm-f-hide', !lastVisible);
                    return;
                }
                total++;
                const ok = (!term || textOf(r).includes(term))
                    && facets.every((f, i) => !picks[i] || f.val(r) === picks[i]);
                r.classList.toggle('adm-f-hide', !ok);
                lastVisible = ok;
                if (ok) {
                    shown++;
                }
            });
            none.classList.toggle('adm-f-hide', shown > 0);
            const active = !!term || picks.some(Boolean);
            selects.forEach((s) => s.classList.toggle('on', !!s.value));
            clear.hidden = !active;
            count.textContent = active ? shown + ' of ' + total : total + ' total';
            if (save) {
                try { sessionStorage.setItem(key, JSON.stringify({ q: q.value, p: picks })); } catch (e) {}
            }
        }
        q.addEventListener('input', () => apply(true));
        selects.forEach((s) => s.addEventListener('change', () => apply(true)));
        clear.addEventListener('click', () => { q.value = ''; selects.forEach((s) => { s.value = ''; }); apply(true); q.focus(); });

        // Keep the filters when coming back from a detail page (same tab only).
        try {
            const saved = JSON.parse(sessionStorage.getItem(key) || 'null');
            if (saved) {
                q.value = saved.q || '';
                selects.forEach((s, i) => { if ([...s.options].some((o) => o.value === (saved.p || [])[i])) { s.value = saved.p[i]; } });
            }
        } catch (e) {}
        apply(false);
    }

    function boot() {
        document.querySelectorAll('main [data-filter]').forEach(init);
    }
    document.addEventListener('DOMContentLoaded', boot);
    // Lists rendered by Alpine (x-for) only exist after it starts.
    document.addEventListener('alpine:initialized', () => setTimeout(boot, 0));
})();
</script>
<?php endif; ?>

<aside class="fixed inset-y-0 left-0 z-40 flex w-[244px] -translate-x-full flex-col bg-[#0b1220] text-[#C8D1DF] transition-transform duration-200 md:translate-x-0"
       x-data :class="$store.adminNav && $store.adminNav.open ? '!translate-x-0' : ''">
    <div class="flex h-14 flex-none items-center gap-2.5 border-b border-white/5 px-[18px]">
        <a href="<?= $inStore ? '/admin/store/dashboard' : '/admin/dashboard' ?>" class="grid h-7 w-7 flex-none place-items-center rounded-lg bg-[#059669] text-sm font-bold text-white">e</a>
        <div class="flex min-w-0 flex-col leading-tight">
            <span class="text-sm font-semibold tracking-tight text-white"><?= $inStore ? 'eClinicPro Store' : 'eClinicPro' ?></span>
            <span class="whitespace-nowrap text-[11px] text-[#8391A8]"><?= $inStore ? 'Marketplace admin' : 'Super admin console' ?></span>
        </div>
    </div>

    <?php if ($inStore && $isSuperAdmin): ?>
        <a href="/admin/dashboard" class="mx-2.5 mt-2.5 flex h-8 flex-none items-center gap-2 rounded-[7px] px-2.5 text-[12.5px] font-medium text-[#8391A8] hover:bg-white/5 hover:text-white">
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg>
            Back to main admin
        </a>
    <?php endif; ?>
    <div class="flex-none px-2.5 pt-2.5">
        <label class="relative block">
            <svg class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-[#6B778C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
            <input type="search" id="adm-nav-q" placeholder="Find a menu… (e.g. email)" autocomplete="off" aria-label="Find a menu"
                   class="!h-8 !w-full !rounded-[7px] !border !border-white/10 !bg-white/5 !py-0 !pl-8 !pr-2 !text-[12.5px] !text-white placeholder:text-[#6B778C] focus:!border-[#059669] focus:!shadow-none">
        </label>
    </div>

    <nav class="flex-1 overflow-y-auto px-2.5 pb-4 pt-1" id="adm-nav">
        <?php foreach ($navGroups as $group => $items): $gid = strtolower(preg_replace('/[^a-z0-9]+/i', '-', ($inStore ? 'store-' : '') . $group)); $gBadge = array_sum(array_map(static fn ($i) => (int) ($i[3] ?? 0), $items)); ?>
            <details class="adm-ng mt-1.5" data-g="<?= htmlspecialchars($gid) ?>" <?= ($group === $activeGroup || count($items) === 1) ? 'open data-active="1"' : '' ?>>
                <summary class="flex h-7 cursor-pointer list-none items-center gap-1.5 rounded-md px-2.5 text-[10.5px] font-semibold uppercase tracking-[.06em] text-[#6B778C] hover:text-[#C8D1DF]">
                    <svg class="adm-ng-chev h-3 w-3 flex-none transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M9 6l6 6-6 6"/></svg>
                    <span class="flex-1 truncate"><?= htmlspecialchars($group) ?></span>
                    <?php if ($gBadge > 0): ?><span class="adm-ng-badge grid h-4 min-w-[16px] place-items-center rounded-full bg-[#059669] px-1 text-[10px] font-semibold normal-case tracking-normal text-white"><?= $gBadge ?></span><?php endif; ?>
                </summary>
                <?php foreach ($items as $item): ?>
                    <?php [$href, $label] = $item; $navBadge = (int) ($item[3] ?? 0); $active = $href === $activeHref; ?>
                    <a href="<?= htmlspecialchars($href) ?>" data-k="<?= htmlspecialchars(strtolower($group . ' ' . $label . ' ' . ($item[4] ?? ''))) ?>"
                       class="adm-ni flex h-8 w-full items-center gap-2.5 rounded-[7px] px-2.5 text-[13px] <?= $active ? 'bg-white/[.08] font-semibold text-white' : 'font-medium text-[#C8D1DF] hover:bg-white/5' ?>">
                        <span class="h-1.5 w-1.5 flex-none rounded-[2px] <?= $active ? 'bg-[#059669]' : 'bg-white/30' ?>"></span>
                        <span class="flex-1 truncate"><?= htmlspecialchars($label) ?></span>
                        <?php if ($href === '/admin/support-chats'): ?>
                            <span data-support-badge <?= $navBadge > 0 ? '' : 'style="display:none"' ?> class="grid h-[18px] min-w-[18px] place-items-center rounded-full bg-[#f59e0b] px-1.5 text-[10.5px] font-semibold text-white"><?= $navBadge ?></span>
                        <?php elseif ($navBadge > 0): ?>
                            <span class="grid h-[18px] min-w-[18px] place-items-center rounded-full bg-[#059669] px-1.5 text-[10.5px] font-semibold text-white"><?= $navBadge ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </details>
        <?php endforeach; ?>
        <p id="adm-nav-none" class="hidden px-2.5 py-3 text-[12px] text-[#6B778C]">No menu matches.</p>
    </nav>
    <style>
        .adm-ng > summary::-webkit-details-marker { display: none; }
        .adm-ng[open] > summary .adm-ng-chev { transform: rotate(90deg); }
        .adm-ng[open] > summary .adm-ng-badge { display: none; }
    </style>
    <script>
    (function () {
        // Remember which groups the admin opened/closed; the active page's group always opens.
        const KEY = 'admNavOpen';
        let saved = {};
        try { saved = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) {}
        const groups = [...document.querySelectorAll('#adm-nav .adm-ng')];
        groups.forEach((d) => {
            if (!d.dataset.active && saved[d.dataset.g] !== undefined) { d.open = !!saved[d.dataset.g]; }
            d.addEventListener('toggle', () => {
                if (document.getElementById('adm-nav-q').value) { return; }
                saved[d.dataset.g] = d.open;
                try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch (e) {}
            });
        });
        const act = document.querySelector('#adm-nav a.font-semibold');
        if (act) { act.scrollIntoView({ block: 'nearest' }); }

        // Menu finder: matches group name, label and keywords ("whatsapp", "smtp"…).
        const q = document.getElementById('adm-nav-q');
        const none = document.getElementById('adm-nav-none');
        const before = new Map(groups.map((d) => [d, d.open]));
        q.addEventListener('input', () => {
            const t = q.value.trim().toLowerCase();
            let any = false;
            groups.forEach((d) => {
                if (!t) { d.hidden = false; d.open = before.get(d); d.querySelectorAll('.adm-ni').forEach((a) => { a.hidden = false; }); return; }
                let hit = false;
                d.querySelectorAll('.adm-ni').forEach((a) => { const ok = a.dataset.k.includes(t); a.hidden = !ok; hit = hit || ok; });
                d.hidden = !hit; if (hit) { d.open = true; any = true; }
            });
            none.classList.toggle('hidden', !t || any);
        });
        q.addEventListener('focus', () => { groups.forEach((d) => before.set(d, d.open)); });
        q.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') { const a = document.querySelector('#adm-nav .adm-ng:not([hidden]) .adm-ni:not([hidden])'); if (a) { location.href = a.href; } }
            if (e.key === 'Escape') { q.value = ''; q.dispatchEvent(new Event('input')); q.blur(); }
        });
    })();
    </script>

    <div class="flex flex-none items-center gap-2.5 border-t border-white/5 px-3.5 py-3">
        <div class="grid h-[30px] w-[30px] flex-none place-items-center rounded-full bg-[#1E293B] text-[11.5px] font-semibold text-[#E2E8F0]"><?= htmlspecialchars($adminInitials) ?></div>
        <div class="min-w-0 leading-tight">
            <div class="truncate text-[12.5px] font-medium text-white"><?= htmlspecialchars($adminName) ?></div>
            <div class="truncate text-[11.5px] text-[#8391A8]"><?= htmlspecialchars($navAdminEmail ?: 'Platform admin') ?></div>
        </div>
        <span class="flex-1"></span>
        <form method="post" action="/admin/logout">
            <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf ?? \App\Services\CsrfService::token()) ?>">
            <button type="submit" class="h-[26px] flex-none whitespace-nowrap rounded-md border border-white/10 px-2 text-[11.5px] text-[#C8D1DF] hover:bg-white/5">Sign out</button>
        </form>
    </div>
</aside>

<!-- Phones: dim + tap-to-close backdrop behind the open sidebar -->
<div class="fixed inset-0 z-30 bg-black/40 md:hidden" x-data x-cloak
     x-show="$store.adminNav.open" @click="$store.adminNav.open = false" aria-hidden="true"></div>

<header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-[#e4e7ec] bg-white px-3 md:gap-3.5 md:px-5" x-data>
    <button type="button" @click="$store.adminNav.open = !$store.adminNav.open" title="Menu" aria-label="Toggle menu"
            class="grid h-8 w-8 flex-none place-items-center rounded-lg border border-[#e4e7ec] bg-white text-[#475569] hover:bg-[#f8fafc] md:hidden">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12h18M3 6h18M3 18h18"/></svg>
    </button>
    <div class="flex min-w-0 items-center gap-1.5 whitespace-nowrap text-[13px] max-md:flex-1">
        <?php /* nav vars are prefixed: this file shares scope with the page including it */ foreach ($crumbs as $i => $navCrumb): $last = $i === count($crumbs) - 1; ?>
            <span class="flex items-center gap-1.5 <?= $last ? 'min-w-0 truncate' : 'flex-none whitespace-nowrap max-md:hidden' ?>">
                <?php if ($i > 0): ?><span class="text-[#e4e7ec] max-md:hidden">/</span><?php endif; ?>
                <span class="<?= $last ? 'font-medium text-[#0f172a]' : 'text-[#64748b]' ?>"><?= htmlspecialchars($navCrumb) ?></span>
            </span>
        <?php endforeach; ?>
    </div>
    <span class="flex-1 max-md:hidden"></span>
    <?php if ($isSuperAdmin): ?>
        <!-- Main admin ↔ Store switch; the side you're on is highlighted -->
        <nav class="flex flex-none items-center rounded-[9px] border border-[#e4e7ec] bg-[#f1f5f9] p-[3px]" aria-label="Admin area">
            <?php foreach ([['/admin/dashboard', '<span class="md:hidden">Main</span><span class="max-md:hidden">Main admin</span>', !$inStore, 0], ['/admin/store/dashboard', 'Store', $inStore, $storePending]] as [$swHref, $swLabel, $swOn, $swBadge]): ?>
                <a href="<?= $swHref ?>" <?= $swOn ? 'aria-current="page"' : '' ?>
                   class="inline-flex h-[26px] items-center gap-1.5 whitespace-nowrap rounded-[6px] px-2.5 text-[12.5px] md:px-3 <?= $swOn ? 'bg-white font-semibold text-[#065f46] shadow-[0_1px_2px_rgba(15,23,42,.08)] ring-1 ring-[#e4e7ec]' : 'font-medium text-[#475569] hover:text-[#0f172a]' ?>">
                    <?php if ($swOn): ?><span class="h-1.5 w-1.5 rounded-full bg-[#059669]"></span><?php endif; ?>
                    <?= $swLabel ?>
                    <?php if ($swBadge > 0): ?><span class="grid h-4 min-w-[16px] place-items-center rounded-full bg-[#f59e0b] px-1 text-[10px] font-semibold text-white" title="Waiting for review"><?= $swBadge ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
    <a href="<?= $inStore ? 'https://eclinicpro.com/store' : 'https://eclinicpro.com/' ?>" target="_blank" rel="noopener"
       class="inline-flex h-8 items-center gap-1.5 whitespace-nowrap rounded-[7px] border border-[#e4e7ec] bg-white px-3 text-[13px] font-medium text-[#0f172a] hover:bg-[#f8fafc] max-md:hidden"><?= $inStore ? 'View store ↗' : 'View site ↗' ?></a>
    <?php if ($isSuperAdmin): ?>
        <!-- Live support queue: shown while doctors are waiting (kept fresh by the poller below) -->
        <a href="/admin/support-chats" id="ecp-support-pill" <?= (int) $supportQueue['waiting'] > 0 ? '' : 'style="display:none"' ?>
           class="inline-flex h-[26px] flex-none items-center gap-1.5 whitespace-nowrap rounded-full bg-[#fef3c7] px-2.5 text-xs font-semibold text-[#92400e] ring-1 ring-[#fcd34d] hover:bg-[#fde68a]"
           title="Doctors waiting in support chat">
            <span class="relative flex h-2 w-2"><span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#f59e0b] opacity-75"></span><span class="relative inline-flex h-2 w-2 rounded-full bg-[#f59e0b]"></span></span>
            <span id="ecp-support-pill-text"><?= (int) $supportQueue['waiting'] ?> waiting</span>
        </a>
    <?php endif; ?>
    <span class="inline-flex h-[26px] items-center gap-1.5 whitespace-nowrap rounded-full bg-[#f1f5f9] max-md:hidden px-2.5 text-xs font-medium text-[#475569]">
        <span class="h-1.5 w-1.5 rounded-full bg-[#059669]"></span>Super admin
    </span>
</header>
<?php if ($isSuperAdmin && !defined('ECP_SUPPORT_POLLER')): define('ECP_SUPPORT_POLLER', true); ?>
<script>
// Support chat alerts on every admin page: badge + header pill, a short beep,
// a desktop notification and a "(n)" title prefix when a doctor asks for an agent.
(function () {
    const SEEN = 'ecpSupportSeenId';
    const baseTitle = document.title.replace(/^\(\d+\)\s*/, '');
    let audio = null;
    window.ecpSupportBeep = function () {
        try {
            audio = audio || new (window.AudioContext || window.webkitAudioContext)();
            [0, 0.18].forEach(function (at) {
                const o = audio.createOscillator(), g = audio.createGain();
                o.type = 'sine'; o.frequency.value = 880;
                g.gain.setValueAtTime(0.0001, audio.currentTime + at);
                g.gain.exponentialRampToValueAtTime(0.2, audio.currentTime + at + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, audio.currentTime + at + 0.15);
                o.connect(g); g.connect(audio.destination);
                o.start(audio.currentTime + at); o.stop(audio.currentTime + at + 0.16);
            });
        } catch (e) {}
    };
    // Browsers only allow sound after the page has been clicked once.
    document.addEventListener('click', function () {
        try { audio = audio || new (window.AudioContext || window.webkitAudioContext)(); audio.resume(); } catch (e) {}
    }, { once: true });

    function paint(n) {
        const pill = document.getElementById('ecp-support-pill');
        const text = document.getElementById('ecp-support-pill-text');
        if (pill) pill.style.display = n > 0 ? '' : 'none';
        if (text) text.textContent = n + ' waiting';
        document.querySelectorAll('[data-support-badge]').forEach(function (b) { b.textContent = n; b.style.display = n > 0 ? '' : 'none'; });
        document.title = (n > 0 ? '(' + n + ') ' : '') + baseTitle;
    }

    async function check() {
        try {
            const r = await fetch('/admin/support-chats/pending', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
            if (!r.ok || r.redirected) return;
            const d = await r.json();
            paint(d.waiting || 0);
            window.dispatchEvent(new CustomEvent('ecp-support-queue', { detail: d }));
            const latest = d.latest;
            const seen = +(localStorage.getItem(SEEN) || 0);
            if (latest && latest.id > seen) {
                localStorage.setItem(SEEN, String(latest.id));   // first admin tab to see it raises the alert
                if (seen === 0 && !sessionStorage.getItem('ecpSupportArmed')) { sessionStorage.setItem('ecpSupportArmed', '1'); return; }
                window.ecpSupportBeep();
                if (window.Notification && Notification.permission === 'granted') {
                    try {
                        const n = new Notification(latest.user_name + (latest.clinic_name ? ' (' + latest.clinic_name + ')' : '') + ' wants to chat', {
                            body: latest.message || 'Open the chat to join.', tag: 'ecp-support-' + latest.id, requireInteraction: true,
                        });
                        n.onclick = function () { window.focus(); location.href = '/admin/support-chats/' + latest.id; };
                    } catch (e) {}
                }
            }
            sessionStorage.setItem('ecpSupportArmed', '1');
        } catch (e) {}
    }
    check();
    setInterval(check, 8000);
})();
</script>
<?php endif; ?>
