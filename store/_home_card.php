<?php
/**
 * Compact product card for the homepage "Featured products" row.
 * Expects $p = a row with store_card_cols() columns. Listings use store/_card.php.
 */
$hcWish = isset(store_wishlist_ids()[(int) $p['id']]);
$hcImg = store_img($p['cover'] ?? null);
$hcAff = !empty($p['affiliate_url']);   // bought on the partner's site via /store/go/{id}
$hcUrl = $hcAff ? store_go_url((int) $p['id']) : store_url('p/' . $p['slug']);
$hcOut = $hcAff ? ' target="_blank" rel="sponsored nofollow noopener"' : '';
$hcPicked = !empty($p['is_featured']) || $p['vendor_slug'] === 'eclinicpro-picks';
$hcSeller = $hcAff ? (trim((string) ($p['affiliate_merchant'] ?? '')) ?: 'Partner site') : (string) $p['vendor_name'];
$hcRating = (float) ($p['rating_avg'] ?? 0);
$hcRatings = (int) ($p['rating_count'] ?? 0);
$hcPrice = (int) $p['min_price_paise'];
$hcMrp = (int) ($p['mrp_paise'] ?? 0);
?>
<article class="sh-card">
  <a href="<?= e($hcUrl) ?>"<?= $hcOut ?> class="sh-card-img" tabindex="-1" aria-hidden="true">
    <?php if ($hcImg): ?><img src="<?= e($hcImg) ?>" alt="" loading="lazy" decoding="async"><?php else: ?><span>No photo</span><?php endif; ?>
    <?php if (empty($p['in_stock'])): ?><span class="sh-card-oos">Out of stock</span><?php endif; ?>
  </a>
  <div class="sh-card-tags">
    <?php if ($hcPicked): ?><span class="sh-tag is-sand"><?= sh_icon('check', 12) ?>Handpicked</span><?php endif; ?>
    <span class="sh-tag is-mint"><?= sh_icon('badge', 12) ?>Verified Seller</span>
  </div>
  <button type="button" class="st-wish sh-wish <?= $hcWish ? 'is-on' : '' ?>" data-wish="<?= (int) $p['id'] ?>" aria-pressed="<?= $hcWish ? 'true' : 'false' ?>"
          aria-label="Save <?= e($p['name']) ?> to wishlist" onclick="storeToggleWish(this, <?= (int) $p['id'] ?>)"><?= sh_icon('heart', 19) ?></button>
  <div class="sh-card-body">
    <span class="sh-card-brand"><?= !empty($p['brand_name']) ? e($p['brand_name']) . ' / ' : '' ?><?= e($hcSeller) ?></span>
    <a href="<?= e($hcUrl) ?>"<?= $hcOut ?> class="sh-card-name"><?= e($p['name']) ?></a>
    <?php if ($hcRatings > 0): ?>
      <span class="sh-rating" role="img" aria-label="Rated <?= e(number_format($hcRating, 1)) ?> out of 5 by <?= $hcRatings ?> customers">
        <span class="sh-stars" style="--pct:<?= (int) round($hcRating * 20) ?>%">★★★★★</span> (<?= $hcRatings ?>)
      </span>
    <?php endif; ?>
    <div class="sh-card-foot">
      <span class="sh-price">
        <?php if ((int) ($p['variant_count'] ?? 1) > 1): ?><small>From</small><?php endif; ?>
        <b><?= e(store_rupees($hcPrice)) ?></b>
        <?php if ($hcMrp > $hcPrice): ?><s><?= e(store_rupees($hcMrp)) ?></s><?php endif; ?>
      </span>
      <a href="<?= e($hcUrl) ?>"<?= $hcOut ?> class="sh-btn sh-btn-primary sh-btn-xs" aria-label="Buy now: <?= e($p['name']) ?>">Buy Now</a>
    </div>
    <?php if ($hcAff): ?><span class="sh-card-aff">Ad · affiliate link · price may vary</span><?php endif; ?>
  </div>
</article>
