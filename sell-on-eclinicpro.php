<?php
// =====================================================================
// sell-on-eclinicpro.php — seller recruitment landing page (/sell-on-eclinicpro).
//
// Sells becoming a seller on eClinicPro Store and drives sign-ups to the
// seller portal (/vendor/register on app.eclinicpro.com). Always public,
// even before the store goes live, so sellers can onboard early.
//
// Numbers (payout minimum, return window, accept time) are read from the
// same store_* settings as the seller terms. Commission and delivery
// charges are negotiated per seller / per product and set by admin, so
// this page deliberately quotes no rate for either.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/store/_lib.php';

$sellMinPayout = store_rupees((int) store_setting('store_min_payout_paise', '10000'));
$sellReturnWindow = store_return_window_label();
$sellPayoutDay = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'][max(1, min(7, (int) store_setting('store_payout_weekday', '2')))];
$sellDisputeDays = (int) store_setting('store_charge_dispute_days', '7');
$sellAcceptHours = (int) store_setting('store_vendor_accept_sla_hours', '48');
$sellNeedsGstin = store_setting('store_require_gstin', '1') === '1';
$sellStoreLive = store_is_live();
$sellRegisterUrl = ecp_portal_url('/vendor/register');
$sellLoginUrl = ecp_portal_url('/vendor/login');

$pageTitle = 'Sell on eClinicPro Store: reach health-conscious customers | eClinicPro';
$metaDesc = 'Sell health, wellness and personal-care products on eClinicPro Store. No upfront fees, '
    . 'commission agreed with you, delivery handled for you, automatic GST invoices and regular payouts to your bank.';
$activePage = 'sell';
$canonicalUrl = ecp_site_url('/sell-on-eclinicpro');

// Why sell with us — every card maps to something the platform really does.
$sellBenefits = [
    ['🩺', 'Customers who already trust us',
        'Your products are shown to patients who use eClinicPro to find doctors and manage their family’s health: people actively looking after their wellbeing.'],
    ['🆓', 'Nothing upfront, pay only when you sell',
        'No sign-up, listing or monthly fee. Our commission is agreed with you for your products and is deducted only from what you actually sell.'],
    ['🚚', 'Delivery handled for you',
        'Book the courier in one click from your order page. We arrange pickup from your address and delivery to the customer through our courier partners. You pay the actual courier charge for each package, based on its size, weight and destination, and on small orders the customer’s delivery fee is taken off it. It is deducted from your payouts, so there is nothing to pay upfront.'],
    ['💳', 'Prepaid orders only',
        'Every customer pays online before you ship. There is no cash-on-delivery, so no unpaid parcels and no chasing money.'],
    ['🧾', 'GST invoices made automatically',
        'A tax invoice in your name and GSTIN is created for every package, and credit notes for refunds. Download your GST register as a CSV for your CA.'],
    ['🏦', 'Paid every ' . $sellPayoutDay,
        'Every ' . $sellPayoutDay . ' we pay all earnings that have cleared the ' . $sellReturnWindow . ' return window to your verified bank account, with a statement listing every order and deduction. Disagree with a charge? Dispute it within ' . $sellDisputeDays . ' days and it is held out of your payout until we reply.'],
    ['🎁', 'Our offers don’t cost you',
        'When eClinicPro runs a coupon, we fund the discount. Your earnings stay exactly the same.'],
    ['📊', 'A simple seller dashboard',
        'Orders, stock, returns, payouts and GST documents in one place: easy on a laptop or phone.'],
];

// What a seller needs to get approved (mirrors VendorService::checklist).
$sellNeeds = [
    'Business details and PAN',
    'Bank account + cancelled cheque (for payouts)',
    'Pickup address (where couriers collect orders) and a return address',
    'Licences your products need, for example FSSAI, drug/AYUSH licence or medical-device registration',
];
if ($sellNeedsGstin) {
    array_unshift($sellNeeds, 'GSTIN and GST certificate');
}

$sellFaqs = [
    ['Is there any fee to register or list products?',
        'No. Registering, listing products and using the seller dashboard are free, and there is no monthly fee. We earn a commission only on items you actually sell, plus 18% GST on that commission.'],
    ['How much is the commission?',
        'It depends on your products. Our team agrees the commission with you, for your whole store or product by product, before your products go live. The agreed rate is applied automatically and shown in the breakdown of every order and payout.'],
    ['Who pays for delivery?',
        'You do, at the actual courier charge. We book pickup and delivery through our courier partners, so you never deal with the courier directly. Because products differ in size and weight, the charge is worked out per package from its packed weight, dimensions and delivery pincode. When the customer pays a delivery fee (on small orders), that fee is taken off your courier charge. You see the charge on the order, and it is deducted from your payouts, so you pay nothing upfront. When you add a product, the seller portal shows an estimate of what you will earn per unit after commission and courier.'],
    ['When do I get paid?',
        'Customers pay eClinicPro online at checkout. Your earnings for a package become available ' . $sellReturnWindow . ' after it is delivered (the return window). Every ' . $sellPayoutDay . ' we pay everything that is available to your verified bank account, once your balance is at least ' . $sellMinPayout . '.'],
    ['Do I need a GSTIN?',
        $sellNeedsGstin
            ? 'Yes. You are the seller of record, so every tax invoice is issued in your name and GSTIN. You will also need to report these sales in your GST returns.'
            : 'You are the seller of record, so tax invoices are issued in your name. Please check with your CA whether you need a GSTIN for your turnover and products.'],
    ['What can I sell?',
        'Genuine, sealed health, wellness, personal-care, baby-care and medical-device products that you are legally allowed to sell, with MRP, batch and expiry printed and at least 3 months of shelf life left. Prescription medicines, banned or restricted products and counterfeit goods are not allowed.'],
    ['How do I handle an order?',
        'Accept it within ' . $sellAcceptHours . ' hours, pack it with the invoice, and book the courier from the order page. Print the label and hand the package to the courier at pickup. Tracking updates automatically for you and the customer.'],
    ['What happens with returns?',
        'There are no change-of-mind returns. A customer can ask for a return only within ' . $sellReturnWindow . ' of delivery, with photos, when an item is damaged, defective, wrong or expired. You review each request from your Returns page. When a refund is made, a credit note is created automatically and your earnings are adjusted for those units only.'],
    ['What if a courier loses or damages a package?',
        'The customer is refunded in full. As long as the package was packed properly, eClinicPro normally pays you what you would have earned and claims from the courier itself.'],
    ['How long does approval take?',
        'Once you finish every step of the checklist in the seller portal and submit, our team reviews your documents. You will see your status in the portal, and you can prepare your products while you wait.'],
];

$faqLd = [
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(static fn (array $f): array => [
        '@type' => 'Question',
        'name' => $f[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
    ], $sellFaqs),
];

ob_start(); ?>
<script type="application/ld+json">
<?= json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_PRETTY_PRINT) ?>
</script>
<?php
$extraHead = ob_get_clean();


require __DIR__ . '/partials/header.php';

$cssV = '/assets/css/sell-on-eclinicpro.css?v=' . filemtime(__DIR__ . '/assets/css/sell-on-eclinicpro.css');
$ico = [
    'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'ok'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 3 3 5-6"/>',
    'no'    => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>',
];
$svg = static fn (string $k): string => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ico[$k] . '</svg>';

// Dashboard card is shown as the featured (08) block; the rest are numbered 01-07.
$sellFeatured = array_pop($sellBenefits);

$sellCanSell = [
    ['🧴', 'Vitamins, supplements and nutrition'],
    ['🧼', 'Personal care, skin and hair care'],
    ['🍼', 'Baby and mother care'],
    ['🩹', 'Medical devices, first aid and home health'],
    ['🌿', 'Ayurveda, homeopathy and wellness'],
];
$sellSteps = [
    ['Register', 'Create your seller account with your business name, email and mobile number.'],
    ['Complete your profile', 'Add business details, addresses and bank account, and upload your documents.'],
    ['Get approved', 'Our team checks your documents. Prepare your product listings meanwhile.'],
    ['List your products', 'Add photos, price, stock, HSN and GST rate. Products go live after review.'],
    ['Ship & get paid', 'Accept orders, pack them, book courier in one click, and receive regular payouts.'],
];
?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= e($cssV) ?>">

<main class="sp">

<!-- ═══════════════ HERO ═══════════════ -->
<section class="sp-hero">
    <div class="wrap sp-hero-grid">
        <div>
            <?php if (!$sellStoreLive): ?><span class="sp-soon">Store opening soon · register early</span><br><?php endif; ?>
            <span class="sp-pill">For brands, manufacturers &amp; distributors</span>
            <h1>Sell your health products to customers who care about their health</h1>
            <p class="sp-lede">
                List on eClinicPro Store for free. We bring the customers, collect the payment, arrange delivery and
                create your GST invoices. You pack the order and get paid to your bank.
            </p>
            <div class="sp-ctas">
                <a href="<?= e($sellRegisterUrl) ?>" class="sp-btn sp-btn-solid">Register as a seller <?= $svg('arrow') ?></a>
                <a href="#how" class="sp-btn sp-btn-line">See how it works</a>
            </div>
            <p class="sp-fine"><?= $svg('clock') ?>Free to join <i>·</i> No listing fee <i>·</i> Takes about 10 minutes</p>
        </div>

        <figure class="sp-visual">
            <img src="/assets/img/sell/hero.webp" alt="eClinicPro seller dashboard on a laptop beside health and wellness products" width="1536" height="1024" fetchpriority="high">
        </figure>
    </div>
</section>

<!-- ═══════════════ TERMS ═══════════════ -->
<section class="sp-sec">
    <div class="wrap">
        <div class="sp-head">
            <span class="sp-eyebrow">Simple, transparent terms</span>
            <h2>Simple, transparent terms</h2>
            <p>Clear commercial terms with zero hidden costs</p>
        </div>
        <div class="sp-terms">
            <div class="sp-free">
                <div class="sp-free-row">
                    <div><small>Sign-up, listing &amp; monthly fee</small><b>₹0</b></div>
                    <div><small>Paid upfront</small><b>Nothing</b></div>
                </div>
                <div class="sp-free-foot">No hidden setup costs</div>
            </div>
            <div class="sp-facts">
                <div class="sp-facts-row">
                    <div class="sp-fact"><small>Commission</small><b>Agreed with you</b><span>per product or whole store</span></div>
                    <div class="sp-fact"><small>Delivery</small><b>Actual courier cost</b><span>at actual weight &amp; destination</span></div>
                    <div class="sp-fact"><small>Payment collection</small><b>100% prepaid</b><span>all orders paid online before dispatch</span></div>
                    <div class="sp-fact"><small>Minimum payout</small><b><?= e($sellMinPayout) ?></b><span>direct to your verified bank account</span></div>
                </div>
                <p class="sp-facts-note">Commission is agreed with you, per product or for your whole store. Delivery is booked by us and charged at actual cost per package. Both are deducted from your payouts.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ BENEFITS ═══════════════ -->
<section class="sp-sec sp-soft">
    <div class="wrap">
        <div class="sp-head">
            <span class="sp-eyebrow">Why sell with us</span>
            <h2>Everything you need to sell online, without the hassle</h2>
            <p>Focus on your products. We take care of the customers, payments, shipping and paperwork.</p>
        </div>

        <div class="sp-feat">
            <div class="sp-feat-copy">
                <div class="sp-num">08</div>
                <h3><?= e($sellFeatured[1]) ?></h3>
                <p><?= e($sellFeatured[2]) ?></p>
            </div>
            <div class="sp-feat-mock" aria-hidden="true">
                <div class="sp-main-top">Seller Dashboard<i></i></div>
                <div class="sp-kpis">
                    <div class="sp-kpi"><small></small><b>0</b></div>
                    <div class="sp-kpi"><small></small><b>4</b></div>
                    <div class="sp-kpi"><small></small><b>0</b></div>
                    <div class="sp-kpi"><small></small><b><?= e($sellMinPayout) ?></b></div>
                </div>
                <div class="sp-chart"><svg viewBox="0 0 300 92" preserveAspectRatio="none"><path d="M0 80 C30 76 45 60 75 62 S120 40 150 52 S200 70 225 42 S270 14 300 10" fill="none" stroke="#12a06d" stroke-width="2.4"/></svg></div>
            </div>
        </div>

        <div class="sp-bgrid">
            <?php foreach ($sellBenefits as $i => [$ic, $title, $body]): ?>
                <div class="sp-bcard">
                    <div class="sp-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></div>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($body) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════ HOW IT WORKS ═══════════════ -->
<section class="sp-sec" id="how">
    <div class="wrap">
        <div class="sp-head">
            <span class="sp-eyebrow">How it works</span>
            <h2>How it works</h2>
            <p>Start selling in five steps</p>
        </div>
        <ol class="sp-steps">
            <?php foreach ($sellSteps as $i => [$t, $d]): ?>
                <li>
                    <span class="sp-dot"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                    <div class="sp-step-card"><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- ═══════════════ BEFORE YOU START ═══════════════ -->
<section class="sp-sec sp-soft">
    <div class="wrap">
        <div class="sp-head">
            <span class="sp-eyebrow">Before you start</span>
            <h2>Before you start</h2>
            <p>What you’ll need, and what you can sell</p>
        </div>
        <div class="sp-three">
            <div class="sp-box">
                <h3><?= $svg('ok') ?>Keep these ready</h3>
                <ul class="sp-checks">
                    <?php foreach ($sellNeeds as $need): ?><li><?= e($need) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <div class="sp-box">
                <h3><?= $svg('ok') ?>You can sell</h3>
                <ul class="sp-pills">
                    <?php foreach ($sellCanSell as [$ic, $label]): ?><li><span aria-hidden="true"><?= $ic ?></span><?= e($label) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <div class="sp-box no">
                <h3><?= $svg('no') ?>Not allowed</h3>
                <ul class="sp-checks">
                    <li>Prescription medicines</li>
                    <li>Banned, restricted, counterfeit or grey-market goods</li>
                    <li>Products with medical claims such as “cures diabetes”</li>
                </ul>
                <p class="sp-box-note">Every item must be genuine, sealed, and have at least 3 months of shelf life left when dispatched.</p>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ FAQ ═══════════════ -->
<section class="sp-sec" id="faq">
    <div class="wrap sp-faq-wrap">
        <div class="sp-faq-intro">
            <span class="sp-eyebrow">Questions</span>
            <h2>Frequently asked questions</h2>
            <p>The full seller rules are shown in the seller portal before you start selling.</p>
            <span class="sp-faq-tag">Seller FAQ</span>
            <p>Need more help? <a href="/contact">Contact us</a> and our team will assist you.</p>
        </div>
        <div class="sp-faq">
            <?php foreach ($sellFaqs as $i => [$q, $a]): ?>
                <details>
                    <summary>
                        <span class="sp-faq-n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?>.</span>
                        <span class="sp-faq-q"><?= e($q) ?></span>
                        <span class="sp-plus" aria-hidden="true"></span>
                    </summary>
                    <p><?= e($a) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

</main>

<!-- ═══════════════ FINAL CTA ═══════════════ -->
<?php
$rcIc = static fn (string $p): string => '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
$rcArrow = $rcIc('<path d="M5 12h14M13 6l6 6-6 6"/>');
?>
<link rel="stylesheet" href="/assets/css/cta-banner.css?v=<?= @filemtime(__DIR__ . '/assets/css/cta-banner.css') ?: time() ?>">
<section class="rc-section" id="cta">
    <div class="wrap">
        <div class="rc-banner reveal">
            <img class="rc-photo" src="/assets/img/home/cta-doctor.webp" alt="" width="480" height="504" loading="lazy">
            <div class="rc-copy">
                <h2>Ready to grow <span>your health brand?</span></h2>
                <p>Register for free today. No listing fee, nothing upfront.<br>
                    Our team will help you get your first products live.</p>
                <div class="rc-ctas">
                    <a href="<?= e($sellRegisterUrl) ?>" class="rc-btn rc-btn-primary">Register as a seller <?= $rcArrow ?></a>
                    <a href="<?= e($sellLoginUrl) ?>" class="rc-btn rc-btn-ghost">Already a seller? Sign in <?= $rcArrow ?></a>
                </div>
            </div>
            <ul class="rc-badges">
                <li><span><?= $rcIc('<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>') ?></span>Free to<br>Join</li>
                <li><span><?= $rcIc('<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>') ?></span>Set Up in<br>Minutes</li>
                <li><span><?= $rcIc('<path d="M12 20s-7.5-4.4-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.6-7.5 10-7.5 10z"/>') ?></span>Dedicated<br>Support</li>
            </ul>
        </div>
    </div>
</section>


<?php
$hideFinalCta = true;   // this page has its own seller CTA
require __DIR__ . '/partials/footer.php';
