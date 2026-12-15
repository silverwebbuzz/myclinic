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

// "What you get" — three bands of four. Each item: image key, emoji fallback,
// title, description. Drop a 3D illustration at
// /assets/img/pricing/<key>.png (square, transparent, ~256px) and it replaces
// the emoji automatically.
$includedGroups = [
    ['clinical', 'Core Clinical Suite', [
        ['patient-records', '🗂️', 'Patient records', 'Visits, history, allergies, attachments — searchable in a second.'],
        ['prescriptions', '💊', 'Prescriptions + 100 on WhatsApp', 'A professional Rx pad with findings and diagnosis. Print it, or send it on WhatsApp. 100 a month included.'],
        ['vitals', '🩺', 'Vitals & follow-ups', 'Diagnosis, vitals charts and automatic follow-up tracking.'],
        ['specialty-forms', '📋', '50+ specialty forms', 'Dental charts, growth charts, physio plans and more.'],
    ]],
    ['ops', 'Operational Management', [
        ['appointments', '📅', 'Appointments & queue', 'Online booking, walk-ins and a live token queue.'],
        ['billing', '🧾', 'Billing & GST invoices', 'Invoices, receipts, payments and Tally-ready exports.'],
        ['teleconsultation', '🎥', 'Teleconsultation', 'Video consults built in — no extra app for patients.'],
        ['reports', '📊', 'Reports & analytics', 'Daily collections, visits and patient trends.'],
    ]],
    ['growth', 'Growth & Security', [
        ['doctor-profile', '🌐', 'Public doctor profile', 'Get found and booked on eclinicpro.com.'],
        ['staff', '👥', 'Unlimited staff & patients', 'Add a receptionist in seconds: name and mobile number, no email needed.'],
        ['secure', '🔒', 'Secure & backed up', 'Encrypted data, role-based access and full audit log.'],
        ['onboarding', '🤝', 'Free onboarding help', 'We help you set up and import your existing data.'],
    ]],
];

// Optional add-ons: name, description, price, price unit, link label, link URL.
$addons = [
    ['Clinic Network', 'Add an extra branch under one account. Shared patient records, separate queues per branch.', '+₹999', '/ month per branch', 'Explore Clinic Network', '/book-a-demo'],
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
    ['tag', 'Is there a free trial?', $offer
        ? 'Yes — our Christmas Offer: sign up today and use every feature free till 15 Jan 2027. No card or payment is needed to start. After that it is ' . $priceLabel . ' + GST, renewed from your panel.'
        : 'Yes — every new clinic gets a 30-day free trial with every feature. No card or payment is needed to start.'],
    ['calendar', 'What happens when the free trial ends?', 'We remind you a few days before. Go to Subscription in your doctor panel and pay ' . $priceLabel . ' + GST to keep going — your data and settings stay exactly as they are. Have a discount code? Apply it there before paying.'],
    ['layers', 'What does the price include?', 'Everything listed on this page: every module, unlimited patients, unlimited staff users, updates and support. The only extras are the optional add-ons.'],
    ['percent', 'How is GST charged?', '18% GST is added at checkout and shown clearly before you pay. You get a GST invoice by email right after payment.'],
    ['card', 'How do I pay?', 'Payment is handled by Razorpay. You can pay with UPI, debit or credit card, net banking or wallets.'],
    ['bolt', 'When can I start using it?', 'Immediately. As soon as you sign up your account is active and you can set up your clinic — no payment needed to start.'],
    ['doc', 'How does monthly billing work?', 'You pay ' . $priceLabel . ' + GST for one month at a time. We remind you before the month ends and you renew from Subscription in your doctor panel in a couple of clicks. No long contract, and your data is never deleted.'],
    ['whatsapp', 'How many prescriptions can I send on WhatsApp?', 'Every plan includes 100 WhatsApp prescriptions a month for your clinic. The count resets on the 1st. If you need more, buy a top-up pack from WhatsApp prescriptions in your doctor panel. Packs never expire, are used after your free 100, and come with a GST invoice. Messages that can\'t be delivered are not counted.'],
    ['users', 'Can I add more doctors or staff later?', 'Yes. Staff users are unlimited on every plan. Only extra clinic branches are charged, through the Clinic Network add-on.'],
];

// Line icons (24×24, drawn in currentColor) for the FAQ rows and hero badges.
$faqIcons = [
    'tag'      => '<path d="M3 12.2V4.5A1.5 1.5 0 0 1 4.5 3h7.7a1.5 1.5 0 0 1 1.06.44l7.3 7.3a1.5 1.5 0 0 1 0 2.12l-7.7 7.7a1.5 1.5 0 0 1-2.12 0l-7.3-7.3A1.5 1.5 0 0 1 3 12.2Z" fill="currentColor" stroke="none"/><circle cx="8" cy="8" r="1.7" fill="#fff" stroke="none"/>',
    'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="M8 13.5h.01M12 13.5h.01M16 13.5h.01M8 17h.01M12 17h.01M16 17h.01" stroke-width="2.4"/>',
    'layers'   => '<path d="M12 3 2.5 8 12 13l9.5-5L12 3Z" fill="currentColor"/><path d="m2.5 12.2 9.5 5 9.5-5M2.5 16.4l9.5 5 9.5-5"/>',
    'percent'  => '<circle cx="12" cy="12" r="10" fill="currentColor" stroke="none"/><path d="m8.5 15.5 7-7" stroke="#fff"/><circle cx="9" cy="9" r="1.4" stroke="#fff"/><circle cx="15" cy="15" r="1.4" stroke="#fff"/>',
    'card'     => '<rect x="2.5" y="5" width="19" height="14" rx="2.5"/><path d="M2.5 10h19" stroke-width="2.6"/><path d="M6 15h4"/>',
    'bolt'     => '<path d="M13.5 2 4.5 13.5H11L10 22l9-11.5h-6.5L13.5 2Z" fill="currentColor"/>',
    'doc'      => '<path d="M14 2.5H6.5A2 2 0 0 0 4.5 4.5v15a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2V8L14 2.5Z"/><path d="M14 2.5V8h5.5M8.5 12.5h7M8.5 16h7"/>',
    'whatsapp' => '<path d="M3.5 20.5 4.8 16A8.5 8.5 0 1 1 8 19.2l-4.5 1.3Z"/><path d="M9 8.3c.3-.6.7-.6 1-.6l.6.1 1 2.2c.1.3 0 .5-.2.7l-.5.6c.6 1.2 1.6 2.1 2.8 2.7l.6-.6c.2-.2.4-.3.7-.2l2.1 1c.1.4 0 1.2-.6 1.6-.6.5-1.6.7-3.4-.1-1.8-.8-3.5-2.6-4.2-4.2-.6-1.6-.2-2.6.1-3.2Z" fill="currentColor" stroke="none"/>',
    'users'    => '<circle cx="12" cy="7.5" r="3.2" fill="currentColor"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0Z" fill="currentColor"/><circle cx="5" cy="9.5" r="2.3" fill="currentColor"/><circle cx="19" cy="9.5" r="2.3" fill="currentColor"/><path d="M.8 18.5a4.4 4.4 0 0 1 4.6-4.2M23.2 18.5a4.4 4.4 0 0 0-4.6-4.2" stroke-width="2.2"/>',
    'folder'   => '<path d="M3 6.5A1.5 1.5 0 0 1 4.5 5h4.6l2 2.5h8.4A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5v-12Z"/><path d="M3 10.5h18"/>',
    'pill'     => '<rect x="2.6" y="8.6" width="18.8" height="6.8" rx="3.4" transform="rotate(-45 12 12)"/><path d="m8.6 8.6 6.8 6.8"/>',
    'rupee'    => '<path d="M6.5 4h11M6.5 8.5h11M9 4c5.5 0 5.5 9 0 9H6.5l8 7"/>',
    'pulse'    => '<path d="M20.4 12.6 12 21l-8.4-8.4A5 5 0 0 1 12 6a5 5 0 0 1 8.4 6.6Z"/><path d="M2.5 12.5h5l1.5-3 3 6 1.5-3h8"/>',
    'chart'    => '<path d="M4 20V13M9 20V9M14 20v-6M19 20V4" stroke-width="2.6"/>',
    'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
];

// Plan card checklist (icon key, label), shown in two columns.
$planList = [
    ['folder',   'Patient Records (EMR)'],
    ['calendar', 'Appointments & walk-in queue'],
    ['pill',     'Prescriptions & Pharmacy'],
    ['whatsapp', '100 WhatsApp prescriptions / month'],
    ['rupee',    'Billing & invoicing (GST-ready)'],
    ['pulse',    'Vitals, diagnosis, follow-up tracking'],
    ['chart',    'Daily reports & analytics'],
    ['users',    'Unlimited patients, unlimited staff users'],
    ['user',     'Public doctor profile on eclinicpro.com'],
    ['doc',      '50+ Specialty Forms & Teleconsultations'],
];

require __DIR__ . '/partials/header.php';
?>
<script>if (window.ecpTrack) window.ecpTrack('ViewContent', { content_name: 'Pricing' });</script>

<style>
    /* ── Hero: copy + devices on the left, plan card on the right ── */
    .pr-hero {
        position: relative;
        overflow: hidden;
        padding: 96px 0 72px;
        background:
            radial-gradient(ellipse 45% 40% at 0% 0%, #dcf5e8 0%, transparent 70%),
            radial-gradient(ellipse 40% 35% at 100% 100%, #dcf5ec 0%, transparent 70%),
            radial-gradient(ellipse 50% 40% at 25% 100%, #e3f7ef 0%, transparent 70%),
            #fbfefd;
    }
    .pr-hero-badges { display: flex; justify-content: flex-end; flex-wrap: wrap; gap: 12px; margin-bottom: 26px; }
    .pr-hero-badges span {
        display: inline-flex; align-items: center; gap: 9px;
        padding: 10px 20px;
        background: #fff;
        border: 1px solid #e3efe8;
        border-radius: 999px;
        box-shadow: 0 4px 14px rgba(13, 60, 32, .06);
        font-size: 14.5px; font-weight: 600; color: #0b1b2e;
    }
    .pr-hero-badges svg { width: 20px; height: 20px; color: #1a9e52; }
    .pr-hero-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 560px);
        gap: 40px;
        align-items: start;
    }
    .pr-hero-pill {
        display: inline-block;
        margin: 0 0 22px;
        padding: 9px 24px;
        background: #effaf3;
        border: 1px solid #cfeedd;
        border-radius: 999px;
        font-size: 18px; font-weight: 700; color: #0b1b2e;
    }
    .pr-hero-pill i { font-style: normal; color: #1a9e52; margin: 0 4px; }
    .pr-hero h1 {
        font-size: clamp(38px, 4.4vw, 64px);
        font-weight: 900;
        font-style: italic;
        letter-spacing: -0.035em;
        line-height: 1.02;
        margin: 0 0 22px;
    }
    .pr-hero h1 span { display: block; color: #0b1b2e; }
    .pr-hero h1 em {
        display: inline-block;
        color: #0c7a3a;
        padding-bottom: 12px;
        background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 14' preserveAspectRatio='none'%3E%3Cpath d='M70 10C140 3 220 2 296 5' stroke='%230c7a3a' stroke-width='3.5' stroke-linecap='round' fill='none'/%3E%3C/svg%3E") no-repeat right bottom / 75% 12px;
    }
    .pr-hero .pr-lede { font-size: 18px; line-height: 1.6; color: #2c3a46; max-width: 640px; margin: 0 0 24px; }
    .pr-offer {
        display: flex; align-items: center; flex-wrap: wrap; gap: 10px 14px;
        margin: 0 0 18px;
        padding: 10px 12px 10px 0;
        border-radius: 999px;
        background: linear-gradient(90deg, #ffe9e6, #fff1ec 60%, #fff6f1);
        border: 1px solid #ffd9d2;
        font-size: 14.5px; color: #c4302b;
    }
    .pr-offer-gift { font-size: 40px; line-height: 1; margin: -12px -4px -12px -6px; filter: drop-shadow(0 4px 6px rgba(196, 48, 43, .25)); }
    .pr-offer-text { flex: 1; min-width: 220px; }
    .pr-offer-text b { font-size: 17px; font-weight: 800; letter-spacing: -0.01em; }
    .pr-offer-tag { padding: 6px 14px; border-radius: 999px; background: #fff1c7; border: 1px solid #f5d77a; color: #4a3500; font-weight: 600; font-size: 13.5px; white-space: nowrap; }
    .pr-trust { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 28px; }
    .pr-trust span {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 8px 16px;
        background: #fff;
        border: 1px solid #e3efe8;
        border-radius: 999px;
        box-shadow: 0 3px 10px rgba(13, 60, 32, .05);
        font-size: 14px; font-weight: 500; color: #0b1b2e;
    }
    .pr-trust span::before { content: '✓'; color: #1a9e52; font-weight: 900; }
    .pr-hero-devices { display: block; width: 100%; max-width: 720px; height: auto; }

    /* Plan card */
    .pr-plan {
        position: relative;
        margin-top: 24px;
        background: #fff;
        border: 2px solid #bfe6d0;
        border-radius: 28px;
        padding: 52px 30px 26px;
        box-shadow: 0 24px 60px rgba(13, 80, 50, .12);
    }
    .pr-plan-ribbon {
        position: absolute;
        top: -24px;
        left: 70px;
        display: inline-flex; align-items: center; gap: 10px;
        padding: 10px 30px 10px 22px;
        background: linear-gradient(90deg, #0a6b3e, #12924f);
        clip-path: polygon(4% 0, 100% 0, 96% 100%, 0 100%);
        color: #fff;
        font-size: 19px;
        font-weight: 800;
        white-space: nowrap;
    }
    .pr-plan-ribbon span { font-size: 28px; line-height: 1; margin: -8px 0; }
    .pr-plan-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .pr-plan-term { margin: 0; font-size: 34px; font-weight: 900; letter-spacing: -0.02em; color: #0b1b2e; }
    .pr-plan-off {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 7px 16px;
        background: #effaf3;
        border: 1px solid #cfeedd;
        border-radius: 999px;
        color: #0c7a3a; font-size: 14.5px; font-weight: 700;
        white-space: nowrap;
    }
    .pr-plan-off svg { width: 18px; height: 18px; }
    .pr-plan-note { font-size: 15.5px; color: #2c3a46; margin: 6px 0 20px; }
    .pr-plan-price { position: relative; display: flex; align-items: center; margin-bottom: 18px; }
    .pr-plan-amt {
        flex: 1;
        display: flex; align-items: baseline; gap: 12px;
        margin: 0 92px 0 -12px;
        padding: 14px 26px;
        background: linear-gradient(90deg, #0b6e40, #11935a);
        border-radius: 0 999px 999px 0;
        border-top-left-radius: 26px;
        border-bottom-left-radius: 26px;
        color: #fff;
        box-shadow: 0 12px 26px rgba(11, 110, 64, .28);
    }
    .pr-plan-amt b { font-size: clamp(52px, 5.4vw, 72px); font-weight: 900; letter-spacing: -0.04em; line-height: 1; }
    .pr-plan-amt span { font-size: 21px; font-weight: 700; white-space: nowrap; }
    .pr-plan-seal { position: absolute; right: -16px; top: 50%; transform: translateY(-50%) rotate(-6deg); width: 128px; height: 128px; display: grid; place-items: center; }
    .pr-plan-seal svg { position: absolute; inset: 0; width: 100%; height: 100%; filter: drop-shadow(0 8px 12px rgba(180, 120, 0, .3)); }
    .pr-plan-seal svg polygon { fill: #fbbf24; stroke: #f59e0b; stroke-width: 1.5; }
    .pr-plan-seal > span { position: relative; text-align: center; font-size: 15px; line-height: 1.05; color: #1f1400; font-weight: 700; }
    .pr-plan-seal b { font-size: 21px; font-weight: 900; }
    .pr-plan-bill {
        margin: 0 0 22px;
        border: 1px solid #dcefe4;
        border-radius: 14px;
        overflow: hidden;
        font-size: 16px;
        color: #0b1b2e;
    }
    .pr-plan-bill div { display: flex; justify-content: space-between; gap: 12px; padding: 8px 22px; }
    .pr-plan-bill div + div { border-top: 1px solid #e8f3ed; }
    .pr-plan-bill .pr-total { background: linear-gradient(90deg, #d9f3e5, #e8f8ef); font-size: 19px; font-weight: 800; padding: 10px 22px; }
    .pr-plan-bill .pr-total span:last-child { color: #0c7a3a; font-size: 22px; }
    .pr-plan-inc { display: flex; align-items: center; gap: 14px; margin: 0 0 18px; }
    .pr-plan-inc::before, .pr-plan-inc::after { content: ""; flex: 1; height: 1px; background: #bfe6d0; }
    .pr-plan-inc span {
        display: inline-flex; align-items: center; gap: 9px;
        padding: 7px 22px;
        border: 1.5px solid #bfe6d0;
        border-radius: 999px;
        background: #f2fbf6;
        color: #0b4f2c; font-weight: 800; font-size: 16px; letter-spacing: .02em; text-transform: uppercase;
    }
    .pr-plan-inc svg { width: 22px; height: 22px; color: #12924f; }
    .pr-plan-list {
        list-style: none;
        padding: 0;
        margin: 0 0 26px;
        columns: 2;
        column-gap: 30px;
        column-rule: 1px solid #dcefe4;
    }
    .pr-plan-list li { break-inside: avoid; display: flex; align-items: flex-start; gap: 12px; margin-bottom: 12px; font-size: 15px; line-height: 1.35; color: #0b1b2e; }
    .pr-plan-list svg { flex-shrink: 0; width: 24px; height: 24px; color: #12924f; }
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
    .pr-plan-cta { padding: 16px 24px; font-size: 22px; font-weight: 800; border: 0; background: linear-gradient(90deg, #0b6e40, #12924f); box-shadow: 0 12px 26px rgba(11, 110, 64, .28); }
    .pr-plan-cta span { font-size: 26px; }
    .pr-plan-fine { font-size: 14px; color: #2c3a46; text-align: center; margin: 14px 0 0; }
    .pr-plan-fine i { font-style: normal; margin: 0 6px; }

    /* ── Section shell ── */
    .pr-section { padding: 84px 0; }
    .pr-section.alt { background: #f6faf8; border-top: 1px solid #e6f0ea; border-bottom: 1px solid #e6f0ea; }
    .pr-head { text-align: center; max-width: 660px; margin: 0 auto 48px; }
    .pr-head h2 { font-size: clamp(26px, 3.6vw, 40px); font-weight: 800; letter-spacing: -0.025em; color: #0d1f12; margin: 12px 0 12px; }
    .pr-head p { font-size: 16px; line-height: 1.7; color: #4e6e56; margin: 0; }

    /* ── Everything included ── */
    /* Three tinted bands, each with a tab label and four linked cards whose
       illustration sits on the card's top edge. Tones: band bg / band line /
       card bg / card line. */
    .pr-bands { display: flex; flex-direction: column; gap: 44px; max-width: 1140px; margin: 0 auto; }
    .pr-band {
        --band-bg: #f1faf5; --band-line: #cfe9db; --card-bg: #fff6f0; --card-line: #f3d3bf;
        position: relative;
        background: var(--band-bg);
        border: 1.5px solid var(--band-line);
        border-radius: 28px;
        padding: 64px 28px 28px;
    }
    .pr-band--ops    { --band-bg: #f1f6fd; --band-line: #cfdff3; --card-bg: #fff;    --card-line: #d6e3f3; }
    .pr-band--growth { --band-bg: #fff7f1; --band-line: #f3d9c6; --card-bg: #effaf4; --card-line: #c3e6d2; }
    .pr-band-label {
        position: absolute;
        top: -19px;
        left: 24px;
        margin: 0;
        padding: 8px 20px;
        background: #fff;
        border: 1.5px solid var(--band-line);
        border-radius: 999px;
        font-size: 16px;
        font-weight: 700;
        color: #0d1f12;
        box-shadow: 0 4px 14px rgba(13, 31, 18, .05);
    }
    .pr-inc-grid {
        position: relative;
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 22px;
    }
    /* Connector line running behind the cards. */
    .pr-inc-grid::before {
        content: "";
        position: absolute;
        left: 4%;
        right: 4%;
        top: 58%;
        border-top: 1.5px solid var(--card-line);
        z-index: 0;
    }
    .pr-inc {
        position: relative;
        z-index: 1;
        background: var(--card-bg);
        border: 1.5px solid var(--card-line);
        border-radius: 20px;
        padding: 80px 20px 22px;
        margin-top: 66px;
        transition: transform .2s ease, box-shadow .2s ease;
    }
    .pr-inc:hover { transform: translateY(-4px); box-shadow: 0 14px 30px rgba(13, 31, 18, .08); }
    .pr-inc-ic {
        position: absolute;
        top: -70px;
        left: 50%;
        width: 150px;
        height: 140px;
        transform: translateX(-50%);
        display: grid;
        place-items: center;
        pointer-events: none;
    }
    .pr-inc-ic img { width: 100%; height: 100%; object-fit: contain; filter: drop-shadow(0 8px 12px rgba(13, 31, 18, .16)); }
    .pr-inc-ic span { font-size: 62px; line-height: 1; filter: drop-shadow(0 8px 10px rgba(13, 31, 18, .18)); }
    .pr-inc b { display: block; font-size: 15.5px; color: #0d1f12; margin-bottom: 6px; }
    .pr-inc p { font-size: 14px; line-height: 1.6; color: #3d5645; margin: 0; }

    /* ── Add-ons ── */
    /* Copy + add-on card on the left, branch-network drawing on the right. */
    .pr-grow { background: radial-gradient(ellipse at 30% 10%, #f7f8fd 0%, #eef1f9 70%); border-top: 1px solid #e4e8f3; border-bottom: 1px solid #e4e8f3; }
    .pr-grow-grid {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
        align-items: end;
        gap: 48px;
        max-width: 1040px;
        margin: 0 auto;
    }
    .pr-grow h2 { font-size: clamp(26px, 3.4vw, 38px); font-weight: 800; letter-spacing: -0.025em; color: #111a2e; margin: 0 0 10px; }
    .pr-grow-lead { font-size: 15.5px; line-height: 1.6; color: #4a5468; margin: 0 0 30px; }
    .pr-addon {
        background: #fff;
        border: 1px solid #e2e6f0;
        border-radius: 14px;
        padding: 26px 30px 24px;
        box-shadow: 0 10px 30px rgba(30, 47, 90, .06);
    }
    .pr-addon-name { font-size: 13px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #5b6578; margin: 0 0 10px; }
    .pr-addon-desc { font-size: 14.5px; line-height: 1.6; color: #4a5468; margin: 0 0 18px; }
    .pr-addon-price { margin: 0 0 16px; color: #6b7487; font-size: 15px; }
    .pr-addon-price strong { font-size: 26px; font-weight: 800; letter-spacing: -0.02em; color: #111a2e; }
    .pr-addon-link { display: inline-flex; align-items: center; gap: 6px; font-size: 15px; font-weight: 700; color: #0B7F5A; text-decoration: none; }
    .pr-addon-link span { transition: transform .2s ease; }
    .pr-addon-link:hover span { transform: translateX(3px); }
    .pr-grow-visual svg { display: block; width: 100%; height: auto; overflow: visible; }
    .pr-net-lines { stroke: #b9c3d6; }
    .pr-net-branch { color: #2f9c74; }
    .pr-net-main { color: #3d5a80; }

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
    /* Doctor + help card on the left, icon accordion on the right. */
    .pr-faq-sec {
        position: relative;
        overflow: hidden;
        background:
            radial-gradient(ellipse 40% 50% at 0% 0%, #e3f6ea 0%, transparent 70%),
            radial-gradient(ellipse 35% 45% at 100% 0%, #e6f7ed 0%, transparent 70%),
            radial-gradient(ellipse 30% 30% at 100% 100%, #eaf8f0 0%, transparent 70%),
            #fbfdfc;
        border-top: 1px solid #e6f0ea;
    }
    .pr-faq-pill { display: flex; align-items: center; justify-content: center; gap: 0; margin: 0; }
    .pr-faq-pill::before, .pr-faq-pill::after { content: ""; width: 90px; height: 2px; }
    .pr-faq-pill::before { background: linear-gradient(90deg, transparent, #1fae5b); }
    .pr-faq-pill::after { background: linear-gradient(90deg, #1fae5b, transparent); }
    .pr-faq-pill span { padding: 5px 20px; border: 2px solid #1fae5b; border-radius: 999px; background: #eefaf2; color: #0f8a43; font-weight: 800; font-size: 15px; letter-spacing: .04em; }
    .pr-faq-sec .pr-head { max-width: 760px; }
    .pr-faq-sec .pr-head h2 { color: #0b1b2e; }
    .pr-faq-sec .pr-head h2 em {
        font-style: italic;
        color: #0c7a3a;
        padding-bottom: 6px;
        background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 200 12' preserveAspectRatio='none'%3E%3Cpath d='M3 8.5C50 4 120 3 197 5.5' stroke='%2322b45e' stroke-width='5' stroke-linecap='round' fill='none'/%3E%3C/svg%3E") no-repeat left bottom / 100% 10px;
    }
    .pr-faq-grid {
        display: grid;
        grid-template-columns: minmax(0, 360px) minmax(0, 1fr);
        gap: 40px;
        align-items: start;
        max-width: 1140px;
        margin: 0 auto;
    }
    .pr-faq-side { position: relative; text-align: center; }
    .pr-faq-side img { display: block; width: 100%; height: auto; }
    .pr-faq-help {
        position: relative;
        margin: -64px 12px 0;
        padding: 56px 24px 26px;
        background: linear-gradient(180deg, #f1fbf5, #fff 60%);
        border: 1px solid #e3f1e8;
        border-radius: 24px;
        box-shadow: 0 18px 40px rgba(13, 60, 32, .08);
    }
    .pr-faq-help-ic {
        position: absolute;
        top: -38px;
        left: 50%;
        transform: translateX(-50%);
        width: 76px;
        height: 76px;
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 8px 22px rgba(13, 60, 32, .12);
        display: grid;
        place-items: center;
        color: #1fae5b;
    }
    .pr-faq-help-ic svg { width: 38px; height: 38px; }
    .pr-faq-help b { display: block; font-size: 21px; line-height: 1.3; color: #0b1b2e; margin-bottom: 18px; }
    .pr-faq-help-btn {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 12px 32px;
        border: 2px solid #1a9e52;
        border-radius: 999px;
        color: #0c7a3a; font-weight: 700; font-size: 16px; text-decoration: none;
        transition: background .2s ease;
    }
    .pr-faq-help-btn:hover { background: #eefaf2; }

    .pr-faq { display: grid; gap: 12px; }
    .pr-faq details {
        background: #fff;
        border: 1px solid #edf1ef;
        border-radius: 18px;
        box-shadow: 0 4px 14px rgba(13, 40, 24, .06);
        overflow: hidden;
    }
    .pr-faq summary {
        cursor: pointer;
        list-style: none;
        display: flex;
        align-items: center;
        gap: 18px;
        padding: 16px 24px 16px 22px;
        font-weight: 700;
        font-size: 16.5px;
        color: #0b1b2e;
        transition: background .2s ease;
    }
    .pr-faq summary::-webkit-details-marker { display: none; }
    .pr-faq summary:hover { background: #f7fcf9; }
    .pr-faq-ic { flex-shrink: 0; width: 30px; height: 30px; color: #1fae5b; display: grid; place-items: center; }
    .pr-faq-ic svg { width: 28px; height: 28px; }
    .pr-faq-q { flex: 1; }
    .pr-faq-chev { width: 22px; height: 22px; flex-shrink: 0; color: #0b1b2e; transition: transform .2s ease; }
    .pr-faq details[open] summary { background: linear-gradient(90deg, #c9f0d6, #dff6e7 60%, #e6f8ec); }
    .pr-faq details[open] .pr-faq-chev { transform: rotate(180deg); }
    .pr-faq details p {
        margin: 16px 24px 20px 70px;
        padding-left: 14px;
        border-left: 3px solid #1fae5b;
        font-size: 15px;
        line-height: 1.75;
        color: #2c3a46;
    }
    .pr-faq mark { background: #c9f2d7; color: #0a5c2c; font-weight: 700; padding: 1px 8px; border-radius: 999px; }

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
        .pr-inc-grid::before { display: none; }
        .pr-faq-grid { grid-template-columns: 1fr; gap: 32px; }
        .pr-faq-side { max-width: 340px; margin: 0 auto; width: 100%; }
        .pr-how-grid { grid-template-columns: 1fr; gap: 36px; }
        .pr-how-visual { max-width: 680px; margin: 0 auto; order: -1; }
        .pr-hero-grid { grid-template-columns: 1fr; gap: 48px; }
        .pr-hero-badges { justify-content: center; }
        .pr-plan { max-width: 600px; width: 100%; margin: 24px auto 0; }
        .pr-hero-devices { margin: 0 auto; }
    }
    @media (max-width: 760px) {
        .pr-hero { padding: 88px 0 56px; }
        .pr-hero-badges span { padding: 8px 14px; font-size: 13px; }
        .pr-offer { border-radius: 22px; padding: 12px 14px; }
        .pr-offer-gift { margin: 0; font-size: 30px; }
        .pr-plan-ribbon { left: 20px; font-size: 16px; }
        .pr-plan-term { font-size: 28px; }
        .pr-plan-list { columns: 1; }
        .pr-grow-grid { grid-template-columns: 1fr; gap: 32px; }
        .pr-grow-visual { max-width: 420px; margin: 0 auto; width: 100%; }
        .pr-addon { padding: 22px 20px; }
        .pr-plan { padding: 46px 18px 22px; }
        .pr-section { padding: 64px 0; }
        .pr-band { padding: 56px 16px 20px; border-radius: 22px; }
        .pr-cta { padding: 40px 22px; border-radius: 22px; }
    }
    @media (max-width: 480px) {
        .pr-inc-grid { grid-template-columns: 1fr; gap: 14px; }
        .pr-band-label { font-size: 14.5px; left: 16px; }
        .pr-faq summary { gap: 12px; padding: 14px 16px; font-size: 15px; }
        .pr-faq-ic, .pr-faq-ic svg { width: 24px; height: 24px; }
        .pr-faq details p { margin: 14px 16px 18px; }
        .pr-faq-pill::before, .pr-faq-pill::after { width: 48px; }
        .pr-step { gap: 12px; padding: 12px 14px 12px 12px; border-radius: 18px; }
        .pr-step-ic { width: 54px; height: 54px; }
        .pr-step-ic svg { width: 26px; height: 26px; }
        .pr-step b { font-size: 16px; }
        .pr-step p { font-size: 13.5px; }
        .pr-plan-top { flex-wrap: wrap; }
        .pr-plan-amt { margin-right: 44px; padding: 12px 20px; flex-wrap: wrap; gap: 4px 10px; }
        .pr-plan-amt span { font-size: 17px; }
        .pr-plan-seal { width: 104px; height: 104px; right: -8px; }
        .pr-plan-seal > span { font-size: 12.5px; }
        .pr-plan-seal b { font-size: 17px; }
        .pr-plan-bill div { padding: 8px 14px; font-size: 14.5px; }
        .pr-plan-cta { font-size: 18px; }
    }
</style>

<!-- ═══════ HERO + PLAN ═══════ -->
<?php $prIco = static fn (string $k): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $faqIcons[$k] . '</svg>'; ?>
<section class="pr-hero">
    <div class="wrap">
        <div class="pr-hero-badges reveal">
            <span><?= $prIco('bolt') ?>No Setup Fee</span>
            <span><?= $prIco('calendar') ?>No Long Contract</span>
            <span><?= $prIco('layers') ?>Simple &amp; Transparent</span>
        </div>

        <div class="pr-hero-grid">
            <div class="pr-hero-copy reveal">
                <p class="pr-hero-pill">Pricing <i>•</i> Simple &amp; Transparent</p>
                <h1><span>One Plan.</span> <em>Everything Included.</em></h1>
                <p class="pr-lede">
                    No tiers, no per-seat games, no surprise upsells. One monthly price gets you every
                    feature, every specialty and unlimited staff — no long contract.
                </p>
                <?php if ($offer): ?>
                    <p class="pr-offer">
                        <span class="pr-offer-gift" aria-hidden="true">🎁</span>
                        <span class="pr-offer-text"><b>Christmas Special Offer</b> — Sign up today, free till 15 Jan 2027.</span>
                        <span class="pr-offer-tag">No credit card required</span>
                    </p>
                <?php endif; ?>
                <div class="pr-trust">
                    <span>Unlimited patients</span>
                    <span>Unlimited staff users</span>
                    <span>GST invoice included</span>
                    <span><?= $offer ? 'Free till 15 Jan 2027' : '30-day free trial' ?></span>
                    <?php if (!$offer): ?><span>No card to start</span><?php endif; ?>
                </div>
                <img class="pr-hero-devices" src="/assets/img/pricing/hero-devices.png" alt="eClinicPro dashboard on a laptop and phone" width="757" height="372">
            </div>

            <article class="pr-plan reveal" id="plans">
                <span class="pr-plan-ribbon"><span aria-hidden="true">🎁</span> <?= $offer ? 'Christmas Special Offer' : 'Everything Included' ?></span>
                <div class="pr-plan-top">
                    <h2 class="pr-plan-term"><?= e(preg_match('/\bplan$/i', trim($plan['name'])) ? ucwords(trim($plan['name'])) : ucwords(trim($plan['name'])) . ' Plan') ?></h2>
                    <span class="pr-plan-off"><?= $prIco('calendar') ?>Billed Monthly</span>
                </div>
                <p class="pr-plan-note">The complete clinic system. Pay month to month — no long contract.</p>

                <div class="pr-plan-price">
                    <p class="pr-plan-amt"><b><?= e($priceLabel) ?></b> <span>/month + GST</span></p>
                    <span class="pr-plan-seal" aria-hidden="true">
                        <svg viewBox="0 0 100 100"><polygon points="<?php
                            $pts = [];
                            for ($i = 0; $i < 32; $i++) {
                                $r = $i % 2 ? 44 : 50;
                                $a = M_PI * $i / 16;
                                $pts[] = round(50 + $r * sin($a), 1) . ',' . round(50 - $r * cos($a), 1);
                            }
                            echo implode(' ', $pts);
                        ?>"/></svg>
                        <span><?= $offer ? '<b>FREE</b> till<br><b>15 Jan</b><br><b>2027</b>' : '<b>FREE</b><br><b>30-day</b><br>trial' ?></span>
                    </span>
                </div>

                <div class="pr-plan-bill">
                    <div><span>Plan price (1 month)</span><span><?= $inr($perMonth, 2) ?></span></div>
                    <div><span>GST (<?= (int) $gstPct ?>%)</span><span><?= $inr($gst, 2) ?></span></div>
                    <div class="pr-total"><span>Total per month</span><span><?= $inr($total, 2) ?></span></div>
                </div>

                <p class="pr-plan-inc"><span><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="m7.5 12.3 3 3 6-6.3" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Everything Included</span></p>

                <ul class="pr-plan-list">
                    <?php foreach ($planList as [$ic, $label]): ?>
                        <li><?= $prIco($ic) ?><span><?= e($label) ?></span></li>
                    <?php endforeach; ?>
                </ul>

                <a href="<?= e($signupUrl) ?>" class="pr-btn pr-btn-solid pr-plan-cta"><?= $offer ? 'Start Free Till 31 Dec' : 'Start Free Trial' ?> <span aria-hidden="true">→</span></a>
                <p class="pr-plan-fine">No card to start <i>•</i> Renew later via Razorpay <i>•</i> UPI, cards, net banking</p>
            </article>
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
        <div class="pr-bands">
            <?php foreach ($includedGroups as [$tone, $groupName, $items]): ?>
                <div class="pr-band pr-band--<?= e($tone) ?> reveal">
                    <h3 class="pr-band-label"><?= e($groupName) ?></h3>
                    <div class="pr-inc-grid">
                        <?php foreach ($items as [$key, $emoji, $name, $desc]):
                            $img = '/assets/img/pricing/' . $key . '.png'; ?>
                            <div class="pr-inc">
                                <div class="pr-inc-ic" aria-hidden="true">
                                    <?php if (is_file(__DIR__ . $img)): ?>
                                        <img src="<?= e($img) ?>" alt="" width="128" height="128" loading="lazy">
                                    <?php else: ?>
                                        <span><?= $emoji ?></span>
                                    <?php endif; ?>
                                </div>
                                <b><?= e($name) ?></b>
                                <p><?= e($desc) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════ ADD-ONS ═══════ -->
<section class="pr-section pr-grow">
    <div class="wrap">
        <div class="pr-grow-grid">
            <div class="pr-grow-copy reveal">
                <h2>Grow when you are ready.</h2>
                <p class="pr-grow-lead">Add extra capabilities whenever your clinic grows. You never pay for what you don't use.</p>
                <?php foreach ($addons as [$name, $desc, $price, $unit, $linkLabel, $linkUrl]): ?>
                    <div class="pr-addon">
                        <p class="pr-addon-name"><?= e($name) ?></p>
                        <p class="pr-addon-desc"><?= e($desc) ?></p>
                        <p class="pr-addon-price"><strong><?= e($price) ?></strong> <span><?= e($unit) ?></span></p>
                        <a class="pr-addon-link" href="<?= e($linkUrl) ?>" data-open-demo-modal><?= e($linkLabel) ?> <span aria-hidden="true">→</span></a>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- One main clinic linked to its branches. -->
            <div class="pr-grow-visual reveal" aria-hidden="true">
                <svg viewBox="0 0 480 280" fill="none">
                    <defs>
                        <symbol id="pr-hosp" viewBox="0 0 24 24">
                            <path d="M3.5 21V9.5h5V4h7v5.5h5V21" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" fill="none"/>
                            <path d="M10 21v-4.5h4V21M12 6.2v3.6M10.2 8h3.6M5.8 12.5v2.5M18.2 12.5v2.5M2.5 21h19" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" fill="none"/>
                        </symbol>
                        <filter id="pr-tile-shadow" x="-30%" y="-30%" width="160%" height="170%">
                            <feDropShadow dx="0" dy="4" stdDeviation="5" flood-color="#1e2f5a" flood-opacity=".10"/>
                        </filter>
                    </defs>
                    <g class="pr-net-lines" stroke-width="1.6" fill="none">
                        <path d="M113 40H128Q140 40 140 52V108Q140 120 152 120H188"/>
                        <path d="M63 140H188"/>
                        <path d="M113 240H128Q140 240 140 228V172Q140 160 152 160H188"/>
                        <path d="M367 40H352Q340 40 340 52V108Q340 120 328 120H292"/>
                        <path d="M417 140H292"/>
                        <path d="M367 240H352Q340 240 340 228V172Q340 160 328 160H292"/>
                    </g>
                    <?php foreach ([[85, 40], [35, 140], [85, 240], [395, 40], [445, 140], [395, 240]] as [$cx, $cy]): ?>
                        <g filter="url(#pr-tile-shadow)">
                            <rect x="<?= $cx - 28 ?>" y="<?= $cy - 28 ?>" width="56" height="56" rx="12" fill="#fff"/>
                        </g>
                        <use href="#pr-hosp" x="<?= $cx - 15 ?>" y="<?= $cy - 15 ?>" width="30" height="30" class="pr-net-branch"/>
                    <?php endforeach; ?>
                    <g filter="url(#pr-tile-shadow)">
                        <rect x="188" y="88" width="104" height="104" rx="18" fill="#fff"/>
                    </g>
                    <use href="#pr-hosp" x="212" y="112" width="56" height="56" class="pr-net-main"/>
                </svg>
            </div>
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
<?php
// Phrases picked out with a green highlight inside answers.
$faqMarks = ['Christmas Offer', $priceLabel . ' + GST'];
$faqAnswer = static function (string $a) use ($faqMarks): string {
    $html = e($a);
    foreach ($faqMarks as $m) {
        $html = str_replace(e($m), '<mark>' . e($m) . '</mark>', $html);
    }
    return $html;
};
?>
<section class="pr-section pr-faq-sec">
    <div class="wrap">
        <div class="pr-head reveal">
            <p class="pr-faq-pill"><span>FAQ</span></p>
            <h2>Pricing Questions, <em>Answered</em></h2>
            <p>Quick answers to common pricing and billing questions.</p>
        </div>
        <div class="pr-faq-grid">
            <aside class="pr-faq-side reveal">
                <img src="/assets/img/pricing/faq-doctor.png" alt="Smiling doctor with a question bubble" width="490" height="508" loading="lazy">
                <div class="pr-faq-help">
                    <span class="pr-faq-help-ic" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><ellipse cx="12" cy="5.5" rx="7.5" ry="2.8"/><path d="M4.5 5.5v13c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8v-13M4.5 9.8c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8M4.5 14.1c0 1.5 3.4 2.8 7.5 2.8s7.5-1.3 7.5-2.8"/></svg>
                    </span>
                    <b>Have a different question?</b>
                    <a href="/contact" class="pr-faq-help-btn">Contact Support <span aria-hidden="true">→</span></a>
                </div>
            </aside>
            <div class="pr-faq reveal">
                <?php foreach ($faqs as $i => [$ic, $q, $a]): ?>
                    <details name="pr-faq"<?= $i === 0 ? ' open' : '' ?>>
                        <summary>
                            <span class="pr-faq-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $faqIcons[$ic] ?></svg></span>
                            <span class="pr-faq-q"><?= e($q) ?></span>
                            <svg class="pr-faq-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p><?= $faqAnswer($a) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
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
        'name' => $f[1],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[2]],
    ], $faqs),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>
</script>

<?php
$hideFinalCta = true;
$demoDefaultSpecialty = 'General practice';
$demoSpecKey = 'pricing';
require __DIR__ . '/partials/demo-modal.php';
require __DIR__ . '/partials/footer.php';
