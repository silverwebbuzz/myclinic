<?php
// =====================================================================
// affiliate-disclosure.php — eClinicPro Affiliate Disclosure
// Brand of Silver Webbuzz Pvt Ltd. Explains affiliate links to Ayurvedic
// and wellness products, commissions, third-party purchases and the
// health-information disclaimer. Written with the Consumer Protection
// Act 2019, ASCI digital-advertising guidelines, AYUSH/FSSAI claim rules
// and the DPDP Act 2023 in mind.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle  = 'Affiliate Disclosure — eClinicPro';
$metaDesc   = 'eClinicPro affiliate disclosure: how we earn commissions on Ayurvedic and wellness product links, at no extra cost to you, and how purchases work.';
$activePage = 'legal';
$lastUpdated = 'November 25, 2026';
$adCss = '/assets/css/affiliate-disclosure.css?v=' . filemtime(__DIR__ . '/assets/css/affiliate-disclosure.css');

require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="<?= e($adCss) ?>">

<main class="ad">
<section class="ad-hero">
    <div class="ad-wrap ad-hero-grid">
        <div>
            <span class="ad-eyebrow">Legal &amp; Policies</span>
            <h1>Affiliate Disclosure</h1>
            <p class="ad-meta">Last updated: <?= e($lastUpdated) ?> – eClinicPro is operated by Silver Webbuzz Pvt Ltd</p>
            <p class="ad-lede">
                Some pages on eclinicpro.com recommend Ayurvedic, herbal, skincare and wellness
                products and contain affiliate links. This page explains what that means for you.
                It forms part of our <a href="/terms">Terms of Service</a>.
            </p>
        </div>
        <svg class="ad-art" viewBox="0 0 420 300" fill="none" stroke="#2fa77f" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <g opacity=".28" stroke-width="1.2"><path d="M110 40v230M160 40v230M260 40v230M310 40v230M70 90h280M70 150h280M70 210h280"/></g>
            <path d="M210 28c28 20 62 26 84 28v82c0 52-38 94-84 116-46-22-84-64-84-116V56c22-2 56-8 84-28z" fill="#fff" stroke-width="4"/>
            <path d="M210 44c22 15 48 21 68 23v70c0 42-30 78-68 96-38-18-68-54-68-96V67c20-2 46-8 68-23z" fill="#f1faf6"/>
            <path d="M210 76c13 9 28 12 40 13v36c0 22-16 40-40 50-24-10-40-28-40-50V89c12-1 27-4 40-13z" fill="#d9f1e7"/>
            <path d="m193 120 12 12 22-24" stroke-width="3.4"/>
            <path d="M176 172l8 8 14-16M176 204l8 8 14-16M212 168h44M212 178h30M212 200h48M212 210h26"/>
            <path d="M294 76h40l26-28h16"/><circle cx="384" cy="48" r="7" fill="#fff"/>
            <path d="M126 168h-30l-22 26h-26"/><circle cx="48" cy="194" r="7" fill="#fff"/>
            <path d="M104 224v14c0 18 12 28 24 28s24-10 24-28v-14"/><circle cx="152" cy="262" r="6" fill="#fff"/>
            <path d="M338 42v-18M329 33h18" opacity=".7"/><path d="M56 118v14M49 125h14" opacity=".7"/>
            <rect x="326" y="218" width="18" height="18" rx="2" opacity=".6"/><rect x="82" y="36" width="20" height="20" rx="3" transform="rotate(45 92 46)" opacity=".6"/>
        </svg>
    </div>
</section>

<section class="ad-body">
    <div class="ad-wrap">
        <div class="ad-short">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 11v6M12 7.5v.2"/></svg>
            <div>
                <h2>The short version:</h2>
                <p>If you click a product link on eClinicPro and buy something on the brand's or seller's website, we may earn a commission. You don't pay anything extra. You buy directly from that seller, who handles the price, delivery, payment and returns. Our product content is general information, not medical advice.</p>
            </div>
        </div>

        <div class="ad-layout">
            <nav class="ad-toc" aria-label="Contents">
                <h2><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/></svg>Contents</h2>
                <ol>
                    <li><a href="#s1"><span>1.</span>What is an affiliate disclosure?</a></li>
                    <li><a href="#s2"><span>2.</span>How eClinicPro earns affiliate commissions</a></li>
                    <li><a href="#s3"><span>3.</span>Affiliate links and third-party websites</a></li>
                    <li><a href="#s4"><span>4.</span>No additional cost to you</a></li>
                    <li><a href="#s5"><span>5.</span>Independence of editorial recommendations</a></li>
                    <li><a href="#s6"><span>6.</span>Product prices and availability</a></li>
                    <li><a href="#s7"><span>7.</span>Purchases, payments, shipping and returns</a></li>
                    <li><a href="#s8"><span>8.</span>Health, Ayurvedic and wellness information disclaimer</a></li>
                    <li><a href="#s9"><span>9.</span>Medical advice and doctor consultation</a></li>
                    <li><a href="#s10"><span>10.</span>Product accuracy and manufacturer claims</a></li>
                    <li><a href="#s11"><span>11.</span>Affiliate programmes and brand mentions</a></li>
                    <li><a href="#s12"><span>12.</span>Advertising and sponsored content</a></li>
                    <li><a href="#s13"><span>13.</span>Third-party privacy and cookie policies</a></li>
                    <li><a href="#s14"><span>14.</span>Applicable laws and compliance</a></li>
                    <li><a href="#s15"><span>15.</span>Changes to this disclosure</a></li>
                    <li><a href="#contact"><span>16.</span>Contact and corporate details</a></li>
                </ol>
            </nav>
            <article class="ad-card">
<section class="ad-sec" id="s1">
<h2>1. What is an affiliate disclosure?.</h2>
    <p>
        An affiliate disclosure is a clear statement that a website may earn money when its
        visitors click certain links and buy products. We publish this page so you know about
        our commercial relationships with brands and sellers before you decide to buy.
    </p>

    
</section>
<section class="ad-sec" id="s2">
<h2>2. How eClinicPro earns affiliate commissions.</h2>
    <p>
        We publish information about Ayurvedic, herbal, healthcare, skincare and wellness
        products. Some product listings include special tracking links, called affiliate links.
    </p>
    <ul>
        <li>When you click an affiliate link, you leave eclinicpro.com and go to the brand's or seller's website.</li>
        <li>If you buy something there, the seller or affiliate network may pay us a commission.</li>
        <li>The commission is usually a percentage of the sale value or a fixed fee. It is paid only for qualifying purchases, under the terms of each programme.</li>
        <li>We may also earn a commission on other products you buy during the same visit to that website.</li>
    </ul>
    <p>
        Under this model, eClinicPro does <strong>not</strong> manufacture, stock, package,
        ship or directly sell affiliate products.
    </p>

    
</section>
<section class="ad-sec" id="s3">
<h2>3. Affiliate links and third-party websites.</h2>
    <p>
        Affiliate links take you to websites that we do not own or control. These may include
        brand websites, online marketplaces and other online sellers.
    </p>
    <ul>
        <li>Each third-party website has its own terms of sale, privacy policy and cookie policy.</li>
        <li>We are not responsible for the content, security or practices of those websites.</li>
        <li>Please read the seller's terms before you buy.</li>
    </ul>
    <p>
        Where practical, we label affiliate links or show a short notice near them, such as
        "Affiliate link" or "We may earn a commission", so the relationship is clear at the
        point where you make your choice.
    </p>

    
</section>
<section class="ad-sec" id="s4">
<h2>4. No additional cost to you.</h2>
    <p>
        You do not pay anything extra because you used our affiliate link. The seller pays our
        commission from its own revenue. The price you pay is set by the seller and is the same
        price you would see if you visited that website directly at the same time.
    </p>
    <p>
        Sellers may run their own offers, coupons or member prices. These are controlled by the
        seller, and we cannot promise that any offer will apply to you.
    </p>

    
</section>
<section class="ad-sec" id="s5">
<h2>5. Independence of editorial recommendations.</h2>
    <p>
        Affiliate commissions do not change our duty to give you honest and transparent
        information. We aim to describe products fairly, based on information available to us,
        and to avoid exaggerated or misleading statements.
    </p>
    <p>To be fully open with you:</p>
    <ul>
        <li>We may choose to feature products from brands and sellers with whom we have affiliate arrangements.</li>
        <li>We do not cover every product available in the market, so our listings are not a complete comparison.</li>
        <li>The order in which products appear may depend on relevance, popularity, availability and, in some cases, our commercial arrangements.</li>
        <li>A product appearing on eClinicPro is not always a personal endorsement or a statement that it is right for you.</li>
        <li>We have <strong>not</strong> independently tested or medically verified every product we list.</li>
    </ul>

    
</section>
<section class="ad-sec" id="s6">
<h2>6. Product prices and availability.</h2>
    <p>
        Prices, discounts, stock and delivery areas change often and are set by each seller.
        Any price or availability shown on eClinicPro is for general reference only and may be
        out of date. The price and terms shown on the seller's website when you place your
        order are the ones that apply.
    </p>

    
</section>
<section class="ad-sec" id="s7">
<h2>7. Purchases, payments, shipping and returns.</h2>
    <p>
        When you buy through an affiliate link, your contract of sale is with the seller, not
        with eClinicPro or Silver Webbuzz Pvt Ltd. The seller is responsible for:
    </p>
    <ul>
        <li>accepting and processing your order and payment;</li>
        <li>invoices and applicable taxes;</li>
        <li>packaging, shipping and delivery;</li>
        <li>cancellations, returns, replacements and refunds;</li>
        <li>product warranties, quality and safety; and</li>
        <li>customer support for your order.</li>
    </ul>
    <p>
        For any problem with an order, please contact the seller directly using the details on
        their website or your order confirmation. If you need help identifying the seller, you
        can write to us (see <a href="#contact">Contact</a>), and we will try to help where we
        reasonably can.
    </p>
    <p>
        Affiliate purchases are not covered by our <a href="/refund-policy">Refund &amp;
        Cancellation Policy</a>, which applies only to the eClinicPro software subscription.
    </p>

    
</section>
<section class="ad-sec" id="s8">
<h2>8. Health, Ayurvedic and wellness information disclaimer.</h2>
<div class="ad-warn"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 2.5 20h19L12 3z"/><path d="M12 10v5M12 17.8v.2"/></svg><div>
<p>
        <strong>Important:</strong> Product content on eClinicPro is general information for awareness only. It is not
        intended to diagnose, treat, cure or prevent any disease.
    </p>
    <ul>
        <li>Ayurvedic, herbal and wellness products can affect people differently. Results are not guaranteed.</li>
        <li>Some products may not be suitable during pregnancy or breastfeeding, for children, or for people with certain health conditions or allergies.</li>
        <li>Herbal products and supplements can interact with prescription or other medicines.</li>
        <li>Always read the label, ingredients, dosage directions and warnings provided by the manufacturer.</li>
        <li>Do not stop or change any prescribed treatment because of information you read on our website.</li>
    </ul>
</div></div>
    <p>
        Before using any Ayurvedic, herbal or wellness product, especially for a health
        condition, please talk to a qualified doctor or registered Ayurvedic practitioner. In a
        medical emergency, contact your nearest hospital or emergency service at once.
    </p>

    
</section>
<section class="ad-sec" id="s9">
<h2>9. Medical advice and doctor consultation.</h2>
    <p>
        Nothing in our product content is medical advice, a prescription or a substitute for a
        consultation with a qualified healthcare professional.
    </p>
    <p>
        eClinicPro also provides clinic software and a directory of doctors and clinics. A
        product appearing on our website does <strong>not</strong> mean that any doctor, clinic
        or healthcare professional listed on eClinicPro has reviewed, recommended or endorsed
        it, unless that is clearly and specifically stated with their consent.
    </p>
    <p>
        eClinicPro is not certified, approved or endorsed by any government authority or
        medical body in connection with its product recommendations.
    </p>

    
</section>
<section class="ad-sec" id="s10">
<h2>10. Product accuracy and manufacturer claims.</h2>
    <p>
        Product names, images, ingredients, descriptions and claims are usually based on
        information published by the manufacturer, brand or seller. We try to keep this
        information accurate and up to date, but we cannot guarantee that it is complete,
        current or free from errors.
    </p>
    <ul>
        <li>Manufacturers may change formulations, packaging or labels without notice.</li>
        <li>Any claim about a product is the responsibility of its manufacturer or seller.</li>
        <li>The label on the product you receive is the most reliable source of product information.</li>
    </ul>
    <p>
        If you spot an error or a claim that seems misleading, please tell us (see
        <a href="#contact">Contact</a>) and we will review it.
    </p>

    
</section>
<section class="ad-sec" id="s11">
<h2>11. Affiliate programmes and brand mentions.</h2>
    <p>
        eClinicPro may participate in affiliate programmes run by affiliate networks, online
        marketplaces and brands directly. These may include, for example:
    </p>
    <ul>
        <li>affiliate networks such as Cuelinks and Admitad;</li>
        <li>the Amazon Associates programme in India; and</li>
        <li>direct partnerships with Ayurvedic and wellness brands.</li>
    </ul>
    <div class="ad-note">
<p>
        We may recommend products from established Indian brands such as Dabur, Himalaya
        Wellness, Kapiva, Baidyanath, Patanjali, Organic India, Zandu, Kama Ayurveda and other
        Ayurvedic and wellness brands. Mentioning a brand does not mean that the brand sponsors,
        endorses or is otherwise associated with eClinicPro beyond any affiliate arrangement
        that may apply.
    </p>
    <p>
        <strong>Amazon Associates:</strong> eClinicPro is a participant in the Amazon Associates
        programme. As an Amazon Associate, we earn from qualifying purchases.
    </p>
    <p>
        All brand names, product names, logos and trademarks belong to their respective owners
        and are used only to identify the products.
    </p>

    
</div>
</section>
<section class="ad-sec" id="s12">
<h2>12. Advertising and sponsored content.</h2>
    <p>
        Besides affiliate links, eClinicPro may sometimes publish paid advertising or content
        created in partnership with a brand. When a brand has paid us, given us free products
        or otherwise has a material connection with content we publish, we will label it
        clearly, for example as "Ad", "Sponsored" or "In partnership with [brand]".
    </p>
    <p>
        We place these labels where you can easily see them, close to the content itself, and
        not only on this page. Sponsored content must still meet the standards in this
        disclosure, including the health-information rules in Sections 8 to 10.
    </p>

    
</section>
<section class="ad-sec" id="s13">
<h2>13. Third-party privacy and cookie policies.</h2>
    <p>
        When you click an affiliate link, the affiliate network or seller may place cookies or
        similar tracking technology on your device. This lets them record that you came from
        eClinicPro so that any commission can be credited to us.
    </p>
    <ul>
        <li>Personal data you share with a seller, such as your name, address and payment details, is collected and processed by that seller under its own privacy policy.</li>
        <li>We generally receive only limited, aggregated reports from affiliate networks, such as the number of clicks and sales. We do not receive your payment details.</li>
        <li>You can control or delete cookies through your browser settings. Blocking cookies may affect how some websites work.</li>
    </ul>
    <p>
        For how eClinicPro handles your personal data, and your rights under the Digital
        Personal Data Protection Act, 2023 and other applicable laws, please read our
        <a href="/privacy-policy">Privacy Policy</a>.
    </p>

    
</section>
<section class="ad-sec" id="s14">
<h2>14. Applicable laws and compliance.</h2>
    <p>
        We aim to follow the Indian laws and guidelines that apply to our affiliate and
        advertising activities, including, where applicable:
    </p>
    <ul>
        <li>the Consumer Protection Act, 2019 and the Consumer Protection (E-Commerce) Rules, 2020;</li>
        <li>guidelines on misleading advertisements and endorsements issued under consumer protection law;</li>
        <li>the Advertising Standards Council of India (ASCI) Code and its guidelines for influencer advertising in digital media;</li>
        <li>laws and rules on the advertising of Ayurvedic, Siddha, Unani and Homoeopathy (AYUSH) products;</li>
        <li>Food Safety and Standards Authority of India (FSSAI) requirements on advertising and claims for foods and health supplements;</li>
        <li>the Information Technology Act, 2000 and its rules; and</li>
        <li>the Digital Personal Data Protection Act, 2023 and its rules, to the extent in force.</li>
    </ul>
    <p>
        This page is a transparency statement. It does not limit any rights you have as a
        consumer under Indian law.
    </p>

    
</section>
<section class="ad-sec" id="s15">
<h2>15. Changes to this disclosure.</h2>
    <p>
        We may update this disclosure when our affiliate partners, business practices or legal
        requirements change. Updates are posted on this page with a new "Last updated" date.
    </p>

    
</section>
<section class="ad-sec" id="contact">
<h2>16. Contact and corporate details.</h2>
    <p>
        If you have a question about our affiliate links, a product listing or this disclosure,
        please contact us. For complaints, you can also reach our Grievance Officer as described
        in our <a href="/privacy-policy#grievance">Privacy Policy</a>, or use our
        <a href="/contact">Contact page</a>.
    </p>
    <div class="ad-contact">
        <p><strong>Silver Webbuzz Pvt Ltd</strong> (operating eClinicPro)</p>
        <p>Website: <a href="https://eclinicpro.com">https://eclinicpro.com</a></p>
        <p>Affiliate questions &amp; grievances: <a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a></p>
        <p>Registered office: Ahmedabad, Gujarat, India</p>
    </div>
</section>
            </article>
        </div>
    </div>
</section>
</main>

<script>
// Highlight the Contents entry for the section being read.
(function () {
    var links = [].slice.call(document.querySelectorAll('.ad-toc a'));
    if (!('IntersectionObserver' in window) || !links.length) return;
    var map = {};
    links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (!en.isIntersecting) return;
            links.forEach(function (a) { a.classList.remove('is-active'); });
            var a = map[en.target.id]; if (a) a.classList.add('is-active');
        });
    }, { rootMargin: '-20% 0px -70% 0px' });
    document.querySelectorAll('.ad-sec').forEach(function (s) { io.observe(s); });
})();
</script>

<?php require __DIR__ . '/partials/footer.php'; ?>
