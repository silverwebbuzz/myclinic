<?php
// =====================================================================
// book-a-demo.php — request a tailored demo
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/mailer.php';

$pageTitle = 'Book a Demo — eClinicPro';
$metaDesc = 'See your specialty\'s templates and workflow live on eClinicPro. 15-minute tailored demo, no pressure.';
$activePage = '';

$submitted = false;
$formError = null;
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'clinic_name' => '',
    'specialty' => 'gp',
    'spec_key' => '',
    'message' => '',
];

$isModalRequest = false;
$wantsJson = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $_) {
        $form[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    $isModalRequest = !empty($_POST['modal']);
    $wantsJson = $isModalRequest || (
        isset($_SERVER['HTTP_ACCEPT']) && str_contains((string) $_SERVER['HTTP_ACCEPT'], 'application/json')
    ) || (
        !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
    );

    if ($isModalRequest) {
        if ($form['name'] === '' || $form['phone'] === '' || $form['specialty'] === '') {
            $formError = 'Please enter your name, contact number, and specialty.';
        }
    } elseif ($form['name'] === '' || $form['email'] === '') {
        $formError = 'Please share your name and a work email so we can confirm the demo.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $formError = 'That email looks off — could you double-check?';
    }

    if ($formError === null && ecp_save_demo_request($form)) {
        $submitted = true;
        // Fire confirmation + internal notification. Mail failures are logged
        // inside the mailer and must NOT change the success state — the lead is
        // already saved, so the visitor still sees the thank-you screen.
        ecp_demo_emails($form, $isModalRequest);
    } elseif ($formError === null) {
        $formError = 'Something went wrong saving your request. Email us at wecare@eclinicpro.com instead.';
    }

    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => $submitted,
            'error' => $formError,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

/**
 * Send the two book-a-demo emails: a branded confirmation to the visitor and
 * a plain notification to the eClinicPro inbox.
 *
 * @param array<string,string> $form
 */
function ecp_demo_emails(array $form, bool $modalRequest = false): void
{
    $name = $form['name'] ?? '';
    $email = $form['email'] ?? '';
    $phone = $form['phone'] ?? '';
    $clinic = $form['clinic_name'] ?? '';
    $specialty = $form['specialty'] ?? '';
    $message = $form['message'] ?? '';

    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $cfg = ecp_smtp_config();
    $inbox = $modalRequest
        ? trim($cfg['DEMO_MODAL_TO_EMAIL'] ?? 'eclinicpro.com@gmail.com')
        : ($cfg['SMTP_TO_EMAIL'] ?? 'wecare@eclinicpro.com');

    // 1) Confirmation to the visitor (full form only — modal leads are phone callbacks).
    if (!$modalRequest && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $visitorBody = '<p style="margin:0 0 16px; font-size:15px; line-height:1.65; color:#1c1c1e;">'
            . 'Hi ' . $e($name) . ',</p>'
            . '<p style="margin:0 0 16px; font-size:15px; line-height:1.65; color:#1c1c1e;">'
            . 'Thanks for requesting a demo of eClinicPro. We\'ve received your request and our team '
            . 'will email you within 24 hours with available 15-minute demo times tailored to your specialty.</p>'
            . '<p style="margin:0 0 8px; font-size:13px; color:#6e6e73;">What you sent us:</p>'
            . '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px; color:#1c1c1e;">'
            . ($clinic !== '' ? '<tr><td style="padding:2px 12px 2px 0; color:#6e6e73;">Clinic</td><td>' . $e($clinic) . '</td></tr>' : '')
            . ($specialty !== '' ? '<tr><td style="padding:2px 12px 2px 0; color:#6e6e73;">Specialty</td><td>' . $e($specialty) . '</td></tr>' : '')
            . ($phone !== '' ? '<tr><td style="padding:2px 12px 2px 0; color:#6e6e73;">Phone</td><td>' . $e($phone) . '</td></tr>' : '')
            . '</table>';
        ecp_send_mail(
            $email,
            'We received your eClinicPro demo request',
            ecp_email_template('Your demo request is in 🎉', $visitorBody),
            $name,
            $inbox
        );
    }

    // 2) Internal notification to the eClinicPro inbox.
    $sourceLabel = $modalRequest ? 'specialty page modal (Request For Demo)' : 'website form';
    $adminBody = '<p style="margin:0 0 16px; font-size:15px; line-height:1.65;">New demo request from the ' . $e($sourceLabel) . ':</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px; color:#1c1c1e;">'
        . '<tr><td style="padding:3px 12px 3px 0; color:#6e6e73;">Name</td><td>' . $e($name) . '</td></tr>'
        . '<tr><td style="padding:3px 12px 3px 0; color:#6e6e73;">Phone</td><td>' . $e($phone ?: '—') . '</td></tr>'
        . '<tr><td style="padding:3px 12px 3px 0; color:#6e6e73;">Specialty</td><td>' . $e($specialty ?: '—') . '</td></tr>';
    if (!$modalRequest) {
        $adminBody .= '<tr><td style="padding:3px 12px 3px 0; color:#6e6e73;">Email</td><td>' . $e($email) . '</td></tr>'
            . '<tr><td style="padding:3px 12px 3px 0; color:#6e6e73;">Clinic</td><td>' . $e($clinic ?: '—') . '</td></tr>';
    }
    $adminBody .= '</table>'
        . ($message !== '' ? '<p style="margin:16px 0 0; font-size:14px; line-height:1.6;"><strong>Message:</strong><br>' . nl2br($e($message)) . '</p>' : '');
    $replyTo = filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;

    // Modal (specialty-page) leads: send FROM noreply@eclinicpro.com and use a
    // specialty-prefixed subject, e.g. "homeopathy book a demo". Full website
    // form keeps the default From + subject.
    if ($modalRequest) {
        $noreplyFrom = trim($cfg['NOREPLY_FROM'] ?? 'noreply@eclinicpro.com');
        // Prefer the page's specialty KEY (e.g. "homeopathy") for a stable subject;
        // fall back to the editable specialty field, then a generic default.
        $specKey  = strtolower(trim((string) ($form['spec_key'] ?? '')));
        $specSlug = $specKey !== '' ? $specKey : strtolower(trim($specialty));
        if ($specSlug === '') $specSlug = 'general';
        $subject  = $specSlug . ' book a demo';
        ecp_send_mail(
            $inbox,
            $subject,
            ecp_email_template('New demo request', $adminBody),
            'eClinicPro',
            $replyTo,
            $noreplyFrom,
            'eClinicPro'
        );
    } else {
        ecp_send_mail(
            $inbox,
            'New demo request: ' . $name,
            ecp_email_template('New demo request', $adminBody),
            'eClinicPro',
            $replyTo
        );
    }
}

require __DIR__ . '/partials/header.php';
?>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@700&display=swap">
<link rel="stylesheet" href="/assets/css/book-a-demo.css?v=<?= @filemtime(__DIR__ . '/assets/css/book-a-demo.css') ?: 1 ?>">

<section class="bd">
    <div class="wrap bd-grid">

        <!-- ============ PITCH ============ -->
        <div>
            <p class="bd-kicker">Personalised product demo</p>
            <h1>See how eClinicPro fits the way your clinic works.</h1>
            <p class="bd-lede">Get a personalised 15-minute walkthrough of eClinicPro, tailored to your specialty, daily workflow and clinic requirements.</p>

            <ul class="bd-points">
                <?php
                $points = [
                    ['<circle cx="12" cy="7" r="4.2"/><path d="M4 21v-1.5A5.5 5.5 0 0 1 9.5 14h5a5.5 5.5 0 0 1 5.5 5.5V21z"/><path d="M9 14v7M15 14v7M9 17.5h6"/>',
                        'Tailored to your specialty', 'GP, dental, homeopathy, dermatology, pediatrics and physiotherapy.'],
                    ['<rect x="2" y="5" width="14" height="14" rx="2"/><path d="m16 10.5 6-3.5v10l-6-3.5"/>',
                        'Live product walkthrough', 'Explore real screens and practical clinic workflows.'],
                    ['<path d="M3 7.5h18M17 3.5l4 4-4 4M21 16.5H3M7 12.5l-4 4 4 4"/>',
                        'Migration guidance', 'Understand how to move your existing patient records.'],
                    ['<circle cx="12" cy="12" r="10"/><path d="M12 6v6l3.5 2.5"/>',
                        'No-pressure conversation', 'No sales pitch. No follow-up calls unless you ask.'],
                ];
                foreach ($points as [$icon, $title, $text]): ?>
                    <li>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $icon ?></svg>
                        <div><b><?= e($title) ?></b><span><?= e($text) ?></span></div>
                    </li>
                <?php endforeach; ?>
            </ul>

            <figure class="bd-host">
                <figcaption>
                    <img src="/assets/img/naomi-kestler.png" alt="" width="52" height="52">
                    <div><b>Naomi Kestler</b><small>Customer Success · eClinicPro</small></div>
                </figcaption>
                <blockquote>“I run demos for clinics in 14 time zones. Bring your messy spreadsheet, your old EMR, your weirdest specialty workflow — I love them all.”</blockquote>
            </figure>
        </div>

        <!-- ============ FORM / CONFIRMATION ============ -->
        <?php if ($submitted): ?>
            <div class="bd-card bd-done" role="status">
                <script>if (window.ecpTrack) window.ecpTrack('Schedule');</script>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m7.5 12.5 3 3 6-6.5"/></svg>
                <h2>Request received.</h2>
                <p>Thanks, <strong><?= e($form['name']) ?></strong>. We’ll email <strong><?= e($form['email']) ?></strong> within one working day with available demo times.</p>
                <p>In the meantime, you can <a href="<?= e(ecp_portal_url('/register')) ?>">start a free account</a> and explore.</p>
                <a href="/" class="bd-submit">Back to home</a>
            </div>
        <?php else: ?>
            <div class="bd-card">
                <h2>Let’s get your clinic started.</h2>
                <p class="bd-card-lede">Tell us a little about your clinic. We’ll reply within one working day with available demo times.</p>

                <?php if ($formError): ?>
                    <div class="bd-error" role="alert"><?= e($formError) ?></div>
                <?php endif; ?>

                <form method="post" action="/book-a-demo">
                    <div class="bd-fields">
                        <div>
                            <label for="bd-name">Your name <i aria-hidden="true">*</i></label>
                            <input type="text" id="bd-name" name="name" required autocomplete="name" value="<?= e($form['name']) ?>">
                        </div>
                        <div>
                            <label for="bd-email">Work email <i aria-hidden="true">*</i></label>
                            <input type="email" id="bd-email" name="email" required autocomplete="email" value="<?= e($form['email']) ?>">
                        </div>
                        <div>
                            <label for="bd-phone">Phone number (optional)</label>
                            <input type="tel" id="bd-phone" name="phone" autocomplete="tel" value="<?= e($form['phone']) ?>">
                        </div>
                        <div>
                            <label for="bd-clinic">Clinic name</label>
                            <input type="text" id="bd-clinic" name="clinic_name" autocomplete="organization" value="<?= e($form['clinic_name']) ?>">
                        </div>
                        <div class="bd-wide">
                            <label for="bd-specialty">Specialty</label>
                            <select id="bd-specialty" name="specialty">
                                <?php foreach ([
                                    'gp' => 'General Practice',
                                    'dental' => 'Dental',
                                    'homeopathy' => 'Homeopathy',
                                    'derma' => 'Dermatology',
                                    'peds' => 'Pediatrics',
                                    'physio' => 'Physiotherapy',
                                    'other' => 'Other',
                                ] as $v => $l): ?>
                                    <option value="<?= $v ?>" <?= $form['specialty'] === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="bd-wide">
                            <label for="bd-message">Anything we should prepare for? (optional)</label>
                            <textarea id="bd-message" name="message" rows="4" placeholder="Tell us about your current software, workflow challenges or specific questions..."><?= e($form['message']) ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="bd-submit">
                        Request My Demo
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M14 6l6 6-6 6"/></svg>
                    </button>
                    <p class="bd-fine">By submitting, you agree to be contacted about your demo. Your information stays private.</p>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Trust strip -->
<section style="padding: 48px 0;">
    <div class="wrap" style="text-align: center;">
        <p style="font-size: 13px; color: var(--mute); margin-bottom: 20px;">
            <?= ecp_num(ecp_active_clinic_count()) ?> clinics use eClinicPro across <?= ecp_num(ecp_country_count()) ?> countries
        </p>
        <div style="display: flex; gap: 14px; flex-wrap: wrap; justify-content: center; opacity: 0.7;">
            <?php
            $list = ['Sunrise Family · IN', 'Whitfield Dental · CA', 'PediaCare · NG', 'Skin & Co · ES', 'Riverside Physio · UK', 'Iyer Homeopathy · IN'];
            foreach ($list as $i => $c): ?>
                <span style="font-size: 13px; color: var(--mute); font-weight: 500;"><?= e($c) ?><?= $i < count($list) - 1 ? ' ·' : '' ?></span>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php
$hideFinalCta = true;
require __DIR__ . '/partials/footer.php';
?>