<?php
// =====================================================================
// header.php — shared HTML head + top nav. Required by every page.
//
// Pages set these vars BEFORE requiring this file:
//   $pageTitle    — browser tab title (e.g. 'Pricing — eClinicPro')
//   $metaDesc     — meta description tag content
//   $activePage   — slug for highlighting current nav item: 'features' | 'tour' |
//                   'specialties' | 'pricing' | 'security' | '' (home)
//   $bodyClass    — optional extra CSS class for <body>
// =====================================================================

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/patient_auth.php';   // gives us ecp_patient_current()

// Partner referral capture: if a visitor arrives via ?ref=CODE, drop a 30-day
// cookie so the partner is credited when this visitor later registers a clinic.
// Set before any output (this file is required at the top of every page).
if (!empty($_GET['ref']) && empty($_COOKIE['mc_ref'])) {
    $ecpRef = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $_GET['ref']));
    if ($ecpRef !== '' && strlen($ecpRef) <= 20) {
        setcookie('mc_ref', $ecpRef, [
            'expires'  => time() + (30 * 86400),
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
        $_COOKIE['mc_ref'] = $ecpRef;
    }
}

$pageTitle = $pageTitle ?? 'eClinicPro — The clinic OS doctors love';
$metaDesc = $metaDesc ?? 'eClinicPro is the global clinic operating system. Pick your modules. Pay for what you use. Beautiful, fast, and made for every specialty.';
$activePage = $activePage ?? '';
$bodyClass = $bodyClass ?? '';

// ---- Canonical URL + social meta (one place; pages can override $canonicalUrl) ----
// Build from the current request unless a page set $canonicalUrl explicitly
// (e.g. SEO city pages already set their own — see find-a-doctor.php).
if (!isset($canonicalUrl)) {
    $reqPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    // Drop trailing .php if present — Apache rewrites canonical URLs anyway.
    $reqPath = preg_replace('/\.php$/', '', (string) $reqPath);
    $canonicalUrl = ecp_site_url($reqPath);
}
$ogImage = $ogImage ?? ecp_site_url('/assets/img/logos/logo.png');
$ogType  = $ogType  ?? 'website';

// Resolve the logged-in patient once, server-side. Passed to the header
// markup AND echoed into a tiny JSON blob the client can read on first paint
// without waiting for an API roundtrip.
$ecpPatient = ecp_patient_current();

// "Health Store" nav link: only while the store is live (or this browser holds the
// admin preview cookie), and always on store pages themselves.
$ecpStoreNav = ($activePage ?? '') === 'store';
if (!$ecpStoreNav && ($ecpNavDb = ecp_db())) {
    try {
        $ecpStoreNav = (string) $ecpNavDb->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'store_enabled'")->fetchColumn() === '1'
            || !empty($_COOKIE['ecp_store_preview']);
    } catch (Throwable $e) {
        $ecpStoreNav = false;
    }
}

// If the visitor is logged in, never let CloudFlare / browser caches serve
// this HTML to anyone else. Each user gets a per-request render.
if ($ecpPatient) {
    header('Cache-Control: private, no-store, max-age=0');
    header('Vary: Cookie');
}
$ecpPatientJson = $ecpPatient
    ? json_encode([
        'id'         => (int) $ecpPatient['id'],
        'name'       => $ecpPatient['name'],
        'first_name' => $ecpPatient['first_name'] ?? null,
        'handle'     => $ecpPatient['phone'],
        'has_photo'  => !empty($ecpPatient['photo_path']),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    : 'null';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="description" content="<?= e($metaDesc) ?>" />
    <?php if (!empty($noindex)): ?>
    <meta name="robots" content="noindex, nofollow" />
    <?php endif; ?>
    <meta name="theme-color" content="#1aa37a" />
    <!-- Business Profile Verification -->
    <meta name=“business-profile-verification” content=“6BFTIV8Now92GUezPY2gO-qbzGobTpGLJ_MOkZCW7o8” />
    <meta name="google-adsense-account" content="ca-pub-3947971704697505">
    <!-- Mitgo (Admitad) publisher site verification (affiliate programme) -->
    <meta name="mitgo-verification" content="b8370b47-60cf-4e62-9b3f-910793b4995b" />
    <title><?= e($pageTitle) ?></title>

    <!-- Canonical -->
    <link rel="canonical" href="<?= e($canonicalUrl) ?>" />

    <!-- Open Graph (Facebook, WhatsApp, LinkedIn previews) -->
    <meta property="og:site_name" content="eClinicPro" />
    <meta property="og:type" content="<?= e($ogType) ?>" />
    <meta property="og:title" content="<?= e($pageTitle) ?>" />
    <meta property="og:description" content="<?= e($metaDesc) ?>" />
    <meta property="og:url" content="<?= e($canonicalUrl) ?>" />
    <meta property="og:image" content="<?= e($ogImage) ?>" />
    <meta property="og:locale" content="en_IN" />

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="<?= e($pageTitle) ?>" />
    <meta name="twitter:description" content="<?= e($metaDesc) ?>" />
    <meta name="twitter:image" content="<?= e($ogImage) ?>" />

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="/assets/img/logos/favicon.svg" />
    <link rel="icon" type="image/png" sizes="64x64" href="/assets/img/logos/favicon.png" />
    <link rel="apple-touch-icon" href="/assets/img/logos/apple-touch-icon.png" />

    <!-- Site-wide Organization JSON-LD (trust signal) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Organization",
        "name": "eClinicPro",
        "url": "<?= e(ecp_site_url('/')) ?>",
        "logo": "<?= e(ecp_site_url('/assets/img/logos/logo.png')) ?>",
        "description": "The clinic operating system — patient records, prescriptions, appointments, billing — all in one place.",
        "sameAs": [],
        "contactPoint": {
            "@type": "ContactPoint",
            "contactType": "customer support",
            "email": "hello@eclinicpro.com",
            "areaServed": "IN",
            "availableLanguage": ["English", "Hindi"]
        }
    }
    </script>

    <!-- Google Analytics 4 -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-YTM2L1L5RZ"></script>
    <script>
    window.dataLayer = window.dataLayer || [];

    function gtag() {
        dataLayer.push(arguments);
    }
    gtag('js', new Date());
    gtag('config', 'G-YTM2L1L5RZ');
    </script>

    <?php
    // ---- Meta (Facebook) Pixel — public marketing/booking pages only ----
    // Never on private health areas: the logged-in patient panel, a patient's
    // own health-tips studio, or store order history. The events we fire carry
    // no doctor, condition or product data (Meta still sees each page URL). Set
    // META_PIXEL_ID= (empty) in .env to switch the pixel off entirely.
    $ecpPixelId   = ecp_env('META_PIXEL_ID', '1438335777764557');
    $ecpPixelPath = (string) strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
    $ecpPixelOn   = preg_match('/^\d{10,20}$/', $ecpPixelId)
        && !($ecpPatient && preg_match('#^/patient(\.php)?(/|$)#', $ecpPixelPath))
        && !preg_match('#^/(my-health-tips|store/orders?|wellness/saved)(\.php)?(/|$)#', $ecpPixelPath);
    ?>
    <script>
    // Safe everywhere: a no-op when the pixel isn't loaded on this page.
    window.ecpTrack = function(ev, params) {
        if (typeof window.fbq === 'function') window.fbq('track', ev, params || {});
    };
    </script>
    <?php if ($ecpPixelOn): ?>
    <!-- Meta Pixel -->
    <script>
    ! function(f, b, e, v, n, t, s) {
        if (f.fbq) return;
        n = f.fbq = function() {
            n.callMethod ?
                n.callMethod.apply(n, arguments) : n.queue.push(arguments)
        };
        if (!f._fbq) f._fbq = n;
        n.push = n;
        n.loaded = !0;
        n.version = '2.0';
        n.queue = [];
        t = b.createElement(e);
        t.async = !0;
        t.src = v;
        s = b.getElementsByTagName(e)[0];
        s.parentNode.insertBefore(t, s)
    }(window, document, 'script',
        'https://connect.facebook.net/en_US/fbevents.js');
    // No automatic button/form-text capture — only the events we fire.
    fbq('set', 'autoConfig', false, '<?= e($ecpPixelId) ?>');
    fbq('init', '<?= e($ecpPixelId) ?>');
    fbq('track', 'PageView');
    </script>
    <noscript><img height="1" width="1" style="display:none" alt=""
            src="https://www.facebook.com/tr?id=<?= e($ecpPixelId) ?>&amp;ev=PageView&amp;noscript=1"></noscript>
    <?php endif; ?>
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-3947971704697505"
        crossorigin="anonymous"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Non-blocking font load: swap-in once downloaded, system font shown first. -->
    <link rel="preload" as="style"
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300..900&family=JetBrains+Mono:wght@400;500&display=swap">
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300..900&family=JetBrains+Mono:wght@400;500&display=swap"
        media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet"
            href="https://fonts.googleapis.com/css2?family=Inter:wght@300..900&family=JetBrains+Mono:wght@400;500&display=swap">
    </noscript>

    <?php $stylesBust = @filemtime(__DIR__ . '/../assets/css/styles.css') ?: time(); ?>
    <!-- Critical above-the-fold CSS, inlined so the header/nav paints without
         waiting on the 180 KB styles.css. Copied verbatim from styles.css
         (:root, reset, body, .nav*, .logo*, .btn*, mobile burger). Keep in
         sync if those base rules change. -->
    <style id="ecp-critical-css">
    :root {
        --bg: #FFFFFF;
        --bg-2: #F5F5F7;
        --bg-3: #FAFAFB;
        --ink: #0A0A0A;
        --ink-2: #1C1C1E;
        --mute: #6E6E73;
        --line: rgba(0, 0, 0, .08);
        --line-2: rgba(0, 0, 0, .05);
        --teal-50: #E0F4EE;
        --teal-100: #C6EBDE;
        --teal-400: #1aa37a;
        --teal-600: #1aa37a;
        --teal-700: #1aa37a;
        --teal-800: #1aa37a;
        --teal-950: #03382A;
        --blue-600: #1A6FC4;
        --blue-50: #E8F1FC;
        --red: #FF453A;
        --green: #1aa37a;
        --amber: #FF9F0A
    }

    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0
    }

    html,
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        font-feature-settings: "ss01", "cv11";
        background: var(--bg);
        color: var(--ink);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        scroll-behavior: smooth;
        overflow-x: hidden;
        max-width: 100%
    }

    img,
    svg,
    video {
        max-width: 100%
    }

    a {
        color: inherit;
        text-decoration: none
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        border-radius: 980px;
        padding: 12px 22px;
        font-size: 15px;
        font-weight: 500;
        transition: all .2s ease;
        white-space: nowrap;
        border: 1px solid transparent
    }

    .btn-primary {
        background: var(--teal-600);
        color: #fff
    }

    .nav {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        z-index: 100;
        background: #fff;
        backdrop-filter: saturate(180%) blur(20px);
        -webkit-backdrop-filter: saturate(180%) blur(20px);
        border-bottom: .5px solid var(--line);
        transition: all .25s ease;
        height: 80px;
        display: flex;
        align-items: center
    }

    .nav-inner {
        max-width: 1280px;
        margin: 0 auto;
        padding: 0 20px;
        width: 100%
    }

    /* The patient panel runs wider than the rest of the site (it holds a fixed
   1480px booking frame), so the header matches it there — otherwise the logo
   and nav sit visibly narrower than the content directly below them. */
    body.patient-wide .nav-inner {
        max-width: 1572px
    }

    .nav .nav-inner {
        display: flex;
        align-items: center;
        gap: 28px
    }

    .logo {
        font-size: 18px;
        font-weight: 600;
        letter-spacing: -.4px;
        color: var(--ink);
        display: inline-flex;
        align-items: center;
        width: 180px;
        height: 40px;
        flex-shrink: 0
    }

    .logo em {
        color: var(--teal-600);
        font-style: normal;
        font-weight: 600
    }

    .logo-img {
        display: block;
        height: 40px;
        width: auto;
        max-width: 180px;
        object-fit: contain;
        object-position: center center
    }

    .nav-links {
        display: flex;
        gap: 24px;
        flex: 1;
        min-width: 0
    }

    /* Wellness Hub link: no room between 901–1280px; it shows on wider screens and in the mobile menu. */
    @media (min-width:901px) and (max-width:1280px) {
        .nav-link-wellness {
            display: none
        }
    }

    .nav-link {
        font-size: 16px;
        font-weight: 500;
        color: var(--ink-2);
        position: relative;
        padding: 4px 0;
        transition: color .15s
    }

    .nav-cta {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-shrink: 0
    }

    /* 901–1180px: six menu items + two CTAs must share one row — tighten before the burger takes over at 900px. */
    .nav-link {
        white-space: nowrap
    }

    @media (min-width:901px) and (max-width:1180px) {
        .nav .nav-inner {
            gap: 16px
        }

        .nav-links {
            gap: 14px
        }

        .nav-link {
            font-size: 14.5px
        }

        .logo {
            width: 140px
        }

        .logo-img {
            max-width: 140px
        }

        .nav .nav-cta .btn {
            padding: 7px 12px;
            font-size: 14px
        }

        .nav .nav-cta .nav-signin {
            padding: 7px 10px;
            font-size: 13px
        }
    }

    @media (min-width:901px) and (max-width:1040px) {
        .nav .nav-cta .nav-signin {
            font-size: 0;
            gap: 0;
            padding: 8px
        }
    }

    .nav .btn {
        padding: 7px 16px;
        font-size: 16px
    }

    .nav-signin {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 14px;
        font-weight: 600;
        color: var(--teal-700, #1aa37a);
        background: #fff;
        border: 1px solid var(--teal-600);
        border-radius: 999px;
        padding: 7px 14px;
        cursor: pointer;
        line-height: 1.2;
        transition: background .15s, color .15s
    }

    .nav-signin:hover {
        background: var(--teal-600);
        color: #fff
    }

    .nav-signin svg {
        flex-shrink: 0
    }

    .nav .nav-cta .nav-ic {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0;
        width: 46px;
        height: 46px;
        padding: 0;
        border-radius: 50%;
        font-size: 0;
        flex: none;
        transition: background .15s, color .15s, transform .15s
    }

    .nav .nav-cta .nav-ic:hover {
        transform: translateY(-1px)
    }

    .nav .nav-cta .nav-signin.nav-ic {
        border: 1.5px solid #1aa37a;
        color: #1aa37a;
        background: #fff
    }

    .nav .nav-cta .nav-signin.nav-ic:hover {
        background: #1aa37a;
        color: #fff
    }

    .nav-doc {
        background: #1aa37a;
        color: #fff;
        box-shadow: 0 6px 16px rgba(26, 163, 122, .3)
    }

    .nav-doc:hover {
        background: #1aa37a;
        color: #fff
    }

    .nav .nav-cta {
        gap: 12px
    }

    @media (max-width:900px) {
        .nav .nav-cta .nav-ic {
            width: 40px;
            height: 40px
        }

        .nav .nav-cta .nav-signin.nav-ic {
            display: none
        }
    }

    .nav-user {
        position: relative
    }

    .nav-user-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 999px;
        padding: 4px 12px 4px 4px;
        font: inherit;
        font-size: 13.5px;
        color: var(--ink);
        cursor: pointer
    }

    .nav-user-avatar {
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--teal-400), var(--teal-700));
        color: #fff;
        display: grid;
        place-items: center;
        font-weight: 700;
        font-size: 13px;
        letter-spacing: -.3px;
        overflow: hidden
    }

    .nav-user-photo {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
        display: block
    }

    .nav-user-hi {
        font-weight: 500;
        color: var(--ink-2);
        white-space: nowrap;
        max-width: 140px;
        overflow: hidden;
        text-overflow: ellipsis
    }

    .nav-user-caret {
        color: var(--mute)
    }

    .nav-burger {
        display: none;
        background: transparent;
        border: 0;
        margin-left: 4px;
        cursor: pointer;
        color: var(--ink);
        border-radius: 8px
    }

    .nav-burger svg {
        width: 28px;
        height: 28px
    }

    /* Auth entry inside the burger menu. Desktop uses the .nav-signin pill, so
   this is hidden there and only appears in the mobile panel. */
    .nav-link-auth {
        display: none !important
    }

    .nav-link-auth[x-cloak] {
        display: none !important
    }

    /* Narrow or zoomed-in phones: a full-size logo pushes the menu button off screen. */
    @media (max-width:350px) {
        .logo {
            width: 128px
        }

        .logo-img {
            max-width: 128px
        }
    }

    @media (max-width:900px) {
        .nav-inner {
            padding: 0 20px;
            gap: 12px
        }

        .nav-burger {
            display: inline-flex;
            align-items: center;
            justify-content: center
        }

        .nav-signin {
            display: none
        }

        .nav-user-hi {
            display: none
        }

        .nav-user-caret {
            display: none
        }

        .nav .btn {
            padding: 8px 14px;
            font-size: 13px;
            line-height: 1.2
        }

        .nav-links {
            display: none
        }

        .nav-links.is-open .nav-link-auth {
            display: block !important;
            font: inherit;
            font-size: 16px;
            font-weight: 600;
            color: var(--teal-700);
            background: none;
            border: 0;
            border-top: 1px solid var(--line);
            margin-top: 8px;
            padding-top: 14px;
            text-align: left;
            width: 100%;
            cursor: pointer
        }

        .nav-links.is-open .nav-link-auth[x-cloak] {
            display: none !important
        }
    }

    /* Safety net before Alpine + full CSS: hide cloaked UI; keep icons from exploding. */
    [x-cloak] {
        display: none !important
    }

    .hp-path-ic img {
        width: 26px;
        height: auto;
        object-fit: contain
    }

    .security-item svg {
        width: 20px;
        height: 20px;
        flex-shrink: 0;
        fill: none;
        stroke: #1aa37a;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round
    }

    /* Top bar (desktop only, > 900px). It sits fixed above the 80px .nav; the body is pushed down by
   its height so every page's existing "clear the 80px header" offsets still line up. Once the
   page scrolls, the bar slides away and .nav returns to top:0. Phones/tablets never show it. */
    .ecp-topbar {
        display: none
    }

    @media (min-width:901px) {
        .ecp-topbar {
            display: block;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 101;
            height: 40px;
            background: #1aa37a;
            color: #fff;
            font-size: 13.5px;
            font-weight: 500;
            transition: transform .25s ease
        }

        .ecp-topbar-inner {
            max-width: 1280px;
            height: 100%;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px
        }

        .ecp-topbar-side {
            display: flex;
            align-items: center;
            gap: 18px;
            min-width: 0;
            white-space: nowrap
        }

        .ecp-topbar-item {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #fff
        }

        .ecp-topbar a.ecp-topbar-item:hover {
            color: #fff;
            text-decoration: underline;
            text-underline-offset: 3px
        }

        .ecp-topbar svg {
            flex: none;
            width: 16px;
            height: 16px
        }

        .ecp-topbar-sep {
            width: 1px;
            height: 18px;
            background: rgba(255, 255, 255, .5)
        }

        .ecp-topbar-social {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-left: 6px
        }

        .ecp-topbar-social a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            color: #fff;
            transition: background .15s, color .15s
        }

        .ecp-topbar-social a:hover {
            background: rgba(255, 255, 255, .2);
            color: #fff
        }

        body.has-topbar {
            padding-top: 40px
        }

        body.has-topbar .nav {
            top: 40px
        }

        body.has-topbar.topbar-off .ecp-topbar {
            transform: translateY(-100%)
        }

        body.has-topbar.topbar-off .nav {
            top: 0
        }
    }

    @media (min-width:901px) and (max-width:1100px) {
        .ecp-topbar-hide-md {
            display: none
        }
    }
    </style>
    <!-- Render-blocking on purpose: async loading caused a long FOUC (half-styled
         homepage) whenever styles.css lagged — especially on slow/3G connections. -->
    <link rel="stylesheet" href="/assets/css/styles.css?v=<?= $stylesBust ?>">
    <?php if (!empty($extraHead)) echo $extraHead; ?>

    <!-- Alpine self-hosted (was jsdelivr CDN). Serving it from our own origin
         avoids a cross-origin DNS+TLS handshake to jsdelivr on first paint and
         lets it arrive on the already-open connection, so the interactive UI
         (doctor cards, filters) boots sooner. Cached 7 days via .htaccess;
         ?v=filemtime busts it when the file is replaced. -->
    <?php $alpineBust = @filemtime(__DIR__ . '/../assets/js/alpine-3.14.1.min.js') ?: '3141'; ?>
    <script defer src="/assets/js/alpine-3.14.1.min.js?v=<?= $alpineBust ?>"></script>
    <!-- Ahrefs Web Analytics: load it ONCE. A second, JS-injected copy of the
         same tag used to follow this one ("AhrefsAnalytics script is already
         initialized… Did you install it twice?" + a wasted download). -->
    <script src="https://analytics.ahrefs.com/analytics.js" data-key="4woSp6JOsZmShXEwnBQwUQ" async></script>

</head>
<!-- Hand the initial session blob to JS via a separate JSON script tag
     so we don't have to embed PHP inside an Alpine x-data attribute. -->
<script>
window.ECP_PATIENT = <?= $ecpPatientJson ?>;
</script>
<script>
window.ECP_PORTAL_URL = <?= json_encode(rtrim(ecp_portal_url('/'), '/'), JSON_UNESCAPED_SLASHES) ?>;
</script>
<script>
window.ECP_SITE_URL = <?= json_encode(rtrim(ecp_site_url('/'), '/'), JSON_UNESCAPED_SLASHES) ?>;
</script>

<body class="<?= e(trim($bodyClass . ' has-topbar')) ?>" x-data="ecpHeader()"
    x-init="loadPatient(); window.addEventListener('storage', loadPatient); window.addEventListener('ecp:patient-login', (e) => { if (e.detail) this.patient = e.detail; })">

    <?php
// Top bar contact + social links (defaults below; override in app/.env). An icon with no URL is hidden.
$ecpTopPhone = ecp_env('SITE_PHONE', '+91 99980 10029');
$ecpTopEmail = ecp_env('SITE_EMAIL', 'hello@eclinicpro.com');
$ecpTopSocial = array_filter([
    'Facebook'  => [ecp_env('SOCIAL_FACEBOOK_URL'), '<path fill="currentColor" stroke="none" d="M14 8.5V6.8c0-.8.5-1 1-1h2V2.2L14.3 2C11.4 2 10.5 4 10.5 5.9v2.6H8V12h2.5v10H14V12h2.7l.4-3.5H14z"/>'],
    'Instagram' => [ecp_env('SOCIAL_INSTAGRAM_URL', 'https://www.instagram.com/eclinicpro_swb/'), '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/>'],
    'LinkedIn'  => [ecp_env('SOCIAL_LINKEDIN_URL', 'https://www.linkedin.com/company/eclinicpro/'), '<path fill="currentColor" stroke="none" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.2c0-1.3 0-2.9-1.8-2.9s-2 1.4-2 2.8V21h-4z"/>'],
    'YouTube'   => [ecp_env('SOCIAL_YOUTUBE_URL', 'https://www.youtube.com/@eClinicProOfficial'), '<path fill="currentColor" stroke="none" d="M22 8.2a3 3 0 0 0-2.1-2.1C18 5.6 12 5.6 12 5.6s-6 0-7.9.5A3 3 0 0 0 2 8.2 31 31 0 0 0 1.6 12 31 31 0 0 0 2 15.8a3 3 0 0 0 2.1 2.1c1.9.5 7.9.5 7.9.5s6 0 7.9-.5a3 3 0 0 0 2.1-2.1c.3-1.2.4-2.5.4-3.8s-.1-2.6-.4-3.8zM10 15.1V8.9l5.2 3.1z"/>'],
], static fn ($s) => $s[0] !== '');
?>
    <div class="ecp-topbar" role="complementary" aria-label="eClinicPro contact">
        <div class="ecp-topbar-inner">
            <div class="ecp-topbar-side">
                <span class="ecp-topbar-item">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path
                            d="M12 2a7 7 0 0 0-7 7c0 5.3 7 13 7 13s7-7.7 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z" />
                    </svg>
                    Now serving in India
                </span>
                <span class="ecp-topbar-sep" aria-hidden="true"></span>
                <a href="/find-a-doctor" class="ecp-topbar-item">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="9" cy="7.5" r="3.5" />
                        <path d="M2 20c0-3.9 3.1-7 7-7s7 3.1 7 7z" />
                        <circle cx="17" cy="8.5" r="2.7" />
                        <path d="M17.5 13c2.7.3 4.5 2.9 4.5 7h-4.4c0-2.7-.9-5.1-2.6-6.6.8-.3 1.6-.4 2.5-.4z" />
                    </svg>
                    76,750+ verified doctors
                </a>
            </div>
            <div class="ecp-topbar-side">
                <?php if ($ecpTopPhone !== ''): ?>
                <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $ecpTopPhone)) ?>" class="ecp-topbar-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <path
                            d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z" />
                        <path d="M15 2.5a6.5 6.5 0 0 1 6.5 6.5M15 6a3 3 0 0 1 3 3" />
                    </svg>
                    <?= e($ecpTopPhone) ?>
                </a>
                <?php endif; ?>
                <?php if ($ecpTopPhone !== '' && $ecpTopEmail !== ''): ?><span class="ecp-topbar-sep ecp-topbar-hide-md"
                    aria-hidden="true"></span><?php endif; ?>
                <?php if ($ecpTopEmail !== ''): ?>
                <a href="mailto:<?= e($ecpTopEmail) ?>" class="ecp-topbar-item ecp-topbar-hide-md">
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path
                            d="M3 5h18a1 1 0 0 1 1 1v.4l-10 6.2L2 6.4V6a1 1 0 0 1 1-1zm-1 3.7 9.5 5.9a1 1 0 0 0 1 0L22 8.7V18a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z" />
                    </svg>
                    <?= e($ecpTopEmail) ?>
                </a>
                <?php endif; ?>
                <?php if ($ecpTopSocial): ?>
                <span class="ecp-topbar-social">
                    <?php foreach ($ecpTopSocial as $ecpNet => [$ecpUrl, $ecpPath]): ?>
                    <a href="<?= e($ecpUrl) ?>" target="_blank" rel="noopener"
                        aria-label="eClinicPro on <?= e($ecpNet) ?>"><svg viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" aria-hidden="true"><?= $ecpPath ?></svg></a>
                    <?php endforeach; ?>
                </span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script>
    // Slide the top bar away once the page scrolls; .nav moves back to top:0 (see .ecp-topbar CSS).
    (function() {
        var b = document.body,
            on = false;

        function sync() {
            var off = window.scrollY > 8;
            if (off !== on) {
                on = off;
                b.classList.toggle('topbar-off', off);
            }
        }
        sync();
        window.addEventListener('scroll', sync, {
            passive: true
        });
    })();
    </script>

    <header class="nav">
        <div class="nav-inner">
            <a href="/" class="logo" aria-label="eClinicPro home">
                <img src="/assets/img/logos/logo.svg" alt="eClinicPro" class="logo-img" width="160" height="40" />
            </a>

            <nav class="nav-links" :class="mobileNav ? 'is-open' : ''">
                <a href="/find-a-doctor" class="nav-link <?= nav_active('find') ?>">Find a doctor</a>
                <a href="/wellness" class="nav-link nav-link-wellness <?= nav_active('wellness') ?>">Wellness Hub</a>
                <a href="/cervical-cancer" class="nav-link nav-link-awareness <?= nav_active('cervical') ?>">Cervical
                    Cancer</a>
                <!-- For doctors — opens the product page; hovering (or tapping on
                 mobile, where the submenu is always expanded) reveals the
                 sections worth deep-linking to. -->
                <div class="nav-drop">
                    <a href="/clinic-management-software" class="nav-link nav-link-drop <?= nav_active('features') ?>">
                        For doctors
                        <svg class="nav-drop-caret" width="12" height="12" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <polyline points="6 9 12 15 18 9" />
                        </svg>
                    </a>
                    <div class="nav-drop-menu">
                        <a href="/clinic-management-software" class="nav-drop-item">Clinic Management Software</a>
                        <a href="/pricing" class="nav-drop-item">Software Pricing</a>
                        <a href="/clinic-management-software#demo" class="nav-drop-item">Product Demo</a>
                        <a href="/product-tour" class="nav-drop-item">Product Tour</a>
                    </div>
                </div>
                <?php if ($ecpStoreNav): ?>
                <a href="/store/" class="nav-link <?= nav_active('store') ?>">Health Store</a>
                <?php endif; ?>
                <a href="/pricing" class="nav-link <?= nav_active('pricing') ?>">Pricing</a>

                <!-- Auth lives in the burger on mobile: .nav-signin is display:none
                 below 900px, so without this a patient on a phone has no way
                 into their account from the header at all. Hidden on desktop,
                 where the pill in .nav-cta does the job. -->
                <button type="button" class="nav-link nav-link-auth" x-show="!patient"
                    <?= $ecpPatient ? ' x-cloak' : '' ?>
                    @click="mobileNav = false; window.ecpAuth && window.ecpAuth.open('default')">
                    Patient login
                </button>
                <a href="/patient" class="nav-link nav-link-auth" x-show="patient"
                    <?= $ecpPatient ? '' : ' x-cloak' ?>>My Health</a>
            </nav>

            <div class="nav-cta">
                <!-- Logged out: opens the shared login modal.
                 Server-render the correct branch so we don't flash both states
                 before Alpine boots; x-cloak only on the inactive branch. -->
                <button type="button" class="nav-signin nav-ic" title="Patient login" aria-label="Patient login"
                    x-show="!patient" <?= $ecpPatient ? ' x-cloak' : '' ?>
                    @click="window.ecpAuth && window.ecpAuth.open('default')">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.6" />
                        <path d="M5 20.5v-1a7 7 0 0 1 14 0v1" />
                    </svg>
                </button>

                <!-- Logged in: greeting + avatar dropdown -->
                <div class="nav-user" x-show="patient" <?= $ecpPatient ? '' : ' x-cloak' ?>
                    @click.outside="patientMenuOpen = false">
                    <button type="button" class="nav-user-btn" @click="patientMenuOpen = !patientMenuOpen">
                        <span class="nav-user-avatar">
                            <template x-if="patient && patient.has_photo">
                                <img src="/api/patient_profile?action=photo" alt="" class="nav-user-photo">
                            </template>
                            <template x-if="!patient || !patient.has_photo">
                                <span x-text="patientInitial()"></span>
                            </template>
                        </span>
                        <span class="nav-user-hi">Hi, <strong x-text="patientFirstName()"><?php
                        if ($ecpPatient) {
                            $ecpNavFirst = $ecpPatient['first_name'] ?? explode(' ', trim((string) ($ecpPatient['name'] ?? '')))[0];
                            echo e($ecpNavFirst);
                        }
                    ?></strong></span>
                        <svg class="nav-user-caret" :class="patientMenuOpen ? 'open' : ''" width="10" height="10"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                            stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9" />
                        </svg>
                    </button>
                    <div class="nav-user-menu" x-show="patientMenuOpen" x-cloak x-transition.opacity>
                        <a href="/patient" class="nav-user-item">My Health</a>
                        <a href="/find-a-doctor" class="nav-user-item">Find a doctor</a>
                        <button type="button" class="nav-user-item danger" @click="signOut()">Sign out</button>
                    </div>
                </div>

                <a href="<?= e(ecp_portal_url('/login')) ?>" class="nav-doc nav-ic" title="Doctor panel"
                    aria-label="Doctor panel">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M5 4.5V9a4 4 0 0 0 8 0V4.5" />
                        <path d="M3.8 3.5L5 2.3l1.2 1.2M11.8 3.5L13 2.3l1.2 1.2" />
                        <path d="M9 13v2.5a5 5 0 0 0 10 0V13" />
                        <circle cx="19" cy="11" r="2" />
                    </svg>
                </a>
                <button type="button" @click="mobileNav = !mobileNav" class="nav-burger" aria-label="Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <line x1="3" y1="12" x2="21" y2="12" />
                        <line x1="3" y1="18" x2="21" y2="18" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <script>
    // Header / nav state. Defined as a real function so we don't have to
    // stuff JS (with comments, awaits, and braces) into an HTML attribute,
    // which breaks parsing in some browsers + makes Alpine angry.
    function ecpHeader() {
        return {
            mobileNav: false,
            patient: window.ECP_PATIENT || null,
            patientMenuOpen: false,

            loadPatient() {
                if (window.ECP_PATIENT) {
                    this.patient = window.ECP_PATIENT;
                    try {
                        localStorage.setItem('ecp_patient', JSON.stringify(this.patient));
                    } catch (e) {}
                    return;
                }
                // Server says logged out — don't show a stale localStorage session in the header.
                this.patient = null;
                try {
                    localStorage.removeItem('ecp_patient');
                } catch (e) {}
            },

            patientFirstName() {
                if (!this.patient) return '';
                const n = this.patient.first_name || this.patient.name || this.patient.handle || '';
                return n.split(/\s+/)[0] || 'there';
            },

            patientInitial() {
                const n = this.patientFirstName();
                return n ? n.charAt(0).toUpperCase() : 'P';
            },

            async signOut() {
                try {
                    await fetch('/api/patient_auth?action=logout', {
                        method: 'POST',
                        credentials: 'same-origin',
                    });
                } catch (e) {
                    /* ignore */
                }
                try {
                    localStorage.removeItem('ecp_patient');
                } catch (e) {}
                this.patient = null;
                this.patientMenuOpen = false;
                location.reload();
            },
        };
    }
    </script>

    <?php require __DIR__ . '/auth-modal.php'; ?>