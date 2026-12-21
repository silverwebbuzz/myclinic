<?php
// =====================================================================
// health-insurance.php — STATIC LEAD-CAPTURE page for Health Insurance.
//
// Modeled on apollo247insurance.com/health-insurance. Marketing/preview
// page for an upcoming insurance partnership: no policies are sold here.
// "Get a Quote" / "Talk to an Advisor" CTAs are LOGIN-GATED via
// window.ecpAuth.require() so every lead is captured under a registered
// patient account (same model as lab.php booking).
//
// Reuses the .store-* design system (hero, sections, gradient tiles,
// toast, CTA banner) + a small .ins-* block in styles.css.
//
// Linked from the FOOTER (Product column), not the header.
//
// Placeholder plans/prices below — swap for the real partner's products
// once an insurance partnership is signed.
//
// NOTE: do NOT require/run the clean-URL router here — this page IS a
// dispatch target (/health-insurance -> this file).
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/db.php';
require_once __DIR__ . '/partials/mailer.php';

// ---------------------------------------------------------------------
// LEAD CAPTURE — AJAX endpoint (POST). The quote/advisor CTAs submit here
// via fetch; we save to insurance_leads + email the inbox, then reply JSON.
// No login required (phone-first): we just need a number to call back.
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['ins_lead'] ?? '') === '1') {
    header('Content-Type: application/json');

    $lead = [
        'name'          => trim((string) ($_POST['name'] ?? '')),
        'phone'         => trim((string) ($_POST['phone'] ?? '')),
        'email'         => trim((string) ($_POST['email'] ?? '')),
        'gender'        => trim((string) ($_POST['gender'] ?? '')),
        'cover_for'     => trim((string) ($_POST['cover_for'] ?? '')),
        'age_band'      => trim((string) ($_POST['age_band'] ?? '')),
        'children_ages' => trim((string) ($_POST['children_ages'] ?? '')),
        'city'          => trim((string) ($_POST['city'] ?? '')),
        'call_time'     => trim((string) ($_POST['call_time'] ?? '')),
        'plan_interest' => trim((string) ($_POST['plan_interest'] ?? '')),
    ];

    // Minimum viable lead: a name and a phone we can call back on.
    $digits = preg_replace('/\D+/', '', $lead['phone']);
    if ($lead['name'] === '' || strlen($digits) < 7) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Please share your name and a valid phone number.']);
        return;
    }
    if ($lead['email'] !== '' && !filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) {
        $lead['email'] = ''; // ignore a malformed optional email rather than reject the lead
    }

    $saved = ecp_save_insurance_lead($lead);
    // Email is best-effort and must not change the success state once saved.
    ecp_insurance_lead_emails($lead);

    if (!$saved) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Something went wrong. Please call us at wecare@eclinicpro.com.']);
        return;
    }
    echo json_encode(['ok' => true]);
    return;
}

/**
 * Send insurance-lead emails: an internal notification to the eClinicPro inbox
 * and (if the lead gave an email) a branded confirmation to the lead.
 *
 * @param array<string,string> $lead
 */
function ecp_insurance_lead_emails(array $lead): void
{
    $e = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $cfg = ecp_smtp_config();
    $inbox = $cfg['SMTP_TO_EMAIL'] ?? 'wecare@eclinicpro.com';

    $rows = [
        'Name'           => $lead['name'] ?: '—',
        'Phone'          => $lead['phone'] ?: '—',
        'Email'          => $lead['email'] ?: '—',
        'Gender'         => $lead['gender'] ?: '—',
        'Cover for'      => $lead['cover_for'] ?: '—',
        'Eldest age'     => $lead['age_band'] ?: '—',
        'Children ages'  => $lead['children_ages'] ?: '—',
        'City'           => $lead['city'] ?: '—',
        'Best call time' => $lead['call_time'] ?: '—',
        'Interested in'  => $lead['plan_interest'] ?: '—',
    ];
    $table = '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px; color:#1c1c1e;">';
    foreach ($rows as $label => $val) {
        $table .= '<tr><td style="padding:3px 12px 3px 0; color:#6e6e73;">' . $e($label) . '</td><td>' . $e($val) . '</td></tr>';
    }
    $table .= '</table>';

    // 1) Internal notification.
    ecp_send_mail(
        $inbox,
        'New insurance lead: ' . $lead['name'],
        ecp_email_template('New insurance lead 🛡️',
            '<p style="margin:0 0 16px; font-size:15px; line-height:1.65;">A visitor requested an insurance call-back:</p>' . $table),
        'eClinicPro',
        $lead['email'] !== '' ? $lead['email'] : null
    );

    // 2) Confirmation to the lead (only if they gave an email).
    if ($lead['email'] !== '') {
        $body = '<p style="margin:0 0 16px; font-size:15px; line-height:1.65; color:#1c1c1e;">Hi ' . $e($lead['name']) . ',</p>'
            . '<p style="margin:0 0 16px; font-size:15px; line-height:1.65; color:#1c1c1e;">'
            . 'Thanks for your interest in health insurance through eClinicPro. One of our advisors will call you'
            . ($lead['call_time'] !== '' ? ' (' . $e($lead['call_time']) . ')' : '')
            . ' to help you find the right cover — no obligation.</p>'
            . '<p style="margin:0 0 8px; font-size:13px; color:#6e6e73;">What you shared with us:</p>' . $table;
        ecp_send_mail(
            $lead['email'],
            'We received your insurance request',
            ecp_email_template('Your insurance request is in 🛡️', $body),
            $lead['name'],
            $inbox
        );
    }
}

$pageTitle  = 'Health Insurance Plans — Compare & Buy Online | eClinicPro';
$metaDesc   = 'Compare health insurance plans for individuals, families & seniors. Cashless hospitalisation, tax savings and expert advisor support. Get a free quote — launching soon.';
$activePage = 'insurance';
$hideFinalCta = true; // renders its own footer CTA banner
$noindex = true; // keep out of Google until plans/partner are live —
                 // URL stays shareable for partner demos.

// ---------------------------------------------------------------------
// PLACEHOLDER DATA (hardcoded — swap for the real partner's products)
// ---------------------------------------------------------------------


// Inline line icons (24×24, stroke = currentColor).
$ico = [
    'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    'tick' => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    'cross' => '<path d="m6 6 12 12M18 6 6 18"/>',
    'xc' => '<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6M15 9l-6 6"/>',
    'plus' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'chev' => '<path d="m6 9 6 6 6-6"/>',
    'medcross' => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8"/>',
    'piggy' => '<path d="M19 11.5c0-3-3-5-7-5s-7 2-7 5c0 1.8 1 3.2 2.5 4V19h3v-1.5h3V19h3v-3.5c1.5-.8 2.5-2.2 2.5-4Z"/><path d="M19 11h2M9 11h.01"/>',
    'headset' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/><path d="M19 20c0 1-1.5 1.5-4 1.5"/>',
    'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
    'building' => '<rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M9 15h2M13 15h2M10 21v-3h4v3"/>',
    'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/>',
    'bolt' => '<path d="M13 3 5 13.5h6L10 21l8-10.5h-6L13 3Z"/>',
    'kit' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M12 11v5M9.5 13.5h5"/>',
    'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="M12 9v5M9.5 11.5h5"/>',
    'wallet' => '<path d="M4 7a2 2 0 0 1 2-2h11v4"/><rect x="4" y="7" width="16" height="12" rx="2"/><path d="M16 13h.01"/>',
    'user' => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/>',
    'family' => '<circle cx="8" cy="7" r="2.5"/><circle cx="17" cy="9" r="2"/><path d="M3.5 19v-4a4.5 4.5 0 0 1 9 0v4M14 19v-3a3.5 3.5 0 0 1 6 0v3"/>',
    'senior' => '<circle cx="11" cy="5" r="2"/><path d="M11 8v5l-2 7M11 13l3 7M8 10l3-2 3 2v3M17 9v11"/>',
    'heart' => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/><path d="M7 12h2l1.5-2.5L13 14l1-2h2"/>',
    'topup' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="M12 8.5v6M9 11.5h6"/>',
    'steth' => '<path d="M6 3v6a4 4 0 0 0 8 0V3M10 13v2a4 4 0 0 0 8 0v-1"/><circle cx="18" cy="12" r="2"/>',
    'refresh' => '<path d="M20 11a8 8 0 0 0-14-4M4 5v4h4M4 13a8 8 0 0 0 14 4M20 19v-4h-4"/>',
    'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
    'handshake' => '<path d="m3 12 5-5 4 2 4-2 5 5-8 8-9-8Z"/><path d="m9 15 2 2M12 12l3 3"/>',
    'gauge' => '<path d="M4 17a8 8 0 1 1 16 0"/><path d="m12 17 4-6"/>',
    'form' => '<path d="M4 6h12M4 11h8M4 16h6"/><path d="m14 18 5-5 2 2-5 5h-2v-2Z"/>',
    'compare' => '<rect x="3" y="4" width="7" height="16" rx="1.5"/><rect x="14" y="4" width="7" height="16" rx="1.5"/><path d="M6.5 9v6M17.5 9v6"/>',
    'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2Z"/>',
    'verified' => '<path d="m12 3 2.4 1.6 2.9-.2 1 2.7 2.5 1.5-.9 2.8.9 2.8-2.5 1.5-1 2.7-2.9-.2L12 21l-2.4-1.6-2.9.2-1-2.7L3.2 15.4l.9-2.8-.9-2.8 2.5-1.5 1-2.7 2.9.2L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
    'baby' => '<circle cx="12" cy="6" r="2.5"/><path d="M9 21v-8a3 3 0 0 1 6 0v8M9 16h6"/>',
    'bed' => '<path d="M3 18V6M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="1.6"/>',
    'cash' => '<rect x="3" y="7" width="18" height="11" rx="2"/><circle cx="12" cy="12.5" r="2.5"/><path d="M6 10v.01M18 15v.01"/>',
    'ffwd' => '<path d="m4 6 8 6-8 6V6ZM13 6l8 6-8 6V6Z"/>',
    'age' => '<circle cx="12" cy="7" r="3"/><path d="M6 21v-5a6 6 0 0 1 12 0v5"/>',
    'hist' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 12h6M9 16h4"/>',
    'umbrella' => '<path d="M3 12a9 9 0 0 1 18 0H3Z"/><path d="M12 12v6a2 2 0 0 0 4 0"/>',
    'people' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M18 14a6 6 0 0 1 3 6"/>',
    'pin' => '<path d="M12 21s7-6 7-11a7 7 0 0 0-14 0c0 5 7 11 7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
    'run' => '<circle cx="14" cy="5" r="2"/><path d="m10 21 2-6-3-3 3-4 3 3h3M7 12l2-3"/>',
    'idcard' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16a3 3 0 0 1 6 0M14 10h4M14 14h3"/>',
    'home' => '<path d="M4 11 12 4l8 7v9H4v-9Z"/><path d="M10 20v-5h4v5"/>',
    'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4M8 14h2M12 14h2M8 17h2"/>',
    'photo' => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="10" r="3"/><path d="M7 18a5 5 0 0 1 10 0"/>',
    'pulse' => '<path d="M3 12h4l2-6 4 12 2-6h6"/>',
    'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
    'doctor' => '<circle cx="12" cy="7" r="3.5"/><path d="M5 21a7 7 0 0 1 14 0M12 14v4M10 16h4"/>',
    'flask' => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3"/>',
];
$svg = static fn(string $k, string $cls = ''): string =>
    '<svg' . ($cls !== '' ? ' class="' . $cls . '"' : '') . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($ico[$k] ?? '') . '</svg>';

// Image slots: drop files into /assets/img/insurance/ — the page degrades to a
// soft illustrated panel when a file is missing (see $photo helper below).
$photo = static function (string $file, string $alt, string $icon, string $cls = '') use ($svg): string {
    $path = '/assets/img/insurance/' . $file;
    if (!is_file(__DIR__ . $path)) { // real photo (.webp) wins; else the bundled .svg illustration
        $path = '/assets/img/insurance/' . preg_replace('/\.\w+$/', '.svg', $file);
    }
    $has = is_file(__DIR__ . $path);
    return '<figure class="hi-photo ' . $cls . '">'
        . ($has ? '<img src="' . $path . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '" loading="lazy">'
                : '<span class="hi-photo-ph" role="img" aria-label="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '">' . $svg($icon) . '</span>')
        . '</figure>';
};

$trustHero = [['medcross', 'Cashless hospitalisation'], ['piggy', 'Tax savings u/s 80D'], ['headset', 'Free expert advisor']];
$trustBar = [['card', 'Cashless Hospitalisation'], ['building', '10,000+ Hospitals'], ['receipt', 'Tax Savings 80D'], ['headset', 'Free Advisor'], ['bolt', 'Quick Claims']];

$reasons = [
    ['kit', 'Hospital bills are huge.', 'Even a short hospital stay for a minor surgery or infection can easily cost lakhs of rupees in a metro city.'],
    ['trend', 'Treatment gets costlier every year.', 'Medical inflation in India rises faster than regular inflation, making out-of-pocket payments harder each year.'],
    ['shield', 'Illness can hit anyone, anytime.', 'Lifestyle conditions and unexpected accidents affect young earners just as much as older family members.'],
    ['wallet', 'You save tax too.', 'Under Section 80D, the premiums you pay for yourself and your parents reduce your taxable income every year.'],
];

// [icon, name, blurb, [points], badge, featured]
$plans = [
    ['user', 'For just you', 'Individual health cover designed for one adult.',
        ['Dedicated sum insured solely for your care', 'Lower premiums when you start young', 'Accumulate no-claim bonus year after year'], '', false],
    ['family', 'For the whole family', 'One shared family floater for you, your spouse, and children.',
        ['Single policy and one renewal date to track', 'Any covered member can use the full sum insured', 'Automatic restoration and newborn cover options'], 'Popular', true],
    ['senior', 'For parents & seniors', 'Tailored protection for parents and senior citizens aged 60+.',
        ['Designed for age-related care and chronic conditions', 'Cashless hospitalisation at 10,000+ hospitals', 'Extra tax deduction up to ₹50,000 u/s 80D'], 'Best value', false],
    ['heart', 'For a major illness', 'Lump-sum payout on diagnosis of listed critical illnesses.',
        ['Covers cancer, heart attack, stroke, and kidney failure', 'Use the payout for treatment or income replacement', 'Works alongside your regular base health policy'], '', false],
    ['topup', 'Top up your cover', 'High-value extra protection above your base or employer plan.',
        ['Kicks in once bills cross a chosen deductible', 'Much more affordable than raising a base policy', 'Ideal shield against multi-lakh hospitalisations'], '', false],
    ['steth', 'Everyday care', 'OPD consultations, lab tests, and medicines without hospitalisation.',
        ['Covers routine doctor visits and diagnostics', 'Prescribed pharmacy and dental care benefits', 'Pairs naturally with your eClinicPro doctor visits'], 'New', false],
];

$why = [
    ['medcross', 'Cashless Hospitalisation', 'Get treated at network hospitals without paying large deposits upfront.'],
    ['building', '10,000+ Network Hospitals', 'Wide cashless access across metros, tier-2, and tier-3 Indian cities.'],
    ['gauge', 'Quick Claim Settlement', 'Fast pre-authorisation and transparent tracking from admission to discharge.'],
    ['headset', 'Free Expert Advisor', 'Unbiased help to compare fine print and pick a plan that fits your family.'],
    ['piggy', 'Tax Savings u/s 80D', 'Claim income tax deductions on premiums paid for self, family, and parents.'],
    ['refresh', 'Easy Online Renewals', 'Renew in a few clicks with timely reminders so your cover never lapses.'],
    ['eye', 'Transparent — No Hidden Terms', 'Room-rent limits, waiting periods, and co-payments explained upfront.'],
    ['handshake', 'Support When You Claim', 'Dedicated guidance for paperwork and hospital coordination during a claim.'],
];

$steps = [
    ['form', 'Share a Few Details', 'Tell us who needs cover, their ages, and your city—it takes under a minute.'],
    ['compare', 'Compare Plans', 'See benefits, waiting periods, and hospital networks side by side in plain English.'],
    ['phone', 'Talk to an Advisor', 'Get your questions answered by a trained specialist with zero sales pressure.'],
    ['verified', 'Get Covered', 'Complete KYC online and receive your digital health card and policy copy.'],
];

// [photo file, icon, cover, who, [points]]
$lifeGuide = [
    ['young.webp', 'user', '₹5L – ₹10L', 'Young & single (20s–30s)',
        ['Lock in low premiums early', 'Finish waiting periods while healthy', 'Independent cover beyond employer plan']],
    ['family.webp', 'family', '₹10L – ₹15L', 'Just married / young family',
        ['Shared family floater for couple & kids', 'Consider maternity & newborn add-ons', 'Restoration benefit for back-to-back claims']],
    ['midcareer.webp', 'heart', '₹15L – ₹25L', 'Mid-career (40s–50s)',
        ['Higher cover for lifestyle & cardiac risks', 'Critical illness or super top-up add-on', 'Annual preventive health check-ups']],
    ['seniors.webp', 'senior', '₹10L+', 'Parents & seniors (60+)',
        ['Keep parents on a separate senior plan', 'Check co-payment and room-rent rules', 'Prioritise shorter pre-existing waiting periods']],
];

// [bold lead, rest]
$covered = [
    ['In-patient hospitalisation:', 'Room charges, ICU, surgeon fees, anaesthesia, and medicines when admitted for 24+ hours.'],
    ['Pre & post-hospitalisation:', 'Diagnostic tests, doctor visits, and medicines 30–60 days before and 60–180 days after admission.'],
    ['Day-care procedures:', 'Surgeries like cataract or chemotherapy that need under 24 hours of hospitalisation.'],
    ['Road ambulance:', 'Emergency ambulance charges up to the policy limit.'],
    ['Annual health check-ups:', 'Preventive blood tests and screenings included in most comprehensive plans.'],
];
$notCovered = [
    ['Initial 30-day waiting period:', 'Non-accidental illnesses in the first 30 days of a brand-new policy.'],
    ['Pre-existing conditions during waiting period:', 'Conditions diagnosed before buying are covered only after the 2–4 year waiting period.'],
    ['Cosmetic or aesthetic procedures:', 'Treatments not medically required, unless needed after an accident.'],
    ['Self-inflicted injuries & substance abuse:', 'Hospitalisations resulting from intentional self-harm or alcohol/drug abuse.'],
    ['Non-medical consumables:', 'Items like gloves, masks, and registration fees unless covered by a consumables add-on.'],
];

$glossary = [
    ['Sum insured', 'The maximum amount your insurer will pay for your medical bills in a policy year.'],
    ['Premium', 'The annual (or monthly) amount you pay to keep your health insurance policy active.'],
    ['Cashless', 'When the insurer pays the approved hospital bill directly to a network hospital, so you don\'t pay out of pocket.'],
    ['Reimbursement', 'When you pay the hospital bill yourself (usually at a non-network hospital) and submit bills to get refunded.'],
    ['Waiting period', 'The time you must wait after buying a new policy before specific treatments or pre-existing conditions are covered.'],
    ['Pre-existing illness', 'Any health condition—such as diabetes, hypertension, or asthma—diagnosed before you bought the policy.'],
    ['Co-payment', 'A fixed percentage of the approved claim bill that you agree to pay yourself—common in senior citizen plans.'],
    ['No-claim bonus', 'A reward (extra sum insured or discount) you earn for every claim-free policy year.'],
    ['Network hospital', 'A hospital that has a tie-up with your insurer to offer cashless admission and direct bill settlement.'],
    ['Room rent limit', 'The daily cap on hospital room charges; picking a pricier room can proportionally reduce the rest of your claim.'],
];

$addons = [
    ['baby', 'Maternity cover', 'Covers delivery expenses and newborn care after the maternity waiting period.'],
    ['bed', 'Room-rent waiver', 'Removes room category caps so you can choose a single private room freely.'],
    ['pulse', 'Critical illness', 'Provides a lump-sum payout upon diagnosis of major conditions like cancer or stroke.'],
    ['cash', 'Daily hospital cash', 'Pays a fixed daily allowance for every day of hospitalisation to cover incidentals.'],
    ['ffwd', 'Faster pre-existing cover', 'Reduces the waiting period for conditions like diabetes or hypertension to 1 year or 30 days.'],
];

$priceFactors = [
    ['age', 'Your age', 'Younger applicants pay lower premiums because health risks increase with age.'],
    ['hist', 'Your health history', 'Pre-existing conditions such as diabetes or blood pressure can affect underwriting and pricing.'],
    ['umbrella', 'How much cover you pick', 'A higher sum insured costs more, though doubling cover rarely doubles the premium.'],
    ['people', 'How many people', 'Adding your spouse, children, or parents increases the total family premium.'],
    ['pin', 'Your city', 'Hospitalisation costs vary across metro and non-metro zones, which insurers factor into pricing.'],
    ['run', 'Lifestyle', 'Habits like smoking or tobacco use can lead to higher premiums or specific loadings.'],
];

$docs = [
    ['idcard', 'ID proof (Aadhaar / PAN / Passport)'],
    ['home', 'Address proof'],
    ['calendar', 'Age proof'],
    ['photo', 'A passport-size photo'],
    ['pulse', 'Basic health check-up (sometimes, for older applicants)'],
];

$faqs = [
    ['What is health insurance?', 'Health insurance is a contract with an insurer that pays for your hospitalisation, surgeries, and major medical bills in exchange for a yearly premium, protecting your personal savings.'],
    ['What does cashless mean?', 'At a network hospital, the insurer settles the approved bill directly with the hospital — you don’t pay upfront. You only pay for things the plan doesn’t cover.'],
    ['Can I cover my parents too?', 'Yes. A family floater can include parents, or a dedicated senior-citizen plan may suit them better. An advisor will help you pick the right one — no pressure.'],
    ['What if someone has diabetes or high BP?', 'You can still get cover. Existing conditions are usually covered after a waiting period, and an add-on can make that wait shorter.'],
    ['What is a waiting period?', 'A starting phase when certain illnesses — especially ones you already had — aren’t covered yet. Once it’s over, they’re covered like everything else.'],
    ['How much cover do I actually need?', 'A rough guide: ₹5–10 lakh if you’re young and single, ₹10–15 lakh for a young family, and ₹15–25 lakh as you get older. Big-city treatment costs more, so lean higher there.'],
    ['How does Section 80D tax saving work?', 'Premiums reduce your taxable income under the old tax regime — up to ₹25,000 for yourself and family, plus up to ₹50,000 for senior-citizen parents.'],
    ['I already have employer insurance — do I still need a personal plan?', 'It’s wise to. Office cover ends when you leave the job, is often small, and may not cover your parents. A personal plan stays with you; a top-up is a cheap way to add more.'],
    ['How fast are claims settled?', 'Cashless approvals at network hospitals often come within a few hours. For reimbursement, it depends on how quickly you submit bills and reports.'],
];

$cities = ['Ahmedabad', 'Mumbai', 'Delhi', 'Bengaluru', 'Hyderabad', 'Chennai', 'Kolkata', 'Pune', 'Surat', 'Jaipur', 'Lucknow', 'Other'];

require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&display=swap">
<link rel="stylesheet" href="/assets/css/health-insurance.css?v=<?= @filemtime(__DIR__ . '/assets/css/health-insurance.css') ?: 1 ?>">

<div class="hi">

<!-- ── Hero ── -->
<section class="hi-hero">
    <div class="wrap hi-hero-grid">
        <div class="hi-hero-copy">
            <div class="hi-topline">
                <span class="hi-pill"><?= $svg('info') ?> Preview only — insurance plans launching soon</span>
                <span class="hi-brand"><i></i> eClinicPro Health Protection</span>
            </div>
            <h1>Health Insurance,<br>Made Simple</h1>
            <p class="hi-lede">Compare transparent health insurance plans for yourself, your family, and your parents—with clear coverage terms and zero confusing jargon.</p>
            <ul class="hi-chips">
                <?php foreach ($trustHero as [$i, $t]): ?>
                <li><span><?= $svg($i) ?></span><?= e($t) ?></li>
                <?php endforeach; ?>
            </ul>
            <figure class="hi-hero-photo">
                <?= $photo('hero-family.webp', 'An Indian family with grandmother, parents and child smiling on a sofa', 'family', 'is-hero') ?>
                <figcaption><b>Built for Indian families &amp; senior parents</b><span>Zero spam calls · Unbiased guidance</span></figcaption>
            </figure>
        </div>

        <!-- Quote form (two steps; same field names/IDs as the lead endpoint expects) -->
        <form class="hi-card" id="insQuoteForm" novalidate>
            <input type="hidden" name="ins_lead" value="1">
            <input type="hidden" name="plan_interest" id="insPlanInterest" value="">

            <div class="hi-card-head">
                <div>
                    <h2 id="hiFormTitle">Find the right health plan</h2>
                    <p id="hiFormSub">Tell us who you want to cover to see tailored plans.</p>
                </div>
                <span class="hi-step" id="hiStepLbl">Step 1 of 2</span>
            </div>

            <div class="ins-quote-step" data-step="1">
                <div class="hi-block">
                    <span class="hi-label">Your gender</span>
                    <div class="hi-seg ins-seg" role="radiogroup" aria-label="Gender">
                        <button type="button" class="ins-seg-btn is-on" data-gender="Male">Male</button>
                        <button type="button" class="ins-seg-btn" data-gender="Female">Female</button>
                        <button type="button" class="ins-seg-btn" data-gender="Other">Other</button>
                    </div>
                    <input type="hidden" name="gender" id="insGender" value="Male">
                </div>

                <div class="hi-block">
                    <span class="hi-label">Members to cover</span>
                    <div class="hi-members" id="insMembers">
                        <?php foreach (['Self', 'Spouse', 'Mother', 'Father', 'Son', 'Daughter'] as $m): $on = in_array($m, ['Self', 'Spouse'], true); ?>
                        <button type="button" class="ins-chip<?= $on ? ' is-on' : '' ?>" data-member="<?= $m ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>">
                            <span><?= $m ?></span><?= $svg($on ? 'check' : 'plus') ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="cover_for" id="insCoverFor" value="Self, Spouse">
                </div>

                <div class="hi-grid2">
                    <label class="hi-field"><span>Your age</span>
                        <input type="number" id="insMyAge" min="18" max="99" value="32" inputmode="numeric"></label>
                    <label class="hi-field"><span>Eldest member age</span>
                        <input type="number" id="insEldest" min="18" max="99" value="32" inputmode="numeric"></label>
                    <label class="hi-field"><span>Children's ages (optional)</span>
                        <input type="text" id="insKidsTxt" placeholder="e.g. 4, 8" maxlength="20"></label>
                    <label class="hi-field"><span>City</span>
                        <span class="hi-select"><select name="city" aria-label="City">
                            <?php foreach ($cities as $c): ?><option><?= e($c) ?></option><?php endforeach; ?>
                        </select><?= $svg('chev') ?></span></label>
                </div>
                <input type="hidden" name="age_band" id="insAgeBand" value="">
                <input type="hidden" name="children_ages" id="insChildrenAges" value="">

                <button type="button" class="hi-btn is-main is-block" data-next>View Plans <?= $svg('arrow') ?></button>
            </div>

            <div class="ins-quote-step" data-step="2" hidden>
                <p class="hi-step2">Almost there — leave your number and a free advisor will call with matched plans &amp; prices.</p>
                <div class="hi-grid2">
                    <label class="hi-field"><span>Your name</span>
                        <input type="text" name="name" id="insName" placeholder="Full name" autocomplete="name"></label>
                    <label class="hi-field"><span>Mobile number</span>
                        <input type="tel" name="phone" id="insPhone" placeholder="10-digit mobile" autocomplete="tel" inputmode="numeric"></label>
                    <label class="hi-field"><span>Email <em>(optional)</em></span>
                        <input type="email" name="email" placeholder="you@email.com" autocomplete="email"></label>
                    <label class="hi-field"><span>Best time to call</span>
                        <span class="hi-select"><select name="call_time" aria-label="Best time to call">
                            <option value="Anytime">Anytime</option>
                            <option value="Morning (9–12)">Morning (9–12)</option>
                            <option value="Afternoon (12–4)">Afternoon (12–4)</option>
                            <option value="Evening (4–8)">Evening (4–8)</option>
                        </select><?= $svg('chev') ?></span></label>
                </div>
                <p class="hi-err ins-quote-err" id="insErr" role="alert" hidden></p>
                <button type="submit" class="hi-btn is-main is-block ins-submit">Get a Free Call <?= $svg('arrow') ?></button>
                <button type="button" class="hi-back" data-back>← Back to details</button>
            </div>

            <p class="hi-note">No spam calls. Compare plans at your own pace. By continuing you agree to our <a href="/privacy-policy">Privacy Policy</a> &amp; <a href="/terms">Terms</a>.</p>
        </form>
    </div>
</section>

<!-- ── Trust bar ── -->
<section class="hi-bar">
    <div class="wrap">
        <ul>
            <?php foreach ($trustBar as [$i, $t]): ?>
            <li><span><?= $svg($i) ?></span><?= e($t) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- ── What is health insurance ── -->
<section class="hi-sec">
    <div class="wrap hi-split">
        <div>
            <h2>What Is Health Insurance, Really?</h2>
            <p class="hi-big">At its simplest, health insurance is a financial safety net between you and unexpected hospital bills. You pay a predictable yearly premium, and in return, your insurer covers major medical expenses—like hospitalisation, surgeries, ICU care, and diagnostic tests—so a sudden illness does not wipe out your family's savings.</p>
            <p class="hi-sm">Whether it is a planned procedure or an emergency admission, a good policy ensures you can focus on recovery and choosing the right doctor rather than worrying about how to pay the bill.</p>
        </div>
        <?= $photo('consult.webp', 'A couple discussing a health plan with a doctor on a tablet', 'doctor', 'is-wide') ?>
    </div>
</section>

<!-- ── Why a plan matters (dark) ── -->
<section class="hi-sec is-dark">
    <div class="wrap">
        <div class="hi-head"><h2>Why a Health Plan Matters</h2>
            <p>Medical emergencies rarely come with a warning. Here is why having your own health cover is essential.</p></div>
        <div class="hi-grid4">
            <?php foreach ($reasons as [$i, $t, $d]): ?>
            <article class="hi-tile"><span class="hi-ico"><?= $svg($i) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Plan types ── -->
<section class="hi-sec">
    <div class="wrap">
        <div class="hi-head"><h2>Choose the Right Cover</h2>
            <p>Pick a plan structure built around who you are protecting and what stage of life you are in.</p></div>
        <div class="hi-grid3">
            <?php foreach ($plans as [$i, $name, $blurb, $points, $badge, $feat]): ?>
            <article class="hi-plan<?= $feat ? ' is-feat' : '' ?>">
                <div class="hi-plan-top"><span class="hi-plan-ico"><?= $svg($i) ?></span>
                    <?php if ($badge): ?><span class="hi-badge<?= $feat ? ' is-outline' : '' ?>"><?= e($badge) ?></span><?php endif; ?></div>
                <h3><?= e($name) ?></h3>
                <p class="hi-plan-blurb"><?= e($blurb) ?></p>
                <ul class="hi-checks">
                    <?php foreach ($points as $p): ?><li><?= $svg('tick') ?><?= e($p) ?></li><?php endforeach; ?>
                </ul>
                <button type="button" class="hi-btn<?= $feat ? ' is-main' : '' ?> is-block ins-lead" data-lead="<?= e($name) ?>">Get a Quote</button>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Why buy on eClinicPro (dark) ── -->
<section class="hi-sec is-dark">
    <div class="wrap">
        <div class="hi-head is-row">
            <div><span class="hi-eyebrow">The eClinicPro Advantage</span>
                <h2>Why Buy Insurance on eClinicPro?</h2>
                <p>Clear comparisons, real human guidance, and support that stays with you after you buy.</p></div>
            <div class="hi-stats"><div><b>10,000+</b><span>Cashless network hospitals</span></div><div><b>50+</b><span>Cities across India</span></div></div>
        </div>
        <div class="hi-grid4 hi-rule">
            <?php foreach ($why as [$i, $t, $d]): ?>
            <article class="hi-tile is-ghost"><span class="hi-ico is-bare"><?= $svg($i) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── How it works ── -->
<section class="hi-sec">
    <div class="wrap">
        <div class="hi-head"><h2>How It Works</h2><p>Four simple steps from comparing options to getting your policy document.</p></div>
        <div class="hi-grid4">
            <?php foreach ($steps as $n => [$i, $t, $d]): ?>
            <article class="hi-step-card">
                <div class="hi-step-top"><span class="hi-num"><?= $n + 1 ?></span><?= $svg($i) ?></div>
                <h3><?= e($t) ?></h3><p><?= e($d) ?></p>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Which plan suits you ── -->
<section class="hi-sec is-soft">
    <div class="wrap">
        <div class="hi-head"><h2>Which Plan Suits You?</h2><p>Suggested cover amounts and priorities based on your life stage.</p></div>
        <div class="hi-grid4">
            <?php foreach ($lifeGuide as [$file, $i, $cover, $who, $points]): ?>
            <article class="hi-life">
                <?= $photo($file, $who, $i, 'is-life') ?>
                <div class="hi-life-body">
                    <span class="hi-cover">Suggested cover: <?= e($cover) ?></span>
                    <h3><?= e($who) ?></h3>
                    <ul class="hi-bul"><?php foreach ($points as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Covered / not covered ── -->
<section class="hi-sec">
    <div class="wrap">
        <div class="hi-head"><h2>What’s Covered — and What Isn’t</h2><p>Knowing both sides upfront prevents surprises at the hospital billing desk.</p></div>
        <div class="hi-grid2c">
            <div class="hi-cov is-yes">
                <h3><?= $svg('check') ?> Usually covered</h3>
                <ul><?php foreach ($covered as [$b, $t]): ?><li><?= $svg('tick') ?><span><b><?= e($b) ?></b> <?= e($t) ?></span></li><?php endforeach; ?></ul>
            </div>
            <div class="hi-cov is-no">
                <h3><?= $svg('xc') ?> Usually not covered</h3>
                <ul><?php foreach ($notCovered as [$b, $t]): ?><li><?= $svg('cross') ?><span><b><?= e($b) ?></b> <?= e($t) ?></span></li><?php endforeach; ?></ul>
            </div>
        </div>
    </div>
</section>

<!-- ── Glossary ── -->
<section class="hi-sec is-soft">
    <div class="wrap">
        <div class="hi-head is-row">
            <div><span class="hi-eyebrow">Policy Glossary</span><h2>Insurance Words, in Plain English</h2>
                <p>Ten terms you will see on every policy brochure, explained without the fine-print jargon.</p></div>
            <span class="hi-pill is-light">10 essential terms</span>
        </div>
        <div class="hi-gloss">
            <?php foreach ($glossary as $n => [$t, $d]): ?>
            <article><span class="hi-gn"><?= str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) ?></span><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Add-ons (dark) ── -->
<section class="hi-sec is-dark">
    <div class="wrap">
        <div class="hi-head"><h2>Add-ons You Can Attach</h2><p>Customise your base health policy with optional riders that matter to your family.</p></div>
        <div class="hi-grid5">
            <?php foreach ($addons as [$i, $t, $d]): ?>
            <article class="hi-tile"><span class="hi-ico"><?= $svg($i) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── How a claim works ── -->
<section class="hi-sec is-soft">
    <div class="wrap">
        <div class="hi-head"><h2>How a Claim Works</h2><p>Two straightforward ways to settle hospital bills depending on where you get treated.</p></div>
        <div class="hi-grid2c">
            <article class="hi-claim">
                <?= $photo('claim-cashless.webp', 'Family at a hospital insurance desk', 'card', 'is-claim') ?>
                <div><h3><?= $svg('verified') ?> Cashless — the easy way</h3>
                    <p>Visit any network hospital, show your eClinicPro health card at the insurance desk, and the hospital sends a pre-authorisation request to your insurer. Once approved, your insurer settles the covered medical bill directly with the hospital at discharge.</p></div>
            </article>
            <article class="hi-claim">
                <?= $photo('claim-reimburse.webp', 'Insurance documents, bills and a tablet on a desk', 'file', 'is-claim') ?>
                <div><h3><?= $svg('file') ?> Reimbursement — pay &amp; claim back</h3>
                    <p>If you choose a non-network hospital, you pay the hospital bill at discharge and collect the discharge summary, original bills, and test reports. Upload them online or submit to your insurer to receive the approved amount directly in your bank account.</p></div>
            </article>
        </div>
    </div>
</section>

<!-- ── Price factors + 80D ── -->
<section class="hi-sec">
    <div class="wrap">
        <div class="hi-head"><h2>What Decides the Price?</h2><p>Six transparent factors that determine your annual health insurance premium.</p></div>
        <div class="hi-grid3 hi-factors">
            <?php foreach ($priceFactors as [$i, $t, $d]): ?>
            <article><span class="hi-fico"><?= $svg($i) ?></span><div><h3><?= e($t) ?></h3><p><?= e($d) ?></p></div></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="hi-sec is-mint">
    <div class="wrap hi-split is-tax">
        <div>
            <span class="hi-eyebrow">Section 80D Tax Benefit</span>
            <h2>You save tax while you stay protected</h2>
            <p class="hi-big">Under Section 80D of the Income Tax Act, premiums paid for health insurance for yourself, your spouse, dependent children, and your parents qualify for annual tax deductions—lowering your taxable income while keeping your family protected.</p>
            <p class="hi-sm">Deductions apply under the old tax regime on premiums paid through non-cash modes (UPI, net banking, card, or cheque).</p>
        </div>
        <div class="hi-tax">
            <div><span><b>Self, spouse &amp; children (below 60)</b><small>Annual Section 80D deduction limit</small></span><em>₹25,000</em></div>
            <div><span><b>Parents (aged 60 or above)</b><small>Additional senior citizen deduction limit</small></span><em>₹50,000</em></div>
            <div class="is-total"><span><b>Maximum combined deduction</b><small>When both you and your parents are 60+</small></span><em>₹1,00,000</em></div>
        </div>
    </div>
</section>

<!-- ── Documents (dark) ── -->
<section class="hi-sec is-dark is-tight">
    <div class="wrap">
        <div class="hi-head"><h2>What You'll Need to Sign Up</h2><p>Keep these basic documents handy for quick digital verification.</p></div>
        <div class="hi-grid5">
            <?php foreach ($docs as [$i, $t]): ?>
            <div class="hi-doc"><?= $svg($i) ?><span><?= e($t) ?></span></div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── FAQ ── -->
<section class="hi-sec">
    <div class="wrap hi-faq-grid">
        <div class="hi-head"><h2>Frequently Asked Questions</h2><p>Clear answers to the most common questions families ask before buying a health plan.</p></div>
        <div class="hi-faq">
            <?php foreach ($faqs as $n => [$q, $a]): ?>
            <details<?= $n === 0 ? ' open' : '' ?>><summary><?= e($q) ?><?= $svg('chev') ?></summary><p><?= e($a) ?></p></details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ── Final CTA ── -->
<section class="hi-cta">
    <div class="wrap">
        <h2>Protect What Matters Most</h2>
        <p>Get a free, no-obligation quote and let an expert advisor help you find the right health cover for your family.</p>
        <div class="hi-cta-btns">
            <button type="button" class="hi-btn is-main ins-lead" data-lead="Insurance Advisor"><?= $svg('headset') ?> Talk to an Advisor</button>
            <a href="/find-a-doctor" class="hi-btn"><?= $svg('doctor') ?> Find a Doctor</a>
            <a href="/patient?tab=labbook" class="hi-btn"><?= $svg('flask') ?> Book a Lab Test</a>
        </div>
    </div>
</section>

</div>

<div id="storeToast" class="hi-toast" role="status" aria-live="polite">Coming soon</div>
<script>
(function () {
    var toast = document.getElementById('storeToast'), timer = null;
    function showToast(msg) {
        if (!toast) return;
        if (msg) toast.textContent = msg;
        toast.classList.add('is-on');
        clearTimeout(timer);
        timer = setTimeout(function () { toast.classList.remove('is-on'); }, 2800);
    }

    var form    = document.getElementById('insQuoteForm');
    var step1   = form.querySelector('[data-step="1"]');
    var step2   = form.querySelector('[data-step="2"]');
    var errBox  = document.getElementById('insErr');
    var planFld = document.getElementById('insPlanInterest');
    var stepLbl = document.getElementById('hiStepLbl');
    var title   = document.getElementById('hiFormTitle');
    var sub     = document.getElementById('hiFormSub');

    var plusIco  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>';
    var checkIco = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg>';

    // Gender
    form.querySelector('.ins-seg').addEventListener('click', function (ev) {
        var b = ev.target.closest('.ins-seg-btn'); if (!b) return;
        this.querySelectorAll('.ins-seg-btn').forEach(function (x) { x.classList.remove('is-on'); });
        b.classList.add('is-on');
        document.getElementById('insGender').value = b.getAttribute('data-gender');
    });

    // Members (Self always on)
    function syncMembers() {
        var picked = [].slice.call(form.querySelectorAll('.ins-chip.is-on'))
            .map(function (c) { return c.getAttribute('data-member'); });
        document.getElementById('insCoverFor').value = picked.join(', ');
    }
    document.getElementById('insMembers').addEventListener('click', function (ev) {
        var c = ev.target.closest('.ins-chip'); if (!c) return;
        if (c.getAttribute('data-member') === 'Self') return;
        var on = c.classList.toggle('is-on');
        c.setAttribute('aria-pressed', on ? 'true' : 'false');
        var old = c.querySelector('svg'); if (old) old.remove();
        c.insertAdjacentHTML('beforeend', on ? checkIco : plusIco);
        syncMembers();
    });

    // Plan / advisor CTAs jump to the form
    document.addEventListener('click', function (ev) {
        var lead = ev.target.closest('[data-lead]');
        if (!lead) return;
        ev.preventDefault();
        planFld.value = lead.getAttribute('data-lead') || '';
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    function show(n) {
        step1.hidden = n !== 1; step2.hidden = n !== 2;
        stepLbl.textContent = 'Step ' + n + ' of 2';
        title.textContent = n === 1 ? 'Find the right health plan' : 'Where should we call?';
        sub.textContent = n === 1 ? 'Tell us who you want to cover to see tailored plans.' : 'Share your contact details to get matched plans.';
    }

    // Step 1 → 2 (also fills the legacy age_band / children_ages fields)
    form.querySelector('[data-next]').addEventListener('click', function () {
        var eldest = parseInt(document.getElementById('insEldest').value, 10) || 0;
        var mine   = parseInt(document.getElementById('insMyAge').value, 10) || 0;
        var age = Math.max(eldest, mine);
        document.getElementById('insAgeBand').value = age >= 60 ? '60+' : age >= 46 ? '46–60' : age >= 36 ? '36–45' : '18–35';
        document.getElementById('insChildrenAges').value = document.getElementById('insKidsTxt').value.trim();
        show(2);
        document.getElementById('insName').focus();
    });
    form.querySelector('[data-back]').addEventListener('click', function () { show(1); });

    // Submit (AJAX)
    form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        errBox.hidden = true;
        var name  = document.getElementById('insName').value.trim();
        var phone = document.getElementById('insPhone').value.replace(/\D+/g, '');
        if (!name || phone.length < 7) {
            errBox.textContent = 'Please enter your name and a valid mobile number.';
            errBox.hidden = false; return;
        }
        var btn = form.querySelector('.ins-submit');
        btn.disabled = true; var label = btn.innerHTML; btn.textContent = 'Sending…';
        fetch(window.location.pathname, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'fetch' } })
            .then(function (r) { return r.json().catch(function () { return { ok: r.ok }; }); })
            .then(function (d) {
                if (d && d.ok) {
                    var first = name.split(' ')[0] || 'there';
                    form.innerHTML = '<div class="hi-done"><span>' + checkIco + '</span><h2></h2>' +
                        '<p>A free advisor will call you shortly to walk you through matched plans &amp; prices.</p></div>';
                    form.querySelector('.hi-done h2').textContent = 'Thank you, ' + first + '!';
                    showToast('Got it — an advisor will call you soon.');
                } else {
                    errBox.textContent = (d && d.error) || 'Something went wrong. Please try again.';
                    errBox.hidden = false; btn.disabled = false; btn.innerHTML = label;
                }
            })
            .catch(function () {
                errBox.textContent = 'Network error — please try again.';
                errBox.hidden = false; btn.disabled = false; btn.innerHTML = label;
            });
    });
})();
</script>

<?php require __DIR__ . '/partials/footer.php'; ?>
