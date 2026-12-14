<?php
// =====================================================================
// wellness-events.php — public Wellness Hub camps & events (Phase 2).
//
//   /wellness/camps                       upcoming free health camps (?when=today|week|month, ?category=, ?online=1)
//   /wellness/camps/{city}                in one city            (SEO landing)
//   /wellness/camps/{city}/{category}     city + category        (SEO landing)
//   /wellness/camp/{slug}                 one camp
//   /wellness/events[...]  /wellness/event/{slug}   same for events (+ ?free=1)
//
// Rewrites pass _we_kind (camps|events|camp|event), _we_a, _we_b.
// Content is open to everyone and Google; the organiser's phone, the
// registration link and the online link need a free patient sign-in (plan §8A).
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/patient_auth.php';
require_once __DIR__ . '/partials/wellness_events.php';

$word = strtolower((string) ($_GET['_we_kind'] ?? 'camps'));
$kind = ecp_we_kind_from_path($word) ?? 'free_camp';
$K = ECP_WE_KINDS[$kind];
$isCamp = $kind === 'free_camp';
$a = strtolower(trim((string) ($_GET['_we_a'] ?? '')));
$b = strtolower(trim((string) ($_GET['_we_b'] ?? '')));
$categories = ecp_we_categories($kind);
$creatorJoinUrl = ecp_portal_url('/creator/login');

$mode = in_array($word, ['camp', 'event'], true) ? 'detail' : ($a !== '' ? 'city' : 'list');
$event = null;
$cityName = null;
$category = '';

if ($mode === 'detail') {
    $event = ecp_we_find($kind, $a);
    if (!$event) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        return;
    }
} elseif ($mode === 'city') {
    $cityName = ecp_we_city_name($a);
    if ($cityName === null || ($b !== '' && !isset($categories[$b]))) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        return;
    }
    $category = $b;
} else {
    $category = isset($categories[(string) ($_GET['category'] ?? '')]) ? (string) $_GET['category'] : '';
}

$when = in_array($_GET['when'] ?? '', ['today', 'week', 'month'], true) ? (string) $_GET['when'] : '';
$freeOnly = !$isCamp && !empty($_GET['free']);
$onlineOnly = !empty($_GET['online']);
$page = max(1, (int) ($_GET['page'] ?? 1));
$viewer = ecp_patient_current();
$disclaimer = 'Camps and events are listed by independent organisers. eClinicPro only lists them and is not responsible for the services, fees or treatment provided there. Information here is general and not medical advice — for your own health condition, consult a doctor.';

// ---------------------------------------------------------------------
// Data + page meta
// ---------------------------------------------------------------------
$activePage = 'wellness';
$basePath = '/wellness/' . $K['path'];
if ($mode === 'detail') {
    $ended = strtotime((string) $event['end_at']) < time();
    $cancelled = $event['status'] === 'cancelled';
    $organiser = ecp_we_organiser($event);
    $catName = $categories[$event['category_slug']] ?? $K['label'];
    $where = $event['mode'] === 'online' ? 'Online' : (string) $event['city_name'];
    $pageTitle = $event['title'] . ' — ' . ($isCamp ? 'Free ' . strtolower($catName) : $catName) . ($where ? ' in ' . $where : '') . ', ' . date('d M Y', strtotime((string) $event['start_at'])) . ' | eClinicPro';
    $metaDesc = (string) ($event['summary'] ?: mb_substr(trim((string) $event['description']), 0, 155));
    $canonicalUrl = ecp_site_url(ecp_we_url($event));
    $ogType = 'website';
    if (!empty($event['poster_path'])) {
        $ogImage = ecp_site_url(ecp_we_poster_url((int) $event['id']));
    }
    $showContact = $viewer !== null && !$cancelled && !$ended;
    if (!preg_match('/bot|crawl|spider|slurp|preview/i', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''))) {
        ecp_we_count_view((int) $event['id'], $showContact);
    }
    $more = ecp_we_list(['kind' => $kind, 'city' => $event['city_slug'] ?: '', 'exclude_id' => (int) $event['id'], 'limit' => 3]);
    if (!$more['rows'] && $event['city_slug']) {
        $more = ecp_we_list(['kind' => $kind, 'exclude_id' => (int) $event['id'], 'limit' => 3]);
    }
} else {
    $list = ecp_we_list([
        'kind' => $kind, 'city' => $mode === 'city' ? $a : '', 'category' => $category, 'when' => $when,
        'free' => $freeOnly, 'online' => $onlineOnly, 'page' => $page,
    ]);
    $cities = ecp_we_cities($kind);
    $catName = $category !== '' ? $categories[$category] : '';
    if ($mode === 'city') {
        $subject = $catName !== '' ? ($isCamp ? 'Free ' . strtolower($catName) . ' camps' : $catName . ' events') : $K['plural'];
        $h1 = $subject . ' in ' . $cityName;
        $pageTitle = $h1 . ' — upcoming dates & venues | eClinicPro';
        $metaDesc = 'Upcoming ' . strtolower($subject) . ' in ' . $cityName . ': dates, venues and how to join. Listings are checked by the eClinicPro team before they go live.';
        $canonicalUrl = ecp_site_url($basePath . '/' . $a . ($category !== '' ? '/' . $category : ''));
    } else {
        $h1 = $catName !== '' ? ($isCamp ? 'Free ' . strtolower($catName) . ' camps' : $catName . ' events') : ($isCamp ? 'Free health camps near you' : 'Health events near you');
        $pageTitle = ($isCamp ? 'Free health camps in India — eye, dental, checkup & blood donation camps' : 'Health events, expos & workshops in India') . ' | eClinicPro';
        $metaDesc = $isCamp
            ? 'Find upcoming free health checkup, eye, dental, blood donation and vaccination camps by city. Organised by doctors, hospitals, NGOs and government bodies.'
            : 'Upcoming health expos, workshops, webinars and wellness events by city — dates, venues and how to join.';
        $canonicalUrl = ecp_site_url($basePath);
    }
    // Keep thin / filtered / paged views out of the index.
    if ($list['total'] === 0 || $when !== '' || $freeOnly || $onlineOnly || $page > 1 || ($mode === 'list' && $category !== '')) {
        $noindex = true;
    }
}

require __DIR__ . '/partials/header.php';

/** Querystring builder for filter chips on list/city pages. */
$q = static function (array $over) use ($when, $freeOnly, $onlineOnly, $category, $mode): string {
    $p = array_filter($over + ['when' => $when, 'free' => $freeOnly ? 1 : '', 'online' => $onlineOnly ? 1 : '', 'category' => $mode === 'list' ? $category : ''], static fn ($v) => $v !== '' && $v !== null && $v !== 0);
    return $p ? '?' . http_build_query($p) : '';
};
?>
<link rel="stylesheet" href="/assets/css/wellness.css?v=<?= @filemtime(__DIR__ . '/assets/css/wellness.css') ?: 1 ?>">

<main class="we-public">
<?php $whNavActive = $isCamp ? 'camps' : 'events'; $whNavCity = $mode === 'detail' ? (string) ($event['city_slug'] ?? '') : ($mode === 'city' ? $a : ''); require __DIR__ . '/partials/wellness_nav.php'; ?>
<?php if ($mode === 'detail'): ?>
  <?php
    // ---- Detail view data (layout v2) ----
    $sTs = strtotime((string) $event['start_at']);
    $eTs = strtotime((string) $event['end_at']);
    $sameDay = date('Y-m-d', $sTs) === date('Y-m-d', $eTs);
    $dateLine = $sameDay ? date('D, d M Y', $sTs) : date('d M Y', $sTs) . ' – ' . date('d M Y', $eTs);
    $timeLine = date('h:i A', $sTs) . ' – ' . date('h:i A', $eTs);
    $isOnline = $event['mode'] === 'online';
    $fullWhere = implode(', ', array_filter([$event['venue_name'], $event['address'], $event['city_name'], $event['state'], $event['pincode']]));
    $shortWhere = $isOnline ? 'Online' : implode(', ', array_filter([$event['venue_name'], $event['city_name'], $event['state']]));
    $audience = ECP_WE_AUDIENCE[$event['audience']] ?? 'Everyone';
    $isPaid = (float) $event['fee_amount'] > 0;
    $joinText = ['walk_in' => 'Walk in during the timings above.', 'call' => 'Call the organiser to book a slot.', 'register' => 'Register online before you go.'][$event['join_mode']] ?? '';

    // Description: first paragraph is prose, short follow-ups become a checklist,
    // a trailing "Source: …" line becomes the source box.
    $aboutIntro = [];
    $aboutPoints = [];
    $aboutSource = null;
    foreach (preg_split('/\R\s*\R/', trim((string) $event['description'])) ?: [] as $i => $para) {
        $para = trim($para);
        if ($para === '') {
            continue;
        }
        if (preg_match('/^source\s*:/i', $para)) {
            $aboutSource = $para;
        } elseif ($i === 0 || mb_strlen($para) > 280) {
            $aboutIntro[] = $para;
        } else {
            $aboutPoints[] = $para;
        }
    }
    $linkify = static fn (string $t): string => preg_replace(
        '#(https?://[^\s<]+?)([.,;:)]?(?:\s|$))#', '<a href="$1" target="_blank" rel="noopener nofollow">$1</a>$2', e($t)
    );
    $aboutImg = empty($event['poster_path']) && $isCamp ? ecp_wh_stock_img('camp', (int) $event['id'], (string) $event['title']) : null;

    /** "More upcoming" row card. */
    $weRow = static function (array $r) use ($categories): void {
        $s = strtotime((string) $r['start_at']);
        $en = !empty($r['end_at']) ? strtotime((string) $r['end_at']) : false;
        $time = date('h:i A', $s) . ($en && date('Y-m-d', $en) === date('Y-m-d', $s) ? ' – ' . date('h:i A', $en) : '');
        $place = $r['mode'] === 'online' ? 'Online' : trim(($r['venue_name'] ? $r['venue_name'] . ', ' : '') . (string) $r['city_name']);
        $img = !empty($r['poster_path']) ? ecp_we_poster_url((int) $r['id'])
            : (($r['kind'] ?? '') === 'free_camp' ? ecp_wh_stock_img('camp', (int) $r['id'], (string) $r['title']) : null);
        $badge = ecp_we_badge($r);
        ?>
        <a class="we-row <?= $img ? '' : 'no-img' ?>" href="<?= e(ecp_we_url($r)) ?>">
          <div class="we-row-date"><b><?= e(date('d', $s)) ?></b><span><?= e(date('M', $s)) ?></span><em><?= e(date('D', $s)) ?></em></div>
          <div class="we-row-body">
            <span class="we-pill-fee <?= (float) $r['fee_amount'] > 0 ? 'is-paid' : '' ?>"><?= e(ecp_we_fee_label($r)) ?></span>
            <span class="we-row-cat"><?= e($categories[$r['category_slug']] ?? '') ?></span>
            <h3><?= e($r['title']) ?></h3>
            <div class="we-row-facts">
              <span><?= ecp_wh_icon('clock', 18) ?><?= e($time) ?></span>
              <span><?= ecp_wh_icon('pin', 18) ?><?= e($place) ?></span>
            </div>
            <p class="we-row-org"><?= ecp_wh_icon('people', 18) ?>By <?= e(ecp_we_organiser($r)) ?><?= $badge ? ' <span class="we-verified">✓</span>' : '' ?></p>
          </div>
          <?php if ($img): ?><div class="we-row-img"><img src="<?= e($img) ?>" alt="" loading="lazy"></div><?php endif; ?>
        </a>
        <?php
    };
  ?>
  <article class="wrap we-article">
    <nav class="we-crumbs" aria-label="Breadcrumb">
      <a href="/" class="we-crumb-home" aria-label="Home"><?= ecp_wh_icon('home', 20) ?></a>
      <a href="/wellness">Wellness Hub</a><span aria-hidden="true">›</span>
      <a href="<?= e($basePath) ?>"><?= e($K['plural']) ?></a>
      <?php if ($event['city_slug']): ?><span aria-hidden="true">›</span><a href="<?= e($basePath . '/' . $event['city_slug']) ?>"><?= e($event['city_name']) ?></a><?php endif; ?>
    </nav>

    <?php if ($cancelled): ?>
      <div class="we-banner is-cancelled"><strong>Cancelled.</strong> <?= e((string) $event['cancel_reason']) ?></div>
    <?php elseif ($ended): ?>
      <div class="we-banner is-ended">This <?= e($K['one']) ?> has ended. <a href="<?= e($basePath . ($event['city_slug'] ? '/' . $event['city_slug'] : '')) ?>">See upcoming <?= e(strtolower($K['plural'])) ?><?= $event['city_slug'] ? ' in ' . e($event['city_name']) : '' ?> →</a></div>
    <?php endif; ?>

    <div class="we-top">
      <div class="we-main">
        <div class="we-pillrow">
          <span class="we-kind-pill"><?= ecp_wh_icon('pulse', 20) ?><span><?= e($isCamp ? 'Free Health Camp' : 'Health Event') ?><?= $catName ? ' <i>·</i> ' . e($catName) : '' ?></span></span>
          <?php if (ecp_we_saves_enabled()): $weSaved = $viewer && ecp_we_is_saved((int) $viewer['id'], (int) $event['id']); ?>
            <div class="we-save" x-data="weSave(<?= (int) $event['id'] ?>, <?= $weSaved ? 'true' : 'false' ?>)">
              <button type="button" class="we-save-btn" :class="saved ? 'is-saved' : ''" :disabled="busy" @click="toggle()">
                <?= ecp_wh_icon('heart', 16) ?><span x-text="saved ? 'Saved' : 'Save'"><?= $weSaved ? 'Saved' : 'Save' ?></span>
              </button>
              <a href="/wellness/saved" class="we-save-link" x-show="saved" x-cloak>Your saved items →</a>
            </div>
          <?php endif; ?>
        </div>
        <h1 class="we-title"><?= e($event['title']) ?></h1>
        <?php if ($event['summary']): ?><p class="we-lede"><?= e($event['summary']) ?></p><?php endif; ?>

        <div class="we-tiles">
          <div class="we-tile">
            <span class="we-ic"><?= ecp_wh_icon('calendar', 24) ?></span>
            <p><strong><?= e(ecp_we_when((string) $event['start_at'], (string) $event['end_at'])) ?></strong></p>
          </div>
          <div class="we-tile is-wide">
            <span class="we-ic"><?= ecp_wh_icon('pin', 24) ?></span>
            <p>
              <?php if ($isOnline): ?><strong>Online session</strong>
              <?php else: ?>
                <strong><?= e((string) ($event['venue_name'] ?: $event['city_name'])) ?></strong><?= $event['venue_name'] ? ', ' . e(implode(', ', array_filter([$event['address'], $event['city_name'], $event['state'], $event['pincode']]))) : '' ?>
                <?php if ($event['mode'] === 'hybrid'): ?><br><small>Also streamed online</small><?php endif; ?>
                <?php if ($event['map_url']): ?><br><a href="<?= e($event['map_url']) ?>" target="_blank" rel="noopener nofollow">Open in Google Maps ↗</a><?php endif; ?>
              <?php endif; ?>
            </p>
          </div>
          <div class="we-tile">
            <span class="we-ic"><?= ecp_wh_icon('people', 24) ?></span>
            <p>
              <strong class="we-fee-text <?= $isPaid ? 'is-paid' : '' ?>"><?= e(ecp_we_fee_label($event)) ?></strong><?= $event['fee_note'] ? ' <small>' . e($event['fee_note']) . '</small>' : '' ?><br>
              For <?= e($audience) ?><?= $event['languages'] ? ' – ' . e($event['languages']) : '' ?>
            </p>
          </div>
        </div>

        <section class="we-join" id="join">
          <div class="we-join-head">
            <span class="we-ic-lg"><?= ecp_wh_icon('people', 34) ?></span>
            <div>
              <h2>How to join</h2>
              <p class="we-join-mode"><?= e($joinText) ?></p>
            </div>
          </div>
          <?php if ($cancelled || $ended): ?>
            <div class="we-tip"><?= ecp_wh_icon('info', 26) ?><p>Contact details are hidden because this <?= e($K['one']) ?> <?= $cancelled ? 'was cancelled' : 'has ended' ?>.</p></div>
          <?php elseif ($showContact): ?>
            <div class="we-contact">
              <?php if ($event['contact_phone']): ?>
                <a class="btn btn-primary" href="tel:<?= e($event['contact_phone']) ?>"><?= ecp_wh_icon('phone', 18) ?>Call <?= e($event['contact_name'] ?: 'organiser') ?> · <?= e(preg_replace('/^\+91(\d{5})(\d{5})$/', '+91 $1 $2', (string) $event['contact_phone'])) ?></a>
              <?php endif; ?>
              <?php if ($event['register_url']): ?>
                <a class="btn btn-secondary" href="<?= e($event['register_url']) ?>" target="_blank" rel="noopener nofollow">Register <?= ecp_wh_icon('external', 16) ?></a>
              <?php endif; ?>
              <?php if ($event['online_url']): ?>
                <a class="btn btn-secondary" href="<?= e($event['online_url']) ?>" target="_blank" rel="noopener nofollow">Join online <?= ecp_wh_icon('external', 16) ?></a>
              <?php endif; ?>
            </div>
            <p class="we-mute we-small">Please tell the organiser you found this on eClinicPro.</p>
          <?php else: ?>
            <div class="we-tip"><?= ecp_wh_icon('bulb', 30) ?><p>Sign in free to see the organiser’s number<?= $event['register_url'] || $event['online_url'] ? ' and joining links' : '' ?>. One free eClinicPro account also keeps your prescriptions, lab reports and family’s health records in one place.</p></div>
          <?php endif; ?>
        </section>
        <?php if (!$cancelled && !$ended && !$showContact): ?>
          <button type="button" class="btn btn-primary we-cta-btn" onclick="window.ecpAuth ? window.ecpAuth.require('camp_contact', () => location.reload()) : (location.href = '/patient')">Sign in to see contact <?= ecp_wh_icon('arrow', 20) ?></button>
        <?php endif; ?>
      </div>

      <aside class="we-side" aria-label="<?= e(ucfirst($K['one'])) ?> summary">
        <figure class="we-side-art">
          <?php if (!empty($event['poster_path'])): ?>
            <img src="<?= e(ecp_we_poster_url((int) $event['id'])) ?>" alt="<?= e($event['title']) ?> poster">
          <?php else: ?>
            <svg viewBox="0 0 400 300" role="img" aria-label="Health check-up illustration">
              <defs>
                <linearGradient id="weHeart" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FF6F7F"/><stop offset="1" stop-color="#E23950"/></linearGradient>
                <linearGradient id="weShield" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2FBF91"/><stop offset="1" stop-color="#14876A"/></linearGradient>
              </defs>
              <rect width="400" height="300" rx="20" fill="#F1F9F5"/>
              <ellipse cx="205" cy="160" rx="150" ry="120" fill="#E2F4EC"/>
              <g fill="#C9E9DB"><path d="M92 50h6v18h-6zM86 56h18v6H86z"/><path d="M152 34h5v15h-5zM147 39h15v5h-15z"/><path d="M66 190h5v14h-5zM61 195h15v5H61z"/></g>
              <g transform="rotate(7 265 140)">
                <rect x="200" y="52" width="130" height="172" rx="16" fill="#fff" stroke="#1F2A37" stroke-width="6"/>
                <rect x="236" y="38" width="58" height="26" rx="9" fill="#1F2A37"/>
                <g fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="6">
                  <path d="M220 98l8 8 14-16M220 136l8 8 14-16M220 174l8 8 14-16" stroke="#1aa37a"/>
                  <path d="M256 100h52M256 138h52M256 176h40" stroke="#D5DEE6"/>
                </g>
              </g>
              <path d="M106 222c22 50 104 54 128 18" fill="none" stroke="#1F2A37" stroke-width="7" stroke-linecap="round"/>
              <circle cx="240" cy="232" r="17" fill="#AEB8C2" stroke="#1F2A37" stroke-width="6"/>
              <path d="M128 216C62 172 54 112 92 98c20-7 32 4 36 16 4-12 16-23 36-16 38 14 30 74-36 118z" fill="url(#weHeart)"/>
              <path d="M78 150h24l10-22 14 42 12-30 8 10h26" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M312 160l44 15v30c0 32-20 50-44 61-24-11-44-29-44-61v-30z" fill="url(#weShield)" stroke="#fff" stroke-width="4"/>
              <path d="M305 190h14v14h14v14h-14v14h-14v-14h-14v-14h14z" fill="#fff"/>
            </svg>
          <?php endif; ?>
        </figure>
        <dl class="we-side-list">
          <div>
            <span class="we-ic"><?= ecp_wh_icon('calendar', 26) ?></span>
            <dt><?= $sameDay ? 'Date' : 'Event Dates' ?></dt>
            <dd><strong><?= e($dateLine) ?></strong><small><?= e($timeLine) ?></small></dd>
          </div>
          <div>
            <span class="we-ic"><?= ecp_wh_icon('pin', 26) ?></span>
            <dt>Location</dt>
            <dd><strong><?= e($shortWhere ?: $fullWhere) ?></strong></dd>
          </div>
          <div>
            <span class="we-ic"><?= ecp_wh_icon('heart', 26) ?></span>
            <dt>Open For</dt>
            <dd><strong><?= e($audience) ?></strong></dd>
          </div>
        </dl>
        <?php if ($event['languages']): ?>
          <p class="we-lang"><?= ecp_wh_icon('globe', 20) ?>Language: <?= e($event['languages']) ?></p>
        <?php endif; ?>
        <div class="we-organiser">
          <span class="we-avatar">
            <?php if (!empty($event['creator_avatar']) && $event['creator_type'] !== 'platform'): ?><img src="<?= e(ecp_we_avatar_url((string) $event['creator_slug'])) ?>" alt=""><?php else: ?><span><?= e(mb_strtoupper(mb_substr($organiser, 0, 1))) ?></span><?php endif; ?>
          </span>
          <div>
            <p class="we-mute we-small">Organised by</p>
            <h3><?= e($organiser) ?><?php if ($badge = ecp_we_badge($event)): ?> <span class="we-verified">✓ <?= e($badge) ?></span><?php endif; ?></h3>
            <?php if ($event['creator_type'] === 'platform'): ?>
              <p class="we-mute we-small">Listed by the eClinicPro team from a public announcement.</p>
            <?php else: ?>
              <?php if ($event['creator_type'] === 'doctor' && $badge && $event['creator_qualification']): ?><p class="we-mute we-small"><?= e($event['creator_qualification']) ?><?= $event['creator_specialty'] ? ' · ' . e($event['creator_specialty']) : '' ?></p><?php endif; ?>
              <?php if ($event['creator_headline']): ?><p class="we-mute we-small"><?= e($event['creator_headline']) ?></p><?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </aside>
    </div>

    <?php if ($aboutIntro || $aboutPoints || $aboutSource): ?>
      <div class="we-about <?= $aboutImg ? '' : 'no-img' ?>">
        <section class="we-card-box we-prose">
          <h2 class="we-sec-title"><span class="we-ic-dot"><?= ecp_wh_icon('info', 26) ?></span>About this <?= e($K['one']) ?></h2>
          <?php foreach ($aboutIntro as $p): ?><p><?= nl2br($linkify($p)) ?></p><?php endforeach; ?>
          <?php if ($aboutPoints): ?>
            <ul class="we-checks">
              <?php foreach ($aboutPoints as $p): ?><li><?= ecp_wh_icon('check', 24) ?><span><?= nl2br($linkify($p)) ?></span></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if ($aboutSource): ?>
            <p class="we-source"><?= ecp_wh_icon('doc', 24) ?><span><?= $linkify($aboutSource) ?></span></p>
          <?php endif; ?>
        </section>
        <?php if ($aboutImg): ?>
          <figure class="we-card-box we-about-img"><img src="<?= e($aboutImg) ?>" alt="" loading="lazy"></figure>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ($event['city_slug'] && !$ended) { $waKind = $kind; $waCity = (string) $event['city_slug']; $waCityName = (string) $event['city_name']; require __DIR__ . '/partials/wellness_alert_button.php'; } ?>

    <?php $whcType = 'event'; $whcId = (int) $event['id']; $whcCard = true; require __DIR__ . '/partials/wellness_comments_block.php'; ?>

    <?php if (!$viewer): ?>
      <aside class="we-signup" aria-label="Free eClinicPro account">
        <svg class="we-signup-art" viewBox="0 0 220 170" aria-hidden="true">
          <ellipse cx="100" cy="88" rx="86" ry="70" fill="#E2F4EC"/>
          <circle cx="24" cy="96" r="7" fill="#E2F4EC"/><circle cx="196" cy="70" r="5" fill="#E2F4EC"/>
          <g transform="rotate(-8 100 85)">
            <rect x="52" y="28" width="92" height="122" rx="12" fill="#fff" stroke="#2A3646" stroke-width="5"/>
            <rect x="80" y="18" width="36" height="18" rx="6" fill="#2A3646"/>
            <path d="M92 52h12v12h12v12h-12v12H92V76H80V64h12z" fill="#E23950"/>
            <path d="M70 106h56M70 122h44" stroke="#D5DEE6" stroke-width="5" stroke-linecap="round"/>
          </g>
          <path d="M128 92c-6 34 10 58 34 56 20-2 26-22 24-40" fill="none" stroke="#2A3646" stroke-width="6" stroke-linecap="round"/>
          <circle cx="186" cy="104" r="12" fill="#AEB8C2" stroke="#2A3646" stroke-width="5"/>
        </svg>
        <div class="we-signup-copy">
          <h2>Free eClinicPro account</h2>
          <ul>
            <li><?= ecp_wh_icon('check', 22) ?>Save recipes, exercises, camps and events</li>
            <li><?= ecp_wh_icon('check', 22) ?>See organiser numbers and joining links for health camps</li>
            <li><?= ecp_wh_icon('check', 22) ?>Keep prescriptions, lab reports and family health records in one place</li>
          </ul>
        </div>
        <button type="button" class="btn btn-primary" onclick="window.ecpAuth ? window.ecpAuth.require('wellness_cta', () => location.reload()) : (location.href = '/patient')"><?= ecp_wh_icon('user-plus', 22) ?>Sign up free <?= ecp_wh_icon('arrow', 20) ?></button>
      </aside>
    <?php endif; ?>

    <p class="we-disclaimer"><span class="we-disc-ic"><?= ecp_wh_icon('info', 26) ?></span><span><?= e($disclaimer) ?></span></p>

    <details class="we-report" x-data="weReport(<?= (int) $event['id'] ?>)">
      <summary>Report this listing</summary>
      <form @submit.prevent="send()" x-show="!done">
        <label>What’s wrong?
          <select x-model="reason" required>
            <option value="">Choose…</option>
            <?php foreach (ECP_WE_REPORT_REASONS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Details (optional)<textarea x-model="details" maxlength="1000" rows="3"></textarea></label>
        <p class="we-err" x-show="error" x-text="error"></p>
        <button class="btn btn-secondary" type="submit" :disabled="busy">Send report</button>
      </form>
      <p x-show="done" class="we-mute">Thank you — our team will check it.</p>
    </details>

    <?php if ($more['rows']): ?>
      <section class="we-more">
        <h2 class="we-sec-title is-ruled"><?= ecp_wh_icon('calendar', 34) ?>More upcoming <?= e(strtolower($K['plural'])) ?></h2>
        <div class="we-rows"><?php foreach ($more['rows'] as $r) $weRow($r); ?></div>
      </section>
    <?php endif; ?>
  </article>
  <script type="application/ld+json"><?= json_encode(ecp_we_json_ld($event), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  <script>
    function weSave(id, saved) {
      return {
        saved, busy: false,
        async send() {
          const r = await fetch('/api/wellness_save', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id }) });
          return { status: r.status, j: await r.json().catch(() => ({})) };
        },
        async toggle() {
          if (this.busy) return;
          this.busy = true;
          try {
            const { status, j } = await this.send();
            if (status === 401) {
              if (window.ecpAuth) window.ecpAuth.require('save_event', async () => { await this.send(); location.reload(); });
              else location.href = '/patient';
              return;
            }
            if (j.ok) this.saved = j.saved;
          } catch (e) {
          } finally { this.busy = false; }
        },
      };
    }
    function weReport(id) {
      return {
        reason: '', details: '', busy: false, done: false, error: '',
        async send() {
          this.error = '';
          if (!this.reason) { this.error = 'Please choose what’s wrong.'; return; }
          this.busy = true;
          try {
            const r = await fetch('/api/wellness_report', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id, reason: this.reason, details: this.details }) });
            const j = await r.json().catch(() => ({}));
            if (j.ok) { this.done = true; } else { this.error = j.error === 'too_many' ? 'You’ve sent several reports already. Please try again later.' : 'Could not send. Please try again.'; }
          } catch (e) { this.error = 'Network problem. Please try again.'; }
          finally { this.busy = false; }
        },
      };
    }
  </script>

<?php else: ?>
  <section class="we-hero">
    <div class="wrap">
      <h1><?= e($h1) ?></h1>
      <p class="we-lede"><?= $isCamp
          ? 'Free check-ups, screenings, eye and dental camps, blood donation and vaccination drives — run by doctors, hospitals, NGOs and government bodies. Every listing is checked by our team before it goes live.'
          : 'Health expos, workshops, webinars, walkathons and doctor conferences. Every listing is checked by our team before it goes live.' ?></p>
      <form class="we-city" method="get" onsubmit="event.preventDefault(); const v = this.city.value; location.href = '<?= e($basePath) ?>' + (v ? '/' + v : '');">
        <label for="we-city-pick">City</label>
        <select id="we-city-pick" name="city">
          <option value="">All cities</option>
          <?php foreach ($cities as $c): ?>
            <option value="<?= e($c['slug']) ?>" <?= $mode === 'city' && $a === $c['slug'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= (int) $c['n'] ?>)</option>
          <?php endforeach; ?>
          <?php if ($mode === 'city' && !in_array($a, array_column($cities, 'slug'), true)): ?><option value="<?= e($a) ?>" selected><?= e($cityName) ?></option><?php endif; ?>
        </select>
        <button class="btn btn-primary" type="submit">Show</button>
      </form>
      <?php if ($mode === 'city') { $waKind = $kind; $waCity = $a; $waCityName = (string) $cityName; require __DIR__ . '/partials/wellness_alert_button.php'; } ?>
    </div>
  </section>

  <section class="wrap we-listing">
    <div class="we-chips">
      <?php foreach (['' => 'Any date', 'today' => 'Today', 'week' => 'Next 7 days', 'month' => 'Next 30 days'] as $k => $l): ?>
        <a class="we-chip <?= $when === $k ? 'is-active' : '' ?>" href="<?= e($q(['when' => $k])) ?: '?' ?>"><?= e($l) ?></a>
      <?php endforeach; ?>
      <a class="we-chip <?= $onlineOnly ? 'is-active' : '' ?>" href="<?= e($q(['online' => $onlineOnly ? '' : 1])) ?: '?' ?>">Online</a>
      <?php if (!$isCamp): ?><a class="we-chip <?= $freeOnly ? 'is-active' : '' ?>" href="<?= e($q(['free' => $freeOnly ? '' : 1])) ?: '?' ?>">Free entry</a><?php endif; ?>
    </div>
    <div class="we-chips we-cats">
      <?php $catBase = $mode === 'city' ? $basePath . '/' . $a : $basePath; ?>
      <a class="we-chip <?= $category === '' ? 'is-active' : '' ?>" href="<?= e($catBase . ($mode === 'list' ? $q(['category' => '']) : '')) ?>">All</a>
      <?php foreach ($categories as $slug => $name): ?>
        <a class="we-chip <?= $category === $slug ? 'is-active' : '' ?>"
           href="<?= e($mode === 'city' ? $catBase . '/' . $slug : $basePath . $q(['category' => $slug])) ?>"><?= e($name) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($list['rows']): ?>
      <div class="we-grid"><?php foreach ($list['rows'] as $r) ecp_we_card($r, $categories); ?></div>
      <?php
        $pages = (int) ceil($list['total'] / ECP_WE_PER_PAGE);
        if ($pages > 1): ?>
        <nav class="we-pager">
          <?php if ($page > 1): ?><a href="<?= e($q(['page' => $page - 1 > 1 ? $page - 1 : ''])) ?: '?' ?>">← Earlier</a><?php endif; ?>
          <span>Page <?= $page ?> of <?= $pages ?></span>
          <?php if ($page < $pages): ?><a href="<?= e($q(['page' => $page + 1])) ?>">Later →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php else: ?>
      <div class="we-empty">
        <p>No upcoming <?= e(strtolower($catName !== '' ? $catName : $K['plural'])) ?><?= $mode === 'city' ? ' in ' . e($cityName) : '' ?> listed yet.</p>
        <?php if ($mode === 'city' || $category !== '' || $when !== '' || $onlineOnly || $freeOnly): ?><p><a href="<?= e($basePath) ?>">See all <?= e(strtolower($K['plural'])) ?> →</a></p><?php endif; ?>
      </div>
    <?php endif; ?>

    <aside class="we-cta">
      <div>
        <h2><?= $isCamp ? 'Organising a free health camp?' : 'Organising a health event?' ?></h2>
        <p><?= $isCamp ? 'Doctors, hospitals, NGOs and government bodies can list free camps on eClinicPro at no cost, so more people in your city find them.' : 'List your expo, workshop or webinar on eClinicPro so more people find it.' ?></p>
      </div>
      <a class="btn btn-primary" href="<?= e($creatorJoinUrl) ?>">List it on eClinicPro →</a>
    </aside>

    <?php if ($mode === 'list' && $cities): ?>
      <nav class="we-citylinks" aria-label="Cities">
        <h2><?= e($K['plural']) ?> by city</h2>
        <?php foreach ($cities as $c): ?><a href="<?= e($basePath . '/' . $c['slug']) ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <?php if (!$viewer) { require __DIR__ . '/partials/wellness_signup_card.php'; } ?>
    <p class="we-disclaimer"><?= e($disclaimer) ?></p>
  </section>
<?php endif; ?>
</main>

<?php
require __DIR__ . '/partials/footer.php';
