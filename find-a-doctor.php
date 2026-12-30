<?php
// =====================================================================
// find-a-doctor.php — public doctor directory (search + filters)
//
// Architecture (rewritten 2026 to handle 100k+ rows):
//   - The first page of results is rendered SERVER-SIDE from URL query
//     params. Visitor sees real doctors immediately (good SEO + 80 KB HTML).
//   - All subsequent filter changes / pagination fetch /api/search_doctors
//     and replace the list client-side.
//   - The autocomplete fetches /api/locations as the user types.
//   - We ship a tiny bootstrap blob (specialties + first page only) instead
//     of the entire directory.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/find_doctor_search.php';
require_once __DIR__ . '/partials/seo_slugs.php';

// =====================================================================
// Server-side full-page cache for the anonymous listing.
//
// There is NO CDN in front of this site (requests hit Apache directly), so
// the CDN cache headers alone did nothing — every visitor triggered a full
// ~seconds-long PHP+MySQL render. This caches the whole rendered HTML to disk
// (same pattern as api/photo.php) and serves that file on later hits, skipping
// all DB work. First visitor pays the render; everyone after gets a file read.
//
// Only for pages that are identical for every anonymous visitor:
//   - logged OUT (no ecp_pid cookie)
//   - GET request
//   - no ad-hoc filter query params (only 'seo' path + optional page=1)
// =====================================================================
$ecpPageCacheKey = null;
$ecpPageCacheTtl = 600;   // 10 min; a background-ish refresh on the first miss after expiry
if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && empty($_COOKIE['ecp_pid'])
    && empty($_COOKIE['ecp_store_preview'])   // preview adds a "Health Store" nav link
    && empty(array_diff(array_keys($_GET), ['seo', 'page']))
    && (int) ($_GET['page'] ?? 1) <= 1
) {
    $ecpSeoRaw = trim((string) ($_GET['seo'] ?? ''));
    // Restrict the key to a safe charset so it maps cleanly to a filename.
    if ($ecpSeoRaw === '' || preg_match('#^[A-Za-z0-9/\-]{1,120}$#', $ecpSeoRaw)) {
        $ecpPageCacheKey = 'fad_' . sha1('v1|' . strtolower($ecpSeoRaw));
        $ecpPageCacheDir = __DIR__ . '/storage/page_cache';
        $ecpPageCacheFile = $ecpPageCacheDir . '/' . $ecpPageCacheKey . '.html';

        // Serve a fresh cached copy immediately — before any DB work.
        // (Copies made before the last code upload are ignored: see page_cache.php.)
        require_once __DIR__ . '/partials/page_cache.php';
        if (is_file($ecpPageCacheFile)
            && (time() - filemtime($ecpPageCacheFile)) < $ecpPageCacheTtl
            && filemtime($ecpPageCacheFile) > ecp_page_code_time()) {
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: public, max-age=120, s-maxage=600, stale-while-revalidate=3600');
            header('X-Page-Cache: hit');
            readfile($ecpPageCacheFile);
            exit;
        }
        // Miss → capture the render below and write it to disk at the end.
        ob_start();
    }
}

$pageTitle  = 'Find a Doctor — eClinicPro';
$metaDesc   = 'Search verified clinicians across India — see availability, fees and ratings before you book.';
$activePage = 'find';
$seoMeta    = null;   // populated when an SEO slug matches

// ---- SEO URL resolution (handles /find-a-doctor/{city} etc.) ----
$seoPath = (string) ($_GET['seo'] ?? '');
if ($seoPath !== '') {
    $resolved = ecp_resolve_seo_path($seoPath);

    // Non-canonical form → 301 to the canonical URL.
    if (!empty($resolved['redirect'])) {
        header('Location: ' . $resolved['redirect'], true, 301);
        exit;
    }
    // Empty or unknown city/specialty → 404 with noindex (don't waste crawl budget).
    if (!empty($resolved['notfound'])) {
        http_response_code(404);
        header('X-Robots-Tag: noindex, nofollow');
        $pageTitle = 'Page not found — eClinicPro';
        $metaDesc  = 'The page you were looking for could not be found.';
        require __DIR__ . '/partials/header.php';
        echo '<main style="padding:120px 24px; text-align:center; max-width:520px; margin:0 auto;">';
        echo '<div style="font-size:48px;">🩺</div>';
        echo '<h1 style="font-size:24px; font-weight:600; margin:16px 0 8px;">No doctors here yet</h1>';
        echo '<p style="color:#666; line-height:1.55;">We don\'t have enough listings for this combination right now. ';
        echo '<a href="/find-a-doctor" style="color:#1aa37a; font-weight:600;">Browse all doctors</a> instead.</p>';
        echo '</main>';
        require __DIR__ . '/partials/footer.php';
        exit;
    }
    $seoMeta = $resolved['match'] ?? null;
}

// Seed data only used for UI chrome (countries list, specialty taxonomy).
// Doctors + locations now come from the live DB via the search API.
$seed = require __DIR__ . '/partials/find-doctor-data.php';

// ---- Parse search filters from the URL (for shareable links / SEO) ----
$initialFilters = ecp_parse_find_doctor_filters($_GET, $seoMeta);
$initialFilters['page'] = max(1, (int) ($_GET['page'] ?? 1));
$initialFilters['per_page'] = 20;

// Custom title / description for SEO pages.
if ($seoMeta) {
    $pageTitle = $seoMeta['title'];
    $metaDesc  = strip_tags($seoMeta['intro']);
}

// Browser cache header for the cacheable anonymous listing (the heavy work is
// avoided by the disk page-cache above; this just lets the visitor's OWN browser
// reuse the page briefly). NOTE: no `Vary: Cookie` — it would defeat caching
// since nearly every visitor carries some cookie; the disk cache already keys
// on the ecp_pid login cookie itself.
if ($ecpPageCacheKey !== null) {
    header('Cache-Control: public, max-age=120, s-maxage=600, stale-while-revalidate=3600');
}

// ---- SSR: load the first page now (we need item count for schema) ----
$searchInput = $initialFilters;
if ($searchInput['spec'] === 'all') $searchInput['spec'] = '';
$searchResult = ecp_search_doctors($searchInput);
$firstPage    = $searchResult['items']    ?? [];
$totalMatches = $searchResult['total']    ?? count($firstPage);
$hasMore      = $searchResult['has_more'] ?? false;
$totalDoctors = ecp_directory_doctor_count();
if ($totalDoctors === 0) $totalDoctors = $totalMatches;

// ---- Build $extraHead with canonical + JSON-LD schema (SEO pages only) ----
if ($seoMeta) {
    $canonical = ecp_site_url($seoMeta['canonical']);

    // 1. BreadcrumbList
    $crumbs = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => ecp_site_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Doctors', 'item' => ecp_site_url('/find-a-doctor')],
    ];
    if (!empty($seoMeta['specialty'])) {
        $crumbs[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $seoMeta['specialty']['plural'],
            'item' => $canonical
        ];
    } else {
        $crumbs[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $seoMeta['city']['city'],
            'item' => $canonical
        ];
    }

    // 2. ItemList of the top doctors on this page (helps Google understand the list)
    $items = [];
    foreach (array_slice($firstPage, 0, 10) as $i => $d) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $i + 1,
            'item'     => [
                '@type'   => 'Physician',
                'name'    => $d['doctorName'] ?: $d['name'],
                'address' => [
                    '@type'           => 'PostalAddress',
                    'addressLocality' => $d['city'] ?? '',
                    'addressRegion'   => $d['state'] ?? '',
                    'addressCountry'  => 'IN',
                ],
                'medicalSpecialty' => $d['specLabel'] ?? '',
                'aggregateRating'  => ($d['rating'] ?? 0) > 0 ? [
                    '@type'       => 'AggregateRating',
                    'ratingValue' => $d['rating'],
                    'reviewCount' => $d['reviews'] ?? 0,
                ] : null,
            ],
        ];
    }
    // strip null fields
    foreach ($items as &$it) {
        $it['item'] = array_filter($it['item'], fn($v) => $v !== null && $v !== '');
    }
    unset($it);

    // 3. FAQ — generic, always useful, ranks for "common questions" snippets.
    $cityName    = $seoMeta['city']['city'] ?? 'India';
    $specLabel   = $seoMeta['specialty']['plural'] ?? 'doctors';
    $specSing    = $seoMeta['specialty']['label']  ?? 'doctor';
    $specLower   = strtolower($specLabel);
    $singLower   = strtolower($specSing);
    $faq = [
        [
            'q' => "How do I book an appointment with a {$singLower} in {$cityName}?",
            'a' => "Browse the verified {$specLower} in {$cityName} on this page, click Book, pick a slot, and confirm. The clinic will call you within 24 hours to verify.",
        ],
        [
            'q' => "Is online booking on eClinicPro free?",
            'a' => "Yes. Patients pay only at the clinic — eClinicPro never charges you to book an appointment.",
        ],
        [
            'q' => "How are doctors verified on eClinicPro?",
            'a' => "We verify clinic listings via phone OTP and registration documents. Doctors marked with a green ✓ badge have personally claimed their profile.",
        ],
    ];
    $faqEntities = [];
    foreach ($faq as $item) {
        $faqEntities[] = [
            '@type' => 'Question',
            'name'  => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ];
    }

    $jsonLd = [
        ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs],
        ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => $items, 'numberOfItems' => $seoMeta['doctor_count']],
        ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqEntities],
    ];

    // Hand canonical to header.php (it builds og:* and twitter:* from it).
    $canonicalUrl = $canonical;
    $extraHead = '';
    foreach ($jsonLd as $ld) {
        $extraHead .= '<script type="application/ld+json">'
            . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            . '</script>' . "\n    ";
    }
}

// Page stylesheet for the 2026 redesign (hero, filter sidebar, doctor cards).
$extraHead = ($extraHead ?? '')
    . '<link rel="stylesheet" href="/assets/css/find-doctor.css?v='
    . (@filemtime(__DIR__ . '/assets/css/find-doctor.css') ?: time()) . '">' . "\n";

require __DIR__ . '/partials/header.php';
?>

<style>
    [x-cloak] {
        display: none !important;
    }

    /* Belt-and-suspenders: hide the panel by default via raw CSS so it never
   flashes as un-styled HTML if Alpine is slow to load. */
    .fd-spec-panel {
        display: none;
    }

    .fd-spec-panel.is-open {
        display: grid;
    }
</style>

<div x-data="findDoctor()" x-init="init()" x-cloak>

    <?php if ($seoMeta): ?>
        <?php
        // Pre-compute SEO hero state once. City may be null on specialty-only pages
        // (e.g. /find-a-doctor/pediatric-dentist — all cities).
        $currentCity     = $seoMeta['city']['city'] ?? null;
        $currentState    = $seoMeta['city']['state'] ?? '';
        $currentCitySlug = $currentCity ? ecp_slug_for_city($currentCity) : null;
        $currentSpec     = $seoMeta['specialty'] ?? null;
        $currentSpecSlug = $currentSpec ? ecp_slug_for_db_specialty($currentSpec['db']) : null;
        $hasCity         = $currentCity !== null;

        $topCities = ecp_seo_top_cities(12);
        $alsoSpecs = ecp_seo_also_specialties($seoMeta);

        // Helper closure: given a city slug, build the URL preserving specialty.
        $cityUrl = static function (string $citySlug) use ($currentSpecSlug): string {
            return $currentSpecSlug
                ? "/find-a-doctor/{$currentSpecSlug}-in-{$citySlug}"
                : "/find-a-doctor/{$citySlug}";
        };
        ?>
        <!-- ============ SEO HERO (clean, focused, link-driven) ============ -->
        <section class="fd-seo-hero">
            <div class="wrap-wide">

                <nav class="fd-crumbs" aria-label="Breadcrumb">
                    <a href="/">Home</a>
                    <span>›</span>
                    <a href="/find-a-doctor">Doctors</a>
                    <span>›</span>
                    <?php if ($currentSpec && $hasCity): ?>
                        <a href="/find-a-doctor/<?= e($currentCitySlug) ?>"><?= e($currentCity) ?></a>
                        <span>›</span>
                        <span class="current"><?= e($currentSpec['plural']) ?></span>
                    <?php elseif ($currentSpec): ?>
                        <span class="current"><?= e($currentSpec['plural']) ?></span>
                    <?php else: ?>
                        <span class="current"><?= e($currentCity) ?></span>
                    <?php endif; ?>
                </nav>

                <h1 class="fd-seo-h1"><?= e($seoMeta['h1']) ?></h1>
                <p class="fd-seo-lede"><?= e($seoMeta['intro']) ?></p>

                <!-- City switcher pill (under lede). Click → menu of major cities. -->
                <div class="fd-city-switch" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="fd-city-switch-btn" @click="open = !open" :aria-expanded="open">
                        📍 <span><?= $hasCity ? e($currentCity) : 'All of India' ?></span>
                        <?php if ($currentState): ?><span class="fd-city-state">· <?= e($currentState) ?></span><?php endif; ?>
                        <span class="fd-city-caret" :class="open ? 'rot' : ''">▾</span>
                    </button>
                    <div class="fd-city-menu" x-show="open" x-transition.opacity x-cloak>
                        <div class="fd-city-menu-head">
                            <?= $currentSpec ? 'Find ' . e(strtolower($currentSpec['plural'])) . ' in another city' : 'Browse another city' ?>
                        </div>
                        <ul>
                            <?php foreach ($topCities as $c): ?>
                                <?php if ($c['slug'] === $currentCitySlug) continue; ?>
                                <li><a href="<?= e($cityUrl($c['slug'])) ?>">
                                        <span class="nm"><?= e($c['city']) ?></span>
                                        <span class="ct"><?= ecp_num($c['count']) ?></span>
                                    </a></li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="/find-a-doctor" class="fd-city-menu-more">All cities →</a>
                    </div>
                </div>

                <!-- Trust tiles -->
                <div class="fd-seo-tiles">
                    <div class="fd-seo-tile">
                        <div class="fd-seo-tile-num"><?= ecp_num($seoMeta['doctor_count']) ?></div>
                        <div class="fd-seo-tile-lbl">Verified doctors</div>
                    </div>
                    <div class="fd-seo-tile">
                        <div class="fd-seo-tile-num">⭐ 4.7</div>
                        <div class="fd-seo-tile-lbl">Average rating</div>
                    </div>
                    <div class="fd-seo-tile">
                        <div class="fd-seo-tile-num">30s</div>
                        <div class="fd-seo-tile-lbl">Avg. booking</div>
                    </div>
                    <div class="fd-seo-tile">
                        <div class="fd-seo-tile-num">₹0</div>
                        <div class="fd-seo-tile-lbl">Booking fee</div>
                    </div>
                </div>

                <!-- Compact search -->
                <div class="fd-seo-search">
                    <span class="ico">🔍</span>
                    <input type="text" x-model="q"
                        placeholder="Search <?= e(strtolower($currentSpec['plural'] ?? 'doctors')) ?> in <?= e($currentCity) ?> by name…">
                </div>

                <!-- Specialty pills as REAL LINKS (SEO-friendly internal links) -->
                <?php if (!empty($alsoSpecs) || $currentSpec): ?>
                    <div class="fd-seo-spec-row">
                        <a href="<?= $hasCity ? '/find-a-doctor/' . e($currentCitySlug) : '/find-a-doctor' ?>"
                            class="fd-seo-spec <?= $currentSpec ? '' : 'is-active' ?>">All specialties</a>
                        <?php if ($currentSpec): ?>
                            <a class="fd-seo-spec is-active" aria-current="page">
                                <?= e($currentSpec['plural']) ?>
                            </a>
                        <?php endif; ?>
                        <?php foreach ($alsoSpecs as $s): ?>
                            <a href="<?= e($s['url']) ?>" class="fd-seo-spec"><?= e($s['label']) ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="fdx-hero fd-desktop-only">
            <div class="fdx-wrap">
                <div class="fdx-hero-grid">
                    <div class="fdx-hero-copy">
                        <h1>Find a Doctor You Can <span class="fdx-hl">Actually Trust</span></h1>
                        <p class="fdx-lede">Book appointments with verified, experienced doctors across <?= ecp_num($totalDoctors) ?>+ listings and 30+ specialties.</p>
                        <ul class="fdx-trust">
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M7.5 12.3l3 3 6-6.3" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Verified Doctors
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16.5" rx="3" fill="currentColor"/><path d="M8 2.5v4M16 2.5v4M3 9.5h18" stroke="#fff" stroke-width="1.8" stroke-linecap="round"/><path d="M8.5 15l2.3 2.2 4.7-4.7" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Instant Booking
                            </li>
                            <li>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l8 3v6c0 5-3.4 9.4-8 11-4.6-1.6-8-6-8-11V5l8-3z" fill="currentColor"/><path d="M8.5 12l2.5 2.5 4.5-4.5" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Secure &amp; Private
                            </li>
                        </ul>
                    </div>
                    <div class="fdx-hero-art" aria-hidden="true">
                        <span class="fdx-hero-blob"></span>
                        <span class="fdx-hero-cross"></span>
                        <img src="/assets/img/find-doctor/hero-doctors.webp" alt="" width="460" height="300"
                            decoding="async" fetchpriority="high" onerror="this.remove()">
                    </div>
                </div>

                <!-- Search card -->
                <form class="fdx-search" role="search" @submit.prevent="runSearch()">
                    <label class="fdx-sfield fdx-sfield-q">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        <input type="text" x-model="q" placeholder="Search Doctor, Specialty or Condition" aria-label="Search doctor, specialty or condition">
                    </label>

                    <div class="fdx-sfield fdx-sfield-loc" @click.outside="acOpen = false">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                        <input type="text" x-model="loc"
                            @input="acOpen = true"
                            @focus="acOpen = true; fetchLocations()"
                            placeholder="Select Location" aria-label="Location">
                        <svg class="fdx-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>

                        <div class="fd-ac fdx-ac" x-show="acOpen" @mousedown.prevent x-transition.opacity>
                            <div class="fd-ac-item use-loc" @click="loc = ''; locValue = null; acOpen = false; requestLocation()">
                                <div class="ic"><img src="/assets/img/icon/office-push-pin.png" alt=""></div>
                                <div>
                                    <div class="nm">Use my precise location</div>
                                    <div class="sb">Allow browser to share where you are</div>
                                </div>
                            </div>
                            <template x-if="filteredLocations().length === 0">
                                <div class="fd-ac-item" style="color: var(--mute);">
                                    <div class="ic">·</div>
                                    <div><div class="nm">No matches</div><div class="sb">Try a city or area name</div></div>
                                </div>
                            </template>
                            <template x-for="(item, i) in filteredLocations()" :key="i">
                                <div class="fd-ac-item" @click="pickLocation(item)">
                                    <div class="ic" x-text="item.flag"></div>
                                    <div>
                                        <div class="nm" x-text="item.label"></div>
                                        <template x-if="item.sub"><div class="sb" x-text="item.sub"></div></template>
                                    </div>
                                    <span class="kind" x-text="item.type"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <label class="fdx-sfield fdx-sfield-spec">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l8 3v6c0 5-3.4 9.4-8 11-4.6-1.6-8-6-8-11V5l8-3z"/><path d="M12 8v6M9 11h6"/></svg>
                        <select x-model="spec" aria-label="Specialty">
                            <option value="all">Select Specialty (Optional)</option>
                            <template x-for="s in specialties" :key="s.id">
                                <option :value="s.id" x-text="s.label" :selected="spec === s.id"></option>
                            </template>
                        </select>
                        <svg class="fdx-caret" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                    </label>

                    <button type="submit" class="fdx-search-btn">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                        Search
                    </button>
                </form>

                <!-- Specialty category tabs -->
                <div class="fdx-cats" role="tablist" aria-label="Specialty categories">
                    <template x-for="c in categories" :key="c.id">
                        <button type="button" class="fdx-cat" role="tab"
                            :class="activeCategory() === c.id ? 'is-active' : ''"
                            :aria-selected="activeCategory() === c.id"
                            @click="pickCategory(c.id)">
                            <span class="fdx-cat-ic" x-html="c.icon"></span>
                            <span x-text="c.label"></span>
                        </button>
                    </template>
                </div>

                <!-- Specialties inside the chosen category -->
                <div class="fdx-subspecs" x-show="cat !== 'all' && catSpecs().length" x-transition.opacity>
                    <template x-for="s in catSpecs()" :key="s.id">
                        <button type="button" class="fdx-subspec" :class="spec === s.id ? 'is-active' : ''"
                            @click="setSpec(spec === s.id ? 'all' : s.id)" x-text="s.label"></button>
                    </template>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="fd-main">
        <div class="wrap-wide">

            <!-- ============================================================
                 MOBILE / TABLET (≤1024px) — compact search bar.
                 Binds to the SAME Alpine state as the desktop hero; this is a
                 presentation-only reflow shown by CSS below 1024px.
                 ============================================================ -->
            <div class="fd-mbar fd-mobile-only">
                <div class="fd-mbar-row">
                    <label class="fd-mbar-search">
                        <span class="ico" aria-hidden="true">🔍</span>
                        <input type="text" x-model="q" placeholder="Search doctor, hospital or specialty">
                    </label>
                    <button type="button" class="fd-mbar-icon" :class="(loc || mLocOpen) ? 'on' : ''"
                        @click="mLocOpen = !mLocOpen; if (mLocOpen) { acOpen = true; fetchLocations(); }"
                        aria-label="Set location">📍</button>
                    <button type="button" class="fd-mbar-icon" :class="activeFilterCount() > 0 ? 'on' : ''"
                        @click="mFilterOpen = true" aria-label="Filters">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="6" x2="20" y2="6"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="10" y1="18" x2="14" y2="18"/></svg>
                        <template x-if="activeFilterCount() > 0">
                            <span class="fd-mbar-badge" x-text="activeFilterCount()"></span>
                        </template>
                    </button>
                </div>

                <!-- Location field — revealed by the pin button (reuses /api/locations) -->
                <div class="fd-mbar-loc" x-show="mLocOpen" x-transition.opacity @click.outside="acOpen = false" style="position: relative;">
                    <span class="ico" aria-hidden="true">📍</span>
                    <input type="text" x-model="loc"
                        @input="acOpen = true"
                        @focus="acOpen = true; fetchLocations()"
                        placeholder="Area, city, state or country…">
                    <button type="button" class="fd-mbar-loc-clear" x-show="loc" @click="loc = ''; locValue = null" aria-label="Clear location">✕</button>

                    <div class="fd-ac" x-show="acOpen" @mousedown.prevent x-transition.opacity>
                        <div class="fd-ac-item use-loc" @click="loc = ''; locValue = null; acOpen = false; mLocOpen = true; requestLocation()">
                            <div class="ic"><img src="/assets/img/icon/maps.png" alt="Location Pin"></div>
                            <div><div class="nm">Use my precise location</div><div class="sb">Allow browser to share where you are</div></div>
                        </div>
                        <template x-if="filteredLocations().length === 0">
                            <div class="fd-ac-item" style="color: var(--mute);">
                                <div class="ic">·</div>
                                <div><div class="nm">No matches</div><div class="sb">Try a city or area name</div></div>
                            </div>
                        </template>
                        <template x-for="(item, i) in filteredLocations()" :key="i">
                            <div class="fd-ac-item"
                                @click="loc = item.label; locValue = item.value; if (item.value.country && item.value.country !== country) { country = item.value.country; } acOpen = false">
                                <div class="ic" x-text="item.flag"></div>
                                <div>
                                    <div class="nm" x-text="item.label"></div>
                                    <template x-if="item.sub"><div class="sb" x-text="item.sub"></div></template>
                                </div>
                                <span class="kind" x-text="item.type"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="fd-mbar-count">
                    <strong x-text="filteredResults().length.toLocaleString()"></strong>
                    <span x-text="filteredResults().length === 1 ? 'doctor' : 'doctors'"></span>
                    in <span x-text="currentCountry().name"></span>
                </div>
            </div>

            <div class="fdx-layout">

                <!-- ================= Filter sidebar (desktop) ================= -->
                <aside class="fdx-side fd-desktop-only" aria-label="Filters">
                    <div class="fdx-side-head">
                        <h2>Filters</h2>
                        <button type="button" class="fdx-clear" @click="clearSearch()">Clear All</button>
                    </div>

                    <!-- Location -->
                    <div class="fdx-fgroup">
                        <h3>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                            Location
                        </h3>
                        <div class="fdx-side-loc" @click.outside="sideAcOpen = false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                            <input type="text" x-model="loc"
                                @input="sideAcOpen = true"
                                @focus="sideAcOpen = true; fetchLocations()"
                                placeholder="Search City / Area" aria-label="Search city or area">
                            <button type="button" class="fdx-side-loc-x" x-show="loc" @click="loc = ''; locValue = null; clearLocation()" aria-label="Clear location">✕</button>

                            <div class="fd-ac fdx-ac" x-show="sideAcOpen" @mousedown.prevent x-transition.opacity>
                                <div class="fd-ac-item use-loc" @click="loc = ''; locValue = null; sideAcOpen = false; requestLocation()">
                                    <div class="ic"><img src="/assets/img/icon/office-push-pin.png" alt=""></div>
                                    <div><div class="nm">Use my precise location</div></div>
                                </div>
                                <template x-for="(item, i) in filteredLocations()" :key="i">
                                    <div class="fd-ac-item" @click="pickLocation(item); sideAcOpen = false">
                                        <div class="ic" x-text="item.flag"></div>
                                        <div>
                                            <div class="nm" x-text="item.label"></div>
                                            <template x-if="item.sub"><div class="sb" x-text="item.sub"></div></template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Distance appears once the browser shares a location -->
                        <template x-if="userLoc">
                            <div class="fdx-opts fdx-opts-tight">
                                <template x-for="opt in [[0,'Any distance'],[5,'Within 5 km'],[10,'Within 10 km'],[25,'Within 25 km'],[50,'Within 50 km']]" :key="opt[0]">
                                    <label class="fdx-opt">
                                        <input type="radio" name="fdx-dist" :checked="maxDistanceKm === opt[0]" @change="maxDistanceKm = opt[0]">
                                        <span class="fdx-radio"></span>
                                        <span x-text="opt[1]"></span>
                                    </label>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Consultation type -->
                    <div class="fdx-fgroup">
                        <h3>Consultation Type</h3>
                        <div class="fdx-opts">
                            <template x-for="opt in [['in_person','In-Person Visit'],['video','Video Consultation'],['tele','Tele Consultation']]" :key="opt[0]">
                                <label class="fdx-opt">
                                    <input type="checkbox" :value="opt[0]" x-model="consult">
                                    <span class="fdx-check"></span>
                                    <span x-text="opt[1]"></span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <!-- Rating (server-side filter) -->
                    <div class="fdx-fgroup">
                        <h3>Rating</h3>
                        <div class="fdx-select">
                            <select aria-label="Minimum rating" @change="minRating = Number($event.target.value)" x-effect="$el.value = String(minRating)">
                                <option value="0">Any rating</option>
                                <option value="4">4.0 ★ &amp; above</option>
                                <option value="4.5">4.5 ★ &amp; above</option>
                                <option value="4.8">4.8 ★ &amp; above</option>
                            </select>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                        </div>
                    </div>

                    <button type="button" class="fdx-apply" @click="runSearch()">Apply Filters</button>
                </aside>

                <!-- ================= Results ================= -->
                <div class="fdx-results">
                    <div class="fdx-results-head fd-desktop-only">
                        <div class="fdx-count">
                            Showing <strong x-text="filteredResults().length.toLocaleString('en-IN')"></strong>
                            <span x-text="filteredResults().length === 1 ? 'Doctor' : 'Doctors'"></span>
                            <?php if ($seoMeta): ?>
                                <?php if (!empty($seoMeta['specialty'])): ?>
                                    · <?= e($seoMeta['specialty']['plural']) ?>
                                <?php endif; ?>
                                in <?= e($seoMeta['city']['city'] ?? 'India') ?>
                            <?php else: ?>
                                <template x-if="spec !== 'all'">
                                    <span> · <span x-text="specialties.find(s => s.id === spec)?.label || ''"></span></span>
                                </template>
                            <?php endif; ?>
                            <template x-if="q">
                                <span> · matching “<span x-text="q"></span>”</span>
                            </template>
                        </div>
                        <label class="fdx-sort">
                            Sort by:
                            <span class="fdx-select">
                                <select x-model="sort" aria-label="Sort by">
                                    <template x-for="opt in sortOptions" :key="opt[0]">
                                        <option :value="opt[0]" x-text="opt[1]" :selected="sort === opt[0]"></option>
                                    </template>
                                </select>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </span>
                        </label>
                    </div>

                    <!-- Loading skeleton -->
                    <div class="fdx-list" x-show="loading && pageItems().length === 0" x-cloak>
                        <template x-for="i in 4" :key="i">
                            <div class="fdx-card fdx-skel">
                                <div class="fdx-photo"></div>
                                <div class="fdx-info">
                                    <div class="fdx-skel-line" style="width:45%"></div>
                                    <div class="fdx-skel-line" style="width:30%"></div>
                                    <div class="fdx-skel-line" style="width:60%"></div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Empty state -->
                    <div class="fd-empty fdx-empty" x-show="!loading && pageItems().length === 0">
                        <div class="glyph">🩺</div>
                        <h3>No doctors match your filters</h3>
                        <p>Try widening your search — clear a few filters or pick a different area.</p>
                        <button type="button" class="fdx-btn fdx-btn-outline" @click="clearSearch()">Clear all filters</button>
                    </div>

                    <!-- Doctor cards -->
                    <div class="fdx-list" x-show="pageItems().length > 0" :class="loading ? 'is-loading' : ''">
                        <template x-for="d in pageItems()" :key="d.id">
                            <article class="fdx-card">
                                <a class="fdx-photo" :href="profileUrl(d)" :style="avatarBg(d)" x-init="checkPhoto(d)" :aria-label="d.name">
                                    <template x-if="!d.photo_url || d._photoBroken">
                                        <img :src="defaultAvatar(d)" alt="" loading="lazy" decoding="async" width="104" height="104">
                                    </template>
                                </a>

                                <div class="fdx-info">
                                    <div class="fdx-name-row">
                                        <a class="fdx-name" :href="profileUrl(d)" x-text="d.name"></a>
                                        <template x-if="d.verified">
                                            <span class="fdx-verified" title="Verified by doctor">
                                                <svg viewBox="0 0 24 24" aria-label="Verified"><path d="M12 1.8l2.6 1.9 3.2-.1 1 3 2.6 1.9-1 3 1 3-2.6 1.9-1 3-3.2-.1L12 22.2l-2.6-1.9-3.2.1-1-3-2.6-1.9 1-3-1-3 2.6-1.9 1-3 3.2.1z" fill="currentColor"/><path d="M8 12.2l2.7 2.7 5.3-5.4" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </span>
                                        </template>
                                    </div>

                                    <div class="fdx-sub">
                                        <span x-text="d.specLabel"></span>
                                        <template x-if="d.years > 0"><span class="dot" x-text="d.years + '+ Years Experience'"></span></template>
                                        <template x-if="d.qual"><span class="dot" x-text="d.qual"></span></template>
                                    </div>

                                    <div class="fdx-where">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                        <span x-text="[d.hospital, d.area, d.city].filter(Boolean).join(', ') || d.address || d.state"></span>
                                        <template x-if="distanceFor(d) !== null">
                                            <span class="fdx-dist" x-text="'· ' + formatDistance(distanceFor(d))"></span>
                                        </template>
                                    </div>

                                    <template x-if="d.rating > 0">
                                        <div class="fdx-rating">
                                            <span class="star">★</span>
                                            <strong x-text="d.rating.toFixed(1)"></strong>
                                            <span class="rv" x-text="'(' + d.reviews.toLocaleString('en-IN') + ' reviews)'"></span>
                                        </div>
                                    </template>

                                    <div class="fdx-tags">
                                        <template x-for="t in cardTags(d).shown" :key="t">
                                            <span class="fdx-tag" x-text="t"></span>
                                        </template>
                                        <template x-if="cardTags(d).more > 0">
                                            <a class="fdx-tag more" :href="profileUrl(d)" x-text="'+' + cardTags(d).more + ' more'"></a>
                                        </template>
                                    </div>

                                    <template x-if="todayHours(d)">
                                        <div class="fdx-hours" x-text="todayHours(d)"></div>
                                    </template>
                                </div>

                                <button type="button" class="fdx-fav" :class="favs.includes(d.id) ? 'on' : ''"
                                    @click="toggleFav(d.id)" :aria-pressed="favs.includes(d.id)" aria-label="Save doctor">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-4.5-9.5-9.5C.8 7.7 3.3 4 7 4c2 0 3.5 1 5 3 1.5-2 3-3 5-3 3.7 0 6.2 3.7 4.5 7.5C19 16.5 12 21 12 21z"/></svg>
                                </button>

                                <div class="fdx-cta">
                                    <div class="fdx-fee">
                                        <span>Consultation Fee</span>
                                        <strong x-text="d.fee > 0 ? formatFee(d.currency, d.fee) : 'Ask clinic'"></strong>
                                    </div>
                                    <button type="button" class="fdx-btn fdx-btn-primary" @click="bookDoctor(d)">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M8 3v4M16 3v4M3.5 10h17"/></svg>
                                        Book Appointment
                                    </button>
                                    <a class="fdx-btn fdx-btn-outline" :href="profileUrl(d)">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>
                                        View Profile
                                    </a>
                                    <div class="fdx-mini">
                                        <template x-if="d.phone">
                                            <a :href="'tel:' + d.phone" @click="trackCall(d)">Call</a>
                                        </template>
                                        <template x-if="d.gmaps_url">
                                            <a :href="d.gmaps_url" target="_blank" rel="noopener">Map</a>
                                        </template>
                                        <template x-if="!d.is_claimed">
                                            <button type="button" @click="claimListing(d)">Claim listing</button>
                                        </template>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    <!-- Pagination -->
                    <nav class="fdx-pager" x-show="totalPages() > 1" aria-label="Pagination">
                        <button type="button" class="fdx-pg arrow" :disabled="page === 1" @click="goPage(page - 1)" aria-label="Previous page">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        </button>
                        <template x-for="(p, idx) in pageNumbers()" :key="idx">
                            <span style="display:contents">
                                <span x-show="p === '…'" class="fdx-pg-gap">…</span>
                                <button x-show="p !== '…'" type="button" class="fdx-pg" :class="p === page ? 'is-active' : ''"
                                    :aria-current="p === page ? 'page' : null" @click="goPage(p)" x-text="p"></button>
                            </span>
                        </template>
                        <button type="button" class="fdx-pg arrow" :disabled="page === totalPages()" @click="goPage(page + 1)" aria-label="Next page">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                        </button>
                    </nav>

                    <!-- "Not listed?" CTA -->
                    <div class="fd-listme fdx-listme" x-show="pageItems().length > 0">
                        <div class="fd-listme-inner">
                            <div>
                                <h3>Are you a doctor not listed here?</h3>
                                <p>Add your clinic in a minute — we'll review and get back to you.</p>
                            </div>
                            <a class="fd-listme-btn" href="<?= e(ecp_portal_url('/register')) ?>">List my clinic</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ============================================================
                 MOBILE / TABLET (≤1024px) — filter bottom sheet.
                 Every control binds to the existing filter state; no new logic.
                 ============================================================ -->
            <div class="fd-sheet-overlay fd-mobile-only" x-show="mFilterOpen" x-transition.opacity
                 @click="mFilterOpen = false" x-cloak></div>
            <div class="fd-sheet fd-mobile-only" :class="mFilterOpen ? 'is-open' : ''" x-cloak>
                <div class="fd-sheet-grip" @click="mFilterOpen = false"></div>
                <div class="fd-sheet-head">
                    <h3>Filters</h3>
                    <button type="button" class="fd-sheet-close" @click="mFilterOpen = false" aria-label="Close">✕</button>
                </div>

                <div class="fd-sheet-body">
                    <div class="fd-sheet-grid">
                        <!-- Specialty -->
                        <label class="fd-sheet-field">
                            <span class="fd-sheet-ico">🩺</span>
                            <span class="fd-sheet-lbl">Specialty</span>
                            <select x-model="spec" class="fd-sheet-select">
                                <option value="all">All</option>
                                <template x-for="s in specialties" :key="s.id">
                                    <option :value="s.id" x-text="s.label"></option>
                                </template>
                            </select>
                        </label>

                        <!-- Video consult -->
                        <label class="fd-sheet-field">
                            <span class="fd-sheet-ico">🎥</span>
                            <span class="fd-sheet-lbl">Video consult</span>
                            <select class="fd-sheet-select"
                                @change="video = ($event.target.value === 'yes')"
                                x-effect="$el.value = video ? 'yes' : 'any'">
                                <option value="any">Any</option>
                                <option value="yes">Video available</option>
                            </select>
                        </label>

                        <!-- Rating -->
                        <label class="fd-sheet-field">
                            <span class="fd-sheet-ico">⭐</span>
                            <span class="fd-sheet-lbl">Rating</span>
                            <select class="fd-sheet-select"
                                @change="minRating = Number($event.target.value)"
                                x-effect="$el.value = String(minRating)">
                                <option value="0">Any</option>
                                <option value="4">4.0+ stars</option>
                                <option value="4.5">4.5+ stars</option>
                                <option value="4.8">4.8+ stars</option>
                            </select>
                        </label>

                        <!-- Distance -->
                        <label class="fd-sheet-field">
                            <span class="fd-sheet-ico">📍</span>
                            <span class="fd-sheet-lbl">Distance</span>
                            <template x-if="userLoc">
                                <select class="fd-sheet-select"
                                    @change="maxDistanceKm = Number($event.target.value)"
                                    x-effect="$el.value = String(maxDistanceKm)">
                                    <option value="0">Any</option>
                                    <option value="5">Within 5 km</option>
                                    <option value="10">Within 10 km</option>
                                    <option value="25">Within 25 km</option>
                                    <option value="50">Within 50 km</option>
                                    <option value="100">Within 100 km</option>
                                </select>
                            </template>
                            <template x-if="!userLoc">
                                <button type="button" class="fd-sheet-locbtn" @click="requestLocation()">Use my location</button>
                            </template>
                        </label>

                        <!-- Language -->
                        <label class="fd-sheet-field">
                            <span class="fd-sheet-ico">🗣️</span>
                            <span class="fd-sheet-lbl">Language</span>
                            <select x-model="lang" class="fd-sheet-select">
                                <option value="any">Any</option>
                                <template x-for="l in currentCountry().langs" :key="l">
                                    <option :value="l" x-text="l"></option>
                                </template>
                            </select>
                        </label>

                        <!-- Sort -->
                        <label class="fd-sheet-field">
                            <span class="fd-sheet-ico">↕️</span>
                            <span class="fd-sheet-lbl">Sort by</span>
                            <select x-model="sort" class="fd-sheet-select">
                                <template x-for="opt in sortOptions" :key="opt[0]">
                                    <option :value="opt[0]" x-text="opt[1]"></option>
                                </template>
                            </select>
                        </label>
                    </div>
                </div>

                <div class="fd-sheet-foot">
                    <button type="button" class="fd-sheet-reset" @click="clearSearch()">Clear search</button>
                    <button type="button" class="fd-sheet-apply" @click="mFilterOpen = false">Apply Filters</button>
                </div>
            </div>

            <?php if ($seoMeta): ?>
                <?php
                // Build "Also browse" suggestions for SEO internal linking.
                $alsoCities = ecp_seo_also_cities($seoMeta);
                $alsoSpecs  = ecp_seo_also_specialties($seoMeta);
                ?>
                <?php if (!empty($alsoSpecs) || !empty($alsoCities)): ?>
                    <section class="fd-also-browse">
                        <h2>Browse more</h2>

                        <?php if (!empty($alsoSpecs)): ?>
                            <h3>Other specialties in <?= e($seoMeta['city']['city'] ?? 'India') ?></h3>
                            <ul>
                                <?php foreach ($alsoSpecs as $s): ?>
                                    <li><a href="<?= e($s['url']) ?>"><?= e($s['label']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if (!empty($alsoCities)): ?>
                            <h3>
                                <?php if (!empty($seoMeta['specialty'])): ?>
                                    <?= e($seoMeta['specialty']['plural']) ?> in other cities
                                <?php else: ?>
                                    Doctors in other cities
                                <?php endif; ?>
                            </h3>
                            <ul>
                                <?php foreach ($alsoCities as $c): ?>
                                    <li><a href="<?= e($c['url']) ?>"><?= e($c['city']) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <!-- FAQ — drives "Featured snippet" SEO ranking -->
                <section class="fd-faq">
                    <h2>Frequently asked</h2>
                    <?php
                    $cityName  = $seoMeta['city']['city'] ?? 'India';
                    $specLabel = $seoMeta['specialty']['plural'] ?? 'doctors';
                    $singular  = $seoMeta['specialty']['label']  ?? 'doctor';
                    ?>
                    <details>
                        <summary>How do I book an appointment with a <?= e(strtolower($singular)) ?> in <?= e($cityName) ?>?</summary>
                        <p>Browse the verified <?= e(strtolower($specLabel)) ?> in <?= e($cityName) ?> on this page, click <strong>Book</strong>, pick a slot, and confirm. The clinic will call you within 24 hours to verify your appointment.</p>
                    </details>
                    <details>
                        <summary>Is online booking free on eClinicPro?</summary>
                        <p>Yes — you pay only at the clinic. eClinicPro never charges patients to book an appointment.</p>
                    </details>
                    <details>
                        <summary>How are doctors verified on eClinicPro?</summary>
                        <p>We verify clinic listings via phone OTP and registration documents. Doctors marked with the green ✓ <strong>Verified by doctor</strong> badge have personally claimed and confirmed their profile.</p>
                    </details>
                    <?php if (!empty($seoMeta['specialty'])): ?>
                        <details>
                            <summary>How much does a <?= e(strtolower($singular)) ?> consultation cost in <?= e($cityName) ?>?</summary>
                            <p>Consultation fees vary by clinic and experience. Most <?= e(strtolower($specLabel)) ?> in <?= e($cityName) ?> charge between ₹300 and ₹2,000 per visit. Check each doctor's profile for exact fees before booking.</p>
                        </details>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

        </div>
    </section>

    <?php
    // ---- "Available in 50+ Cities" banner (replaces the footer's city blocks on this page) ----
    $fdxCityTop  = ['Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Gandhinagar', 'Bhavnagar', 'Jamnagar', 'Anand'];
    $fdxCityMore = ['Mumbai', 'Pune', 'Delhi', 'Bengaluru', 'Hyderabad', 'Chennai', 'Kolkata', 'Jaipur', 'Indore',
                    'Bhopal', 'Lucknow', 'Noida', 'Gurgaon', 'Nagpur', 'Nashik', 'Udaipur', 'Jodhpur', 'Chandigarh',
                    'Patna', 'Ranchi', 'Kochi', 'Coimbatore', 'Visakhapatnam', 'Varanasi'];
    try {
        $fdxCityLinks = ecp_presence_city_links(array_merge($fdxCityTop, $fdxCityMore)) ?: [];
    } catch (\Throwable $e) {
        error_log('[fdx-cities] ' . $e->getMessage());
        $fdxCityLinks = [];
    }
    $fdxCityHref = static fn (string $c): string => $fdxCityLinks[$c] ?? ('/find-a-doctor?city=' . rawurlencode($c));
    $fdxPin = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>';
    $hideFooterCities = true;
    ?>
    <section class="fdx-cities" x-data="{ more: false }" aria-labelledby="fdx-cities-title">
        <div class="fdx-wrap">
            <div class="fdx-cities-card">
                <div class="fdx-cities-head">
                    <svg class="fdx-cities-pin" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7.5 7.5 0 0 0-7.5 7.5C4.5 15.2 12 22 12 22s7.5-6.8 7.5-12.5A7.5 7.5 0 0 0 12 2z" fill="currentColor"/><circle cx="12" cy="9.5" r="2.8" fill="#fff"/></svg>
                    <div>
                        <h2 id="fdx-cities-title">Available in <span>50+ Cities</span></h2>
                        <p>Find trusted doctors near you, across Gujarat and major Indian cities.</p>
                    </div>
                </div>

                <!-- Decorative skyline -->
                <svg class="fdx-skyline" viewBox="0 0 420 110" aria-hidden="true">
                    <g fill="#bfe6d2">
                        <rect x="0" y="104" width="420" height="6" rx="3"/>
                        <circle cx="24" cy="78" r="18"/><rect x="22" y="86" width="4" height="20"/>
                        <circle cx="52" cy="86" r="12"/><rect x="50" y="92" width="4" height="14"/>
                    </g>
                    <g fill="#9fd8bb">
                        <rect x="80" y="70" width="70" height="36" rx="2"/>
                        <path d="M88 70a10 10 0 0 1 20 0zM122 70a10 10 0 0 1 20 0z"/>
                        <rect x="160" y="18" width="20" height="88"/>
                        <path d="M160 18l10-16 10 16z"/>
                        <rect x="190" y="62" width="64" height="44"/>
                        <path d="M196 62a26 22 0 0 1 52 0z"/>
                        <rect x="270" y="56" width="16" height="50"/>
                        <path d="M270 56a8 10 0 0 1 16 0z"/>
                        <rect x="296" y="74" width="80" height="32"/>
                        <path d="M312 74a24 22 0 0 1 48 0z"/>
                        <rect x="384" y="60" width="12" height="46"/>
                        <path d="M384 60a6 8 0 0 1 12 0z"/>
                    </g>
                    <g fill="#fff" opacity=".85">
                        <path d="M92 106v-14a6 6 0 0 1 12 0v14zM126 106v-14a6 6 0 0 1 12 0v14z"/>
                        <path d="M214 106v-18a8 8 0 0 1 16 0v18z"/>
                        <rect x="166" y="34" width="8" height="10" rx="4"/><rect x="166" y="54" width="8" height="10" rx="4"/>
                        <path d="M330 106v-14a6 6 0 0 1 12 0v14z"/>
                    </g>
                    <g fill="#7cc8a2">
                        <circle cx="404" cy="84" r="14"/><rect x="402" y="92" width="4" height="14"/>
                    </g>
                </svg>

                <ul class="fdx-city-chips">
                    <?php foreach ($fdxCityTop as $c): ?>
                        <li><a class="fdx-city-chip" href="<?= e($fdxCityHref($c)) ?>"><?= $fdxPin ?><?= e($c) ?></a></li>
                    <?php endforeach; ?>
                    <li>
                        <button type="button" class="fdx-city-all" @click="more = !more" :aria-expanded="more" aria-controls="fdx-city-more">
                            <span x-text="more ? 'Show Less' : 'View All Cities'">View All Cities</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true" :class="more ? 'rot' : ''"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </button>
                    </li>
                </ul>
                <ul class="fdx-city-chips fdx-city-more" id="fdx-city-more" x-show="more" x-transition.opacity x-cloak>
                    <?php foreach ($fdxCityMore as $c): ?>
                        <li><a class="fdx-city-chip" href="<?= e($fdxCityHref($c)) ?>"><?= $fdxPin ?><?= e($c) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

</div>

<script>
    // Bootstrap payload — kept tiny. Only the UI taxonomy + the first
    // server-rendered page of doctors. Everything else loads on demand.
    window.FD_DATA = {
        countries: <?= json_encode($seed['countries'],        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        specialties: <?= json_encode($seed['specialties'],      JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        specialty_groups: <?= json_encode($seed['specialty_groups'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        firstPage: <?= json_encode($firstPage, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        initialTotal: <?= (int) $totalMatches ?>,
        initialHasMore: <?= $hasMore ? 'true' : 'false' ?>,
        initialFilters: <?= json_encode($initialFilters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>,
        // True when the page was served from a clean SEO URL like
        // /find-a-doctor/dermatologist-in-mumbai. In that case Alpine must NOT
        // rewrite the URL with ?city=...&spec=... query params — Google sees
        // both as separate URLs and splits the ranking signal.
        isSeoPage: <?= $seoMeta ? 'true' : 'false' ?>,
        canonicalPath: <?= json_encode($seoMeta['canonical'] ?? '/find-a-doctor', JSON_UNESCAPED_SLASHES) ?>,
    };

    function findDoctor() {
        return {
            // ----- taxonomy (small, ships in HTML) -----
            countries: window.FD_DATA.countries,
            specialties: window.FD_DATA.specialties,
            specialty_groups: window.FD_DATA.specialty_groups || [],

            // ----- live results (replaced on every fetch) -----
            doctors: window.FD_DATA.firstPage,
            totalResults: window.FD_DATA.initialTotal,
            hasMore: window.FD_DATA.initialHasMore,
            loading: false,

            // ----- location autocomplete (fetched as user types) -----
            locOptions: [],
            locLoading: false,

            // ----- filter state (hydrated from URL via PHP) -----
            country: window.FD_DATA.initialFilters.country || 'IN',
            countryOpen: false,
            q: window.FD_DATA.initialFilters.q || '',
            loc: '',
            locValue: (window.FD_DATA.initialFilters.city || window.FD_DATA.initialFilters.area || window.FD_DATA.initialFilters.state) ? {
                country: window.FD_DATA.initialFilters.country || 'IN',
                state: window.FD_DATA.initialFilters.state || null,
                city: window.FD_DATA.initialFilters.city || null,
                area: window.FD_DATA.initialFilters.area || null
            } : null,
            acOpen: false,
            spec: window.FD_DATA.initialFilters.spec || 'all',
            specPanelOpen: false,
            avail: 'any',
            availOpen: false, // client-only (no API equivalent yet)
            video: false,
            gender: 'any',
            genderOpen: false, // client-only
            minRating: Number(window.FD_DATA.initialFilters.min_rating || 0),
            ratingOpen: false,
            lang: 'any',
            langOpen: false, // client-only
            sort: window.FD_DATA.initialFilters.sort || 'relevance',
            sortOpen: false,
            pageSize: 20,
            psOpen: false,
            page: 1,
            favs: [],
            hoursOpen: {},
            // Mobile-only UI state (≤1024px). Presentation flags only — the
            // bottom-sheet filter panel binds to the SAME filter state above.
            mFilterOpen: false,   // filter bottom sheet
            mLocOpen: false,      // location field revealed by the pin button
            // Desktop redesign state
            cat: 'all',           // open specialty category tab
            sideAcOpen: false,    // sidebar location autocomplete
            FEE_CAP: 5000,
            feeMin: 0,
            feeMax: 5000,
            consult: ['in_person'],   // in_person | video | tele
            expBands: [],
            EXP_BANDS: [
                { id: '0-5',   label: '0 – 5 Years',   min: 0,  max: 5 },
                { id: '5-10',  label: '5 – 10 Years',  min: 5,  max: 10 },
                { id: '10-15', label: '10 – 15 Years', min: 10, max: 15 },
                { id: '15+',   label: '15+ Years',     min: 15, max: Infinity },
            ],
            categories: [
                { id: 'all', label: 'All Specialties', specs: [],
                  icon: '<svg viewBox="0 0 24 24"><rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/></svg>' },
                { id: 'medical', label: 'Medical',
                  specs: ['gp', 'family_medicine', 'cardio', 'diabetology', 'endocrinology', 'gastro', 'hepatology', 'pulmonology', 'nephrology', 'allergy', 'rheumatology', 'neuro', 'psychiatrist', 'derma', 'eye', 'ent', 'urologist', 'oncology', 'hematology'],
                  icon: '<svg viewBox="0 0 24 24"><path d="M6 3v6a5 5 0 0 0 10 0V3"/><path d="M11 14v2a5 5 0 0 0 10 0v-2"/><circle cx="21" cy="12" r="2"/></svg>' },
                { id: 'surgical', label: 'Surgical',
                  specs: ['general_surgery', 'ortho', 'neurosurgery', 'spine', 'gi_surgery', 'plastic_surgery', 'bariatric', 'vascular', 'critical_care', 'radiology'],
                  icon: '<svg viewBox="0 0 24 24"><path d="M14 4l6 6-9.5 9.5a2.1 2.1 0 0 1-3 0l-3-3a2.1 2.1 0 0 1 0-3z"/><path d="M4 20l3-3"/></svg>' },
                { id: 'dental', label: 'Dental',
                  specs: ['dental', 'orthodontist', 'endodontist', 'prosthodontist', 'implantologist', 'pediatric_dentist'],
                  icon: '<svg viewBox="0 0 24 24"><path d="M12 5.5C10.5 4 8.5 3.5 7 3.5 4.5 3.5 3 5.5 3 8c0 3 1.5 5 2 8 .4 2.5 1 4.5 2.5 4.5S9.5 18 10 16c.4-1.4 1-2 2-2s1.6.6 2 2c.5 2 1 4.5 2.5 4.5S18.6 18.5 19 16c.5-3 2-5 2-8 0-2.5-1.5-4.5-4-4.5-1.5 0-3.5.5-5 2z"/></svg>' },
                { id: 'wellness', label: 'Wellness',
                  specs: ['ayurveda', 'homeopathy', 'naturopathy', 'siddha', 'unani', 'physio', 'dietitian', 'psychologist', 'acupuncturist', 'sports_medicine', 'pain_management', 'cosmetology', 'trichology', 'audiologist', 'speech'],
                  icon: '<svg viewBox="0 0 24 24"><path d="M5 19c0-8 5-14 15-15-1 10-7 15-15 15z"/><path d="M5 19c3-4 6-7 10-9"/></svg>' },
                { id: 'women', label: "Women's Health", specs: ['gyno', 'fertility'],
                  icon: '<svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="5"/><path d="M12 14v7M9 18h6"/></svg>' },
                { id: 'children', label: "Children's Health", specs: ['peds', 'pediatric_dentist'],
                  icon: '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M9 10.5h.01M15 10.5h.01"/><path d="M9.5 14.5c1.4 1.3 3.6 1.3 5 0"/><path d="M12 3.5c-1 1.5-.5 3 1 3"/></svg>' },
            ],
            // Geolocation
            userLoc: null,
            maxDistanceKm: 0,
            distanceOpen: false,

            // Debounce timers
            _qDebounce: null,
            _locDebounce: null,
            _suppressUrlSync: false,
            _fetchSeq: 0,

            sortOptions: [
                ['relevance', 'Best match'],
                ['distance', 'Nearest first'],
                ['rating', 'Highest rated'],
                ['fee_asc', 'Fee — low to high'],
                ['fee_desc', 'Fee — high to low'],
                ['claimed', 'Verified clinics first'],
            ],

            init() {
                // Restore country preference (only if URL didn't set one).
                if (!('country' in (new URLSearchParams(location.search).keys()))) {
                    const savedC = localStorage.getItem('fd:country');
                    if (savedC && this.countries.find(c => c.code === savedC)) {
                        this.country = savedC;
                    }
                }
                this.$watch('country', v => {
                    localStorage.setItem('fd:country', v);
                });

                // NOTE: we deliberately do NOT auto-restore a saved location on
                // load. Doing so fired a "near me" (lat/lng) search on every page
                // load — a full-table distance sort that made the page slow. The
                // default view now shows the fast ranking (joined doctors first,
                // then those with photos, then Google rating). "Use my location"
                // still works, but only when the user explicitly taps it.
                this.$watch('userLoc', v => {
                    if (v) localStorage.setItem('fd:loc', JSON.stringify({
                        ...v,
                        at: Date.now()
                    }));
                    else localStorage.removeItem('fd:loc');
                    this.refresh();
                });
                this.$watch('maxDistanceKm', v => {
                    localStorage.setItem('fd:maxDistKm', String(v));
                    this.refresh();
                });

                // Re-fetch whenever any server-side filter changes.
                // Country / spec / sort / location-value / rating / search all reset to page 1.
                this.$watch('country', () => this.refresh());
                this.$watch('spec', () => this.refresh());
                this.$watch('sort', () => this.refresh());
                this.$watch('minRating', () => this.refresh());
                this.$watch('locValue', () => this.refresh());
                // Search box: debounce so we don't fire a request per keystroke.
                this.$watch('q', () => {
                    clearTimeout(this._qDebounce);
                    this._qDebounce = setTimeout(() => this.refresh(), 300);
                });
                // Location autocomplete: fetch suggestions as the user types.
                this.$watch('loc', () => {
                    clearTimeout(this._locDebounce);
                    this._locDebounce = setTimeout(() => this.fetchLocations(), 200);
                });

                // Pull wishlist state from the server for the heart icons.
                this.loadFavsFromServer();

                // Sync filters into the URL so the page is shareable.
                this.syncUrl();

                // Browser back/forward → re-read URL and refresh.
                window.addEventListener('popstate', () => this.loadFromUrl());
            },

            // ---- Geolocation ----
            requestLocation() {
                if (!navigator.geolocation) {
                    alert("Your browser doesn't support location. Try entering an area name instead.");
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        this.userLoc = {
                            lat: pos.coords.latitude,
                            lng: pos.coords.longitude
                        };
                        // Nearest-first: precise location alone used to leave
                        // sort=relevance, so distant cities could still rank first.
                        this.sort = 'distance';
                        this.loc = 'Near me';
                        this.locValue = null;
                    },
                    err => {
                        const msg = err.code === 1 ?
                            'Location permission denied. You can enable it in browser settings.' :
                            "Couldn't read your location. Try again.";
                        alert(msg);
                    }, {
                        enableHighAccuracy: false,
                        timeout: 8000,
                        maximumAge: 5 * 60 * 1000
                    }
                );
            },
            clearLocation() {
                this.userLoc = null;
                this.maxDistanceKm = 0;
                if (this.loc === 'Near me') this.loc = '';
            },

            // Distance now comes from the server (d.distance_km). Helpers stay
            // for any UI code that still references them.
            distanceFor(d) {
                if (typeof d.distance_km === 'number') return d.distance_km;
                if (!this.userLoc || !d.lat || !d.lng) return null;
                const toRad = x => x * Math.PI / 180;
                const R = 6371;
                const dLat = toRad(d.lat - this.userLoc.lat);
                const dLng = toRad(d.lng - this.userLoc.lng);
                const a = Math.sin(dLat / 2) ** 2 +
                    Math.cos(toRad(this.userLoc.lat)) * Math.cos(toRad(d.lat)) *
                    Math.sin(dLng / 2) ** 2;
                return 2 * R * Math.asin(Math.sqrt(a));
            },
            formatDistance(km) {
                if (km === null || km === undefined) return '';
                if (km < 1) return Math.round(km * 1000) + ' m away';
                if (km < 10) return km.toFixed(1) + ' km away';
                return Math.round(km) + ' km away';
            },

            async loadFavsFromServer() {
                try {
                    const r = await fetch('/api/wishlist', {
                        credentials: 'same-origin'
                    });
                    if (r.status === 401) {
                        this.favs = [];
                        return;
                    }
                    const j = await r.json();
                    if (j.ok) this.favs = (j.items || []).map(d => d.id);
                } catch (e) {}
            },

            currentCountry() {
                return this.countries.find(c => c.code === this.country) || this.countries[0];
            },

            // ============================================================
            //  SERVER-SIDE SEARCH
            // ============================================================

            buildFilterParams() {
                const p = new URLSearchParams();
                if (this.q.trim()) p.set('q', this.q.trim());
                if (this.country && this.country !== 'IN') p.set('country', this.country);
                if (this.locValue?.state) p.set('state', this.locValue.state);
                if (this.locValue?.city) p.set('city', this.locValue.city);
                if (this.locValue?.area) p.set('area', this.locValue.area);
                if (this.spec && this.spec !== 'all') p.set('spec', this.spec);
                if (this.minRating > 0) p.set('min_rating', String(this.minRating));
                if (this.sort && this.sort !== 'relevance') p.set('sort', this.sort);
                if (this.userLoc) {
                    p.set('lat', this.userLoc.lat.toFixed(5));
                    p.set('lng', this.userLoc.lng.toFixed(5));
                }
                if (this.maxDistanceKm > 0) p.set('max_km', String(this.maxDistanceKm));
                return p;
            },

            // Re-fetch from the server with current filters. Called whenever a
            // server-side filter changes. Resets to page 1.
            async refresh() {
                this.page = 1;
                await this.fetchPage(1, /*replace=*/ true);
                this.syncUrl();
            },

            async fetchPage(page, replace) {
                const seq = ++this._fetchSeq;
                this.loading = true;
                const params = this.buildFilterParams();
                params.set('page', String(page));
                params.set('per_page', String(this.pageSize));

                try {
                    const r = await fetch('/api/search_doctors?' + params.toString());
                    const j = await r.json();
                    if (seq !== this._fetchSeq) return;
                    if (j.ok) {
                        this.doctors = replace ? j.items : [...this.doctors, ...j.items];
                        this.hasMore = !!j.has_more;
                        if (typeof j.total === 'number') this.totalResults = j.total;
                        this.page = j.page || page;
                    }
                } catch (e) {
                    console.error('[fd search]', e);
                } finally {
                    if (seq === this._fetchSeq) this.loading = false;
                }
            },

            // ---- Redesign helpers ----
            runSearch() {
                this.acOpen = false;
                this.sideAcOpen = false;
                this.refresh();
                const el = document.querySelector('.fd-main');
                if (el) window.scrollTo({
                    top: el.getBoundingClientRect().top + window.scrollY - 80,
                    behavior: 'smooth'
                });
            },

            pickLocation(item) {
                this.loc = item.label;
                this.locValue = item.value;
                if (item.value.country && item.value.country !== this.country) this.country = item.value.country;
                this.acOpen = false;
            },

            // Highlighted tab: the open one, else the category holding the current specialty.
            activeCategory() {
                if (this.cat !== 'all') return this.cat;
                if (this.spec === 'all') return 'all';
                const c = this.categories.find(c => c.specs.includes(this.spec));
                return c ? c.id : 'all';
            },

            pickCategory(id) {
                if (id === 'all') {
                    this.cat = 'all';
                    this.setSpec('all');
                    return;
                }
                this.cat = (this.cat === id) ? 'all' : id;
            },

            catSpecs() {
                const c = this.categories.find(c => c.id === this.cat);
                if (!c) return [];
                return c.specs.map(id => this.specialties.find(s => s.id === id)).filter(Boolean);
            },

            // Tag pills on a card: specialty, video, languages — max 3 shown.
            cardTags(d) {
                const all = [];
                if (d.video) all.push('Video consult');
                (d.langs || []).forEach(l => { if (l && !all.includes(l)) all.push(l); });
                if (d.is_claimed) all.push('Claimed profile');
                return { shown: all.slice(0, 3), more: Math.max(0, all.length - 3) };
            },

            setSpec(nextSpec) {
                this.acOpen = false;
                if (this.spec === nextSpec) {
                    this.refresh();
                    return;
                }
                this.spec = nextSpec;
            },

            // For paginated nav — fetches the page and REPLACES the list (not infinite scroll).
            async goPage(p) {
                if (p < 1) return;
                if (p > this.totalPages()) return;
                await this.fetchPage(p, /*replace=*/ true);
                this.syncUrl();
                const el = document.querySelector('.fd-main');
                if (el) window.scrollTo({
                    top: el.getBoundingClientRect().top + window.scrollY - 80,
                    behavior: 'smooth'
                });
            },

            // ---- URL state ----
            syncUrl() {
                if (this._suppressUrlSync) return;

                // SEO pages have their own clean canonical URL (e.g.
                // /find-a-doctor/dermatologist-in-mumbai). DON'T pollute it with
                // ?city=...&spec=... query strings — Google would treat the
                // result as a separate URL and dilute our ranking signal.
                //
                // The only allowed param on an SEO page is ?page=N for pagination,
                // because that's a distinct piece of content worth its own URL.
                if (window.FD_DATA && window.FD_DATA.isSeoPage) {
                    if (this.page > 1) {
                        history.replaceState(null, '', window.FD_DATA.canonicalPath + '?page=' + this.page);
                    } else {
                        history.replaceState(null, '', window.FD_DATA.canonicalPath);
                    }
                    return;
                }

                const params = this.buildFilterParams();
                if (this.page > 1) params.set('page', String(this.page));
                const qs = params.toString();
                const target = qs ? location.pathname + '?' + qs : location.pathname;
                history.replaceState(null, '', target);
            },

            loadFromUrl() {
                // On SEO pages the filter set is fixed by the URL path itself
                // (e.g. /find-a-doctor/dermatologist-in-mumbai → city/spec are
                // locked). Don't read query params — that'd let a stray
                // ?city=Chennai override the path-derived filter and confuse Google.
                if (window.FD_DATA && window.FD_DATA.isSeoPage) {
                    const u = new URLSearchParams(location.search);
                    const p = Math.max(1, parseInt(u.get('page') || '1', 10));
                    if (p !== this.page) {
                        this.page = p;
                        this.fetchPage(p, true);
                    }
                    return;
                }

                this._suppressUrlSync = true;
                const u = new URLSearchParams(location.search);
                this.q = u.get('q') || '';
                this.country = u.get('country') || 'IN';
                this.spec = u.get('spec') || 'all';
                this.minRating = Number(u.get('min_rating') || 0);
                this.sort = u.get('sort') || 'relevance';
                this.locValue = (u.get('city') || u.get('area') || u.get('state')) ? {
                        country: this.country,
                        state: u.get('state'),
                        city: u.get('city'),
                        area: u.get('area')
                    } :
                    null;
                this.page = Math.max(1, parseInt(u.get('page') || '1', 10));
                this.fetchPage(this.page, true).finally(() => {
                    this._suppressUrlSync = false;
                });
            },

            // ============================================================
            //  LOCATION AUTOCOMPLETE
            // ============================================================

            async fetchLocations() {
                const q = (this.loc || '').trim();
                this.locLoading = true;
                try {
                    const u = new URL('/api/locations', location.origin);
                    u.searchParams.set('q', q);
                    u.searchParams.set('country', this.country);
                    const r = await fetch(u.toString());
                    const j = await r.json();
                    this.locOptions = j.ok ? (j.items || []) : [];
                } catch (e) {
                    this.locOptions = [];
                } finally {
                    this.locLoading = false;
                }
            },

            // Template still calls filteredLocations(); just return the cached
            // list so we don't have to rewire all the existing markup.
            filteredLocations() {
                return this.locOptions;
            },

            // Client-side filters layered on top of server results. Only used for
            // features the API doesn't support yet (video, lang).
            // Gender, experience, fees and availability filters were removed:
            // the directory doesn't populate that data, so they never worked.
            _applyClientFilters(list) {
                const remoteOnly = this.consult.length > 0 && !this.consult.includes('in_person');
                return list.filter(d => {
                    if ((this.video || remoteOnly) && !d.video) return false;
                    if (this.lang !== 'any' && (!d.langs || !d.langs.includes(this.lang))) return false;
                    return true;
                });
            },

            // The list of doctors shown on the current page. The server already
            // paginates; we layer a few client-only filters.
            pageItems() {
                return this._applyClientFilters(this.doctors);
            },

            // For the "X results" counter — show the server total. (Client-only
            // filters might reduce what's visible, but the total reflects the
            // broader set; we hide the page-info counter when zero locally.)
            filteredResults() {
                return {
                    length: this.totalResults
                };
            },

            totalPages() {
                return Math.max(1, Math.ceil(this.totalResults / this.pageSize));
            },

            pageNumbers() {
                const total = this.totalPages();
                const out = [];
                // Show a run of consecutive numbers around the current page
                // (e.g. 1 2 3 … 9 10 11 … 2153) plus first + last, with ellipses
                // for the gaps. Window of 2 each side = up to 5 consecutive.
                const win = 2;
                for (let i = 1; i <= total; i++) {
                    if (i === 1 || i === total || (i >= this.page - win && i <= this.page + win)) {
                        out.push(i);
                    } else if (out[out.length - 1] !== '…') {
                        out.push('…');
                    }
                }
                return out;
            },

            slotClass(when) {
                return when === 'today' ? '' : when === 'tomorrow' ? 'tomorrow' : 'later';
            },

            formatFee(cur, fee) {
                if (cur === '₹' || cur === '$' || cur === '£') return cur + fee;
                return cur + ' ' + fee;
            },

            /**
             * Pulls today's opening hours out of Google's 7-line weekday_text array.
             * The lines look like: "Monday: 9:00 AM – 1:00 PM, 4:00 PM – 8:00 PM"
             * Returns "Today: <hours>" or null if we can't match.
             */
            todayHours(d) {
                if (!d.opening_hours || !Array.isArray(d.opening_hours)) return null;
                const today = new Date().toLocaleDateString('en-US', {
                    weekday: 'long'
                });
                for (const line of d.opening_hours) {
                    if (line.startsWith(today + ':')) {
                        const hours = line.substring(today.length + 1).trim();
                        return 'Today: ' + hours;
                    }
                }
                return null;
            },

            sortLabel() {
                const found = this.sortOptions.find(o => o[0] === this.sort);
                return found ? found[1] : 'Best match';
            },

            activeFilterCount() {
                return (this.video ? 1 : 0) +
                    (this.minRating > 0 ? 1 : 0) +
                    (this.lang !== 'any' ? 1 : 0) +
                    (this.maxDistanceKm > 0 ? 1 : 0) +
                    ((this.consult.length === 1 && this.consult[0] === 'in_person') || !this.consult.length ? 0 : 1);
            },

            activeSearchCount() {
                return this.activeFilterCount() +
                    (this.q.trim() ? 1 : 0) +
                    ((this.loc.trim() || this.locValue || this.userLoc) ? 1 : 0) +
                    (this.sort && this.sort !== 'relevance' ? 1 : 0) +
                    (this.spec && this.spec !== 'all' ? 1 : 0) +
                    (this.country && this.country !== 'IN' ? 1 : 0);
            },

            clearSearch() {
                this.q = '';
                this.loc = '';
                this.locValue = null;
                this.userLoc = null;
                this.maxDistanceKm = 0;
                this.sort = 'relevance';
                this.spec = 'all';
                this.country = 'IN';
                this.avail = 'any';
                this.video = false;
                this.gender = 'any';
                this.minRating = 0;
                this.lang = 'any';
                this.feeMin = 0;
                this.feeMax = this.FEE_CAP;
                this.consult = ['in_person'];
                this.expBands = [];
                this.cat = 'all';
                this.page = 1;
                localStorage.removeItem('fd:loc');
                localStorage.removeItem('fd:maxDistKm');

                if (!(window.FD_DATA && window.FD_DATA.isSeoPage)) {
                    history.replaceState(null, '', '/find-a-doctor');
                }
                this.refresh();
            },

            clearFilters() {
                this.clearSearch();
            },

            toggleFav(id) {
                // Always gate through ecpAuth.require so logged-out users see
                // the modal first. After login the callback fires and we perform
                // the actual add/remove against the API.
                const auth = window.ecpAuth;
                if (!auth) return; // modal not loaded yet
                auth.require('save_doctor', () => this._persistFav(id));
            },

            async _persistFav(id) {
                const wasOn = this.favs.includes(id);
                if (wasOn) {
                    // Optimistic remove
                    this.favs = this.favs.filter(x => x !== id);
                    try {
                        const r = await fetch('/api/wishlist?action=remove', {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                doctor_id: id
                            }),
                        });
                        if (!(await r.json()).ok) throw new Error('remove failed');
                    } catch (e) {
                        this.favs = [...this.favs, id]; // rollback
                    }
                    return;
                }

                // Adding
                if (this.favs.length >= 5) {
                    alert('Your shortlist is full (5 max). Remove one from your patient panel first.');
                    return;
                }
                this.favs = [...this.favs, id]; // optimistic
                try {
                    const r = await fetch('/api/wishlist?action=add', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            doctor_id: id
                        }),
                    });
                    const j = await r.json();
                    if (!j.ok) {
                        this.favs = this.favs.filter(x => x !== id);
                        if (j.error === 'limit_reached') {
                            alert('Your shortlist is full (5 max).');
                        } else {
                            alert('Could not save this doctor. Please try again.');
                        }
                    }
                } catch (e) {
                    this.favs = this.favs.filter(x => x !== id); // rollback
                }
            },

            claimListing(d) {
                if (!window.ecpClaim) return;
                window.ecpClaim.open('claim', {
                    id: d.id,
                    name: d.clinicName || d.name,
                    doctorName: d.doctorName || '',
                    area: d.area || '',
                    city: d.city || '',
                    spec: d.spec || '',
                    clinicName: d.clinicName || d.name,
                });
            },

            profileUrl(d) {
                return d.profile_url || '/find-a-doctor';
            },

            avatarBg(d) {
                if (d.photo_url && !d._photoBroken) {
                    return 'background-image:url(' + d.photo_url + ');background-size:cover;background-position:center;color:transparent';
                }
                return '';
            },

            // Brand default doctor avatar (200×200 PNG) used when a doctor has
            // no Google photo and no uploaded clinic logo.
            defaultAvatar(d) {
                return "/assets/img/eClinicpro-DefaultDoctorAvatar.png";
            },

            checkPhoto(d) {
                if (!d.photo_url) return;
                const img = new Image();
                img.onerror = () => {
                    d._photoBroken = true;
                };
                img.src = d.photo_url;
            },

            bookDoctor(d) {
                const url = (d.profile_url || '/find-a-doctor') + '#book';
                window.location.href = url;
            },

            // Fire-and-forget call-click analytics (no UI change, no await).
            trackCall(d) {
                try {
                    fetch('/api/lead?action=track', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            doctor_id: d.id,
                            type: 'call'
                        }),
                    });
                } catch (e) {
                    /* ignore */
                }
            },
        };
    }
</script>

<script>
    function avatarComponent(photoUrl) {
        return {
            imageSrc: photoUrl,
            showImage: !!photoUrl,

            onError() {
                this.showImage = false;
            }
        }
    }
</script>

<?php require __DIR__ . '/partials/doctor-claim-modal.php'; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
<?php
// ---- Write the rendered page to the disk cache (miss path) ----
// We only started a buffer when this request was cacheable AND had no fresh
// file, so if a buffer is open, flush it to the client and persist a copy.
if ($ecpPageCacheKey !== null && ob_get_level() > 0) {
    $html = ob_get_clean();          // stop capturing; $html = full page
    echo $html;                      // send to the visitor now
    // Persist best-effort; a write failure just means the next hit re-renders.
    if (!is_dir($ecpPageCacheDir)) {
        @mkdir($ecpPageCacheDir, 0755, true);
    }
    if (is_dir($ecpPageCacheDir) && is_writable($ecpPageCacheDir)) {
        $tmp = $ecpPageCacheFile . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $html) !== false) {
            @rename($tmp, $ecpPageCacheFile);   // atomic swap; no partial reads
        }
    }
}
?>