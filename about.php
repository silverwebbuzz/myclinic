<?php
// =====================================================================
// about.php — public "About eClinicPro" page (/about).
//
// Facts only: everything here is backed by another public page (terms,
// privacy, for-patients, corporate, affiliate disclosure) or by how the
// product works. Do NOT add team names, founding dates, customer numbers,
// awards or "every doctor is verified": the directory also lists doctors
// who haven't joined. Only the city is shown, not the street address.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle    = 'About eClinicPro — who we are and how we work';
$metaDesc     = 'eClinicPro is a brand of Silver Webbuzz Private Limited, Ahmedabad. We help people in India find doctors and help clinics run their day.';
$activePage   = 'about';
$canonicalUrl = ecp_site_url('/about');

// [icon, title, text, url, link text]
$aboutDo = [
    ['patients', 'For patients',
        'Search for doctors and clinics by city and specialty, and send a booking request online. A free account keeps your bookings, family profiles, prescriptions and lab reports together.',
        '/for-patients', 'See what patients get'],
    ['doctors', 'For doctors and clinics',
        'One system for patient records, appointments and the walk-in queue, prescriptions, GST billing, follow-ups and reports.',
        '/clinic-management-software', 'See the clinic software'],
    ['wellness', 'Wellness Hub',
        'Healthy recipes, exercises, everyday tips and videos from Health Creators, plus free health camps and events by city.',
        '/wellness', 'Explore the Wellness Hub'],
    ['companies', 'For companies',
        'Tools to plan and track workplace health checks. Employers see fitness for work, while the doctor keeps the medical details.',
        '/corporate', 'See the company tools'],
];

// [title, text (trusted HTML, no user input)]
$aboutHow = [
    ['We check posts before they go live',
        'Our team reviews every Wellness Hub post, camp and event before publishing it. We don’t accept posts that claim to cure a disease or tell people to stop their medicine. Visitors can also report a camp or event listing to us.'],
    ['A Verified badge has to be earned',
        'On the Wellness Hub, we show a Verified Doctor or Verified Organisation badge only after checking registration details. A listing in our doctor directory is not a badge, and some listed doctors haven’t joined eClinicPro yet.'],
    ['We explain how we earn money',
        'Clinics pay for our software, and Health Creators can pay for extra posts. Some product links can also earn us a commission, as explained in our <a href="/affiliate-disclosure">affiliate disclosure</a>.'],
    ['We take health information seriously',
        'Read how we protect records on our <a href="/security">security page</a>, and how we use personal information in our <a href="/privacy-policy">privacy policy</a>.'],
];

$aboutCss = '/assets/css/about.css?v=' . filemtime(__DIR__ . '/assets/css/about.css');

$aboutSchema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'AboutPage',
    'name'        => 'About eClinicPro',
    'url'         => $canonicalUrl,
    'description' => $metaDesc,
    'mainEntity'  => [
        '@type'     => 'Organization',
        'name'      => 'eClinicPro',
        'legalName' => 'Silver Webbuzz Private Limited',
        'url'       => ecp_site_url('/'),
        'logo'      => ecp_site_url('/assets/img/logos/logo.png'),
        'email'     => 'hello@eclinicpro.com',
        'telephone' => '+91 99980 10029',
        'address'   => [
            '@type'           => 'PostalAddress',
            'addressLocality' => 'Ahmedabad',
            'addressRegion'   => 'Gujarat',
            'addressCountry'  => 'IN',
        ],
    ],
];

require __DIR__ . '/partials/header.php';
?>
<script type="application/ld+json"><?= json_encode($aboutSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>

<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= e($aboutCss) ?>">
<script type="application/ld+json"><?= json_encode($aboutSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>

<?php
$ic = [
  'mail'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>',
  'phone' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>',
  'pin'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>',
  'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/><path d="m8 12.5 3 3 5-6"/></svg>',
  'cal'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 10h17M8 3v4m8-4v4"/></svg>',
  'alert' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/><path d="M12 7.5v5.500M12 16.5v.01"/></svg>',
  'arrow' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>',
];
?>
<main class="ab">
  <section class="ab-hero">
    <div class="wrap ab-hero-grid">
      <div class="ab-copy">
        <span class="ab-pill">About eClinicPro</span>
        <h1>About eClinicPro</h1>
        <p class="ab-lede">We help people in India find doctors and look after their health, and we give clinics one simple system to run their day.</p>
        <p class="ab-text">Patients and clinics deal with the same appointments, prescriptions and follow-ups, often on separate pieces of paper. We build tools that make those everyday jobs easier for both.</p>
      </div>
      <div class="ab-photo">
        <img src="/assets/img/about/hero.webp" alt="A doctor showing a patient her records on a tablet" width="1087" height="725">
        <span class="ab-chip ab-chip-a"><?= $ic['check'] ?>Digital Records</span>
        <span class="ab-chip ab-chip-b"><?= $ic['cal'] ?>Confirmed Appointment</span>
      </div>
    </div>

    <div class="wrap">
      <dl class="ab-facts" aria-label="Company details">
        <div><span><dt>Company Name:</dt><dd>Silver Webbuzz Private Limited</dd></span></div>
        <div><span><dt>Brand Name:</dt><dd>eClinicPro</dd></span></div>
        <div class="has-ic"><?= $ic['pin'] ?><span><dt>Registered Office:</dt><dd>Ahmedabad, Gujarat, India</dd></span></div>
        <div class="has-ic"><?= $ic['mail'] ?><span><dt>Email:</dt><dd><a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a></dd></span></div>
        <div class="has-ic"><?= $ic['phone'] ?><span><dt>Phone:</dt><dd><a href="tel:+919998010029">+91 99980 10029</a></dd></span></div>
      </dl>
    </div>
  </section>

  <section class="ab-sec">
    <div class="wrap">
      <span class="ab-eyebrow">What we do</span>
      <h2 class="ab-h2">Empowering healthcare across India</h2>
      <div class="ab-cards">
        <?php foreach ($aboutDo as [$key, $title, $text, $url, $cta]): ?>
          <a class="ab-card is-<?= e($key) ?>" href="<?= e($url) ?>" aria-label="<?= e($cta) ?>">
            <div class="ab-card-copy">
              <h3><?= e($title) ?></h3>
              <p><?= e($text) ?></p>
            </div>
            <div class="ab-card-img"><img src="/assets/img/about/<?= e($key) ?>.webp" alt="" loading="lazy"></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="ab-sec ab-alt">
    <div class="wrap">
      <span class="ab-eyebrow">How we work</span>
      <h2 class="ab-h2">Built on verification, transparency &amp; care</h2>
      <div class="ab-how">
        <?php foreach ($aboutHow as $n => [$title, $html]): ?>
          <div class="ab-how-item">
            <span class="ab-num"><?= sprintf('%02d', $n + 1) ?>.</span>
            <div>
              <h3><?= e($title) ?></h3>
              <p><?= $html ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="ab-note">
        <?= $ic['alert'] ?>
        <div>
          <h2>We’re not a hospital or a doctor</h2>
          <p>eClinicPro provides software and connects patients with clinics. Clinics set their own fees and timings, and the treating doctor makes all medical decisions. Information on our website is general and is not medical advice. <strong>In an emergency, contact your local emergency services.</strong> Read our <a href="/terms">terms</a> for details.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="ab-sec ab-last">
    <div class="wrap">
      <div class="ab-cta">
        <div class="ab-cta-copy">
          <h2>Have a question?</h2>
          <p>Patients, doctors, companies and partners are all welcome to write to us.</p>
          <a class="ab-btn" href="/contact">Contact us <?= $ic['arrow'] ?></a>
        </div>
        <div class="ab-cta-img"><img src="/assets/img/about/cta.webp" alt="The eClinicPro team meeting with a doctor" loading="lazy"></div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/partials/footer.php'; ?>
