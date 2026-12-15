<?php
// =====================================================================
// store/index.php — eClinicPro Store homepage (/store/).
// Styles: assets/css/store-home.css (sh-*). Photos: assets/img/shop/home/.
// Sections render only when they have data, so an empty catalog still
// looks intentional.
// =====================================================================

require_once __DIR__ . '/_lib.php';
store_gate();

/** Line icon (24px grid) used across the homepage. */
function sh_icon(string $name, int $size = 24): string
{
    static $paths = [
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'badge' => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.2l2.4 2.4 4.6-4.8"/>',
        'shield-check' => '<path d="M12 3l7.5 2.8v5.4c0 4.6-3.1 8-7.5 9.8-4.4-1.8-7.5-5.2-7.5-9.8V5.8z"/><path d="M8.8 11.8l2.3 2.3 4.2-4.4"/>',
        'shield' => '<path d="M12 3l7.5 2.8v5.4c0 4.6-3.1 8-7.5 9.8-4.4-1.8-7.5-5.2-7.5-9.8V5.8z"/>',
        'thumb' => '<path d="M7.5 10.5V20h-3a1 1 0 0 1-1-1v-7.5a1 1 0 0 1 1-1zM7.5 10.5L11.5 3A2.5 2.5 0 0 1 14 5.5V9h5a2 2 0 0 1 2 2.3l-1.1 7a2 2 0 0 1-2 1.7H7.5"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 7.8v.1"/>',
        'stethoscope' => '<path d="M5 3.5H3.5V9a4.5 4.5 0 0 0 9 0V3.5H11M8 13.5V16a5 5 0 0 0 10 0v-2"/><circle cx="18" cy="11.5" r="2.2"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M15.5 4.8a3.5 3.5 0 0 1 0 6.4M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'heart' => '<path d="M12 20.5s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 3.2c0 5.4-7.5 10-7.5 10z"/>',
        'bolt' => '<path d="M13 3L5 13.5h6L10 21l9-11h-6.5z"/>',
        'moon' => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5z"/>',
        'stomach' => '<path d="M10 3v5c0 2-1 3-3 3.5C4.5 12 3.5 14 3.5 16v4M14 3v3.5c3.5-1 6.5 1 6.5 5 0 5-4 8.5-8.5 8.5-2 0-3-1.5-4.5-1.5"/>',
        'scale' => '<rect x="3.5" y="3.5" width="17" height="17" rx="3.5"/><path d="M7.5 10a6 6 0 0 1 9 0L14 12h-4zM12 10.5l1-2"/>',
        'female' => '<circle cx="12" cy="8.5" r="5"/><path d="M12 13.5V21M9 17.5h6"/>',
        'male' => '<circle cx="10" cy="14" r="5.5"/><path d="M14 10l6-6M15 4h5v5"/>',
        'child' => '<circle cx="12" cy="12.5" r="8"/><path d="M9 11.5v.1M15 11.5v.1M9 15.5a4 4 0 0 0 6 0M12 4.5c-1.5 1-1.5 3 .5 3"/>',
        'hair' => '<path d="M5 20c0-6 1-11 5-16M10 20c0-5 .5-9 4-13M15 20c0-4 .5-6.5 3.5-9M3 20h18"/>',
        'bone' => '<path d="M17 10c.7-.7 1.7 0 2.5 0a2.5 2.5 0 1 0 0-5 .5.5 0 0 1-.5-.5 2.5 2.5 0 1 0-5 0c0 .8.7 1.8 0 2.5l-7 7c-.7.7-1.7 0-2.5 0a2.5 2.5 0 0 0 0 5c.3 0 .5.2.5.5a2.5 2.5 0 1 0 5 0c0-.8-.7-1.8 0-2.5z"/>',
        'drop' => '<path d="M12 3s6.5 6.8 6.5 11.3a6.5 6.5 0 0 1-13 0C5.5 9.8 12 3 12 3z"/><path d="M9 14.5a3 3 0 0 0 3 3"/>',
        'dumbbell' => '<path d="M8 12h8M5.5 7.5H8v9H5.5zM16 7.5h2.5v9H16zM3 10v4M21 10v4"/>',
    ];

    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? $paths['heart']) . '</svg>';
}

$img = '/assets/img/shop/home/';

// "Find what you need": menu items that have a tile photo (cat/{slug}.webp), in menu order.
// slug => tint shown while the photo loads.
$tints = [
    'baby-kids' => '#fef6e4', 'womens-health' => '#fdebee', 'mens-health' => '#e6f1fd', 'senior-care' => '#f4f4f5',
    'preventive-health' => '#e6f6f0', 'nutrition-supplements' => '#fef5e2', 'gut-health' => '#eef7ea', 'sleep-stress' => '#f0eefc',
    'fitness-sports' => '#fdeade', 'home-health-devices' => '#f3f3f5', 'first-aid-home-care' => '#e7f6f1', 'hair-skin' => '#fdecec',
    'personal-hygiene' => '#e6f2fd', 'joint-bone' => '#f4f4f4', 'ayurveda-herbal' => '#eef7e9', 'healthy-food' => '#fef4e0',
    'pregnancy-mother-care' => '#fde9f0', 'home-wellness' => '#f4f4f3',
];
$tiles = array_filter(store_nav(), static fn ($n) => isset($tints[$n['slug']]));
$counts = $tiles ? store_nav_counts() : [];

// Goal slug => [icon, fallback one-liner]. A description saved on the goal itself wins.
$goalMeta = [
    'immunity' => ['shield', 'Everyday immune support'],
    'energy' => ['bolt', 'Stay active all day'],
    'sleep' => ['moon', 'Wind down, rest well'],
    'gut-health' => ['stomach', 'Digestion and comfort'],
    'weight-management' => ['scale', 'Support for your plan'],
    'womens-wellness' => ['female', ''],
    'mens-wellness' => ['male', ''],
    'kids-wellness' => ['child', ''],
    'hair-and-skin' => ['hair', ''],
    'joint-and-bone' => ['bone', ''],
    'heart-wellness' => ['heart', ''],
    'diabetes-friendly' => ['drop', ''],
    'fitness-and-recovery' => ['dumbbell', ''],
];
$goals = store_goals();

$featured = store_products_simple('AND p.is_featured = 1', [], 'p.in_stock DESC, p.sold_count DESC', 6)
    ?: store_products_simple('', [], 'p.published_at DESC', 6);
$banners = store_home_banners();

$picks = store_seller('eclinicpro-picks');
$picksCount = $picks ? store_listing(['vendor_id' => (int) $picks['id']])['total'] : 0;

// Brand showcase: the first brand (featured first) gets the big card, the rest are links under it.
$brands = store_home_brands();
$brand = $brands[0] ?? null;
$brandItems = $brand
    ? array_values(array_filter(
        store_products_simple('AND b.slug = :brand', ['brand' => $brand['slug']], 'p.in_stock DESC, p.published_at DESC', 8),
        static fn ($p) => !empty($p['cover'])
    ))
    : [];
$brandMeta = [
    'zita' => [
        'title' => 'Zita Ayurveda',
        'photo' => $img . 'brand.webp',
        'text' => 'Zita Ayurveda brings timeless Ayurvedic wisdom with modern purity standards, crafted responsibly in small batches.',
    ],
][$brand['slug'] ?? ''] ?? null;

$homeCss = '/assets/css/store-home.css';
$storeTitle = 'eClinicPro Store: Health, Wellness & Everyday Care';
$storeDesc = 'Trusted health, wellness and everyday essentials from verified sellers: supplements, health devices, mother & baby, personal care and more.';
$storeCanonical = '/store/';
$storeActive = 'home';
$storeExtraHead = '<link rel="stylesheet" href="' . $homeCss . '?v=' . (int) @filemtime(__DIR__ . '/..' . $homeCss) . '">';
$storeHideTrust = true;   // this page has its own disclaimer section (keep it!)
require __DIR__ . '/_header.php';
?>
<main class="sh">
  <!-- Hero -->
  <section class="sh-hero">
    <div class="st-wrap sh-hero-grid">
      <div>
        <span class="sh-pill"><?= sh_icon('badge', 16) ?>Verified wellness marketplace</span>
        <h1>Healthy choices for every stage of life.</h1>
        <p class="sh-hero-lede">Trusted healthcare, wellness and everyday essentials, carefully selected for you and your family.</p>
        <div class="sh-ctas">
          <a href="#featured" class="sh-btn sh-btn-primary">Shop Now <?= sh_icon('arrow', 18) ?></a>
          <a href="<?= $tiles ? '#shop-by-need' : store_url('categories') ?>" class="sh-btn sh-btn-line">Explore Categories</a>
        </div>
        <ul class="sh-ticks">
          <li><?= sh_icon('check', 16) ?>100% Verified Sellers</li>
          <li><?= sh_icon('check', 16) ?>Healthcare-Reviewed</li>
        </ul>
      </div>
      <div class="sh-hero-media">
        <img class="sh-hero-main" src="<?= $img ?>hero-family.webp" width="706" height="536" alt="Three generations of an Indian family smiling together on a sofa" fetchpriority="high">
        <img class="sh-hero-thumb is-top" src="<?= $img ?>hero-thumb-jars.webp" width="153" height="135" alt="">
        <img class="sh-hero-thumb is-bottom" src="<?= $img ?>hero-thumb-cream.webp" width="152" height="136" alt="">
        <div class="sh-hero-chip"><?= sh_icon('users', 28) ?><span>Trusted by <b>56,000+</b><br>Indian Families</span></div>
      </div>
    </div>
  </section>

  <!-- Trust strip -->
  <section class="sh-trust" aria-label="Why shop here">
    <ul class="st-wrap">
      <li><?= sh_icon('shield-check', 30) ?><div><strong>Verified Sellers</strong><span>Independent certified partners</span></div></li>
      <li><?= sh_icon('thumb', 30) ?><div><strong>Genuine Products</strong><span>100% authentic guarantee</span></div></li>
      <li><?= sh_icon('info', 30) ?><div><strong>Clear Information</strong><span>Honest ingredient &amp; use guides</span></div></li>
      <li><?= sh_icon('stethoscope', 30) ?><div><strong>Healthcare First</strong><span>Curated by medical professionals</span></div></li>
    </ul>
  </section>

  <?php if ($banners): ?>
  <section class="st-wrap" style="padding-top:28px">
    <div class="st-banners">
      <?php foreach ($banners as $b): ?>
        <?php $bannerImg = store_img($b['image_path']); ?>
        <?php if ($bannerImg): ?>
          <a href="<?= e($b['link'] ?: store_url()) ?>" class="st-banner"><img src="<?= e($bannerImg) ?>" alt="<?= e($b['title'] ?? '') ?>" loading="lazy"></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Categories -->
  <?php if ($tiles): ?>
  <section id="shop-by-need" class="sh-sec">
    <div class="st-wrap">
      <header class="sh-head">
        <span class="sh-eyebrow">Category discovery</span>
        <h2>Find what you need, naturally.</h2>
        <p>Explore categories designed for everyday health and wellbeing.</p>
      </header>
      <div class="sh-cats">
        <?php foreach ($tiles as $t): ?>
          <?php $n = $counts[$t['slug']] ?? 0; ?>
          <a href="<?= e(!empty($t['url']) ? $t['url'] : store_url('need/' . $t['slug'])) ?>" class="sh-cat" style="background-color:<?= $tints[$t['slug']] ?>">
            <img src="<?= $img ?>cat/<?= e($t['slug']) ?>.webp" alt="" loading="lazy" decoding="async">
            <strong><?= e($t['label']) ?></strong>
            <span class="sh-cat-n"><?= $n > 0 ? $n . ($n === 1 ? ' Item' : ' Items') : 'Explore' ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Featured products -->
  <section id="featured" class="sh-sec is-blue">
    <div class="st-wrap">
      <header class="sh-head">
        <span class="sh-eyebrow">Featured products</span>
        <h2>Handpicked for your everyday wellness.</h2>
        <p>Explore selected products from our trusted marketplace.</p>
      </header>
      <?php if ($featured): ?>
        <div class="sh-cards">
          <?php foreach ($featured as $p): ?><?php require __DIR__ . '/_home_card.php'; ?><?php endforeach; ?>
        </div>
        <p class="sh-footnote">*Sold by verified independent sellers and partner brands. Every listing is reviewed by the eClinicPro team.</p>
      <?php else: ?>
        <div class="st-empty" style="background:#fff">
          <h3>Products are on their way</h3>
          <p>Our first sellers are adding their range right now. Check back soon.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- Health goals -->
  <?php if ($goals): ?>
  <section class="sh-sec">
    <div class="st-wrap">
      <header class="sh-head">
        <h2>What are you working on?</h2>
        <p>Shop by your health and wellness goals.</p>
      </header>
      <div class="sh-goals">
        <?php foreach ($goals as $g): ?>
          <?php
            [$goalIcon, $goalText] = $goalMeta[$g['slug']] ?? ['heart', ''];
            $goalText = trim((string) ($g['description'] ?? '')) ?: $goalText;
          ?>
          <a href="<?= e(store_url('goal/' . $g['slug'])) ?>" class="sh-goal">
            <?= sh_icon($goalIcon, 26) ?>
            <span><strong><?= e($g['name']) ?></strong><?php if ($goalText !== ''): ?><small><?= e($goalText) ?></small><?php endif; ?></span>
            <i><?= sh_icon('arrow', 20) ?></i>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Curated collection -->
  <?php if ($picksCount > 0): ?>
  <section class="sh-sec is-joined">
    <div class="st-wrap">
      <div class="sh-split is-sand">
        <div class="sh-split-copy">
          <span class="sh-eyebrow">Curated collection</span>
          <h2>Explore our curated collections.</h2>
          <span class="sh-tag is-sand">eClinicPro Picks: Everyday Wellness</span>
          <p>Health and wellness products hand-picked by the eClinicPro team, so you can build a simple daily routine without the guesswork.</p>
          <p><?= $picksCount ?> handpicked item<?= $picksCount === 1 ? '' : 's' ?></p>
          <a href="<?= e(store_url('seller/' . $picks['slug'])) ?>" class="sh-btn sh-btn-line sh-btn-sm">Explore Collection <?= sh_icon('arrow', 17) ?></a>
        </div>
        <img src="<?= $img ?>collection.webp" width="766" height="323" alt="Woman stirring a cup of herbal tea in her kitchen" loading="lazy">
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Brand showcase -->
  <?php if ($brand): ?>
  <?php
    $brandTitle = $brandMeta['title'] ?? $brand['name'];
    $brandPhoto = $brandMeta['photo'] ?? ($brandItems ? store_img($brandItems[0]['cover']) : null);
  ?>
  <section class="sh-sec is-joined">
    <div class="st-wrap">
      <header class="sh-head">
        <span class="sh-eyebrow">Brand showcase</span>
        <h2>Trusted names, carefully selected.</h2>
      </header>
      <div class="sh-brand">
        <?php if ($brandPhoto): ?><img class="sh-brand-photo" src="<?= e($brandPhoto) ?>" alt="<?= e($brandTitle) ?> products" loading="lazy"><?php endif; ?>
        <div class="sh-brand-copy">
          <?php if ($brandMeta): ?><span class="sh-eyebrow"><?= e($brand['name']) ?></span><?php endif; ?>
          <h3><?= e($brandTitle) ?></h3>
          <p><?= e($brandMeta['text'] ?? 'Explore the full ' . $brandTitle . ' range on eClinicPro Store.') ?></p>
          <a href="<?= e(store_url('brand/' . $brand['slug'])) ?>" class="sh-btn sh-btn-line sh-btn-sm">Explore <?= e($brandTitle) ?> Collection <?= sh_icon('arrow', 17) ?></a>
        </div>
        <?php if ($brandItems): ?>
        <div class="sh-brand-rail">
          <div class="sh-brand-track">
            <?php foreach ($brandItems as $p): ?>
              <?php $aff = !empty($p['affiliate_url']); ?>
              <a href="<?= e($aff ? store_go_url((int) $p['id']) : store_url('p/' . $p['slug'])) ?>"<?= $aff ? ' target="_blank" rel="sponsored nofollow noopener"' : '' ?> title="<?= e($p['name']) . ($aff ? ' (Ad · affiliate link)' : '') ?>">
                <img src="<?= e((string) store_img($p['cover'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async">
              </a>
            <?php endforeach; ?>
          </div>
          <?php if (count($brandItems) > 2): ?>
          <button type="button" class="sh-brand-next" aria-label="Show more <?= e($brandTitle) ?> products"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></button>
          <?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php if (count($brands) > 1): ?>
      <div class="st-chips sh-brand-more">
        <?php foreach (array_slice($brands, 1) as $b): ?><a href="<?= e(store_url('brand/' . $b['slug'])) ?>" class="st-chip"><?= e($b['name']) ?></a><?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <!-- Why us -->
  <section class="sh-sec is-mint">
    <div class="st-wrap sh-why">
      <img src="<?= $img ?>care.webp" width="737" height="328" alt="Doctor explaining a product to a patient" loading="lazy">
      <div>
        <span class="sh-eyebrow">Why eClinicPro Store</span>
        <h2>Built by a healthcare company. Designed around your wellbeing.</h2>
        <ul>
          <li><?= sh_icon('shield-check', 30) ?><div><strong>Checked Sellers</strong><span>Thorough onboarding and licence review</span></div></li>
          <li><?= sh_icon('badge', 30) ?><div><strong>Reviewed Listings</strong><span>No miracle claims, no prescription drugs</span></div></li>
          <li><?= sh_icon('info', 30) ?><div><strong>Clear Information</strong><span>Seller, licence and return policy on every product</span></div></li>
          <li><?= sh_icon('users', 30) ?><div><strong>Connected Care</strong><span>Find doctors and book lab tests with the same account</span></div></li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Sell with us -->
  <section class="sh-sec">
    <div class="st-wrap">
      <div class="sh-split is-green">
        <div class="sh-split-copy">
          <span class="sh-eyebrow">For brands &amp; distributors</span>
          <h2>Bring your health products to customers who care.</h2>
          <p>Reach customers who trust eClinicPro for their health. Simple onboarding, nothing to pay upfront.</p>
          <div class="sh-ctas">
            <a href="/sell-on-eclinicpro" class="sh-btn sh-btn-white sh-btn-sm">Become a Seller</a>
            <a href="/sell-on-eclinicpro#how" class="sh-link">View Seller Guide</a>
          </div>
          <ul class="sh-ticks">
            <li><?= sh_icon('check', 16) ?>Genuine products only</li>
            <li><?= sh_icon('check', 16) ?>Verified sellers</li>
            <li><?= sh_icon('check', 16) ?>Every listing reviewed by our team</li>
            <li><?= sh_icon('check', 16) ?>GST invoice with every order</li>
          </ul>
        </div>
        <img src="<?= $img ?>seller.webp" width="766" height="393" alt="Pharmacist and seller packing health products for delivery" loading="lazy">
      </div>

      <!-- Medical + affiliate disclosure (ASCI / Consumer Protection (E-Commerce) Rules): replaces the
           store footer strip on this page, so it must stay. -->
      <aside class="sh-note">
        <h2><?= sh_icon('info', 22) ?>Healthcare &amp; affiliate disclaimer</h2>
        <p><b>Important Notice:</b> eClinicPro Health Store is an online marketplace for independent verified sellers. Products are not intended to diagnose, treat, cure, or prevent any disease, and do not replace professional medical advice. Always consult your doctor before starting any supplement or health regimen.</p>
        <p>Some products marked "Ad · affiliate link" are sold on partner websites. We may earn a commission when you buy through these links, at no extra cost to you. Price, delivery and returns for those orders are handled by the partner website.</p>
      </aside>
    </div>
  </section>
</main>
<script>
document.querySelector('.sh-brand-next')?.addEventListener('click', () => {
  const t = document.querySelector('.sh-brand-track');
  const atEnd = t.scrollLeft + t.clientWidth >= t.scrollWidth - 8;
  t.scrollTo({ left: atEnd ? 0 : t.scrollLeft + t.clientWidth * 0.8, behavior: 'smooth' });
});
</script>
<?php require __DIR__ . '/_footer.php'; ?>
