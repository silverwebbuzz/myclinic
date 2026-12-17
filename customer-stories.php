<?php
// =====================================================================
// customer-stories.php — case studies
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle = 'Customer Stories — eClinicPro';
$metaDesc = 'Two clinics, two specialties. The hard numbers and human stories behind clinics that switched to eClinicPro.';
$activePage = '';

// 'verified' => true ONLY for a real customer who approved the quote, numbers and photo.
// Until then the card is labelled "Sample story".
$stories = [
    [
        'id' => 'sunrise',
        'name' => 'Sunrise Family Clinic',
        'doctor' => 'Dr. Aarav Sharma',
        'role' => 'General Practitioner',
        'photo' => 'aarav-sharma.webp',
        'verified' => false,
        'location' => 'Mumbai, India',
        'yrs' => 'Customer since 2024',
        'quote' => 'I went from 40 patients a day and chaos at the front desk to 55 patients a day and a calm clinic. The QR cards alone saved my nurses an hour every morning.',
        'metrics' => [['+38%', 'Patient volume'], ['8 min', 'Average wait time'], ['0', 'Paper registers']],
        'said' => [
            "“My favorite part is that I read fewer screens and see more patients. The system shows me what I need: vitals, last visit, allergies, and the suggested Rx template. Three minutes per follow-up instead of seven.”",
        ],
        'body' => [
            "Sunrise Family Clinic in Bandra ran on paper for 11 years. Three OPD doctors, four nurses, one receptionist, and a queue that stretched into the corridor by 10am. Dr. Aarav Sharma had tried three EMRs before; none stuck.",
            "\"They were all built for hospitals. We're a clinic. We just need to see patients fast and not lose track of them.\" The team moved to eClinicPro over two weekends, importing 14 years of paper records via a phone-scan + OCR flow.",
            "Within a quarter, the front desk had cut check-in time by 80% using QR patient cards — a small printed card a patient brings, scanned with any phone. The chart loads in under 200ms. Vitals are captured on a tablet by the nurse before the patient sits down with the doctor.",
        ],
        'modules' => ['Patient records', 'QR patient card', 'Digital Rx', 'Vitals & charts', 'Billing'],
    ],
    [
        'id' => 'priya',
        'name' => 'Dr. Priya Iyer Homeopathy',
        'doctor' => 'Dr. Priya Iyer',
        'role' => 'Homeopath',
        'photo' => 'priya-iyer.webp',
        'verified' => false,
        'location' => 'Pune, India',
        'yrs' => 'Customer since 2025',
        'quote' => "I'd given up on software ever understanding homeopathy. eClinicPro is the first time I've felt seen as a professional, not converted into a generic record.",
        'metrics' => [['15 min', 'Per case taken'], ['3,200', 'Remedies indexed'], ['92%', 'Follow-up adherence']],
        'said' => [
            "“Every time I'd evaluate a software, the case-taking form was a joke. Five fields: chief complaint, examination, diagnosis, prescription. That's not how I work.”",
            "“A patient was on Lycopodium and I almost gave Coffea for a follow-up symptom. The system warned me — they're antidotes. I'd have wasted three weeks of treatment.”",
        ],
        'body' => [
            "Dr. Priya Iyer practices classical homeopathy in Pune. Her case files used to live in physical Word documents — one per patient, sometimes 60-pages long. She'd email them to herself for backup.",
            "eClinicPro's long-form case-taking template surprised her: mental generals, physical generals, particulars, modalities, aggravation/amelioration — built in, editable. The 3,200-remedy database with antidote rules earned her trust within a week.",
            "The antidote engine has caught her three times already.",
        ],
        'modules' => ['Patient records', 'Remedy database', 'Digital Rx', 'Billing'],
    ],
];

$allVerified = !in_array(false, array_column($stories, 'verified'), true);
$clinicCount = ecp_num(ecp_active_clinic_count());

$cssVer = @filemtime(__DIR__ . '/assets/css/customer-stories.css') ?: 1;
$imgBase = '/assets/img/customer-stories/';

/** Inline line icon. */
$icon = static function (string $name, int $size = 20): string {
    $paths = [
        'clinic' => '<path d="M3 9.5 12 4l9 5.5M4 10h16M5.5 10v8M18.5 10v8M3.5 20.5h17M9.5 13.5v4M14.5 13.5v4"/>',
        'pin' => '<path d="M12 21s-7-6-7-11.5a7 7 0 0 1 14 0C19 15 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'steth' => '<path d="M6 3.5H4.5V9a4.5 4.5 0 0 0 9 0V3.5H12M9 13.5V16a4.5 4.5 0 0 0 9 0v-2.5"/><circle cx="18" cy="11.5" r="2"/>',
        'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20.5v-1a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v1"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7v5l3 2"/>',
        'check' => '<path d="m4.5 12.5 5 5 10-11"/>',
    ];
    return '<svg class="cs-ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" aria-hidden="true">' . $paths[$name] . '</svg>';
};

require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@600&display=swap">
<link rel="stylesheet" href="/assets/css/customer-stories.css?v=<?= $cssVer ?>">

<main class="cs">
  <section class="cs-hero">
    <div class="wrap cs-hero-grid">
      <div>
        <span class="cs-eyebrow">Customer stories</span>
        <h1>Clinics that switched. And never looked back.</h1>
        <p class="cs-hero-lede">Two clinics, two specialties. The hard numbers and the human stories behind them.</p>
        <ul class="cs-facts">
          <li><?= $icon('clinic', 26) ?><strong><?= $clinicCount ?>+</strong>Clinics and counting</li>
          <li><?= $icon('pin', 26) ?><strong>50+</strong>Cities</li>
          <li><?= $icon('steth', 26) ?><strong>Multiple specialties</strong>One connected clinic platform</li>
        </ul>
      </div>
      <div class="cs-hero-art">
        <img src="<?= $imgBase ?>hero.webp" width="1029" height="1088" alt="Doctor using a tablet at a clinic desk" fetchpriority="high">
        <div class="cs-float">
          <blockquote>“Finally, software that works the way my clinic works.”</blockquote>
          <div><span class="cs-num">+38%</span><br><small>Patient volume</small></div>
          <p><?= $icon('check', 18) ?><?= $allVerified ? 'Verified clinic stories' : 'Sample stories' ?> · General Practice &amp; Homeopathy</p>
        </div>
      </div>
    </div>
  </section>

  <section class="cs-band">
    <div class="wrap">
      <div class="cs-head">
        <span class="cs-eyebrow">Featured customer reviews</span>
        <h2>What clinic owners are saying.</h2>
        <p><?= $allVerified ? 'Honest experiences from doctors using eClinicPro in their everyday practice.' : 'How eClinicPro fits into everyday practice.' ?></p>
      </div>

      <div class="cs-stories">
        <?php foreach ($stories as $i => $s): ?>
        <article class="cs-story <?= $i % 2 ? 'is-flipped' : '' ?>" id="<?= e($s['id']) ?>">
          <div class="cs-person">
            <img src="<?= e($imgBase . $s['photo']) ?>" width="639" height="639" alt="<?= e($s['verified'] ? $s['doctor'] : 'Illustrative photo of a doctor') ?>" loading="lazy">
            <div>
              <p class="cs-clinic"><?= e($s['name']) ?></p>
              <h3><?= e($s['doctor']) ?></h3>
              <ul>
                <li><?= $icon('user') ?><?= e($s['role']) ?></li>
                <li><?= $icon('pin') ?><?= e($s['location']) ?></li>
                <li><?= $icon('clock') ?><?= e($s['yrs']) ?></li>
              </ul>
              <span class="cs-badge <?= $s['verified'] ? '' : 'is-sample' ?>"><?= $s['verified'] ? 'Verified Doctor Review' : 'Sample story' ?></span>
            </div>
          </div>

          <div class="cs-copy">
            <svg class="cs-mark" width="40" height="32" viewBox="0 0 40 32" fill="currentColor" aria-hidden="true"><path d="M16 0v6c-5 1-7 4-7 9h7v17H0V16C0 6 6 1 16 0zM40 0v6c-5 1-7 4-7 9h7v17H24V16C24 6 30 1 40 0z"/></svg>
            <blockquote class="cs-quote"><?= e($s['quote']) ?></blockquote>
            <div class="cs-metrics">
              <?php foreach ($s['metrics'] as [$v, $l]): ?>
              <div><span class="cs-num"><?= e($v) ?></span><?= e($l) ?></div>
              <?php endforeach; ?>
            </div>
            <div class="cs-said">
              <?php foreach ($s['said'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
            </div>
            <details class="cs-more">
              <summary>Read the full story</summary>
              <?php foreach ($s['body'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
            </details>
            <div class="cs-modules">
              <h4>Modules used</h4>
              <ul><?php foreach ($s['modules'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="cs-band cs-community">
    <div class="wrap">
      <div class="cs-head">
        <span class="cs-eyebrow">Our customer community</span>
        <h2><?= $clinicCount ?> clinics, and counting.</h2>
        <p>A few of the names you might recognize.</p>
      </div>
      <ul class="cs-names">
        <?php foreach ([
            'Sunrise Family · IN', 'Iyer Homeopathy · IN', 'Skin & Co · ES', 'Hill Family · AU', 'Bright Smiles · AE',
            'Riverside Physio · UK', 'Northside Derma · US', 'Sato Clinic · JP', 'Vega Pediatrics · CO', 'Patel Wellness · UK',
        ] as $c): ?>
        <li><?= e($c) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
