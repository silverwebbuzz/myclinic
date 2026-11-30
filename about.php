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
    ['🔍', 'For patients',
        'Search for doctors and clinics by city and specialty, and send a booking request online. A free account keeps your bookings, family profiles, prescriptions and lab reports together.',
        '/for-patients', 'See what patients get'],
    ['🩺', 'For doctors and clinics',
        'One system for patient records, appointments and the walk-in queue, prescriptions, GST billing, follow-ups and reports.',
        '/clinic-management-software', 'See the clinic software'],
    ['🌿', 'Wellness Hub',
        'Healthy recipes, exercises, everyday tips and videos from Health Creators, plus free health camps and events by city.',
        '/wellness', 'Explore the Wellness Hub'],
    ['🏢', 'For companies',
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

<main class="ab">
  <section class="ab-hero">
    <div class="wrap ab-hero-grid">
      <div>
        <span class="eyebrow">About us</span>
        <h1>About eClinicPro</h1>
        <p class="ab-lede">We help people in India find doctors and look after their health, and we give clinics one simple system to run their day.</p>
        <p class="ab-text">Patients and clinics deal with the same appointments, prescriptions and follow-ups, often on separate pieces of paper. We build tools that make those everyday jobs easier for both.</p>
      </div>
      <aside class="ab-facts" aria-label="Company details">
        <h2>Company details</h2>
        <dl>
          <div><dt>Company</dt><dd>Silver Webbuzz Private Limited</dd></div>
          <div><dt>Brand</dt><dd>eClinicPro</dd></div>
          <div><dt>Registered office</dt><dd>Ahmedabad, Gujarat, India</dd></div>
          <div><dt>Email</dt><dd><a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a></dd></div>
          <div><dt>Phone</dt><dd><a href="tel:+919998010029">+91 99980 10029</a></dd></div>
        </dl>
      </aside>
    </div>
  </section>

  <section class="ab-sec">
    <div class="wrap">
      <h2 class="ab-h2">What we do</h2>
      <div class="ab-cards">
        <?php foreach ($aboutDo as [$icon, $title, $text, $url, $cta]): ?>
          <article class="ab-card">
            <span class="ab-ic" aria-hidden="true"><?= $icon ?></span>
            <h3><?= e($title) ?></h3>
            <p><?= e($text) ?></p>
            <a href="<?= e($url) ?>"><?= e($cta) ?> →</a>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="ab-sec ab-alt">
    <div class="wrap">
      <h2 class="ab-h2">How we work</h2>
      <div class="ab-how">
        <?php foreach ($aboutHow as [$title, $html]): ?>
          <div>
            <h3><?= e($title) ?></h3>
            <p><?= $html ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="ab-sec">
    <div class="wrap">
      <div class="ab-note">
        <h2>We’re not a hospital or a doctor</h2>
        <p>eClinicPro provides software and connects patients with clinics. Clinics set their own fees and timings, and the treating doctor makes all medical decisions. Information on our website is general and is not medical advice. <strong>In an emergency, contact your local emergency services.</strong> Read our <a href="/terms">terms</a> for details.</p>
      </div>

      <div class="ab-cta">
        <div>
          <h2>Have a question?</h2>
          <p>Patients, doctors, companies and partners are all welcome to write to us.</p>
        </div>
        <a class="btn btn-primary" href="/contact">Contact us</a>
      </div>
    </div>
  </section>
</main>

<style>
  /* styles.css pads bare section tags on phones; every block here sets its own.
     The 80px site header is fixed, so the hero's top padding has to clear it. */
  .ab { background: var(--bg); color: var(--ink); }
  .ab-hero { padding: 132px 0 56px; background: linear-gradient(180deg, var(--teal-50) 0%, var(--bg) 100%); }
  .ab-hero-grid { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 400px); gap: 56px; align-items: center; }
  .ab-hero h1 { font-size: clamp(34px, 5vw, 54px); font-weight: 300; letter-spacing: -1.2px; line-height: 1.08; margin: 10px 0 0; }
  .ab-lede { font-size: clamp(18px, 2vw, 21px); line-height: 1.5; color: var(--ink-2); margin: 18px 0 0; max-width: 620px; }
  .ab-text { font-size: 16px; line-height: 1.65; color: var(--mute); margin: 14px 0 0; max-width: 620px; }

  .ab-facts { background: #fff; border: 1px solid var(--line); border-radius: 18px; padding: 24px; }
  .ab-facts h2 { font-size: 17px; font-weight: 600; margin: 0 0 8px; }
  .ab-facts dl { margin: 0; }
  .ab-facts dl div { display: grid; grid-template-columns: 118px minmax(0, 1fr); gap: 12px; padding: 10px 0; border-top: 1px solid var(--line-2); font-size: 14.5px; line-height: 1.45; }
  .ab-facts dl div:first-child { border-top: 0; }
  .ab-facts dt { color: var(--mute); }
  .ab-facts dd { margin: 0; overflow-wrap: anywhere; }

  .ab-sec { padding: 56px 0; }
  .ab-alt { background: var(--bg-2); }
  .ab-h2 { font-size: clamp(25px, 3vw, 34px); font-weight: 500; letter-spacing: -.6px; margin: 0 0 24px; }
  .ab-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
  .ab-card { display: flex; flex-direction: column; border: 1px solid var(--line); border-radius: 16px; padding: 22px; background: #fff; }
  .ab-ic { font-size: 26px; line-height: 1; }
  .ab-card h3, .ab-how h3 { font-size: 17.5px; font-weight: 600; line-height: 1.35; margin: 0; }
  .ab-card h3 { margin-top: 14px; }
  .ab-card p, .ab-how p { font-size: 15px; line-height: 1.6; color: var(--mute); margin: 8px 0 0; }
  .ab-card a { margin-top: auto; padding-top: 16px; font-size: 14.5px; font-weight: 500; }
  .ab-how { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 32px 48px; }
  .ab-card a, .ab-how a, .ab-note a, .ab-facts a { color: var(--teal-700); }
  .ab-how a, .ab-note a { text-decoration: underline; }

  .ab-note { border: 1px solid #F3DFB5; background: #FFF8EB; border-radius: 16px; padding: 24px; }
  .ab-note h2 { font-size: 20px; font-weight: 600; margin: 0; }
  .ab-note p { font-size: 15.5px; line-height: 1.65; color: var(--ink-2); margin: 8px 0 0; max-width: 900px; }
  .ab-cta { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px; margin-top: 24px; padding: 26px 28px; border-radius: 18px; background: var(--teal-950); color: #fff; }
  .ab-cta h2 { font-size: 22px; font-weight: 600; margin: 0; color: #fff; }
  .ab-cta p { margin: 6px 0 0; font-size: 15px; color: rgba(255, 255, 255, .8); }

  @media (max-width: 1100px) { .ab-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  @media (max-width: 900px) { .ab-hero-grid { grid-template-columns: minmax(0, 1fr); gap: 28px; } }
  @media (max-width: 640px) {
    .ab-hero { padding: 108px 0 36px; }
    .ab-sec { padding: 40px 0; }
    .ab-cards, .ab-how { grid-template-columns: minmax(0, 1fr); }
    .ab-how { gap: 24px; }
    .ab-facts dl div { grid-template-columns: minmax(0, 1fr); gap: 2px; }
    .ab-cta { padding: 22px; }
    .ab-cta .btn { width: 100%; justify-content: center; text-align: center; }
  }
</style>

<?php require __DIR__ . '/partials/footer.php'; ?>
