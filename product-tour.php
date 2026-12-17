<?php
// =====================================================================
// product-tour.php — visual walk-through of every major screen
// The screens themselves are drawn in partials/product-tour-screens.php.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/product-tour-screens.php';

$pageTitle = 'Product Tour — eClinicPro';
$metaDesc = 'A guided walk-through of every screen — from the daily dashboard to specialty tools, business reporting, and patient experience.';
$activePage = 'tour';

// Chapter: [anchor, nav label, title, blurb, layout, screens]
//   layout: 'cards' = boxed tiles; is-2 / is-3 / is-rx / is-1 = screen with caption below
// Screen: [id in pt_screen(), design width, extra class, title, caption]
$chapters = [
    ['daily', 'Daily Flow', 'A Day at the Clinic.', 'The screens you live in. Designed for speed, scannability, and the rhythm of a busy clinic.', 'is-2', [
        ['dashboard', 620, 'is-wide', 'Today’s Dashboard', 'From the first patient of the morning to the last bill of the evening, see the queue, waiting times and collections as they change.'],
        ['calendar', 620, 'is-cal', 'Weekly Calendar', 'Appointments, walk-ins and video visits for every doctor in one calendar. Drag to reschedule, click an empty slot to book.'],
    ]],
    ['record', 'Patient Record', 'The Patient, Top to Bottom.', 'Every visit, prescription, lab, photo, payment — one record, instantly searchable.', 'is-3', [
        ['profile', 400, 'is-tall', 'Patient Profile', 'Visits, prescriptions, vitals, files and bills on one screen, with allergies always in view.'],
        ['notes', 400, 'is-tall', 'Visit Notes', 'SOAP, free-form or specialty templates, with vitals pinned at the top and auto-save as you type.'],
        ['vitals', 400, 'is-tall', 'Vitals Trends', 'BP, pulse and weight charted over time, with target ranges and past readings side by side.'],
    ]],
    ['rx', 'Prescriptions', 'From Writing to Delivery.', 'A drug DB that catches interactions and allergies. A delivery channel patients actually use.', 'is-rx', [
        ['rx', 780, 'is-wide', 'Prescription Writer', 'Write a complete digital prescription in under 60 seconds, with drug search, dosage templates, and allergy and interaction checks built in.'],
        ['whatsapp', 380, 'is-wa', 'WhatsApp Rx Delivery', 'The prescription PDF reaches your patient’s WhatsApp, and you can see when it is delivered and read. 100 a month are included.'],
    ]],
    ['clinical', 'Specialty Tools', 'Built for Your Specialty.', 'The modules that make eClinicPro feel made for you. Add the ones you need; ignore the rest.', 'cards', [
        ['dental', 400, 'is-stage', 'Dental Chart', 'Tooth-by-tooth charting with FDI, Palmer or Universal numbering, plus the treatment plan and quote.'],
        ['derma', 400, 'is-stage', 'Photo Timeline (Derma)', 'Clinical photos filed by body area and date, ready to compare side by side.'],
        ['growth', 400, 'is-stage', 'Growth Charts (Peds)', 'WHO percentile curves for height and weight, with vaccines due shown alongside.'],
        ['repertory', 400, 'is-stage', 'Repertory (Homeo)', 'Full case-taking and symptom repertorisation with a 3,200-remedy database.'],
        ['physio', 400, 'is-stage', 'Exercise Plans (Physio)', 'Build a 7-day exercise program from the video library and see what the patient completed.'],
    ]],
    ['business', 'The Business', 'Run the Business of Medicine.', 'Invoices, payments, pharmacy stock and revenue analytics — without an accountant or a spreadsheet.', 'cards', [
        ['analytics', 400, 'is-stage', 'Analytics & Reports', 'Revenue, visits, no-shows and patient retention, month over month, with one-click export.'],
        ['pharmacy', 400, 'is-stage', 'Pharmacy Inventory', 'Stock, batch numbers and expiry dates, with alerts for low stock and items about to expire.'],
        ['billing', 400, 'is-stage', 'Invoicing & Payments', 'GST invoices with the CGST and SGST split done for you. Record UPI, card or cash.'],
    ]],
    ['patient', 'Patient Experience', 'What Your Patients See.', 'The white-labeled side of eClinicPro. Branded with your clinic’s name, designed to make patients want to come back.', 'cards', [
        ['qr', 400, 'is-stage', 'QR Patient Card', 'A printable card with an encrypted QR code. Scan it and the chart opens in under 200 ms.'],
        ['portal', 400, 'is-stage', 'Patient Mobile Portal', 'Bookings, prescriptions, reports and bills in one place, under your clinic’s name.'],
        ['tele', 400, 'is-stage', 'Telemedicine', 'HD video consultations in the browser, with the patient’s chart and your notes beside the call.'],
    ]],
    ['setup', 'Setup & Control', 'Tune the System to Your Clinic.', 'Pick your specialty and the right tools appear automatically. One simple plan — no module juggling.', 'is-1', [
        ['setup', 960, 'is-wide is-setup', 'Specialty Setup', 'Choose who can see what, add your letterhead, and set fees and timings. Change any of it later from Settings.'],
    ]],
];
$screenCount = array_sum(array_map(static fn ($c) => count($c[5]), $chapters));
$register = ecp_portal_url('/register');

require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="/assets/css/product-tour.css?v=<?= @filemtime(__DIR__ . '/assets/css/product-tour.css') ?: 1 ?>">

<div class="pt">
    <div class="pt-hero">
        <div class="wrap">
            <div>
                <span class="pt-pill">Product tour</span>
                <h1>A Guided Walk Through Every Screen.</h1>
                <p class="pt-hero-sub"><?= count($chapters) ?> chapters, <?= $screenCount ?> screens. See exactly how eClinicPro feels in your hands — from the daily queue to specialty tools, billing and the patient app.</p>
                <p class="pt-plan">One plan. Everything included — <b><?= e(ecp_plan_price_label()) ?></b> + GST</p>
                <div class="pt-btns">
                    <a href="<?= e($register) ?>" class="pt-btn is-main">Start 30-Day Free Trial</a>
                    <a href="/clinic-management-software" class="pt-btn">See All Features</a>
                </div>
                <p class="pt-small">Explore every part of your clinic workflow, step by step.</p>
            </div>
            <div class="pt-hero-art">
                <?= pt_frame(760, 'eClinicPro scheduling screen with the patient queue, calendar and payments', pt_screen('hero'), 'is-wide') ?>
                <div class="pt-hero-pop"><?= pt_frame(250, 'GST invoice marked as paid', pt_screen('invoice-pop')) ?></div>
            </div>
        </div>
    </div>

    <div class="pt-navlabel"><div class="wrap"><p>Tour chapters</p></div></div>
    <nav class="pt-nav" aria-label="Tour chapters">
        <div class="wrap">
            <ol>
                <?php foreach ($chapters as $i => [$id, $label]): ?>
                    <li><a href="#<?= $id ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><b><?= sprintf('%02d', $i + 1) ?></b><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ol>
        </div>
    </nav>

    <?php foreach ($chapters as $i => [$id, $label, $title, $blurb, $layout, $screens]): ?>
        <section id="<?= $id ?>" class="pt-chapter">
            <div class="wrap">
                <div class="pt-chead">
                    <p class="pt-kicker">Chapter <?= sprintf('%02d', $i + 1) ?> / <?= e($label) ?></p>
                    <h2><?= e($title) ?></h2>
                    <p><?= e($blurb) ?></p>
                </div>
                <div class="<?= $layout === 'cards' ? 'pt-cards' : 'pt-grid ' . $layout ?>">
                    <?php foreach ($screens as [$sid, $width, $class, $name, $caption]): ?>
                        <article class="<?= $layout === 'cards' ? 'pt-card' : 'pt-item' ?>">
                            <?= pt_frame($width, $name . ' screen in eClinicPro', pt_screen($sid), $class) ?>
                            <div class="pt-cap"><h3><?= e($name) ?></h3><p><?= e($caption) ?></p></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endforeach; ?>

    <div class="pt-end">
        <div class="wrap">
            <p class="pt-kicker">That’s the whole tour.</p>
            <h2>Try It on Your Own Clinic.</h2>
            <p>One plan, everything included — <?= e(ecp_plan_price_label()) ?> + GST.<br>30-day free trial, no card required.</p>
            <div class="pt-btns">
                <a href="<?= e($register) ?>" class="pt-btn is-main">Start 30-Day Free Trial</a>
                <a href="/book-a-demo" class="pt-btn">Schedule a 15-Minute Demo</a>
            </div>
            <p class="pt-small">Join <?= ecp_num(ecp_active_clinic_count()) ?> clinics across India. Start free in 2 minutes.</p>
        </div>
    </div>
</div>

<script>
// Highlight the chapter being read, and keep its tab in view on phones.
(function () {
    var list = document.querySelector('.pt-nav ol');
    if (!list || !('IntersectionObserver' in window)) return;
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
            if (!en.isIntersecting) return;
            list.querySelectorAll('a').forEach(function (a) {
                if (a.hash !== '#' + en.target.id) { a.removeAttribute('aria-current'); return; }
                a.setAttribute('aria-current', 'true');
                list.scrollTo({ left: a.offsetLeft - (list.clientWidth - a.offsetWidth) / 2 });
            });
        });
    }, { rootMargin: '-35% 0px -64% 0px' });
    document.querySelectorAll('.pt-chapter').forEach(function (s) { io.observe(s); });
})();
</script>

<?php
$hideFinalCta = true; // the page has its own closing banner
require __DIR__ . '/partials/footer.php';
?>
