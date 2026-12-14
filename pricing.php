<?php
// =====================================================================
// pricing.php — standalone Software Pricing page, served at /pricing.
//
// One plan only: Standard at ₹999/month + GST, billed monthly. Signup is
// free: phone → code → details, then a free trial (Christmas Offer: till
// 15 Jan 2027, else 30 days). Renewal is paid from the doctor panel.
//
// Name and monthly price come from the app admin (/admin/plans → 'standard')
// via ecp_standard_plan() — the same row checkout charges from.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$plan = ecp_standard_plan();
$gstPct = $plan['gst_percent'];
$perMonth = $plan['monthly'];
$gst = $plan['gst'];
$total = $plan['total'];
$priceLabel = '₹' . number_format($perMonth, fmod($perMonth, 1.0) ? 2 : 0);

$activePage = 'pricing';
$pageTitle = 'Pricing — eClinicPro Clinic Management Software';
$metaDesc  = 'Simple, transparent pricing for eClinicPro clinic management software. One plan with everything included — ' . $priceLabel . '/month + GST, billed monthly. Unlimited patients and staff.';

$signupUrl = ecp_portal_url('/register');
$offer = ecp_trial_offer_active();
$trialText = $offer ? 'free till 15 Jan 2027' : 'free for 30 days';

$inr = static fn (float $n, int $dec = 0): string => '₹' . number_format($n, $dec);

$included = [
    ['🗂️', 'Patient records', 'Visits, history, allergies, attachments — searchable in a second.'],
    ['💊', 'Prescriptions + 100 on WhatsApp', 'A professional Rx pad with findings and diagnosis. Print it, or send it on WhatsApp: 100 a month included.'],
    ['📅', 'Appointments & queue', 'Online booking, walk-ins and a live token queue.'],
    ['🧾', 'Billing & GST invoices', 'Invoices, receipts, payments and Tally-ready exports.'],
    ['🩺', 'Vitals & follow-ups', 'Diagnosis, vitals charts and automatic follow-up tracking.'],
    ['🧬', '50+ specialty forms', 'Dental charts, growth charts, physio plans and more.'],
    ['🎥', 'Teleconsultation', 'Video consults built in — no extra app for patients.'],
    ['🌐', 'Public doctor profile', 'Get found and booked on eclinicpro.com.'],
    ['📊', 'Reports & analytics', 'Daily collections, visits and patient trends.'],
    ['👥', 'Unlimited staff & patients', 'Add a receptionist in seconds: name and mobile number, no email needed.'],
    ['🔒', 'Secure & backed up', 'Encrypted data, role-based access and full audit log.'],
    ['🤝', 'Free onboarding help', 'We help you set up and import your existing data.'],
];

$addons = [
    ['/assets/img/icon/clinic-network.png', 'Clinic Network', 'Add an extra branch under one account. Shared patient records, separate queues per branch.', '+₹999 / month per branch'],
];

// "How it works" — icon key, number-free title, description.
$steps = [
    ['user',     'Sign Up',            'Create your eClinicPro account in seconds — ' . $trialText . ', no card needed.'],
    ['clinic',   'Set Up Clinic',      'Add your clinic details, logo and team.'],
    ['people',   'Add Your Data',      'Import or add patients, services and schedules.'],
    ['calendar', 'Start Using',        'Manage appointments, consultations, prescriptions & billing.'],
    ['growth',   'Grow Your Practice', 'Save time, reduce costs and deliver a better patient experience.'],
];
$stepIcons = [
    'user'     => '<circle cx="10" cy="8" r="4"/><path d="M3 20c0-3.9 3.1-7 7-7 1.4 0 2.7.4 3.8 1.1"/><path d="M19 14v6M16 17h6"/>',
    'clinic'   => '<rect x="3" y="7" width="18" height="14" rx="1.5"/><path d="M8 7V3h8v4"/><path d="M12 4v3M10.5 5.5h3"/><path d="M7 11h2M15 11h2M7 15h2M15 15h2"/><path d="M10 21v-4h4v4"/>',
    'people'   => '<circle cx="12" cy="8" r="3.2"/><path d="M6 20v-1a6 6 0 0 1 12 0v1"/><circle cx="5" cy="10" r="2.2"/><path d="M1.5 18a4 4 0 0 1 4-3.5"/><circle cx="19" cy="10" r="2.2"/><path d="M22.5 18a4 4 0 0 0-4-3.5"/>',
    'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/><path d="m9 15 2 2 4-4"/>',
    'growth'   => '<path d="M4 20v-4M9 20v-7M14 20v-5M19 20V10"/><path d="M4 12 10 7l4 3 7-6"/><path d="M16 4h5v5"/>',
];

$faqs = [
    ['Is there a free trial?', $offer
        ? 'Yes — our Christmas Offer: sign up today and use every feature free till 15 Jan 2027. No card or payment is needed to start. After that it is ' . $priceLabel . ' + GST, renewed from your panel.'
        : 'Yes — every new clinic gets a 30-day free trial with every feature. No card or payment is needed to start.'],
    ['What happens when the free trial ends?', 'We remind you a few days before. Go to Subscription in your doctor panel and pay ' . $priceLabel . ' + GST to keep going — your data and settings stay exactly as they are. Have a discount code? Apply it there before paying.'],
    ['What does the price include?', 'Everything listed on this page: every module, unlimited patients, unlimited staff users, updates and support. The only extras are the optional add-ons.'],
    ['How is GST charged?', '18% GST is added at checkout and shown clearly before you pay. You get a GST invoice by email right after payment.'],
    ['How do I pay?', 'Payment is handled by Razorpay. You can pay with UPI, debit or credit card, net banking or wallets.'],
    ['When can I start using it?', 'Immediately. As soon as you sign up your account is active and you can set up your clinic — no payment needed to start.'],
    ['How does monthly billing work?', 'You pay ' . $priceLabel . ' + GST for one month at a time. We remind you before the month ends and you renew from Subscription in your doctor panel in a couple of clicks. No long contract, and your data is never deleted.'],
    ['How many prescriptions can I send on WhatsApp?', 'Every plan includes 100 WhatsApp prescriptions a month for your clinic. The count resets on the 1st. If you need more, buy a top-up pack from WhatsApp prescriptions in your doctor panel. Packs never expire, are used after your free 100, and come with a GST invoice. Messages that can\'t be delivered are not counted.'],
    ['Can I add more doctors or staff later?', 'Yes. Staff users are unlimited on every plan. Only extra clinic branches are charged, through the Clinic Network add-on.'],
];

require __DIR__ . '/partials/header.php';
?>
<script>if (window.ecpTrack) window.ecpTrack('ViewContent', { content_name: 'Pricing' });</script>

<style>
    .pr-hero {
        position: relative;
        overflow: hidden;
        padding: 120px 0 72px;
        text-align: center;
        background:
            radial-gradient(1000px 420px at 50% -10%, rgba(45, 192, 138, .22), transparent 70%),
            linear-gradient(180deg, #f2fbf7 0%, #ffffff 100%);
    }
    .pr-hero h1 {
        font-size: clamp(32px, 5vw, 56px);
        font-weight: 800;
        letter-spacing: -0.03em;
        line-height: 1.08;
        color: #0d1f12;
        margin: 14px auto 18px;
        max-width: 820px;
    }
    .pr-hero h1 em { font-style: normal; color: #0F9B6E; }
    .pr-hero .pr-lede {
        font-size: 17px;
        line-height: 1.7;
        color: #4e6e56;
        max-width: 640px;
        margin: 0 auto;
    }
    .pr-trust {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px 22px;
        margin-top: 26px;
        font-size: 13.5px;
        color: #3a5742;
    }
    .pr-trust span::before { content: '✓ '; color: #0F9B6E; font-weight: 700; }
    .pr-offer {
        display: inline-block;
        margin: 0 auto 18px;
        padding: 9px 18px;
        border-radius: 999px;
        background: linear-gradient(90deg, #fff4dc, #ffe7c2);
        border: 1px solid #f5c26b;
        color: #8a4b00;
        font-size: 14px;
    }

    /* ── Plan cards ── */
    .pr-plans { padding: 0 0 80px; margin-top: -24px; position: relative; }
    .pr-plan-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 28px;
        max-width: 520px;
        margin: 0 auto;
    }
    .pr-plan {
        position: relative;
        background: #fff;
        border: 1.5px solid #e3efe8;
        border-radius: 24px;
        padding: 34px 32px 30px;
        box-shadow: 0 6px 30px rgba(3, 56, 42, .06);
        display: flex;
        flex-direction: column;
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .pr-plan:hover { transform: translateY(-4px); box-shadow: 0 16px 44px rgba(3, 56, 42, .12); }
    .pr-plan.is-featured {
        border: 2px solid #0F9B6E;
        box-shadow: 0 18px 50px rgba(15, 155, 110, .18);
    }
    .pr-plan-ribbon {
        position: absolute;
        top: -14px;
        left: 50%;
        transform: translateX(-50%);
        background: linear-gradient(90deg, #076B4C, #0F9B6E);
        color: #fff;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        padding: 6px 14px;
        border-radius: 999px;
        white-space: nowrap;
        box-shadow: 0 6px 16px rgba(15, 155, 110, .3);
    }
    .pr-plan-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .pr-plan-term { font-size: 20px; font-weight: 700; color: #0d1f12; }
    .pr-plan-off {
        background: #e8f6ef;
        color: #0B7F5A;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .pr-plan-note { font-size: 14px; color: #6b8a72; margin: 6px 0 22px; }
    .pr-plan-price { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
    .pr-plan-amt { font-size: 56px; font-weight: 700; letter-spacing: -0.04em; color: #0d1f12; line-height: 1; }
    .pr-plan-amt small { font-size: 26px; font-weight: 500; vertical-align: 18px; margin-right: 2px; }
    .pr-plan-per { font-size: 16px; color: #0F9B6E; font-weight: 500; }
    .pr-plan-bill {
        margin: 18px 0 22px;
        padding: 14px 16px;
        background: #f4faf6;
        border-radius: 14px;
        font-size: 13.5px;
        color: #3a5742;
        display: grid;
        gap: 6px;
    }
    .pr-plan-bill div { display: flex; justify-content: space-between; gap: 12px; }
    .pr-plan-bill .pr-total { border-top: 1px dashed #cfe5d8; padding-top: 8px; margin-top: 2px; font-weight: 700; color: #0d1f12; }
    .pr-plan-list { list-style: none; padding: 0; margin: 0 0 26px; display: grid; gap: 9px; flex: 1; }
    .pr-plan-list li { display: flex; gap: 10px; font-size: 14px; color: #3a5742; }
    .pr-plan-list li::before { content: '✓'; color: #0F9B6E; font-weight: 800; flex-shrink: 0; }
    .pr-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 15px 24px;
        border-radius: 999px;
        font-size: 15.5px;
        font-weight: 700;
        text-decoration: none;
        transition: transform .2s ease, box-shadow .2s ease, background .2s ease;
        border: 2px solid #0F9B6E;
    }
    .pr-btn-solid { background: #0F9B6E; color: #fff; }
    .pr-btn-solid:hover { background: #0B7F5A; border-color: #0B7F5A; transform: translateY(-2px); box-shadow: 0 10px 24px rgba(15, 155, 110, .3); }
    .pr-btn-line { background: #fff; color: #0B7F5A; }
    .pr-btn-line:hover { background: #f0faf5; transform: translateY(-2px); }
    .pr-plan-fine { font-size: 12px; color: #6b8a72; text-align: center; margin-top: 12px; }
    .pr-secure {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        align-items: center;
        gap: 8px 18px;
        margin-top: 30px;
        font-size: 13px;
        color: #6b8a72;
    }
    .pr-secure b { color: #3a5742; }

    /* ── Section shell ── */
    .pr-section { padding: 84px 0; }
    .pr-section.alt { background: #f6faf8; border-top: 1px solid #e6f0ea; border-bottom: 1px solid #e6f0ea; }
    .pr-head { text-align: center; max-width: 660px; margin: 0 auto 48px; }
    .pr-head h2 { font-size: clamp(26px, 3.6vw, 40px); font-weight: 800; letter-spacing: -0.025em; color: #0d1f12; margin: 12px 0 12px; }
    .pr-head p { font-size: 16px; line-height: 1.7; color: #4e6e56; margin: 0; }

    /* ── Everything included ── */
    .pr-inc-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 18px;
        max-width: 1120px;
        margin: 0 auto;
    }
    .pr-inc {
        background: #fff;
        border: 1.5px solid #e6f0ea;
        border-radius: 18px;
        padding: 22px 20px;
        transition: border-color .2s ease, transform .2s ease;
    }
    .pr-inc:hover { border-color: #a8d8be; transform: translateY(-3px); }
    .pr-inc-ic {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: #e8f6ef;
        display: grid;
        place-items: center;
        font-size: 22px;
        margin-bottom: 14px;
    }
    .pr-inc b { display: block; font-size: 15px; color: #0d1f12; margin-bottom: 6px; }
    .pr-inc p { font-size: 13.5px; line-height: 1.6; color: #6b8a72; margin: 0; }

    /* ── Add-ons ── */
    .pr-addons { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; max-width: 900px; margin: 0 auto; }
    .pr-addon { display: flex; gap: 16px; background: #fff; border: 1.5px solid #e6f0ea; border-radius: 18px; padding: 24px; }
    .pr-addon-ic { width: 52px; height: 52px; border-radius: 14px; background: #e8f6ef; display: grid; place-items: center; flex-shrink: 0; }
    .pr-addon-ic img { width: 30px; height: auto; filter: brightness(0) saturate(100%) invert(28%) sepia(63%) saturate(1045%) hue-rotate(134deg) brightness(92%) contrast(93%); }
    .pr-addon b { display: block; font-size: 16px; color: #0d1f12; margin-bottom: 6px; }
    .pr-addon p { font-size: 13.5px; line-height: 1.6; color: #6b8a72; margin: 0 0 10px; }
    .pr-addon span { font-size: 14px; font-weight: 700; color: #0B7F5A; }

    /* ── How it works: step cards + device preview ── */
    .pr-how { background: radial-gradient(900px 520px at 85% 60%, #e3f7ec 0%, rgba(227,247,236,0) 70%), linear-gradient(180deg, #f7fbf9 0%, #fff 100%); overflow: hidden; }
    .pr-how-pill { display: inline-flex; align-items: center; gap: 10px; padding: 8px 20px 8px 8px; border-radius: 999px; background: #e3f5eb; color: #0d1f12; font-weight: 700; font-size: 16px; }
    .pr-how-pill i { width: 30px; height: 30px; border-radius: 50%; background: #0F9B6E; display: grid; place-items: center; }
    .pr-how .pr-head { max-width: 860px; }
    .pr-how .pr-head h2 { font-size: clamp(28px, 4.4vw, 50px); }
    .pr-how .pr-head h2 em { font-style: normal; color: #0F9B6E; }
    .pr-how-grid { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 40px; align-items: center; max-width: 1200px; margin: 0 auto; }
    .pr-steps { list-style: none; margin: 0; padding: 0 0 0 46px; position: relative; display: flex; flex-direction: column; gap: 20px; }
    .pr-step { position: relative; display: flex; align-items: center; gap: 18px; background: rgba(255,255,255,.9); border: 1.5px solid #e3efe8; border-radius: 22px; padding: 16px 22px 16px 16px; box-shadow: 0 10px 30px rgba(13, 31, 18, .06); transition: transform .2s ease, box-shadow .2s ease; }
    .pr-step:hover { transform: translateX(4px); box-shadow: 0 14px 34px rgba(15, 155, 110, .12); }
    .pr-step::before { content: ""; position: absolute; z-index: 1; left: -28px; top: 50%; width: 14px; height: 14px; margin-top: -7px; border-radius: 50%; background: #0F9B6E; box-shadow: 0 0 0 4px #fff; }
    /* Curved dashed connector: a "(" arc from this step's dot to the next one's. */
    .pr-step:not(:last-child)::after { content: ""; position: absolute; left: -45px; top: 50%; width: 24px; height: calc(100% + 20px); box-sizing: border-box; border: 2px dashed #5fbf8f; border-right: 0; border-radius: 100% 0 0 100% / 50% 0 0 50%; pointer-events: none; }
    .pr-step-ic { width: 76px; height: 76px; flex-shrink: 0; border-radius: 50%; background: #e3f5eb; color: #0B7F5A; display: grid; place-items: center; }
    .pr-step-ic svg { width: 36px; height: 36px; }
    .pr-step-t { display: flex; align-items: baseline; gap: 12px; margin-bottom: 4px; }
    .pr-step-t span { font-size: 17px; font-weight: 800; color: #0F9B6E; }
    .pr-step b { font-size: 19px; font-weight: 800; color: #0d1f12; letter-spacing: -0.01em; }
    .pr-step p { font-size: 14.5px; color: #4e6e56; line-height: 1.55; margin: 0; }
    .pr-how-visual { position: relative; }
    .pr-how-visual::before { content: ""; position: absolute; inset: 6% -4% 0 8%; border-radius: 48% 52% 46% 54%; background: #d5f2e2; opacity: .7; z-index: 0; }
    .pr-how-visual img { position: relative; z-index: 1; display: block; width: 100%; height: auto; filter: drop-shadow(0 30px 40px rgba(13, 31, 18, .16)); }
    .pr-steps-done { text-align: center; margin-top: 40px; font-size: 14.5px; color: #3a5742; }
    .pr-steps-done b { color: #0B7F5A; }

    /* ── FAQ ── */
    .pr-faq { max-width: 780px; margin: 0 auto; display: grid; gap: 12px; }
    .pr-faq details { background: #fff; border: 1.5px solid #e6f0ea; border-radius: 14px; padding: 0 20px; transition: border-color .2s ease; }
    .pr-faq details[open] { border-color: #a8d8be; }
    .pr-faq summary { cursor: pointer; list-style: none; padding: 18px 0; font-weight: 600; font-size: 15.5px; color: #0d1f12; display: flex; justify-content: space-between; gap: 16px; }
    .pr-faq summary::-webkit-details-marker { display: none; }
    .pr-faq summary::after { content: '+'; color: #0F9B6E; font-size: 22px; line-height: 1; transition: transform .2s ease; }
    .pr-faq details[open] summary::after { transform: rotate(45deg); }
    .pr-faq details p { margin: 0 0 18px; font-size: 14.5px; line-height: 1.7; color: #4e6e56; }

    /* ── Final CTA ── */
    .pr-cta {
        max-width: 1000px;
        margin: 0 auto;
        border-radius: 28px;
        padding: 52px 40px;
        text-align: center;
        color: #fff;
        background: linear-gradient(120deg, #03382A, #076B4C 55%, #0F9B6E);
        box-shadow: 0 24px 60px rgba(3, 56, 42, .25);
    }
    .pr-cta h2 { font-size: clamp(26px, 3.6vw, 38px); font-weight: 800; letter-spacing: -0.02em; margin: 0 0 12px; }
    .pr-cta p { font-size: 16px; opacity: .88; margin: 0 auto 28px; max-width: 560px; line-height: 1.7; }
    .pr-cta-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
    .pr-cta .pr-btn { width: auto; min-width: 200px; }
    .pr-cta .pr-btn-solid { background: #fff; color: #03382A; border-color: #fff; }
    .pr-cta .pr-btn-solid:hover { background: #e8f6ef; border-color: #e8f6ef; box-shadow: none; }
    .pr-cta .pr-btn-line { background: transparent; color: #fff; border-color: rgba(255, 255, 255, .55); }
    .pr-cta .pr-btn-line:hover { background: rgba(255, 255, 255, .1); }

    @media (max-width: 1000px) {
        .pr-inc-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pr-how-grid { grid-template-columns: 1fr; gap: 36px; }
        .pr-how-visual { max-width: 680px; margin: 0 auto; order: -1; }
    }
    @media (max-width: 760px) {
        .pr-hero { padding: 100px 0 56px; }
        .pr-plan-grid, .pr-addons { grid-template-columns: 1fr; }
        .pr-plan { padding: 30px 22px 24px; }
        .pr-section { padding: 64px 0; }
        .pr-cta { padding: 40px 22px; border-radius: 22px; }
    }
    @media (max-width: 480px) {
        .pr-inc-grid { grid-template-columns: 1fr; }
        .pr-step { gap: 12px; padding: 12px 14px 12px 12px; border-radius: 18px; }
        .pr-step-ic { width: 54px; height: 54px; }
        .pr-step-ic svg { width: 26px; height: 26px; }
        .pr-step b { font-size: 16px; }
        .pr-step p { font-size: 13.5px; }
    }
</style>

<!-- ═══════ HERO ═══════ -->
<section class="pr-hero">
    <div class="wrap reveal">
        <p class="hp-eyebrow">Pricing</p>
        <h1>One plan. <em>Everything included.</em></h1>
        <p class="pr-lede">
            No tiers, no per-seat games, no surprise upsells. One monthly price gets you every
            feature, every specialty and unlimited staff — no long contract.
        </p>
        <?php if ($offer): ?>
            <p class="pr-offer">🎄 <b>Christmas Offer</b> — sign up today, free till <b>15 Jan 2027</b>. No card needed.</p>
        <?php endif; ?>
        <div class="pr-trust">
            <span>Unlimited patients</span>
            <span>Unlimited staff users</span>
            <span>GST invoice included</span>
            <span><?= $offer ? 'Free till 15 Jan 2027' : '30-day free trial' ?></span>
            <span>No card to start</span>
        </div>
    </div>
</section>

<!-- ═══════ PLAN ═══════ -->
<section class="pr-plans" id="plans">
    <div class="wrap">
        <div class="pr-plan-grid reveal">
            <article class="pr-plan is-featured">
                <span class="pr-plan-ribbon">★ Everything included</span>
                <div class="pr-plan-top">
                    <span class="pr-plan-term"><?= e($plan['name']) ?></span>
                    <span class="pr-plan-off">Billed monthly</span>
                </div>
                <p class="pr-plan-note">The complete clinic system. Pay month to month — no long contract.</p>

                <div class="pr-plan-price">
                    <span class="pr-plan-amt"><small>₹</small><?= e(ltrim($priceLabel, '₹')) ?></span>
                    <span class="pr-plan-per">/month + GST</span>
                </div>

                <div class="pr-plan-bill">
                    <div><span>Plan price (1 month)</span><span><?= $inr($perMonth, 2) ?></span></div>
                    <div><span>GST (<?= (int) $gstPct ?>%)</span><span><?= $inr($gst, 2) ?></span></div>
                    <div class="pr-total"><span>Total per month</span><span><?= $inr($total, 2) ?></span></div>
                </div>

                <ul class="pr-plan-list">
                    <li>Patient Records</li>
                    <li>Appointments &amp; walk-in queue</li>
                    <li>Prescriptions &amp; Pharmacy</li>
                    <li><strong>100 WhatsApp prescriptions / month</strong></li>
                    <li>Billing &amp; invoicing (GST-ready)</li>
                    <li>Vitals, diagnosis, follow-up tracking</li>
                    <li>Daily reports &amp; analytics</li>
                    <li>Unlimited patients, unlimited staff users</li>
                    <li>Public doctor profile on eclinicpro.com</li>
                    <li>1 Instagram Reel post per month</li>
                </ul>

                <a href="<?= e($signupUrl) ?>" class="pr-btn pr-btn-solid"><?= $offer ? 'Start free till 31 Dec →' : 'Start free trial →' ?></a>
                <p class="pr-plan-fine">No card to start · Renew later via Razorpay · UPI, cards, net banking</p>
            </article>
        </div>

        <div class="pr-secure">
            <span>⚡ <b>Instant access</b> — no payment to start</span>
            <span>🔒 <b>256-bit SSL</b> secure renewal</span>
            <span>🧾 <b>GST invoice</b> emailed on every payment</span>
        </div>
    </div>
</section>

<!-- ═══════ EVERYTHING INCLUDED ═══════ -->
<section class="pr-section alt">
    <div class="wrap">
        <div class="pr-head reveal">
            <p class="hp-eyebrow">What you get</p>
            <h2>Everything your clinic needs, in one price</h2>
            <p>No modules to unlock and no feature gates. Every plan gets the full system from day one.</p>
        </div>
        <div class="pr-inc-grid reveal">
            <?php foreach ($included as [$ic, $name, $desc]): ?>
                <div class="pr-inc">
                    <div class="pr-inc-ic" aria-hidden="true"><?= $ic ?></div>
                    <b><?= e($name) ?></b>
                    <p><?= e($desc) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════ ADD-ONS ═══════ -->
<section class="pr-section alt">
    <div class="wrap">
        <div class="pr-head reveal">
            <p class="hp-eyebrow">Optional add-ons</p>
            <h2>Grow when you are ready</h2>
            <p>Add these any time from inside the app. You never pay for what you don't use.</p>
        </div>
        <div class="pr-addons reveal">
            <?php foreach ($addons as [$img, $name, $desc, $price]): ?>
                <div class="pr-addon">
                    <div class="pr-addon-ic"><img src="<?= e($img) ?>" alt="" width="30" height="30"></div>
                    <div>
                        <b><?= e($name) ?></b>
                        <p><?= e($desc) ?></p>
                        <span><?= e($price) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════ HOW IT WORKS ═══════ -->
<section class="pr-section pr-how">
    <div class="wrap">
        <div class="pr-head reveal">
            <span class="pr-how-pill"><i aria-hidden="true"><svg width="12" height="12" viewBox="0 0 12 12"><path d="M3 1.5v9l7.5-4.5z" fill="#fff"/></svg></i>How it works</span>
            <h2>Get your clinic online in just <em>5 simple steps</em></h2>
            <p>A quick and hassle-free setup to manage your clinic, patients and practice — all in one place.</p>
        </div>
        <div class="pr-how-grid">
            <ol class="pr-steps reveal">
                <?php foreach ($steps as $i => [$icon, $name, $desc]): ?>
                    <li class="pr-step">
                        <div class="pr-step-ic" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $stepIcons[$icon] ?></svg>
                        </div>
                        <div>
                            <div class="pr-step-t"><span><?= sprintf('%02d', $i + 1) ?></span><b><?= e($name) ?></b></div>
                            <p><?= e($desc) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
            <div class="pr-how-visual reveal">
                <img src="/assets/img/home/dk-dashboard.webp" width="1460" height="953" loading="lazy" decoding="async"
                     alt="eClinicPro dashboard on a laptop and phone, showing today's appointments, queue status and completed visits">
            </div>
        </div>
        <p class="pr-steps-done">✅ Account ready the moment you sign up — <b>start seeing patients today.</b></p>
    </div>
</section>

<!-- ═══════ FAQ ═══════ -->
<section class="pr-section alt">
    <div class="wrap">
        <div class="pr-head reveal">
            <p class="hp-eyebrow">FAQ</p>
            <h2>Pricing questions, answered</h2>
        </div>
        <div class="pr-faq reveal">
            <?php foreach ($faqs as $i => [$q, $a]): ?>
                <details<?= $i === 0 ? ' open' : '' ?>>
                    <summary><?= e($q) ?></summary>
                    <p><?= e($a) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════ FINAL CTA ═══════ -->
<section class="pr-section">
    <div class="wrap">
        <div class="pr-cta reveal">
            <h2>Ready to run your clinic beautifully?</h2>
            <p>Sign up in a few minutes and start using eClinicPro right away — <?= e($trialText) ?>, no card needed.</p>
            <div class="pr-cta-actions">
                <a href="<?= e($signupUrl) ?>" class="pr-btn pr-btn-solid"><?= $offer ? 'Start free till 31 Dec →' : 'Start free trial →' ?></a>
                <a href="/book-a-demo" data-open-demo-modal class="pr-btn pr-btn-line">Book a free demo</a>
            </div>
        </div>
    </div>
</section>

<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(static fn ($f) => [
        '@type' => 'Question',
        'name' => $f[0],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
    ], $faqs),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>

<?php
$hideFinalCta = true;
$demoDefaultSpecialty = 'General practice';
$demoSpecKey = 'pricing';
require __DIR__ . '/partials/demo-modal.php';
require __DIR__ . '/partials/footer.php';
