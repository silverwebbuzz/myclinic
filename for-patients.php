<?php
// =====================================================================
// for-patients.php — patient-facing landing page.
//
// Sells the FREE patient account: what a patient gets on eClinicPro
// (bookings, shortlist, family profiles, e-prescriptions, my profile)
// and drives free registration. Registration == the phone-OTP login on
// /patient (first verify creates the identity), so every CTA points there.
//
// Standalone marketing page — mirrors features.php: helpers → header →
// markup → footer.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle = 'For Patients — Book Doctors & Manage Family Health | eClinicPro';
$metaDesc  = 'Create a free eClinicPro patient account: book verified doctors, shortlist favourites, manage family health profiles, store prescriptions, and keep your medical details safe. Free forever — sign in with your phone.';
$activePage = 'for-patients';


$ico = [
    'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
    'pin' => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
    'kit' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M12 11v5M9.5 13.5h5"/>',
    'verified' => '<path d="m12 3 2.4 1.6 2.9-.2 1 2.7 2.5 1.5-.9 2.8.9 2.8-2.5 1.5-1 2.7-2.9-.2L12 21l-2.4-1.6-2.9.2-1-2.7L3.2 15.4l.9-2.8-.9-2.8 2.5-1.5 1-2.7 2.9.2L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'family' => '<circle cx="8" cy="7" r="2.5"/><circle cx="17" cy="9" r="2"/><path d="M3.5 19v-4a4.5 4.5 0 0 1 9 0v4M14 19v-3a3.5 3.5 0 0 1 6 0v3"/>',
    'rx' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h3"/><path d="m14 17 1.5 1.5L18 15.5"/>',
    'micro' => '<path d="M9 3h4l1 5H8l1-5ZM11 8v6M7 21h10M8 18h8a4 4 0 0 0 0-8"/>',
    'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4M8 14h2M12 14h2M8 17h2"/>',
    'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
    'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
    'phone' => '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
    'chat' => '<rect x="3" y="5" width="18" height="13" rx="2"/><path d="M8 11h.01M12 11h.01M16 11h.01M8 18v3l4-3"/>',
    'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3M12 15v2"/>',
    'phonelock' => '<rect x="7" y="3" width="10" height="18" rx="2"/><rect x="10" y="10" width="4" height="4" rx="1"/>',
    'give' => '<path d="M3 15h4l3 2h5l5-3a1.5 1.5 0 0 0-2-2l-3 1.5M3 13v7h4"/><path d="M14 7.5c0-1 1-2 2-2s2 1 2 2c0 1.6-2 3-2 3s-2-1.400-2-3Z"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    'chev' => '<path d="m6 9 6 6 6-6"/>',
    'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
];
$svg = static fn(string $k): string =>
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($ico[$k] ?? '') . '</svg>';

// Photos live in /assets/img/patients/ (soft placeholder if a file is missing).
$photo = static function (string $file, string $alt, string $cls = '') use ($svg): string {
    $p = '/assets/img/patients/' . $file;
    return '<figure class="fp-photo ' . $cls . '">' . (is_file(__DIR__ . $p)
        ? '<img src="' . $p . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '" loading="lazy">'
        : '<span role="img" aria-label="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '">' . $svg('family') . '</span>') . '</figure>';
};

$passRows = [['Bookings', 'Token #14 · Today'], ['Family profiles', 'DOB · Blood group · ABHA'], ['Health vault', 'Rx & Lab Reports']];
$members = [['01 · Self', 'DOB · Blood group · ABHA'], ['02 · Spouse', 'Book & share instantly'], ['03 · Child', 'DOB · Gender · Blood group'], ['04 · Mother', 'ABHA-ready profile'], ['05 · Father', 'ABHA-ready profile']];
$smallCards = [
    ['calendar', 'Token numbers', 'All your bookings in one place', 'Upcoming and past appointments, token numbers, and one-tap call to the clinic. Track pending requests until the clinic confirms.', ''],
    ['heart', 'Up to 5 doctors', 'Shortlist your favourite doctors', 'Save up to 5 doctors you trust so re-booking is one tap away — no searching again next time.', 'is-warm'],
    ['user', 'Fill once', 'One profile, everywhere', 'Keep your contact, address, emergency contact, allergies and chronic conditions ready — so a clinic never asks you to fill the same form twice.', ''],
];
$patientTrust = [
    ['lock', 'Private by default', 'A clinic only ever sees what you choose to share when you book. Your data is isolated per clinic — never sold, never spammed.'],
    ['phonelock', 'No password, no hassle', 'Sign in with just your phone number and a one-time code. Your account is created the first time you verify — nothing to remember.'],
    ['give', 'Free forever', 'The patient account costs nothing. No card, no subscription, no hidden fees — book, store and manage your health at no charge.'],
    ['shield', 'Built for India', 'ABHA-ready, works on any phone, and made for how Indian families actually manage health together.'],
];

// FAQ — single source of truth: rendered as the visible accordion AND
// fed into FAQPage JSON-LD for Google rich results.
$patientFaqs = [
    ['Is the patient account really free?',
        'Yes — completely free, forever. There is no card required, no subscription and no hidden fees. You can book doctors, add family members, store prescriptions and manage your health details at no cost.'],
    ['Do I need to create a password?',
        'No. You sign in with just your mobile number and a one-time code (OTP) sent by SMS. Your free account is created automatically the first time you verify — there is nothing to remember.'],
    ['Is my health data safe and private?',
        'Your data is private by default. A clinic only ever sees what you choose to share when you book an appointment, and your information is isolated per clinic. We never sell your data or send you spam.'],
    ['Do I need to download an app?',
        'No app needed. eClinicPro works right in your phone or computer browser — just open the site and sign in. It is built to work smoothly on any phone.'],
    ['Can I manage my family’s health too?',
        'Yes. You can add up to 6 family members with their date of birth, gender, blood group and ABHA number, book appointments for them, and share their details with the clinic instantly.'],
    ['Can I book a doctor who is not yet on eClinicPro?',
        'Yes. If a clinic has not joined yet, you can still send a booking request — we notify the clinic and track it for you until they confirm.'],
    ['What can I do with my prescriptions?',
        'Your e-prescription vault keeps everything in one place. You can upload prescriptions you already have, and receive new ones straight from your eClinicPro doctor — always with you, whenever you need them.'],
    ['Can I store my old lab reports?',
        'Yes. You can upload past test results — blood work, X-rays, scans and more — as a photo or PDF, for yourself or any family member. Add the lab name and report date so everything stays easy to find, and your full history is with you at every appointment.'],
    ['What is ABHA and do I need it?',
        'ABHA (Ayushman Bharat Health Account) is India’s digital health ID. It is optional — you can add it to your profile and family members if you have one, but you can use every feature without it.'],
];

// FAQPage structured data (rich results) built from the same array.
$faqLd = [
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => array_map(static function (array $f): array {
        return [
            '@type'          => 'Question',
            'name'           => $f[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
        ];
    }, $patientFaqs),
];

ob_start(); ?>
<script type="application/ld+json">
<?= json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
</script>
<?php
$extraHead = ob_get_clean();


require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&display=swap">
<link rel="stylesheet" href="/assets/css/for-patients.css?v=<?= @filemtime(__DIR__ . '/assets/css/for-patients.css') ?: 1 ?>">

<div class="fp">

<!-- HERO -->
<section class="fp-hero">
    <div class="wrap fp-hero-grid">
        <div>
            <span class="fp-pill"><i></i> For Patients · Free forever</span>
            <h1>Your health, and your whole family’s — in one free account</h1>
            <p class="fp-lede">Book verified doctors, keep everyone’s prescriptions and health details in one safe place, and never fill the same clinic form twice. Sign in with just your phone — no password, no cost.</p>
            <div class="fp-btns">
                <a href="/patient" class="fp-btn is-main">Create your free account</a>
                <a href="/find-a-doctor" class="fp-btn">Find a doctor →</a>
            </div>
            <p class="fp-note"><?= $svg('check') ?> Takes 30 seconds · No credit card · Works on any phone</p>
        </div>
        <div class="fp-pass">
            <div class="fp-pass-photo"><?= $photo('hero-family.webp', 'Parents and their daughter smiling on a sofa') ?></div>
            <div class="fp-pass-card">
                <div class="fp-pass-top"><span><?= $svg('user') ?> My Health Pass</span><em>Up to 6 family members</em></div>
                <dl>
                    <?php foreach ($passRows as [$k, $v]): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach; ?>
                </dl>
            </div>
        </div>
    </div>
</section>

<!-- WHAT YOU GET -->
<section class="fp-sec is-soft">
    <div class="wrap">
        <div class="fp-head is-row">
            <div><span class="fp-eyebrow">What you get</span>
                <h2>Everything you need to manage your family’s health</h2>
                <p>One free account unlocks all of this — for you and up to six family members.</p></div>
            <span class="fp-pill is-light">7 patient tools · 1 free account</span>
        </div>

        <article class="fp-big">
            <div class="fp-big-copy">
                <h3><span class="fp-ic"><?= $svg('search') ?></span> Find &amp; book verified doctors</h3>
                <p>Search doctors by city and specialty, see real profiles, and book an appointment online in seconds — even with clinics not yet on eClinicPro.</p>
                <div class="fp-mini">
                    <div class="fp-mini-row"><span><?= $svg('pin') ?> City: Ahmedabad, Mumbai...</span><span><?= $svg('kit') ?> Specialty: General, Pediatrics...</span></div>
                    <div class="fp-mini-doc"><?= $svg('verified') ?><div><b>Verified Doctor Profile</b><small>Online booking · Clinic requests tracked</small></div><a href="/find-a-doctor" class="fp-btn is-main is-sm">Book online</a></div>
                </div>
            </div>
            <?= $photo('doctor-visit.webp', 'A doctor consulting a patient in a clinic') ?>
        </article>

        <div class="fp-duo">
            <article class="fp-family" id="family">
                <span class="fp-ic is-solid"><?= $svg('family') ?></span>
                <h3>Family health profiles</h3>
                <p>Add up to 6 family members with their date of birth, gender, blood group and ABHA number. Book for them and share details with the clinic instantly.</p>
                <div class="fp-members">
                    <?php foreach ($members as [$a, $b]): ?><div><b><?= e($a) ?></b><small><?= e($b) ?></small></div><?php endforeach; ?>
                    <div class="is-add">+ Add up to 6 members</div>
                </div>
            </article>
            <div class="fp-stack">
                <article class="fp-vault is-mint" id="rx">
                    <div class="fp-vault-top"><span class="fp-ic is-white"><?= $svg('rx') ?></span><div><h3>Your e-prescription vault</h3>
                        <p>Upload prescriptions you already have, and receive new ones straight from your eClinicPro doctor — all in one secure place, always with you.</p></div></div>
                    <div class="fp-vault-row"><b>Digital &amp; uploaded prescriptions</b><em>Always with you</em></div>
                </article>
                <article class="fp-vault">
                    <div class="fp-vault-top"><span class="fp-ic"><?= $svg('micro') ?></span><div><h3>Keep every lab report</h3>
                        <p>Blood tests, X-rays, scans — upload your past reports for yourself or any family member, and carry your full history to every appointment.</p></div></div>
                    <div class="fp-vault-row is-grey"><b>Blood tests · X-rays · Scans</b><span>Photo or PDF</span></div>
                </article>
            </div>
        </div>

        <div class="fp-trio">
            <?php foreach ($smallCards as [$i, $tag, $t, $d, $cls]): ?>
            <article class="fp-small <?= $cls ?>">
                <div class="fp-small-top"><span class="fp-ic<?= $cls ? ' is-white' : '' ?>"><?= $svg($i) ?></span><em><?= e($tag) ?></em></div>
                <h3><?= e($t) ?></h3><p><?= e($d) ?></p>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="fp-sec">
    <div class="wrap">
        <div class="fp-head"><span class="fp-eyebrow">How it works</span><h2>Registered in three simple steps</h2></div>
        <div class="fp-steps">
            <article class="fp-step">
                <div class="fp-step-top"><span class="fp-num">01</span><i></i><?= $svg('phone') ?></div>
                <h3>Enter your phone</h3><p>Go to your patient panel and type your mobile number — nothing else needed to start.</p>
                <div class="fp-demo"><small>Mobile number</small><div class="fp-input"><b>+91</b> 98765 43210</div><div class="fp-demo-btn">Send code</div></div>
            </article>
            <article class="fp-step">
                <div class="fp-step-top"><span class="fp-num">02</span><i></i><?= $svg('chat') ?></div>
                <h3>Verify with an OTP</h3><p>We text you a one-time code. Enter it and your free account is created instantly.</p>
                <div class="fp-demo"><small>6-digit code</small><div class="fp-otp"><?php foreach ([4, 8, 2, 9, 1, 6] as $d): ?><span><?= $d ?></span><?php endforeach; ?></div><div class="fp-demo-btn">Create account</div></div>
            </article>
            <article class="fp-step is-on">
                <div class="fp-step-top"><span class="fp-num">03</span><i></i><?= $svg('verified') ?></div>
                <h3>You’re in</h3><p>Book doctors, add family, save prescriptions and fill your profile — all in one place.</p>
                <div class="fp-demo is-list"><div><b>My Health</b><em>Active</em></div><div><span>Doctors &amp; Bookings</span><strong>Ready</strong></div><div><span>Family &amp; Vault</span><strong>Ready</strong></div></div>
            </article>
        </div>
    </div>
</section>

<!-- WHY REGISTER -->
<section class="fp-sec is-dark">
    <div class="wrap fp-why">
        <div><span class="fp-eyebrow">Why register</span><h2>Safe, simple, and always free</h2></div>
        <div class="fp-why-grid">
            <?php foreach ($patientTrust as [$i, $t, $d]): ?>
            <article><span class="fp-ic"><?= $svg($i) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FAQ -->
<section class="fp-sec is-soft" id="faq">
    <div class="wrap fp-faq-grid">
        <div class="fp-head"><span class="fp-eyebrow">Questions</span><h2>Frequently asked questions</h2>
            <p>Everything patients usually ask before creating a free account.</p></div>
        <div class="fp-faq">
            <?php foreach ($patientFaqs as $i => [$q, $a]): ?>
            <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($q) ?><?= $svg('chev') ?></summary><p><?= e($a) ?></p></details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FINAL CTA -->
<section class="fp-sec">
    <div class="wrap">
        <div class="fp-final">
            <div><h2>Create your free patient account today</h2>
                <p>Join thousands of patients across India managing their family’s health the simple way.</p>
                <a href="/patient" class="fp-btn is-main">Get started free →</a></div>
            <?= $photo('cta-family.webp', 'A family looking at their health records on a phone') ?>
        </div>
    </div>
</section>

</div>

<?php
// This page has its own final CTA — suppress the doctor-focused one.
$hideFinalCta = true;
require __DIR__ . '/partials/footer.php';
?>
