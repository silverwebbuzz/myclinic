<?php
// =====================================================================
// cervical-cancer.php — STATIC awareness campaign page.
//
//   URL: /cervical-cancer  (clean URL handled by .htaccess)
//
// Public health awareness page for Cervical Cancer. Content is grounded in
// two source documents (document/seeds/): the official PIB note on India's
// 28-Feb-2026 HPV Vaccination Campaign, and a patient-facing Gujarati
// awareness guide. Sections: figures & facts (PIB/GLOBOCAN), prevention,
// the screening TESTS (Pap smear / LBC / HPV DNA — with Indian costs and an
// age-wise schedule), the 2026 Government campaign, and an FAQ accordion.
// It closes with a city-aware list of gynecologists pulled from
// directory_doctors and a "search more" CTA into /find-a-doctor.
//
// SEO: header.php supplies canonical + OG/Twitter + Organization JSON-LD.
// This page adds MedicalWebPage + FAQPage JSON-LD (rich results) via
// $extraHead. Page styles live in assets/css/cervical-cancer.css (scoped to
// .cv) and photos in assets/img/cervical/.
//
// NOTE: do NOT run the clean-URL router here — this page IS a dispatch
// target (/cervical-cancer -> this file).
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/cervical_doctors.php';

// ---- City-aware gynecologist block -----------------------------------
$ccCity    = ecp_cervical_pick_city();                       // e.g. "Ahmedabad" or null
$ccDoctors = $ccCity ? ecp_cervical_gynecologists($ccCity, 8) : [];
$ccCities  = ecp_cervical_cities();                            // options for the city picker
$ccCitySlug = $ccCity ? ecp_slug_for_city($ccCity) : '';
$ccSearchMoreUrl = $ccCitySlug
  ? '/find-a-doctor/gynecologist-in-' . $ccCitySlug
  : '/find-a-doctor';

// ---- FAQ content (single source — rendered AND fed to JSON-LD) --------
// cat: about | screening | vaccine | general (used by FAQ filters UI)
$ccFaqs = [
  [
    'cat' => 'about',
    'q' => 'What is cervical cancer and what causes it?',
    'a' => 'Cervical cancer forms in the cervix — the lower part of the uterus that connects to the vagina. Its main cause is persistent infection with the Human Papillomavirus (HPV), the most common sexually transmitted infection. HPV is extremely common — by age 50 most women will have had it at some point — and in most people the body’s immunity clears it on its own, usually within about two years. Only when a high-risk infection stays for many years can it slowly turn into cancer. High-risk types 16 and 18 alone account for more than 80% of cervical cancer cases in India.',
  ],
  [
    'cat' => 'about',
    'q' => 'How common is cervical cancer in India?',
    'a' => 'It is the second most common cancer among Indian women, with over 1,20,000 new cases and nearly 80,000 deaths every year (GLOBOCAN 2022). India accounts for about 25% of the world’s cervical cancer deaths — one in every five women globally who suffers from cervical cancer is from India. Yet it is the only cancer that can be prevented by a vaccine if given in time.',
  ],
  [
    'cat' => 'about',
    'q' => 'Can cervical cancer be prevented?',
    'a' => 'Yes — it is one of the most preventable cancers. Prevention rests on three steps: (1) the HPV vaccine, ideally given to girls aged 9–14 before any exposure; (2) regular screening (Pap smear or HPV DNA test) from age 30, which finds abnormal cells before they ever become cancer; and (3) treating any pre-cancerous changes early. Together, vaccination plus screening can prevent the large majority of cases.',
  ],
  [
    'cat' => 'about',
    'q' => 'How long does cervical cancer take to develop?',
    'a' => 'It develops slowly. According to the WHO, it usually takes 15–20 years for abnormal cells to turn into cancer (about 5–10 years in women with weakened immunity, such as untreated HIV). This long window is exactly why screening works so well — a Pap smear or HPV test can catch the warning changes many years before cancer forms, when they are easy to treat.',
  ],
  [
    'cat' => 'about',
    'q' => 'What are the early warning signs?',
    'a' => 'In the early stage there are usually no symptoms — which is why screening matters. As it progresses you may notice: bleeding between periods, bleeding after intercourse, bleeding after menopause, foul-smelling or unusual vaginal discharge, persistent pelvic (lower abdomen) pain, pain during intercourse, or back/leg pain. As the disease advances, signs can include swelling in the legs, and unexplained weight loss, fatigue or loss of appetite. These signs are not proof of cancer, but if you notice any of them, see a gynecologist immediately.',
  ],
  [
    'cat' => 'about',
    'q' => 'Who is at higher risk?',
    'a' => 'Risk is higher with: HPV infection, smoking, long-standing HPV infection, weak immunity, never getting a Pap smear or HPV test, unprotected sex, and starting sexual activity at a very young age.',
  ],
  [
    'cat' => 'about',
    'q' => 'How is cervical cancer treated, and can it be cured?',
    'a' => 'Yes — when found early, cervical cancer is highly treatable with good long-term survival. Pre-cancerous changes caught by screening are usually removed in a simple day procedure (such as cryotherapy/thermal ablation, LEEP/LLETZ, or a cone biopsy) before they ever become cancer. If invasive cancer has formed, a specialist team plans treatment based on the stage — this may involve surgery, radiotherapy, chemotherapy, and newer targeted or immunotherapy, along with supportive care. The earlier it is caught, the simpler and more effective the treatment.',
  ],
  [
    'cat' => 'screening',
    'q' => 'What screening tests are available, and do they hurt?',
    'a' => 'The main tests are the Pap smear (finds early abnormal cell changes in the cervix), Liquid Based Cytology (LBC), and the HPV DNA test (detects the virus itself). A Pap smear is done by a gynecologist in about 5–10 minutes using a small brush to collect a few cells from the cervix, which are then checked in a lab. It does not hurt — you may feel only mild discomfort for a few seconds. These tests can spot abnormal cells many years before cancer develops.',
  ],
  // [
  //   'cat' => 'screening',
  //   'q' => 'How much do the tests cost in India?',
  //   'a' => 'Costs are indicative only and vary by city and lab — please confirm with your provider. As a rough guide: a Pap smear starts from around ₹500, Liquid Based Cytology (LBC) from around ₹1,200, and a combined Pap + HPV DNA test from around ₹2,000. They are available at private hospitals, gynecologist clinics, reputed laboratories, and government / civil hospitals.',
  // ],
  [
    'cat' => 'vaccine',
    'q' => 'What is India’s HPV Vaccination Campaign launched in 2026?',
    'a' => 'On 28 February 2026, the Prime Minister launched a nationwide HPV Vaccination Programme at Ajmer, Rajasthan. It offers the Gardasil-4 vaccine free of cost at government facilities to about 1.15 crore girls aged 14 across all States and UTs (girls turning 15 within 90 days of launch are also eligible). A single dose of Gardasil-4 is 93–100% effective against the HPV types that cause cervical cancer. With this, India joins over 160 countries with HPV vaccination in their national immunisation schedules.',
  ],
  // [
  //   'cat' => 'vaccine',
  //   'q' => 'Who should get the HPV vaccine and how many doses?',
  //   'a' => 'The vaccine works best given before any sexual activity begins. By age: girls 9–14 years need 2 doses (the second after 6 months); ages 15–45 need 3 doses (at 0, 1–2, and 6 months). It is given as an injection in the arm. Even after vaccination, regular Pap smears are still important.',
  // ],
  // [
  //   'cat' => 'vaccine',
  //   'q' => 'Can adults or already sexually active women still get the vaccine?',
  //   'a' => 'Yes. The vaccine is most effective before exposure to HPV, but women aged 15–45 can still benefit and may be advised the vaccine on a doctor’s recommendation (as a 3-dose schedule). It will not treat an existing infection, but it can still protect against HPV types you have not yet encountered. Talk to your gynecologist about whether it is right for you.',
  // ],
  [
    'cat' => 'general',
    'q' => 'If I have had the HPV vaccine, do I still need screening?',
    'a' => 'Yes — this is very important. The HPV vaccine does not cover every cancer-causing HPV type, so regular Pap smears or HPV DNA tests are still needed even after vaccination. Vaccination and screening work together: the vaccine prevents most infections, and screening catches anything the vaccine does not. From age 30, continue with a Pap smear every 3 years or an HPV DNA test every 5 years.',
  ],
  // [
  //   'cat' => 'vaccine',
  //   'q' => 'Which HPV vaccines are available in India and at what cost?',
  //   'a' => 'Three vaccines are commonly available in the private market. Prices are approximate and vary by clinic: Cervavac (made by India’s Serum Institute, protects against 4 HPV types) from around ₹1,500 per dose; Gardasil-4 (4 types) from around ₹3,500; and Gardasil-9 (9 types, broadest protection) from around ₹9,000. The 2026 government campaign provides Gardasil-4 free for 14-year-old girls at government facilities.',
  // ],
  // [
  //   'cat' => 'vaccine',
  //   'q' => 'Is the HPV vaccine safe, and who should not take it?',
  //   'a' => 'HPV vaccines are among the most extensively studied vaccines globally, with over 500 million doses given worldwide since 2006. Under the campaign, girls are observed for 30 minutes after vaccination. It should not be given during moderate/severe illness (wait until recovery), to anyone with a known yeast allergy or prior allergic reaction to a vaccine, or during pregnancy. If pregnancy occurs after the first dose, the remaining doses can be taken after delivery.',
  // ],
];

// =====================================================================
// SEO — page meta + structured data (MedicalWebPage + FAQPage)
// =====================================================================
$pageTitle = 'Cervical Cancer in India: HPV Vaccine & Screening | eClinicPro';
$metaDesc  = 'Cervical cancer is preventable. Understand the figures & facts, India’s 2026 HPV vaccination campaign, the screening tests (Pap smear, LBC, HPV DNA) with costs, an age-wise prevention schedule, FAQs, and find a gynecologist near you.';
$activePage = '';
$ogType = 'article';
$hideFinalCta = true; // we provide our own campaign CTA

$canonicalForLd = ecp_site_url('/cervical-cancer');

// FAQPage JSON-LD built from the same $ccFaqs array.
$faqLd = [
  '@context' => 'https://schema.org',
  '@type'    => 'FAQPage',
  'mainEntity' => array_map(static function (array $f): array {
    return [
      '@type' => 'Question',
      'name'  => $f['q'],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ];
  }, $ccFaqs),
];

$webPageLd = [
  '@context' => 'https://schema.org',
  '@type'    => 'MedicalWebPage',
  'name'     => 'Cervical Cancer Awareness',
  'url'      => $canonicalForLd,
  'description' => $metaDesc,
  'about'    => [
    '@type' => 'MedicalCondition',
    'name'  => 'Cervical Cancer',
    'cause' => ['@type' => 'MedicalCause', 'name' => 'Human Papillomavirus (HPV) infection'],
    'possibleTreatment' => ['@type' => 'MedicalTherapy', 'name' => 'HPV Vaccination'],
    'typicalTest' => [
      ['@type' => 'MedicalTest', 'name' => 'Pap smear'],
      ['@type' => 'MedicalTest', 'name' => 'Liquid Based Cytology (LBC)'],
      ['@type' => 'MedicalTest', 'name' => 'HPV DNA test'],
    ],
  ],
  'audience' => ['@type' => 'PeopleAudience', 'audienceType' => 'Women'],
  'lastReviewed' => date('Y-m-d'),
];

$jsonFlags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT;

ob_start(); ?>
<script type="application/ld+json">
  <?= json_encode($webPageLd, $jsonFlags) ?>
</script>
<script type="application/ld+json">
  <?= json_encode($faqLd, $jsonFlags) ?>
</script>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:wght@700&display=swap">
<link rel="stylesheet" href="/assets/css/cervical-cancer.css?v=<?= @filemtime(__DIR__ . '/assets/css/cervical-cancer.css') ?: 1 ?>">
<?php
$extraHead = ob_get_clean();
require __DIR__ . '/partials/header.php';

/** Line icons used on this page (drawn in currentColor). */
$ccIcon = static function (string $name): string {
  $paths = [
    'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'check'   => '<path d="M4 12.5l5 5L20 6.5"/>',
    'play'    => '<circle cx="12" cy="12" r="9.5"/><path d="M10 8.5l5.5 3.5-5.5 3.5z"/>',
    'chev'    => '<path d="M6 9l6 6 6-6"/>',
    'uterus'  => '<path d="M8 7.5c1.200-1.500 6.800-1.500 8 0 .6 3-1.800 5-2 8V21h-4v-5.500c-.2-3-2.600-5-2-8z"/><path d="M8 8C6 5.500 2.500 5.500 2.500 9.500M16 8c2-2.500 5.500-2.500 5.500 1.500"/><circle cx="3.500" cy="11.500" r="1.700"/><circle cx="20.500" cy="11.500" r="1.700"/>',
    'cells'   => '<circle cx="14.500" cy="7.500" r="4.700"/><circle cx="7" cy="15.500" r="4.200"/><circle cx="17.500" cy="17.500" r="3"/><circle cx="14.500" cy="7.500" r="1"/><circle cx="7" cy="15.500" r="1"/>',
    'virus'   => '<circle cx="12" cy="12" r="5.500"/><path d="M12 6.500V2.500M12 21.500v-4M6.500 12h-4M21.500 12h-4M8.100 8.100L5.300 5.300M18.700 18.700l-2.800-2.800M8.100 15.900l-2.800 2.800M18.700 5.300l-2.800 2.800M10.700 2.500h2.600M10.700 21.500h2.600M2.500 10.700v2.600M21.500 10.700v2.600"/><circle cx="10.300" cy="10.800" r=".7"/><circle cx="13.800" cy="11.300" r=".7"/><circle cx="11.500" cy="14" r=".7"/>',
    'viruses' => '<circle cx="9" cy="15" r="4"/><path d="M9 11V8.500M9 21.500V19M5 15H2.500M15.500 15H13M6.200 12.200l-1.800-1.800M13.600 19.600l-1.800-1.800M6.200 17.800l-1.800 1.800M13.600 10.400l-1.800 1.800"/><circle cx="18" cy="6" r="2.200"/><path d="M18 3.800V2M18 10V8.200M15.800 6H14M22 6h-1.800"/>',
    'cell'    => '<circle cx="12" cy="12" r="9" fill="#f5b5a8"/><circle cx="12" cy="12" r="3" fill="#c76a5a"/><path d="M7 8h.01M16.500 8.500h.01M8 16.500h.01M16 16h.01M12 5.500h.01"/>',
    'cancer'  => '<path d="M12 2.800c2.200-.8 3.500 1.700 5.500 2s3.600 2.300 2.800 4.300.9 3.700.3 5.600-3.100 2-4.200 3.700-3.400 3-5.200 1.900-3.700-.3-5-2 .1-3.800-1.400-5.400-1.400-4.200.5-5.400S7 4.800 8.500 4 10.600 3.300 12 2.800z" fill="#eb9488"/><path d="M12 8l1.600 1.200 2 .3-.3 2 .9 1.800-1.800.9-1 1.700-1.800-.8-2 .2-.1-2-1.300-1.500 1.500-1.300.4-1.900z" fill="#a8453a"/>',
    'syringe' => '<path d="M18 2.500L21.500 6M19.700 4.300l-3 3M14 5l5 5M15.300 6.300L6.500 15v2.500H9l8.700-8.800M6.500 17.500L2.500 21.500M10 11.500l1.500 1.500M12.500 9l1.500 1.500"/>',
    'scope'   => '<path d="M10 3.500l4 1.500-3 8-4-1.500zM11 2l4 1.500M14 7.500a6.500 6.500 0 0 1 1 12M4 20.500h16M6 16h7"/>',
    'dna'     => '<path d="M7 2.500c0 7 10 12 10 19M17 2.500c0 7-10 12-10 19M8 6h8M8 18h8M10 9h4M10 15h4"/>',
    'vial'    => '<path d="M8 2.500h8v3.500H8zM9 6v2c-2 1-3 2-3 4v7.500a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V12c0-2-1-3-3-4V6"/><path d="M6 12.500h12v5H6M9 15h5"/>',
  ];
  return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
};
?>
<main class="cv">

<section class="cv-hero">
  <div class="cv-hero-text">
    <span class="cv-kick">Health education • Cervical cancer awareness</span>
    <h1>Up to 93% of Cervical Cancer is Preventable. Early detection saves lives.</h1>
    <p>Understand the facts, screening schedules and vaccines. Most cervical cancer can be prevented, and when it is caught early it is highly treatable. Empower yourself and your loved ones.</p>
    <div class="cv-ctas">
      <a class="cv-btn is-main" href="#find-doctor">Find a Gynecologist Near You <?= $ccIcon('arrow') ?></a>
      <a class="cv-btn" href="#tests">Explore Screening Tests (Pap, HPV)</a>
    </div>
    <div class="cv-trust">
      <span><?= $ccIcon('check') ?> Based on WHO, CDC &amp; Government of India sources</span>
      <button type="button" id="cv-video-open"><?= $ccIcon('play') ?> Watch the video</button>
    </div>
  </div>
  <figure class="cv-hero-pic">
    <img src="/assets/img/cervical/hero.webp" width="1280" height="1022" alt="A gynecologist listening to a patient and taking notes" fetchpriority="high">
    <figcaption>Early Detection = <strong>Over 90% Survival Rate</strong><small>5-year survival, cancer still in the cervix (US data)</small></figcaption>
  </figure>
</section>

<section id="what">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">The basics</span>
      <h2>What is Cervical Cancer?</h2>
      <p>Understanding the cervix, cellular changes, and the primary cause</p>
    </div>
    <div class="cv-what">
      <figure class="cv-anat">
        <img src="/assets/img/cervical/anatomy.webp" width="1000" height="775" alt="Diagram of the uterus, cervix, transformation zone and vaginal canal" loading="lazy">
        <span style="left:67%;top:2.500%">Uterus</span>
        <span style="right:70.500%;top:58.500%;text-align:right">Cervix<small>(Lower part of uterus)</small></span>
        <span style="left:67%;top:60.500%">Transformation Zone<small>(where cells change)</small></span>
        <span style="left:67%;top:80.500%">Vaginal Canal</span>
      </figure>
      <ul class="cv-cards">
        <li><?= $ccIcon('uterus') ?><div><h3>Where It Forms</h3><p>In the cervix: the lower, narrow part of the uterus that opens into the vagina. It usually develops slowly, over 15–20 years.</p></div></li>
        <li><?= $ccIcon('cells') ?><div><h3>Main Types</h3><p>Squamous cell carcinoma (up to 90% of cases). Most of the rest are adenocarcinoma, which starts in gland cells.</p></div></li>
        <li><?= $ccIcon('virus') ?><div><h3>The Primary Cause (HPV)</h3><p>Persistent infection with high-risk Human Papillomavirus. HPV types 16 &amp; 18 cause more than 80% of cases in India.</p></div></li>
      </ul>
    </div>
  </div>
</section>

<section class="cv-how" id="how">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">How it starts</span>
      <h2>How Cervical Cancer Develops: Timeline of Progression</h2>
      <p>A slow journey, usually over 15 to 20 years, offering vital windows for early intervention.</p>
    </div>
    <ol class="cv-line">
      <li style="--c:#dcbfa4"><div class="cv-dot"><?= $ccIcon('virus') ?></div><h3>HPV Infection</h3><p>Exposure to a high-risk type. The body clears about 9 in 10 HPV infections within 2 years.</p></li>
      <li style="--c:#dcb79c"><div class="cv-dot"><?= $ccIcon('viruses') ?></div><h3>Persistent Infection</h3><p>In some women the virus stays for years, causing subtle cell changes in the cervix.</p></li>
      <li style="--c:#d19a85"><div class="cv-dot"><?= $ccIcon('cell') ?></div><h3>Pre-Cancer (CIN 1/2/3)</h3><p>Abnormal cells that are not yet cancer. Screening finds them, and they can be treated.</p></li>
      <li style="--c:#b4604f"><div class="cv-dot"><?= $ccIcon('cancer') ?></div><h3>Cervical Cancer</h3><p>Untreated, cells can grow into deeper tissue, usually after 15–20 years.</p></li>
    </ol>
    <p class="cv-note">With weakened immunity, such as untreated HIV, this can take only 5–10 years. Source: WHO, CDC.</p>
  </div>
</section>

<section class="cv-risk" id="risk">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">Risk factors &amp; age groups</span>
      <h2>Risk Factors &amp; Who is Most Vulnerable</h2>
      <p>What raises the risk, and how to stay protected at each age</p>
    </div>
    <div class="cv-two">
      <div class="cv-panel">
        <h3>Risk Factor Profiles</h3>
        <ol class="cv-bars">
          <?php foreach ([
            ['High-Risk HPV 16 & 18', 'More than 80% of cervical cancers in India are linked to these two types.', 'Main cause', 100],
            ['Lack of Routine Screening', 'Without screening, early cell changes go unnoticed and untreated.', 'Major', 75],
            ['Immunocompromised Health', 'Women living with HIV are 6 times more likely to develop it.', 'Major', 75],
            ['Early Exposure & Pregnancies', 'Linked to a young age at first pregnancy and a higher number of births.', 'Adds to risk', 45],
            ['Secondary Factors', 'Smoking, other sexually transmitted infections and hormonal contraceptive use.', 'Adds to risk', 45],
          ] as $i => [$rName, $rText, $rLevel, $rWidth]): ?>
          <li>
            <h4><i><?= sprintf('%02d', $i + 1) ?> •</i> <?= e($rName) ?> <em><?= e($rLevel) ?></em></h4>
            <p><?= e($rText) ?></p>
            <div class="cv-bar" aria-hidden="true"><span style="width:<?= $rWidth ?>%"></span></div>
          </li>
          <?php endforeach; ?>
        </ol>
        <p class="cv-note">Bars are a simple guide to importance, not measured percentages.</p>
      </div>
      <div class="cv-panel">
        <h3>Life-Stage Protection Guide</h3>
        <ol class="cv-ages">
          <li><i><?= $ccIcon('syringe') ?></i><div><h4>Age 9–14 — Primary HPV Vaccination</h4><b>1 or 2 doses, as your doctor or the programme advises</b><p>Works best before any exposure to the virus.</p></div></li>
          <li><i><?= $ccIcon('syringe') ?></i><div><h4>Age 15–26 — Catch-up Vaccination</h4><b>If not vaccinated earlier</b><p>Still worthwhile. Ask your gynecologist about the right schedule.</p></div></li>
          <li><i><?= $ccIcon('scope') ?></i><div><h4>Age 30–65 — Routine Pap Smear</h4><b>Every 3 years</b><p>A cell check that detects early abnormal changes in the cervix.</p></div></li>
          <li><i><?= $ccIcon('dna') ?></i><div><h4>Age 30–65 — HPV DNA Screening</h4><b>Every 5 years, instead of a 3-yearly Pap smear</b><p>Looks for the high-risk virus itself, before cells change.</p></div></li>
        </ol>
        <p class="cv-note">Women living with HIV should start screening at 25 (WHO). Your doctor may suggest a different schedule for you.</p>
      </div>
    </div>
  </div>
</section>

<section id="treatment">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">If something is found</span>
      <h2>Clinical Treatment Pathways</h2>
      <p>Tailored care pathways from detection to recovery</p>
    </div>
    <div class="cv-two">
      <article class="cv-treat">
        <h3><i>01 •</i> Pre-Cancer Care</h3>
        <p class="cv-tag">Preventing Progression • Highly Effective</p>
        <p>Removing abnormal cells before cancer develops</p>
        <ul>
          <li>Cryotherapy (freezing abnormal cervical cells)</li>
          <li>LEEP (Loop Electrosurgical Excision Procedure)</li>
          <li>Conization (removal of a small cone-shaped piece of tissue)</li>
        </ul>
        <img src="/assets/img/cervical/precancer.webp" width="874" height="476" alt="A doctor explaining a diagram of the uterus to a patient" loading="lazy">
      </article>
      <article class="cv-treat is-inv">
        <h3><i>02 •</i> Invasive Cancer Care</h3>
        <p class="cv-tag">Comprehensive Oncology Management</p>
        <p>Targeting invasive cancer through specialized care</p>
        <ul>
          <li>Surgery (hysterectomy, trachelectomy)</li>
          <li>Radiation therapy (external beam &amp; brachytherapy)</li>
          <li>Chemotherapy, targeted therapy &amp; immunotherapy</li>
        </ul>
        <img src="/assets/img/cervical/invasive.webp" width="874" height="476" alt="A team of specialists discussing a treatment plan" loading="lazy">
      </article>
    </div>
  </div>
</section>

<section class="cv-stats" id="facts">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">India statistics</span>
      <h2>Cervical Cancer in India: The National Burden</h2>
      <p>India accounts for more than one-fifth of global cervical cancer deaths</p>
    </div>
    <ul class="cv-nums">
      <li><strong>1,23,900+</strong>New Diagnoses Annually<small>in India</small></li>
      <li><strong>77,300+</strong>Deaths Every Year<small>about 1 woman every 7 minutes</small></li>
      <li><strong>#2</strong>Most Frequent Cancer<small>among Indian women aged 15–44</small></li>
      <li><strong>&lt; 10%</strong>National Screening Coverage<small>Urgent need for routine testing</small></li>
    </ul>
    <p class="cv-note">Source: ICO/IARC HPV Information Centre, India report (GLOBOCAN 2020 estimates)</p>
  </div>
</section>

<section id="prevention">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">Prevention</span>
      <h2>The 3-Step Protection Strategy</h2>
    </div>
    <ol class="cv-three cv-steps">
      <li style="--c:#e6d8c3"><h3><i>01</i> Vaccinate</h3><p>The HPV vaccine protects against the virus types that cause most cervical cancers. It works best at age 9–14.</p></li>
      <li style="--c:#e6bfa9"><h3><i>02</i> Screen</h3><p>From age 30, a Pap smear or HPV DNA test finds abnormal cells years before cancer forms, even if you are vaccinated.</p></li>
      <li style="--c:#cf8a75"><h3><i>03</i> Treat early</h3><p>Changes found early are simple to treat. Don’t wait for symptoms, because they often appear late.</p></li>
    </ol>
  </div>
</section>

<section class="cv-cream" id="tests">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">Screening tests</span>
      <h2>Recommended Screening Tests &amp; Cost Guide</h2>
    </div>
    <div class="cv-three">
      <article class="cv-test"><?= $ccIcon('vial') ?><h3>Pap Smear Test</h3><p>Every 3 years from age 30</p><p>A soft brush collects a few cells from the cervix. It takes 5–10 minutes, with only mild discomfort.</p><strong>₹600 – ₹1,200</strong></article>
      <article class="cv-test"><?= $ccIcon('vial') ?><h3>Liquid Based Cytology (LBC)</h3><p>An advanced form of the Pap smear</p><p>Cells are preserved in liquid, giving the lab a clearer sample to check.</p><strong>₹1,200 – ₹2,000</strong></article>
      <article class="cv-test"><?= $ccIcon('vial') ?><h3>HPV DNA Test</h3><p>Every 5 years from age 30</p><p>Detects the high-risk HPV virus itself, before it has caused cell changes.</p><strong>₹2,500 – ₹4,000</strong></article>
    </div>
    <p class="cv-note">Prices are indicative and vary by city, lab and package. Please confirm with your provider.</p>
  </div>
</section>

<section id="schedule">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">By age</span>
      <h2>Age-Wise Prevention Schedule</h2>
    </div>
    <ol class="cv-ageline">
      <li style="--c:#f7f3ea"><h3>9–14 years</h3><p><b>HPV vaccine</b>Best protection, before exposure</p></li>
      <li style="--c:#f0e7d6"><h3>15–26 years</h3><p><b>Catch-up vaccine</b>If not vaccinated earlier</p></li>
      <li style="--c:#e6dfca"><h3>27–45 years</h3><p><b>Vaccine on advice</b>Ask your doctor if it will help you</p></li>
      <li style="--c:#d3dbc5"><h3>30–65 years</h3><p><b>Regular screening</b>Pap smear every 3 years or HPV DNA test every 5 years</p></li>
      <li style="--c:#bccbb6"><h3>After 65 years</h3><p><b>Screening may stop</b>If the last 10 years of reports were normal</p></li>
    </ol>
    <div class="cv-vax">
      <h3>HPV vaccine prices in India</h3>
      <div><b>Cervavac: from ~₹1,500 / dose</b>4 HPV types, made in India</div>
      <div><b>Gardasil 4: from ~₹3,500 / dose</b>4 HPV types, free in the govt. campaign</div>
      <div><b>Gardasil 9: from ~₹9,000 / dose</b>9 HPV types, broadest protection</div>
    </div>
    <p class="cv-note">Vaccine prices are indicative and vary by clinic. The HPV vaccine should not be taken during pregnancy.</p>

    <div class="cv-gov" id="government">
      <div>
        <span class="cv-kick">Government vaccination campaign</span>
        <h2>Government of India National HPV Vaccination Drive</h2>
        <ul>
          <li>Launched on 28 February 2026, offering a free Gardasil-4 dose to about 1.15 crore girls aged 14 across India.</li>
          <li>Register on the U-WIN platform, through a health worker, or walk in to a government health facility.</li>
          <li>Given where a medical officer is present, with 30 minutes of observation after the dose.</li>
        </ul>
        <p class="cv-note">Source: Press Information Bureau (PIB), 28 Feb 2026. Ask your nearest government facility about current availability.</p>
      </div>
      <img src="/assets/img/cervical/vaccination.webp" width="998" height="564" alt="A mother and daughter talking with a doctor about the HPV vaccine" loading="lazy">
    </div>
  </div>
</section>

<section class="cv-cream" id="faq">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">Questions answered</span>
      <h2>Frequently Asked Questions</h2>
    </div>
    <div class="cv-tabs" role="group" aria-label="Filter questions by topic">
      <?php foreach (['all' => 'All', 'about' => 'About Cervical Cancer', 'vaccine' => 'HPV Vaccination', 'screening' => 'Screening Tests', 'general' => 'After Vaccination'] as $k => $label): ?>
      <button type="button" data-cat="<?= $k ?>" aria-pressed="<?= $k === 'all' ? 'true' : 'false' ?>"><?= e($label) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="cv-faq">
      <?php foreach ($ccFaqs as $i => $f): ?>
      <details data-cat="<?= e($f['cat']) ?>"<?= $i === 0 ? ' open' : '' ?>>
        <summary><?= e($f['q']) ?> <?= $ccIcon('chev') ?></summary>
        <p><?= e($f['a']) ?></p>
      </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="find-doctor">
  <div class="wrap">
    <div class="cv-head">
      <span class="cv-kick">Take the next step</span>
      <h2>Gynecologists<?= $ccCity ? ' in ' . e($ccCity) : '' ?></h2>
      <p>Talk to a gynecologist about screening or vaccination.</p>
    </div>
    <?php if ($ccDoctors): ?>
    <div class="cv-docs">
      <?php foreach ($ccDoctors as $d): ?>
      <article class="cv-doc">
        <h3><?= e($d['name']) ?></h3>
        <p>Gynecologist<?= $d['area'] !== '' ? ' · ' . e($d['area']) : ($d['city'] !== '' ? ' · ' . e($d['city']) : '') ?>
          <?php if ($d['rating'] !== null && $d['rating'] > 0): ?><br>★ <?= e(number_format($d['rating'], 1)) ?><?= $d['reviews'] > 0 ? ' (' . (int) $d['reviews'] . ' reviews)' : '' ?><?php endif; ?></p>
        <div>
          <a href="<?= e($d['profile_url']) ?>">View profile</a>
          <?php if ($d['gmaps_url'] !== ''): ?><a href="<?= e($d['gmaps_url']) ?>" target="_blank" rel="noopener nofollow">Location</a><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="cv-more"><a class="cv-btn" href="<?= e($ccSearchMoreUrl) ?>">Search more gynecologists<?= $ccCity ? ' in ' . e($ccCity) : '' ?> <?= $ccIcon('arrow') ?></a></p>
  </div>
</section>

<section class="cv-cta">
  <div class="wrap">
    <h2>Take Control of Your Health Today. Schedule a Screening or Consultation.</h2>
    <?php if ($ccCities): ?>
    <form action="/cervical-cancer#find-doctor" method="get">
      <select name="city" aria-label="Your city" required>
        <option value="">Select your city</option>
        <?php foreach ($ccCities as $c): ?><option<?= $c === $ccCity && isset($_GET['city']) ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
      </select>
      <button class="cv-btn is-main">Find a Gynecologist <?= $ccIcon('arrow') ?></button>
    </form>
    <?php else: ?>
    <div class="cv-ctas"><a class="cv-btn is-main" href="/find-a-doctor">Find a Gynecologist <?= $ccIcon('arrow') ?></a></div>
    <?php endif; ?>
    <div class="cv-trust"><span><?= $ccIcon('check') ?> Based on WHO, CDC &amp; Government of India sources</span></div>
  </div>
  <img src="/assets/img/cervical/cta.webp" alt="" loading="lazy">
</section>

<section class="cv-refs" id="references">
  <div class="wrap"><div>
    <h2>References &amp; Sources</h2>
    <ol>
      <li>World Health Organization: <a href="https://www.who.int/news-room/fact-sheets/detail/cervical-cancer" target="_blank" rel="noopener nofollow">Cervical cancer fact sheet</a></li>
      <li>CDC: <a href="https://archive.cdc.gov/www_cdc_gov/vitalsigns/cervical-cancer/index.html" target="_blank" rel="noopener nofollow">Vital Signs, “up to 93% of cervical cancers are preventable”</a> and <a href="https://www.cdc.gov/hpv/about/index.html" target="_blank" rel="noopener nofollow">About HPV</a></li>
      <li>National Cancer Institute (USA): <a href="https://www.cancer.gov/types/cervical" target="_blank" rel="noopener nofollow">Cervical cancer</a> and <a href="https://seer.cancer.gov/statfacts/html/cervix.html" target="_blank" rel="noopener nofollow">SEER survival statistics</a></li>
      <li>ICO/IARC HPV Information Centre: <a href="https://hpvcentre.net/statistics/reports/IND_FS.pdf" target="_blank" rel="noopener nofollow">India fact sheet (PDF)</a></li>
      <li>Press Information Bureau, Government of India: <a href="https://www.pib.gov.in/PressReleasePage.aspx?PRID=2233632&amp;reg=3&amp;lang=1" target="_blank" rel="noopener nofollow">Cervical Cancer Vaccination Campaign Launched (28 Feb 2026)</a></li>
      <li>GAVI, the Vaccine Alliance: <a href="https://www.gavi.org/news/media-room/gavi-and-government-india-establish-new-partnership-protect-millions-children-2026" target="_blank" rel="noopener nofollow">Partnership with the Government of India</a></li>
      <li>National Library of Medicine: <a href="https://pmc.ncbi.nlm.nih.gov/articles/PMC12702179/" target="_blank" rel="noopener nofollow">Research on cervical cancer in India</a></li>
    </ol>
    <p>This page is for general awareness and education only and is not medical advice. Figures and costs may change over time. Always consult a qualified doctor for diagnosis, screening and treatment decisions.</p>
  </div></div>
</section>

<dialog class="cv-video" id="cv-video" aria-label="Cervical cancer awareness video"><div></div><button type="button">Close video</button></dialog>
</main>
<script>
(function () {
  var tabs = document.querySelectorAll('.cv-tabs button'), items = document.querySelectorAll('.cv-faq details');
  tabs.forEach(function (b) {
    b.addEventListener('click', function () {
      tabs.forEach(function (t) { t.setAttribute('aria-pressed', t === b); });
      items.forEach(function (d) { d.hidden = b.dataset.cat !== 'all' && d.dataset.cat !== b.dataset.cat; });
    });
  });
  // The YouTube player only loads when asked for, and is removed on close so sound stops.
  var dlg = document.getElementById('cv-video'), box = dlg.querySelector('div');
  document.getElementById('cv-video-open').addEventListener('click', function () {
    box.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/X9ix-GQOX3U?rel=0&autoplay=1" title="Cervical Cancer Awareness video" allow="autoplay; encrypted-media; picture-in-picture" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
    dlg.showModal();
  });
  dlg.querySelector('button').addEventListener('click', function () { dlg.close(); });
  dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
  dlg.addEventListener('close', function () { box.innerHTML = ''; });
})();
</script>
<?php require __DIR__ . '/partials/footer.php'; ?>
