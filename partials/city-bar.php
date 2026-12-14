<?php
// =====================================================================
// city-bar.php — "Doctors near you" city chip bar, shown above the footer
// on every page (required by partials/footer.php). "All cities" opens the
// #nc-more panel. Styles: assets/css/city-bar.css.
// =====================================================================
$ncTop  = ['Mumbai', 'Hyderabad', 'Chennai', 'Pune', 'Ahmedabad', 'Jaipur', 'Surat', 'Vadodara', 'Indore'];
$ncMore = ['Delhi', 'Bengaluru', 'Kolkata', 'Lucknow', 'Noida', 'Gurgaon', 'Ghaziabad', 'Faridabad', 'Chandigarh',
           'Bhopal', 'Nagpur', 'Nashik', 'Rajkot', 'Udaipur', 'Jodhpur', 'Kota', 'Agra', 'Varanasi', 'Patna',
           'Ranchi', 'Raipur', 'Bhubaneswar', 'Guwahati', 'Ludhiana', 'Amritsar', 'Kochi', 'Coimbatore',
           'Mysuru', 'Mangalore', 'Visakhapatnam'];
try {
    $ncLinks = ecp_presence_city_links(array_merge($ncTop, $ncMore)) ?: [];
} catch (\Throwable $e) {
    error_log('[home-city-bar] ' . $e->getMessage());
    $ncLinks = [];
}
// Only cities that have a live listing page; if the DB is down, fall back to the plain search URL.
$ncHref = static fn (string $c): ?string => $ncLinks ? ($ncLinks[$c] ?? null) : '/find-a-doctor?city=' . rawurlencode($c);
$ncTop  = array_values(array_filter($ncTop,  static fn ($c) => $ncHref($c) !== null));
$ncMore = array_values(array_filter($ncMore, static fn ($c) => $ncHref($c) !== null));
?>
<section class="nc-section" aria-labelledby="nc-title">
    <div class="wrap">
        <div class="nc-bar">
            <h2 class="nc-title" id="nc-title">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7.5 7.5 0 0 0-7.5 7.5C4.5 15.2 12 22 12 22s7.5-6.8 7.5-12.5A7.5 7.5 0 0 0 12 2z" fill="currentColor"/><circle cx="12" cy="9.5" r="2.6" fill="#fff"/></svg>
                Doctors near you
            </h2>
            <ul class="nc-chips">
                <?php foreach ($ncTop as $c): ?>
                    <li><a class="nc-chip" href="<?= e($ncHref($c)) ?>"><?= e($c) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($ncMore): ?>
                <button type="button" class="nc-all" aria-expanded="false" aria-controls="nc-more" data-nc-toggle>
                    <span data-nc-label>All cities</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            <?php endif; ?>
        </div>
        <?php if ($ncMore): ?>
            <div class="nc-more" id="nc-more" hidden>
                <ul class="nc-chips nc-chips-more">
                    <?php foreach ($ncMore as $c): ?>
                        <li><a class="nc-chip" href="<?= e($ncHref($c)) ?>"><?= e($c) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <a class="nc-browse" href="/find-a-doctor">Search doctors in any city
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
            </div>
            <script>
                (function () {
                    var btn = document.querySelector('[data-nc-toggle]'), panel = document.getElementById('nc-more');
                    if (!btn || !panel) return;
                    var label = btn.querySelector('[data-nc-label]');
                    btn.addEventListener('click', function () {
                        var open = btn.getAttribute('aria-expanded') !== 'true';
                        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                        label.textContent = open ? 'Show less' : 'All cities';
                        panel.hidden = !open;
                        btn.closest('.nc-bar').classList.toggle('is-open', open);
                    });
                })();
            </script>
        <?php endif; ?>
    </div>
</section>
