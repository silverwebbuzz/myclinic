<?php
// =====================================================================
// index.php — eClinicPro homepage (dual-path: patients + doctors)
//
// Design/copy only. All booking, search, auth, and claim flows live in
// /find-a-doctor, the auth/claim modals, and the portal — this page only
// LINKS into them, never reimplements them.
// =====================================================================

require_once __DIR__ . '/partials/request_router.php';
$__ecpPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (ecp_dispatch_clean_url($_SERVER['REQUEST_URI'] ?? '/')) {
    return;
}
if ($__ecpPath !== '/' && $__ecpPath !== '/index.php') {
    http_response_code(404);
    require __DIR__ . '/404.php';
    return;
}

require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/seo_slugs.php';

$pageTitle = 'eClinicPro — Book a doctor, or run your clinic';
$metaDesc  = 'Find and book verified doctors across India in 60 seconds — or run your whole practice on one simple, beautiful clinic system. One plan, ' . ecp_plan_price_label() . ' + GST.';
$activePage = '';

// ---- Real numbers from the DB (helpers fall back to safe floors) ----
$clinicCount = ecp_active_clinic_count();
$doctorCount = ecp_directory_doctor_count();

// ---- Specialty showcase pulled from the canonical specialty map ----
// Specialty mega-menu. Single source of truth is the specialty_master table —
// the SAME source the Find-a-doctor page reads — so the two menus stay in sync.
// Groups are keyed by the table's `category`; each item links by its URL slug
// (via ecp_slug_for_db_specialty). Falls back to a curated hardcoded list when
// the DB is unavailable so the homepage never breaks.
$specMap = function_exists('ecp_specialty_map') ? ecp_specialty_map() : [];
$dbIcons  = []; // url-slug => emoji, filled when the DB path is taken
$dbLabels = []; // url-slug => label, filled when the DB path is taken

// Fallback (used only if the DB query below yields nothing): curated columns.
$specGroups = [
    'General & specialists' => ['general-physician', 'cardiologist', 'dermatologist', 'neurologist', 'pulmonologist', 'gastroenterologist', 'endocrinologist', 'nephrologist', 'oncologist', 'urologist'],
    'Surgeons & critical care' => ['general-surgeon', 'neurosurgeon', 'orthopedic', 'plastic-surgeon', 'critical-care'],
    'Dental & child & eye / ENT' => ['dentist', 'orthodontist', 'pediatric-dentist', 'gynecologist', 'pediatrician', 'ophthalmologist', 'ent-specialist'],
    'Alternative & therapy' => ['homeopathy', 'ayurveda', 'physiotherapist', 'psychiatrist', 'psychologist', 'dietitian'],
];

// DB-driven groups (preferred). Build category => [url-slug, ...] from
// specialty_master, mirroring find-doctor-data.php's query + seo_safe rule.
// url_slug is a real column here, so we link by it directly (no reverse map).
if (function_exists('ecp_db') && ($__hpDb = ecp_db())) {
    try {
        $rows = $__hpDb->query(
            "SELECT url_slug, label, icon, category, seo_safe
               FROM specialty_master
              WHERE is_active = 1 AND seo_safe = 1
              ORDER BY sort_order ASC, label ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $dbGroups = [];
        foreach ($rows as $r) {
            $urlSlug = (string) ($r['url_slug'] ?? '');
            if ($urlSlug === '') continue;                     // unlinkable -> skip
            $dbGroups[$r['category']][] = $urlSlug;
            if (!empty($r['icon']))  $dbIcons[$urlSlug]  = $r['icon'];
            if (!empty($r['label'])) $dbLabels[$urlSlug] = $r['label'];
        }
        if ($dbGroups) {
            $specGroups = $dbGroups;                           // category => [url-slug,...]
        }
    } catch (Throwable $e) { /* keep hardcoded fallback */
    }
}

// WebSite + SearchAction JSON-LD (brand search box in Google).
$extraHead = '<script type="application/ld+json">' . json_encode([
    '@context' => 'https://schema.org',
    '@type'    => 'WebSite',
    'name'     => 'eClinicPro',
    'url'      => ecp_site_url('/'),
    'potentialAction' => [
        '@type'       => 'SearchAction',
        'target'      => ecp_site_url('/find-a-doctor?q={search_term_string}'),
        'query-input' => 'required name=search_term_string',
    ],
], JSON_UNESCAPED_SLASHES) . '</script>';

$heroCssBust = @filemtime(__DIR__ . '/assets/css/hero-slider.css') ?: time();
$extraHead  .= '<link rel="stylesheet" href="/assets/css/hero-slider.css?v=' . $heroCssBust . '">';
$extraHead  .= '<link rel="stylesheet" href="/assets/css/booking.css?v=' . (@filemtime(__DIR__ . '/assets/css/booking.css') ?: time()) . '">';
$extraHead  .= '<link rel="stylesheet" href="/assets/css/services.css?v=' . (@filemtime(__DIR__ . '/assets/css/services.css') ?: time()) . '">';
$extraHead  .= '<link rel="stylesheet" href="/assets/css/clinic-sections.css?v=' . (@filemtime(__DIR__ . '/assets/css/clinic-sections.css') ?: time()) . '">';
$extraHead  .= '<link rel="stylesheet" href="/assets/css/pricing-faq.css?v=' . (@filemtime(__DIR__ . '/assets/css/pricing-faq.css') ?: time()) . '">';

require __DIR__ . '/partials/header.php';
?>

<?php require __DIR__ . '/partials/hero-slider.php'; ?>

<!-- ============ SPECIALTIES (patient discovery) ============ -->
<?php
// "30+ Specialties. One Booking Flow." — styles: assets/css/services.css, photos: assets/img/services/.
// "All" shows the photo mosaic; a filter swaps in compact cards for that group (links to /find-a-doctor/{slug}).
$svIcons = [
    'heart'    => '<path d="M12 20s-8-4.9-8-10.6A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.4C20 15.1 12 20 12 20z"/><path d="M4.5 12h3.2l1.6-3 2.4 6 1.8-3.5h6"/>',
    'face'     => '<path d="M12 3.5c-3.9 0-6.5 2.9-6.5 6.9 0 4.6 3 9.1 6.5 9.1s6.5-4.5 6.5-9.1c0-4-2.6-6.9-6.5-6.9z"/><path d="M9.3 11.2h.01M14.7 11.2h.01M9.8 15c1.3 1 3.1 1 4.4 0"/><path d="m19.5 14.5.6 1.3 1.3.6-1.3.6-.6 1.3-.6-1.3-1.3-.6 1.3-.6z"/>',
    'brain'    => '<path d="M12 5.5a3 3 0 0 0-5.5-1.6A3 3 0 0 0 4 8a3 3 0 0 0-.5 5 3 3 0 0 0 2 4.5A3 3 0 0 0 12 19z"/><path d="M12 5.5a3 3 0 0 1 5.5-1.6A3 3 0 0 1 20 8a3 3 0 0 1 .5 5 3 3 0 0 1-2 4.5A3 3 0 0 1 12 19z"/><path d="M12 5.5V19M8 9.5c1 0 2 .7 2 2M16 9.5c-1 0-2 .7-2 2M7.5 14.5H10M14 14.5h2.5"/>',
    'joint'    => '<path d="M9 2.5v6.2a3 3 0 0 0 1 2.2M15 2.5v5.8a3 3 0 0 1-1 2.2"/><path d="M10 10.9a2.6 2.6 0 1 0 4 0"/><path d="M9 21.5v-5.3a3 3 0 0 1 1-2.2M15 21.5v-5.7a3 3 0 0 0-1-2.2"/><path d="M6 6.5c1.5 0 2 1.5 3 1.5M18 17.5c-1.5 0-2-1.5-3-1.5"/>',
    'baby'     => '<circle cx="12" cy="13" r="7.5"/><path d="M12 5.5c0-1.6 1-2.5 2.2-2.5M9.4 12.5h.01M14.6 12.5h.01M10 16c1.2.9 2.8.9 4 0"/>',
    'female'   => '<circle cx="12" cy="9" r="5.5"/><path d="M12 14.5V22M8.5 18.5h7"/>',
    'steth'    => '<path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M4 3h4M12 3h4"/><path d="M10 13v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/>',
    'scalpel'  => '<path d="M14.5 3.5 21 10l-9.5 9.5a2.5 2.5 0 0 1-3.5 0L4.5 16l10-12.5z"/><path d="m4.5 16-2 4 4-2"/>',
    'tooth'    => '<path d="M7.5 3C5 3 3.5 5 3.5 7.5c0 3 1.5 4.5 2 7.5.4 2.6 1 5.5 2.6 5.5 1.9 0 1.6-5 3.9-5s2 5 3.9 5c1.6 0 2.2-2.9 2.6-5.5.5-3 2-4.5 2-7.5C20.5 5 19 3 16.5 3c-1.9 0-2.9 1-4.5 1S9.4 3 7.5 3z"/>',
    'leaf'     => '<path d="M5 19C5 10 10 4.5 20 4c0 9.5-5.5 15-14 15z"/><path d="M5 19 13 11"/>',
    'hospital' => '<path d="M3 21h18M5 21V8h14v13M9 21v-4h6v4"/><path d="M12 10.5v4M10 12.5h4"/><path d="M8 8V4h8v4"/>',
    'bone'     => '<path d="M8.5 15.5 15.5 8.5"/><path d="M15.5 8.5a2.5 2.5 0 1 1 3-3 2.5 2.5 0 1 1-1.6 4.1M8.5 15.5a2.5 2.5 0 1 1-3 3 2.5 2.5 0 1 1 1.6-4.1"/>',
    'stomach'  => '<path d="M9 3v3.5c0 1.5 1 2.5 2.5 2.5h2A5.5 5.5 0 0 1 19 14.5 6.5 6.5 0 0 1 12.5 21C8.5 21 6 18.5 5 16"/><path d="M9 14c1 1.5 2.5 2 4 1.5"/>',
    'vessel'   => '<path d="M12 21V12M12 12 7 7M12 12l5-5M7 7V3.5M7 7H3.5M17 7V3.5M17 7h3.5"/><path d="M12 16l-3.5 2.5M12 16l3.5 2.5"/>',
    'pulse'    => '<path d="M3 12h4l2-5 4 10 2-5h6"/>',
    'care'     => '<path d="M12 11s-4-2.5-4-5a2.2 2.2 0 0 1 4-1.3A2.2 2.2 0 0 1 16 6c0 2.5-4 5-4 5z"/><path d="M3 14h3l4.5 1.5a1.5 1.5 0 0 1-.5 3H8M6 21h9l6-5a1.6 1.6 0 0 0-2.2-2.3L15 16"/><path d="M3 13v8"/>',
    'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
];
$svIc = static fn (string $n): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($svIcons[$n] ?? '') . '</svg>';

// Every specialty the filters can show: slug => [label, line, groups].
$svAll = [
    'family-medicine'    => ['Family Medicine', 'Care for every age in the family.', 'medical'],
    'pulmonologist'      => ['Pulmonology', 'Lungs, asthma and breathing.', 'medical'],
    'gastroenterologist' => ['Gastroenterology', 'Stomach, liver and digestion.', 'medical'],
    'endocrinologist'    => ['Endocrinology', 'Hormones, thyroid and diabetes.', 'medical women'],
    'diabetologist'      => ['Diabetology', 'Diabetes care and control.', 'medical'],
    'nephrologist'       => ['Nephrology', 'Kidney care and dialysis support.', 'medical'],
    'oncologist'         => ['Oncology', 'Cancer diagnosis and treatment.', 'medical'],
    'urologist'          => ['Urology', 'Urinary tract and prostate health.', 'medical'],
    'rheumatologist'     => ['Rheumatology', 'Arthritis and joint inflammation.', 'medical'],
    'ophthalmologist'    => ['Ophthalmology', 'Eye and vision care.', 'medical'],
    'ent-specialist'     => ['ENT', 'Ear, nose and throat care.', 'medical'],
    'pediatrician'       => ['Pediatrics', 'Complete care for your child.', 'medical women'],
    'psychiatrist'       => ['Psychiatry', 'Anxiety, depression and more.', 'medical'],
    'general-surgeon'    => ['General Surgery', 'Hernia, appendix, gallbladder.', 'surgical'],
    'orthopedic'         => ['Orthopedics', 'Bone, joint and movement care.', 'surgical'],
    'neurosurgeon'       => ['Neurosurgery', 'Brain and spine surgery.', 'surgical'],
    'spine-surgeon'      => ['Spine Surgery', 'Back and spine procedures.', 'surgical'],
    'plastic-surgeon'    => ['Plastic Surgery', 'Reconstructive and cosmetic.', 'surgical'],
    'bariatric-surgeon'  => ['Bariatric Surgery', 'Weight-loss surgery.', 'surgical'],
    'vascular-surgeon'   => ['Vascular Surgery', 'Veins and arteries.', 'surgical'],
    'gi-surgeon'         => ['GI Surgery', 'Digestive tract surgery.', 'surgical'],
    'critical-care'      => ['Critical Care', 'Intensive care specialists.', 'surgical'],
    'dentist'            => ['Dentist', 'Cleaning, fillings and oral care.', 'dental'],
    'orthodontist'       => ['Orthodontics', 'Braces and aligners.', 'dental'],
    'pediatric-dentist'  => ['Pediatric Dentist', 'Dental care for kids.', 'dental'],
    'endodontist'        => ['Endodontics', 'Root canal treatment.', 'dental'],
    'prosthodontist'     => ['Prosthodontics', 'Crowns, bridges and dentures.', 'dental'],
    'implantologist'     => ['Dental Implants', 'Fixed tooth replacement.', 'dental'],
    'physiotherapist'    => ['Physiotherapy', 'Rehab for pain and injury.', 'wellness'],
    'dietitian'          => ['Dietitian', 'Personal nutrition plans.', 'wellness women'],
    'psychologist'       => ['Psychology', 'Counselling and therapy.', 'wellness'],
    'homeopathy'         => ['Homeopathy', 'Holistic, natural remedies.', 'wellness'],
    'ayurveda'           => ['Ayurveda', 'Traditional Indian healing.', 'wellness'],
    'naturopathy'        => ['Naturopathy', 'Natural, drug-free healing.', 'wellness'],
    'gynecologist'       => ['Gynecology', "Women's health at every stage.", 'women'],
    'fertility-specialist' => ['Fertility', 'IVF and fertility care.', 'women'],
];
// GP, Cardiology, Dermatology and Neurology are not listed above: the Medical filter shows them as the photo tiles on top.
// Card photos live in /assets/img/services/sp/{slug}.webp.
$svGroupIcon = ['medical' => 'steth', 'surgical' => 'scalpel', 'dental' => 'tooth', 'wellness' => 'leaf', 'women' => 'female'];
// Per-specialty icon where the group's default doesn't fit.
$svSlugIcon = [
    'endocrinologist' => 'steth', 'pediatrician' => 'baby', 'orthopedic' => 'bone', 'neurosurgeon' => 'brain', 'spine-surgeon' => 'brain',
    'plastic-surgeon' => 'leaf', 'bariatric-surgeon' => 'stomach', 'vascular-surgeon' => 'vessel', 'gi-surgeon' => 'stomach',
    'critical-care' => 'pulse', 'pediatric-dentist' => 'baby',
];
// Children's Health: [link, label, line, icon, photo]. There are no separate pediatric-surgery,
// child-psychology or neonatology listings, so those link to the closest specialty that has doctors.
$svKids = [
    ['/find-a-doctor/pediatrician',      'Pediatrics',        "Complete care for your child's health and growth.",       'baby',    'kid-pediatrician'],
    ['/find-a-doctor/pediatric-dentist', 'Pediatric Dentist', "Gentle dental care for kids' teeth and gums.",            'tooth',   'kid-pediatric-dentist'],
    ['/find-a-doctor/general-surgeon',   'Pediatric Surgery', 'Specialised surgical care for children.',                             'scalpel', 'kid-pediatric-surgeon'],
    ['/find-a-doctor/psychologist',      'Child Psychology',  'Emotional, behavioural and learning support for children.', 'brain', 'kid-child-psychologist'],
    ['/find-a-doctor/pediatrician',      'Neonatology',       'Care for newborns and premature babies.',                 'care',    'kid-neonatologist'],
];
$svFilters = ['all' => 'All Specialties', 'medical' => 'Medical', 'surgical' => 'Surgical', 'dental' => 'Dental', 'wellness' => 'Wellness', 'women' => "Women's Health", 'children' => "Children's Health"];
// Mosaic tiles: [slug, title, line, icon, photo, extra class].
$svTiles = [
    ['dermatologist', 'Dermatology', 'Skin, hair &amp; beauty care.',   'face',   'dermatology', 'sv-t-derm'],
    ['neurologist',   'Neurology',   'Brain, nerve &amp; spine care.',  'brain',  'neurology',   'sv-t-neuro'],
    ['orthopedic',    'Orthopedics', 'Bone, joint &amp; movement care.', 'joint',  'orthopedics', 'sv-t-ortho'],
    ['pediatrician',  'Pediatrics',  'Complete care for your child.',   'baby',   'pediatrics',  'sv-t-peds'],
    ['gynecologist',  'Gynecology',  "Women's health at every stage.",  'female', 'gynecology',  'sv-t-gyn'],
];
?>
<section class="sv-section" id="specialties" data-sv>
    <div class="wrap">
        <div class="sv-head reveal">
            <p class="sv-eyebrow">Our Services</p>
            <h2 class="sv-title">30+ Specialties. <span>One Booking Flow.</span></h2>
            <p class="sv-sub">Whatever you need – from a general physician to a neurosurgeon, a dermatologist to a dietitian –
                find experts in 30+ specialties, all verified and trusted.</p>
        </div>

        <div class="sv-filters reveal" role="tablist" aria-label="Filter specialties">
            <?php foreach ($svFilters as $key => $label): ?>
                <button type="button" class="sv-filter <?= $key === 'all' ? 'is-active' : '' ?>" data-sv-filter="<?= e($key) ?>" role="tab" aria-selected="<?= $key === 'all' ? 'true' : 'false' ?>"><?= e($label) ?></button>
            <?php endforeach; ?>
        </div>

        <!-- All: photo mosaic -->
        <div class="sv-mosaic" data-sv-mosaic>
            <a href="/find-a-doctor/general-physician" class="sv-tile sv-t-gp reveal">
                <img class="sv-photo" src="/assets/img/services/general-physician.webp" alt="" width="711" height="522" loading="lazy">
                <span class="sv-gp-copy">
                    <span class="sv-badge">Most Requested</span>
                    <strong class="sv-gp-title">General<br>Physician</strong>
                    <span class="sv-gp-line">First point of care for everyday health needs.</span>
                    <span class="sv-gp-btn">Book Now <?= $svIc('arrow') ?></span>
                </span>
            </a>
            <a href="/find-a-doctor/cardiologist" class="sv-tile sv-t-cardio reveal">
                <span class="sv-ic"><?= $svIc('heart') ?></span>
                <span class="sv-copy"><strong>Cardiology</strong><span>Complete heart care for a healthier life.</span></span>
                <img class="sv-photo" src="/assets/img/services/cardiology.webp" alt="" width="756" height="234" loading="lazy">
            </a>
            <?php foreach ($svTiles as [$slug, $title, $line, $icon, $photo, $cls]): ?>
                <a href="/find-a-doctor/<?= e($slug) ?>" class="sv-tile sv-t-light <?= e($cls) ?> reveal">
                    <span class="sv-ic"><?= $svIc($icon) ?></span>
                    <span class="sv-copy"><strong><?= e($title) ?></strong><span><?= $line ?></span></span>
                    <img class="sv-photo" src="/assets/img/services/<?= e($photo) ?>.webp" alt="" loading="lazy">
                </a>
            <?php endforeach; ?>
            <a href="/find-a-doctor" class="sv-tile sv-t-all reveal">
                <span class="sv-all-ic"><?= $svIc('arrow') ?></span>
                <strong>View All<br>30+ Specialties</strong>
            </a>
        </div>

        <!-- A filter: compact cards for that group -->
        <div class="sv-list" data-sv-list hidden>
            <?php foreach ($svAll as $slug => [$label, $line, $groups]): $g = explode(' ', $groups)[0]; ?>
                <a href="/find-a-doctor/<?= e($slug) ?>" class="sv-item" data-groups="<?= e($groups) ?>">
                    <img class="sv-item-ph" src="/assets/img/services/sp/<?= e($slug) ?>.webp" alt="" width="150" height="150" loading="lazy">
                    <span class="sv-item-ic"><?= $svIc($svSlugIcon[$slug] ?? $svGroupIcon[$g] ?? 'steth') ?></span>
                    <span class="sv-item-copy"><strong><?= e($label) ?></strong><span><?= e($line) ?></span></span>
                    <span class="sv-item-go"><?= $svIc('arrow') ?></span>
                </a>
            <?php endforeach; ?>
            <?php foreach ($svKids as [$href, $label, $line, $icon, $photo]): ?>
                <a href="<?= e($href) ?>" class="sv-item" data-groups="children">
                    <img class="sv-item-ph" src="/assets/img/services/sp/<?= e($photo) ?>.webp" alt="" width="150" height="150" loading="lazy">
                    <span class="sv-item-ic"><?= $svIc($icon) ?></span>
                    <span class="sv-item-copy"><strong><?= e($label) ?></strong><span><?= e($line) ?></span></span>
                    <span class="sv-item-go"><?= $svIc('arrow') ?></span>
                </a>
            <?php endforeach; ?>
            <a href="/find-a-doctor" class="sv-item sv-item-all" data-groups="medical">
                <span class="sv-all-ic"><?= $svIc('arrow') ?></span>
                <strong>View all 30+ specialties</strong>
            </a>
        </div>

        <div class="sv-banner reveal">
            <span class="sv-banner-ic"><?= $svIc('hospital') ?></span>
            <div class="sv-banner-copy">
                <h3>Everything works together</h3>
                <p>All specialties are connected under one seamless booking flow — find, compare and book verified doctors across India in seconds.</p>
            </div>
            <div class="sv-banner-cta">
                <a href="/find-a-doctor" class="sv-btn sv-btn-solid">Explore all specialties <?= $svIc('arrow') ?></a>
                <a href="/find-a-doctor" class="sv-btn sv-btn-ghost">Browse by city</a>
            </div>
        </div>
    </div>
</section>
<script>
    // Specialty filters: "All" shows the mosaic; any other shows that group's compact cards.
    (function () {
        var root = document.querySelector('[data-sv]');
        if (!root) return;
        var mosaic = root.querySelector('[data-sv-mosaic]'), list = root.querySelector('[data-sv-list]');
        var items = Array.prototype.slice.call(list.querySelectorAll('.sv-item'));
        root.querySelectorAll('[data-sv-filter]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var f = btn.getAttribute('data-sv-filter');
                root.querySelectorAll('[data-sv-filter]').forEach(function (b) {
                    var on = b === btn;
                    b.classList.toggle('is-active', on);
                    b.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                // Medical keeps the top photo tiles (GP, Cardiology, Dermatology, Neurology) above its cards.
                mosaic.hidden = f !== 'all' && f !== 'medical';
                mosaic.classList.toggle('is-med', f === 'medical');
                list.hidden = f === 'all';
                list.setAttribute('data-f', f);
                items.forEach(function (it) {
                    it.hidden = f === 'all' || (' ' + it.getAttribute('data-groups') + ' ').indexOf(' ' + f + ' ') < 0;
                });
            });
        });
    })();
</script>


<!-- ============ HOW BOOKING WORKS (patient) ============ -->
<!-- <section class="hp-how">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="eyebrow">For patients</span>
            <h2 class="h-section">Book in 60 seconds. No call centre.</h2>
        </div>
        <div class="hp-steps">
            <?php foreach (
                [
                    ['1', 'Search', 'Pick your city and specialty, or just type a name. See verified doctors with real fees.'],
                    ['2', 'Request a slot', 'Tap book. You instantly get a WhatsApp/SMS confirming your request — and the clinic\'s number, just in case.'],
                    ['3', 'Doctor confirms', 'The clinic confirms on their side. You get a final confirmation. Zero phone-tag.'],
                ] as [$n, $t, $d]
            ): ?>
                <div class="hp-step reveal">
                    <div class="hp-step-n"><?= e($n) ?></div>
                    <div class="hp-step-t"><?= e($t) ?></div>
                    <div class="hp-step-d"><?= e($d) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="hp-how-cta reveal">
            <a href="/find-a-doctor" class="btn btn-primary btn-lg">Find your doctor →</a>
        </div>
    </div>
</section> -->

<section class="ZanduBanner" aria-label="Zandu Care and Kama Ayurveda">
  <img src="\assets\img\hero\ZKfinal.webp"
       alt="ZanduCare: Ayurvedic Care for a Healthier, Happier You. Kama Ayurveda: Pure Ayurvedic Beauty and Wellness for Radiant Skin and Healthy You.">

  <a class="zandu-hit zandu-btn" href="https://tjzuh.com/g/kuf1h0omej8a1ad3ccfe8e0c33410e/" aria-label="Explore ZanduCare" target="_blank"></a>
  <a class="kama-hit kama-btn" href="https://tjzuh.com/g/yqewe0ii4c8a1ad3ccfe238bfeb32d/" aria-label="Discover Kama Ayurveda" target="_blank"></a>

  <h2 class="ZanduSr">Zandu Care: Ayurvedic Care for a Healthier, Happier You. Boost Immunity, Reduce Stress, Increase Energy.</h2>
  <h2 class="KamaSr">Kama Ayurveda: Pure Ayurvedic Beauty and Wellness for Radiant Skin and Healthy You.</h2>
</section>

<?php
// "Book in 60 seconds" — patient booking explainer (styles: assets/css/booking.css).
$bkIc = static function (string $n): string {
    $p = [
        'user'   => '<circle cx="12" cy="8" r="4" fill="currentColor" stroke="none"/><path d="M4 21a8 8 0 0 1 16 0z" fill="currentColor" stroke="none"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
        'cal'    => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'check'  => '<circle cx="12" cy="12" r="8.5"/><path d="M8.3 12.3l2.6 2.6 4.8-5.3"/>',
        'phone'  => '<path d="M5 4h3.5l1.5 4-2 1.5a11 11 0 0 0 6.5 6.5l1.5-2 4 1.5V19a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/><path d="M15 3.5a5.5 5.5 0 0 1 5.5 5.5M15 7a2 2 0 0 1 2 2"/>',
        'bolt'   => '<path d="M13 2L4 14h7l-1 8 9-12h-7z" fill="currentColor"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'clinic' => '<rect x="4" y="6" width="16" height="15" rx="1.5"/><path d="M9 21v-4h6v4M12 9v4M10 11h4M8 6V3h8v3"/>',
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'play'   => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l5.5-3.5z" fill="currentColor"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
};
?>
<section class="bk-section" id="how-booking-works">
    <div class="wrap">
        <div class="bk-grid">
            <div class="bk-copy reveal">
                <p class="bk-pill"><?= $bkIc('user') ?>For patients</p>
                <h2 class="bk-title">Book in <span>60 seconds.</span><br>No call centre.</h2>
                <p class="bk-sub">eClinicPro makes appointment booking simple, fast and hassle-free for every patient.</p>
                <ol class="bk-steps">
                    <?php foreach ([
                        ['search', 'Search',          'Search city, specialty or doctor name; verified doctors with real fees.'],
                        ['cal',    'Request a slot',  'Pick date & time; instant request confirmation via WhatsApp/SMS.'],
                        ['check',  'Doctor confirms', 'Clinic confirms, final confirmation, zero phone-tag.'],
                    ] as $i => [$ic, $t, $d]): ?>
                        <li>
                            <span class="bk-num"><?= sprintf('%02d', $i + 1) ?></span>
                            <span class="bk-step-ic"><?= $bkIc($ic) ?></span>
                            <span class="bk-step-t"><strong><?= e($t) ?></strong><?= e($d) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <div class="bk-visual reveal">
                <img src="/assets/img/booking/phone-scene.webp" alt="Booking an appointment with a verified doctor on the eClinicPro app" width="766" height="660" loading="lazy">
            </div>
        </div>

        <ul class="bk-feats reveal">
            <?php foreach ([
                ['phone',  'No Calls',          'Book without any phone calls.'],
                ['bolt',   'Instant & Easy',    'Request a slot in just a few clicks.'],
                ['shield', 'Secure & Private',  'Your health data is safe and confidential.'],
                ['clinic', 'Trusted Clinics',   'Book with verified and reliable clinics.'],
            ] as [$ic, $t, $d]): ?>
                <li><span class="bk-feat-ic"><?= $bkIc($ic) ?></span><span><strong><?= e($t) ?></strong><?= e($d) ?></span></li>
            <?php endforeach; ?>
        </ul>

        <div class="bk-ctas reveal">
            <a href="/find-a-doctor" class="bk-btn bk-btn-primary">Find your doctor <?= $bkIc('arrow') ?></a>
            <span class="bk-ctas-sep" aria-hidden="true"></span>
            <a href="/for-patients" class="bk-btn bk-btn-ghost"><?= $bkIc('play') ?>How it works</a>
        </div>
        <p class="bk-facts reveal">
            <span><strong>Free</strong> for patients</span>
            <span><strong>76,750+</strong> verified doctors</span>
            <span><strong>30+</strong> specialties</span>
        </p>
    </div>
</section>


<?php
// Line icons shared by the three sections below (24×24, stroke = currentColor).
$csIc = static function (string $n): string {
    $p = [
        'records'  => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="11.5" r="2"/><path d="M8.5 17a3.5 3.5 0 0 1 7 0"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M7.5 14h.01M12 14h.01M16.5 14h.01M7.5 17.5h.01M12 17.5h.01"/>',
        'rx'       => '<path d="M6 20V4h5.5a4 4 0 0 1 0 8H6M10.5 12l8.5 9M19 13l-8 8"/>',
        'bill'     => '<path d="M5 3h14v18l-2.5-1.5L14 21l-2-1.5L10 21l-2.5-1.5L5 21z"/><path d="M9 7h6M9 10h6M13 7c2.5 0 2.5 6-4 6l4 4"/>',
        'whatsapp' => '<path d="M3.5 20.5l1.3-4.1A8.5 8.5 0 1 1 8.1 19.4z"/><path d="M9 8.3c0 3.6 3 6.7 6.6 6.7l1-1.6-2-1-1 .8a6 6 0 0 1-2.8-2.8l.8-1-1-2z"/>',
        'reports'  => '<path d="M4 20h16M6.5 17v1M10.5 14v4M14.5 11v7M18.5 7v11"/><path d="M5 12l5-4.5 3 2.5L19 4.5M15.5 4.5H19V8"/>',
        'laptop'   => '<rect x="4" y="5" width="16" height="11" rx="1.5"/><path d="M2 19h20"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'cloud'    => '<path d="M7 18.5a4.5 4.5 0 0 1-.6-9 6 6 0 0 1 11.4 1.5A4 4 0 0 1 17 18.5z"/><path d="M9.5 14l2 2 3.5-3.5"/>',
        'follow'   => '<path d="M20 11a8 8 0 0 0-14.7-4M4 3.5V7.5h4M4 13a8 8 0 0 0 14.7 4M20 20.5v-4h-4"/>',
        'invoice'  => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7"/>',
        'cross'    => '<path d="M9 3.5h6v5.5h5.5v6H15v5.5H9V15H3.5V9H9z"/>',
        'users'    => '<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5a6 6 0 0 1 12 0M16 4.8a3.2 3.2 0 0 1 0 6.4M18 14a5.5 5.5 0 0 1 3 5.5"/>',
        'rupee'    => '<path d="M7 4h10M7 8.5h10M10 4c4.5 0 4.5 9-3 9l7 7"/>',
        'bell'     => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4z"/><path d="M10 21h4"/>',
        'home'     => '<path d="M4 11l8-7 8 7v9H4z"/><path d="M10 20v-5h4v5"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'play'     => '<circle cx="12" cy="12" r="9"/><path d="M10 8.5v7l5.5-3.5z" fill="currentColor"/>',
        'phone'    => '<path d="M5 4h3.5l1.5 4-2 1.5a11 11 0 0 0 6.5 6.5l1.5-2 4 1.5V19a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'video'    => '<rect x="3" y="6.5" width="12.5" height="11" rx="2"/><path d="M15.5 10.5l5.5-3v9l-5.5-3z"/>',
        'back'     => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'more'     => '<path d="M12 5h.01M12 12h.01M12 19h.01" stroke-width="3"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
};
?>
<!-- ============ CLINIC MANAGEMENT SOFTWARE — connected-workflow hub ============ -->
<section class="cw-section" id="clinic-software">
    <div class="wrap cw-grid">
        <div class="cw-copy reveal">
            <p class="cs-eyebrow">Clinic management software</p>
            <h2 class="cs-title">One clinic. <span>Every workflow connected.</span></h2>
            <p class="cs-lede">From the first appointment to the final invoice, eClinicPro brings your daily clinic operations together in one simple system.</p>
            <ul class="cw-points">
                <?php foreach ([
                    ['laptop', 'One System',        'Access anytime, from any browser'],
                    ['shield', 'Secure & Reliable', 'Your clinic data, kept safe'],
                    ['cloud',  'Easy to Use',       'For doctors and staff'],
                ] as [$ic, $t, $d]): ?>
                    <li><span class="cw-pt-ic"><?= $csIc($ic) ?></span><span><strong><?= e($t) ?></strong><?= e($d) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="cw-hub reveal" role="img" aria-label="eClinicPro connects patient records, appointments and queue, e-prescriptions, billing and GST, WhatsApp and SMS, and reports and analytics">
            <svg class="cw-lines" viewBox="0 0 100 100" aria-hidden="true">
                <circle cx="50" cy="50" r="37.5" />
                <?php for ($i = 0; $i < 6; $i++): $a = deg2rad(-90 + 60 * $i); ?>
                    <line x1="<?= round(50 + 19 * cos($a), 2) ?>" y1="<?= round(50 + 19 * sin($a), 2) ?>" x2="<?= round(50 + 26 * cos($a), 2) ?>" y2="<?= round(50 + 26 * sin($a), 2) ?>" />
                <?php endfor; ?>
            </svg>
            <div class="cw-core"><img src="/assets/img/home/cw-logo.webp" alt="eClinicPro" width="480" height="160" loading="lazy"></div>
            <?php foreach ([
                ['records',  'Patient Records'],
                ['calendar', 'Appointments & Queue'],
                ['rx',       'e‑Prescriptions'],
                ['billing',  'Billing & GST'],
                ['whatsapp', 'WhatsApp + SMS'],
                ['reports',  'Reports & Analytics'],
            ] as $i => [$ic, $t]):
                $a = deg2rad(-90 + 60 * $i); ?>
                <div class="cw-node" style="left:<?= round(50 + 37.5 * cos($a), 2) ?>%;top:<?= round(50 + 37.5 * sin($a), 2) ?>%;--cw-delay:<?= $i * 0.4 ?>s"><span class="cw-pulse" aria-hidden="true"></span><?= $ic === 'reports' ? $csIc($ic) : '<img src="/assets/img/home/cw-' . e($ic) . '.webp" alt="" loading="lazy">' ?><span><?= e($t) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ============ FOR DOCTORS (SaaS) ============ -->
<section class="dk-section" id="for-doctors">
    <div class="wrap dk-grid">
        <div class="dk-copy reveal">
            <p class="cs-eyebrow">For doctors</p>
            <h2 class="cs-title dk-title">The clinic software <span>doctors actually love.</span></h2>
            <p class="cs-lede">Run your practice from one calm dashboard — appointments, patient records, prescriptions, billing and follow-ups. All the essentials, organised and easy to use.</p>
            <div class="dk-ctas">
                <a href="<?= e(ecp_portal_url('/register')) ?>" class="dk-btn dk-btn-primary">Start your clinic – Free <?= $csIc('arrow') ?></a>
                <a href="/product-tour" class="dk-btn dk-btn-ghost">See a 2-min walkthrough <?= $csIc('play') ?></a>
            </div>
            <p class="dk-fine"><?= ecp_trial_offer_active() ? 'Christmas Offer: free till 15 Jan 2027' : '30-day free trial' ?> · No credit card · Your data stays yours.</p>
            <ul class="dk-feats">
                <?php foreach ([
                    ['calendar', 'Online Bookings',     'Let patients book appointments from your public profile.'],
                    ['records',  'Patient Records',     'Complete, secure and searchable patient history.'],
                    ['rx',       'Prescriptions',       'Create and share digital prescriptions in seconds.'],
                    ['invoice',  'Billing & Invoices',  'Generate GST-ready invoices in seconds. Print or PDF.'],
                    ['follow',   'Follow-ups',          'Due and overdue patients in one calm list.'],
                    ['reports',  'Reports',             'Track revenue, top diagnoses and patient trends.'],
                ] as [$ic, $t, $d]): ?>
                    <li><span class="dk-feat-ic"><?= $csIc($ic) ?></span><span><strong><?= e($t) ?></strong><?= e($d) ?></span></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Product preview: eClinicPro dashboard on laptop + phone. -->
        <div class="dk-visual dk-visual-img reveal">
            <img src="/assets/img/home/dk-dashboard.webp" width="1460" height="953" loading="lazy" decoding="async"
                 alt="eClinicPro clinic dashboard on a laptop and phone, showing today's appointments, queue status and completed visits">
        </div>
    </div>
</section>

<!-- ============ PATIENT COMMUNICATION — WhatsApp first, SMS fallback ============ -->
<section class="pc-section">
    <div class="wrap pc-grid">
        <div class="pc-visual reveal" aria-hidden="true">
            <div class="pc-chat">
                <div class="pc-chat-h">
                    <?= $csIc('back') ?>
                    <span class="pc-chat-logo"><?= $csIc('cross') ?></span>
                    <span class="pc-chat-name"><strong>eClinicPro <i><?= $csIc('check') ?></i></strong>Business Account</span>
                    <span class="pc-chat-acts"><?= $csIc('phone') ?><?= $csIc('video') ?><?= $csIc('more') ?></span>
                </div>
                <div class="pc-chat-body">
                    <div class="pc-chip"><?= $csIc('calendar') ?>Your appointment reminder</div>
                    <div class="pc-msg">
                        <b>Sunrise Clinic</b>
                        Hi Priya, your appointment with Dr. Sharma is confirmed for <strong>Tue, 24 Nov at 11:00 AM.</strong>
                        <time>10:17 AM</time>
                    </div>
                    <div class="pc-msg pc-file">
                        <span class="pc-pdf">PDF</span>
                        <span><strong>Rx_Priya_24Nov.pdf</strong>Prescription · 245 KB</span>
                        <time>10:18 AM</time>
                    </div>
                    <div class="pc-msg pc-out">Confirmed, thank you! 🙏<time>10:20 AM <?= $csIc('check') ?></time></div>
                </div>
            </div>
            <span class="pc-wa-badge"><?= $csIc('whatsapp') ?></span>
        </div>

        <div class="pc-copy reveal">
            <p class="cs-eyebrow">Patient communication</p>
            <h2 class="cs-title pc-title">WhatsApp first. SMS as backup. <span>Never a missed message.</span></h2>
            <p class="cs-lede">Appointment confirmations, reminders, prescriptions and every visit follow-up — keeping you and your patients in sync, the way they prefer. If a WhatsApp message can't be delivered, it falls back to SMS.</p>
            <ul class="pc-list">
                <li>Booking confirmations &amp; reminders that patients notice</li>
                <li>Prescriptions delivered as a PDF, with your name and clinic on it</li>
                <li>Follow-up nudges, sent at sensible hours only</li>
                <li>Smart cost controls — daily and monthly sending caps</li>
            </ul>
            <p class="pc-fine">100 WhatsApp prescriptions a month are included in your plan. Patients can reply STOP anytime, and we honour it.</p>
        </div>
    </div>
</section>

<!-- ============ PRICING TEASER (single plan, real facts) ============ -->
<?php
$plOffer     = ecp_trial_offer_active();
$plOfferDate = date('j M Y', strtotime(ECP_TRIAL_OFFER_UNTIL));   // e.g. 31 Dec 2026
$plOfferDay  = date('j M', strtotime(ECP_TRIAL_OFFER_UNTIL));     // e.g. 31 Dec
$plIc = static function (string $n): string {
    $p = [
        'clinic'   => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21v-5h6v5M12 6.5v4M10 8.5h4"/>',
        'users'    => '<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5a6 6 0 0 1 12 0M16 4.8a3.2 3.2 0 0 1 0 6.4M18 14a5.5 5.5 0 0 1 3 5.5"/>',
        'shield'   => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'invoice'  => '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 12h7M9 16h7"/>',
        'records'  => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M12 8v6M9 11h6M9 18h6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4M7.5 14h.01M12 14h.01M16.5 14h.01M7.5 17.5h.01M12 17.5h.01"/>',
        'whatsapp' => '<path d="M3.5 20.5l1.3-4.1A8.5 8.5 0 1 1 8.1 19.4z"/><path d="M9 8.3c0 3.6 3 6.7 6.6 6.7l1-1.6-2-1-1 .8a6 6 0 0 1-2.8-2.8l.8-1-1-2z"/>',
        'badge'    => '<path d="M12 2.5l2.4 1.8 3-.1.9 2.9 2.4 1.8-1 2.8 1 2.8-2.4 1.8-.9 2.9-3-.1L12 21.5l-2.4-1.8-3 .1-.9-2.9-2.4-1.8 1-2.8-1-2.8 2.4-1.8.9-2.9 3 .1z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'crown'    => '<path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z" fill="currentColor"/>',
        'nocard'   => '<rect x="2.5" y="5.5" width="19" height="13" rx="2"/><path d="M2.5 10h19M3 3l18 18"/>',
        'bolt'     => '<path d="M13 2L4 14h7l-1 8 9-12h-7z" fill="currentColor"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
};
?>
<section class="pl-section" id="pricing">
    <div class="wrap">
        <div class="pl-head reveal">
            <h2 class="pl-title">One plan. <span>Everything</span> to run your clinic.</h2>
            <p class="pl-sub">No tiers, no per-seat games, no surprise upsells.<br>
                <?php if ($plOffer): ?>
                    Sign up today and use everything <strong>free till <?= e($plOfferDate) ?> — no card.</strong>
                <?php else: ?>
                    Try free for <strong>30 days — no card.</strong>
                <?php endif; ?>
            </p>
        </div>

        <div class="pl-grid">
            <ul class="pl-cards reveal">
                <?php foreach ([
                    ['clinic',   '500+ Clinics Using',       'Trusted by clinics across India'],
                    ['records',  'Patient Records',          'Store & manage everything securely'],
                    ['users',    '50,000+ Patients Managed', 'Manage patient data with complete ease'],
                    ['calendar', 'Appointments',             'Walk-in, bookings & smart scheduling'],
                    ['shield',   '99.9% Uptime',             'Reliable, secure & always available'],
                    ['whatsapp', 'WhatsApp Reminders',       'Automated alerts reduce no-shows'],
                    ['invoice',  'GST Billing',              'GST-ready invoicing & reports'],
                    ['badge',    '100% GST Ready',           'Compliant billing, invoices & reports'],
                ] as [$ic, $t, $d]): ?>
                    <li><span class="pl-card-ic"><?= $plIc($ic) ?></span><span><strong><?= e($t) ?></strong><?= e($d) ?></span></li>
                <?php endforeach; ?>
            </ul>

            <div class="pl-plan reveal">
                <span class="pl-ribbon">Most<br>Popular</span>
                <div class="pl-plan-top"><?= $plIc('crown') ?>Standard — Everything included</div>
                <div class="pl-plan-body">
                    <div class="pl-price"><span class="pl-sym">₹</span><?= number_format(ecp_standard_plan()['monthly']) ?><span class="pl-per">/month</span></div>
                    <p class="pl-gst">+ 18% GST at checkout</p>
                    <ul class="pl-feats">
                        <?php foreach ([
                            'Patient records, visits & prescriptions',
                            'Appointments & walk-in queue',
                            'Billing & invoicing (GST-ready)',
                            'WhatsApp + SMS messaging built in',
                            'Specialty-aware forms (50+ specialties)',
                            'Public doctor profile on eclinicpro.com',
                            'Unlimited patients & staff users',
                            'Reports, follow-ups & analytics',
                        ] as $f): ?>
                            <li><span class="pl-tick"><?= $plIc('check') ?></span><?= e($f) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="<?= e(ecp_portal_url('/register')) ?>" class="pl-cta"><?= $plOffer ? 'Start free till ' . e($plOfferDay) : 'Start free trial' ?> <?= $plIc('arrow') ?></a>
                    <div class="pl-trust">
                        <span><?= $plIc('nocard') ?>No credit card</span>
                        <span><?= $plIc('calendar') ?>Cancel anytime</span>
                        <span><?= $plIc('bolt') ?>Setup in minutes</span>
                    </div>
                    <a href="/pricing" class="pl-more">See full pricing &amp; FAQ <?= $plIc('arrow') ?></a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ============ FAQ (split: patients + doctors) ============ -->
<?php
$faqPatients = [
    ['Is it free for patients?', 'Yes — searching and booking doctors on eclinicpro.com is completely free. You only pay the doctor\'s consultation fee, which is shown upfront on every profile.'],
    ['How does booking work?', 'Pick a doctor, request a slot, and you instantly get a WhatsApp/SMS with the clinic\'s number. The clinic confirms on their side and you get a final confirmation — no phone-tag.'],
    ['Do I need to create an account to book?', 'No password needed. You just verify your phone with a one-time OTP. After that you can see your bookings and history in your patient panel anytime.'],
    ['Are the doctors verified?', 'Yes. Every listed doctor is verified by our team before they appear in the directory, and claimed profiles are confirmed against the clinic.'],
    ['What if I need to cancel or the slot is wrong?', 'You always get the clinic\'s direct number with your booking, so you can call to reschedule. The doctor can also confirm or suggest a different time.'],
    ['Which cities and specialities are covered?', 'We\'re live across India with 50+ specialties — from general physicians and dentists to homeopaths, dermatologists, physiotherapists and more.'],
];
$faqDoctors = [
    ['What does it cost?', 'One monthly plan: ' . ecp_plan_price_label() . ' (GST added at checkout). Everything to run a clinic is included, with a ' . ($plOffer ? 'free trial till ' . $plOfferDate : '30-day free trial') . ' and no card required.'],
    ['Is WhatsApp/SMS an extra add-on?', 'No. Every plan includes 100 WhatsApp prescriptions a month: finish the visit and the patient gets the prescription PDF with your name and clinic on it. Booking confirmations and reminders go out on WhatsApp, with SMS as a backup. Patient doesn\'t use WhatsApp? Print the prescription instead, or do both in one click. Need more in a busy month? Buy a top-up pack from your panel — packs never expire and come with a GST invoice.'],
    ['Will patients actually find me?', 'Yes. Your public profile on eclinicpro.com\'s directory is included, so patients searching your city and specialty can discover and book you directly.'],
    ['Is my clinic and patient data secure?', 'Records are encrypted at rest and in transit, with per-clinic isolation and audit logging. You can export everything as PDF or JSON anytime.'],
    ['Can I claim a profile that\'s already listed?', 'Yes. If your clinic is already in the directory, claim it from your profile page — once verified you control your listing, availability and bookings.'],
    ['Does it fit my specialty?', 'The visit screen adapts to your specialty (homeopathy case-taking, dental charting, pediatric growth, derma photos, and more) so you\'re not fighting a generic form.'],
];
?>
<section id="faq" class="gk-section" x-data="{ open: null }">
    <div class="wrap">
        <div class="gk-head reveal">
            <p class="gk-eyebrow">Questions</p>
            <h2 class="gk-title">Good to know.</h2>
            <p class="gk-sub">Quick answers to common questions for patients and doctors.</p>
        </div>
        <div class="gk-cols">
            <?php foreach ([
                ['p', 'For Patients', 'Common queries about booking, access and care.', 'faq-patient', $faqPatients],
                ['d', 'For Doctors',  'Common queries about setup, features and security.', 'faq-doctor', $faqDoctors],
            ] as [$pre, $h, $hs, $img, $items]): ?>
                <div class="gk-col reveal">
                    <div class="gk-col-h">
                        <img src="/assets/img/home/<?= $img ?>.webp" alt="" width="56" height="56" loading="lazy">
                        <div><h3><?= e($h) ?></h3><p><?= e($hs) ?></p></div>
                    </div>
                    <div class="gk-list">
                        <?php foreach ($items as $i => [$q, $a]): $k = $pre . $i; ?>
                            <div class="gk-item" :class="open === '<?= $k ?>' && 'open'">
                                <button type="button" class="gk-q" @click="open = open === '<?= $k ?>' ? null : '<?= $k ?>'" :aria-expanded="open === '<?= $k ?>'">
                                    <span><?= e($q) ?></span><i class="gk-plus" aria-hidden="true"></i>
                                </button>
                                <div class="gk-a" x-show="open === '<?= $k ?>'" x-collapse x-cloak><?= e($a) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<script>
    /* ─────────────────────────────────────────
       SCROLL-REVEAL (IntersectionObserver)
    ───────────────────────────────────────── */
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.08
        }
    );

    // Observe static reveal elements (header, tabs, banner)
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

</script>


<?php require __DIR__ . '/partials/footer.php'; ?>