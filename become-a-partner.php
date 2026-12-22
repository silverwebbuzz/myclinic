<?php
// =====================================================================
// become-a-partner.php — public landing for the affiliate/partner program.
// Linked from the footer. CTAs point at the app's /partner/register.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle = 'Become a Partner — eClinicPro';
$metaDesc = 'Refer clinics to eClinicPro and earn recurring commission on every subscription and renewal. Join from any city or country.';
$activePage = '';

$steps = [
    ['01', 'Apply &amp; verify', 'Sign up as a partner and upload a few KYC documents. We review and approve — usually within a couple of days.'],
    ['02', 'Share your link', 'Get a unique referral link and code. Share it with clinics and doctors in your city, country, or network.'],
    ['03', 'Earn on every renewal', 'When a clinic you referred buys a yearly subscription — and every year they renew — you earn your commission.'],
    ['04', 'Request payouts', 'Track your referred clinics and earnings in your dashboard. Request a payout anytime; we process within 7 days.'],
];

// [key, icon, title, text]
$perks = [
    ['recurring', 'sync', 'Recurring commission', 'You earn a percentage on the initial subscription and on every yearly renewal — not just a one-time payout.'],
    ['everyone', 'users', 'Open to everyone', 'Join from any city or country. No fixed targets, no upfront cost.'],
    ['transparency', 'search', 'Full transparency', 'A real dashboard: which clinics you brought, their subscription status, and exactly what you have earned.'],
    ['payouts', 'card', 'Fast payouts', 'Request a payout to UPI or bank. We process within 7 days. You always see the status.'],
];

$ico = [
    'sync'   => '<path d="M20 11a8 8 0 0 0-14-4.5L4 9m0-5v5h5M4 13a8 8 0 0 0 14 4.5L20 15m0 5v-5h-5"/>',
    'users'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'card'   => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18"/>',
    'arrow'  => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
];
$svg = fn(string $k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . str_replace(['.500','.800'],['.5','.8'],$ico[$k]) . '</svg>';
$cssV = '/assets/css/become-a-partner.css?v=' . filemtime(__DIR__ . '/assets/css/become-a-partner.css');
$regUrl = ecp_portal_url('/partner/register');

require __DIR__ . '/partials/header.php';
?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= e($cssV) ?>">

<main class="bp">
  <section class="bp-hero">
    <div class="wrap bp-hero-grid">
      <div>
        <span class="bp-pill"><i></i>Partner program</span>
        <h1>Refer clinics. Earn every year they stay.</h1>
        <p class="bp-lede">Join the eClinicPro Partner Program from anywhere. Bring a clinic onto a yearly subscription and earn recurring commission — on the first sale and every renewal after.</p>
        <div class="bp-ctas">
          <a href="<?= e($regUrl) ?>" class="bp-btn">Become a partner <?= $svg('arrow') ?></a>
          <a href="<?= e(ecp_portal_url('/partner/login')) ?>" class="bp-link">Partner login <?= $svg('arrow') ?></a>
        </div>
        <p class="bp-fine"><?= $svg('check') ?>Free to join · Recurring commission · No complex targets</p>
      </div>
      <figure class="bp-photo">
        <img src="/assets/img/partner/hero.webp" alt="A partner and a doctor reviewing the eClinicPro program on a laptop" width="1268" height="1023">
        <figcaption><?= $svg('sync') ?>Recurring commission on every renewal</figcaption>
      </figure>
    </div>
  </section>

  <section class="bp-sec">
    <div class="wrap">
      <div class="bp-head"><span>How it works</span><h2>Four simple steps from signup to payout.</h2></div>
      <ol class="bp-steps">
        <?php foreach ($steps as $s): ?>
          <li>
            <b><?= $s[0] ?></b>
            <h3><?= $s[1] ?></h3>
            <p><?= $s[2] ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
  </section>

  <section class="bp-sec bp-soft">
    <div class="wrap">
      <div class="bp-head"><span>Why partner with us</span><h2>Built to help healthcare consultants, doctors, and affiliates succeed.</h2></div>
      <div class="bp-perks">
        <?php foreach ($perks as [$key, $icon, $title, $text]): ?>
          <article class="bp-perk">
            <div class="bp-perk-copy">
              <span class="bp-perk-ic"><?= $svg($icon) ?></span>
              <h3><?= e($title) ?></h3>
              <p><?= e($text) ?></p>
            </div>
            <div class="bp-perk-img"><img src="/assets/img/partner/<?= e($key) ?>.webp" alt="" loading="lazy"></div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="bp-cta" id="cta">
    <div class="wrap">
      <h2>Ready to start earning?</h2>
      <p>Apply in 2 minutes. No upfront cost. Open to partners worldwide.</p>
      <div class="bp-cta-btns">
        <a href="<?= e($regUrl) ?>" class="bp-btn-light">Become a partner <?= $svg('arrow') ?></a>
        <a href="/contact" class="bp-cta-link">Have questions? Contact us</a>
      </div>
    </div>
  </section>
</main>

<?php
$hideFinalCta = true; // we already have a CTA above
require __DIR__ . '/partials/footer.php';
