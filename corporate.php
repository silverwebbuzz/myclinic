<?php
// =====================================================================
// corporate.php — eClinicPro Workforce Health marketing page (/corporate).
//
// Sells the company product (employer portal at app…/company). Sections:
// hero, overview grid, module deep-dives (workforce, screening, bookings,
// questionnaire, certificates, test reports, return-to-work & incidents,
// risk register, reminders, reports & spend, security & roles), employee
// experience, privacy split, check library, industries, for clinics,
// roadmap (clearly labelled NOT available yet), FAQ, final CTA.
//
// Claims kept to what is built (Phase 0, 1, 2B, 2C-1, 2D, 2E): no lab
// integration, no compliance guarantee, no payment handling, no health
// camps / hazard-driven screening yet (those sit in the roadmap block).
// Styles: assets/css/corporate.css (this page only). Product mockups are
// drawn in HTML/CSS in $cpMocks below.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle = 'Workforce Health — Pre-employment & Periodic Health Checks for Companies | eClinicPro';
$metaDesc  = 'Occupational health software for employers: screening rules by job, automatic due dates, clinic and group bookings, pre-exam questionnaires, verifiable fitness certificates, return-to-work checks, incident log, risk register, reminders and compliance reports. Employers see fitness outcomes only. Free 30-day trial.';
$activePage = 'corporate';
$trialUrl = ecp_portal_url('/company/register');
$loginUrl = ecp_portal_url('/company/login');

// ── Overview cards (icon, title, one-liner, anchor) ──
$cpFeatures = [
    ['users', 'Workforce & structure', 'Branches, departments, job roles and every employee, contractor or temp, imported from Excel.', 'workforce'],
    ['clipboard', 'Screening programmes', 'The right checks for each job, from country × industry templates you can adjust.', 'screening'],
    ['clock', 'Automatic due dates', 'Pre-employment, periodic, exit and return-to-work checks worked out for every person.', 'screening'],
    ['plus', 'Clinic & group bookings', 'Book real slots at partner clinics, one person or a whole crew of up to 40 at once.', 'bookings'],
    ['form', 'Pre-exam questionnaire', 'Employees answer health questions online before the visit. Only the doctor sees answers.', 'questionnaire'],
    ['badge', 'Verifiable certificates', 'Signed fitness certificates with a QR code anyone can scan to check they are genuine.', 'certificates'],
    ['bandage', 'Return to work & incidents', 'Log absences and workplace incidents; the follow-up fitness check is created for you.', 'incidents'],
    ['alert', 'Risk register', 'Hazards by branch and job, a 5 × 5 risk matrix, owners, review dates and exposed headcount.', 'risks'],
    ['mail', 'Reminders & digests', 'Emails to employees before checks fall due, and a Monday summary for HR.', 'reminders'],
    ['chart', 'Reports & spend', 'Compliance by branch, department, job or programme in Excel or PDF, plus clinic statements.', 'reports'],
    ['shieldkey', 'Roles, 2FA & audit log', 'Seven ready-made roles, branch-only access, two-factor sign-in and a full activity log.', 'security'],
    ['lock', 'Medical privacy by design', 'You see fitness for work. Diagnoses, results and notes never reach your account.', 'privacy'],
];

// ── Module deep-dives: [anchor, eyebrow, title, intro, bullets[]] ──
$cpModules = [
    ['workforce', 'Workforce', 'Your whole workforce, organised the way you work',
        'Set up your company once and every check, booking and report follows from it. Permanent staff, contractors, temporary workers and interns all sit in one list.',
        [
            'Branches and sites in more than one country, each in its own time zone',
            'Departments and job roles, so screening rules follow the work people do',
            'Excel / CSV import: map your columns, see every error in a dry run, then import in batches',
            'Joiners, job changes, transfers and leavers, each one updates the person’s checks automatically',
            'Employee ID numbers stored encrypted; every time someone reveals one, it is logged',
            'Invite employees to see their own checks in their eClinicPro account (optional)',
            'Export your employee list to a spreadsheet at any time',
        ]],
    ['screening', 'Screening programmes & due dates', 'The right checks for every job, on time, every time',
        'Pick a screening programme template for your country and industry, adopt it, and apply it to job roles, departments or branches. eClinicPro then works out who needs what, and when.',
        [
            'Templates by country × industry, e.g. welders, crane operators, work at height, food handlers, office staff',
            'Pre-employment, periodic (every 6, 12, 24 months…) and exit checks',
            'Mandatory checks are flagged; removing one needs a written reason that stays on record',
            'Existing staff get a sensible first round instead of everyone falling due on day one',
            'Due list split into overdue, due soon, later, done and waived, filterable by branch',
            'Checks done outside the network can be marked “done elsewhere”; waivers need a reason',
            'When a template is updated you see exactly what changed and choose what to accept',
        ]],
    ['bookings', 'Clinic network & bookings', 'Book from the doctor’s real calendar, not by phone',
        'Add the clinics that serve each branch. Bookings go straight into the clinic’s own appointment calendar on eClinicPro, so there is no double entry and no ringing round.',
        [
            'Choose which clinics serve which branches; the clinic accepts the link',
            'Record the prices you agreed with each clinic (a rate card), for statements and spend',
            'Book one employee for all of their open checks in a single appointment',
            'Group booking: book up to 40 people into consecutive free slots in one go',
            'Reschedule or cancel from your portal; clinic-side changes sync back to you',
            'No-shows and cancellations put the check back on the due list automatically',
            'Only doctors whose occupational health credentials we have verified can be booked',
        ]],
    ['questionnaire', 'Pre-exam questionnaire', 'Health history collected before the visit, seen only by the doctor',
        'Employees fill in a short pre-exam health questionnaire on their phone before they arrive, or the clinic fills it in with them. The doctor sees the answers on the exam screen, with any “Yes” highlighted.',
        [
            'Online form linked to the booking, works on any phone, no app needed',
            'Clinic can complete it with the employee at reception',
            'Answers go to the examining doctor only',
            'Your team just sees “questionnaire done”, nothing more',
            'Questionnaires are maintained centrally and versioned',
        ]],
    ['certificates', 'Fitness certificates', 'Certificates you can trust, and anyone can verify',
        'After the exam the doctor records the outcome and signs from the visit screen they already use. A PDF certificate is created instantly and the next due date is set.',
        [
            'Outcomes: fit, fit with restrictions, temporarily unfit, unfit, further assessment needed',
            'Work restrictions in plain words, e.g. “no work at height”, “no night shifts”',
            'Valid-to and review-by dates, with expiry reminders',
            'QR code on every certificate opens a public verification page that also detects tampering',
            'Corrections replace the old certificate with a reason; revoked certificates show as revoked',
            'Employees download their own certificates from their eClinicPro account',
            'Certificates list for HR: valid, expiring, expired, with restrictions, not shared',
        ]],
    ['reports-upload', 'Test reports', 'Lab and X-ray reports go to the doctor, not to HR',
        'For checks like blood tests or chest X-rays, the employee or the clinic uploads the report. The examining doctor reviews it before signing the certificate.',
        [
            'Employee upload from their account or the eClinicPro app',
            'Clinic upload from the visit screen',
            'A copy is saved in the employee’s own health records',
            'Your company is told only that a report was received',
        ]],
    ['incidents', 'Return to work & incidents', 'Follow-up checks that never get forgotten',
        'Record long absences and workplace incidents in a few fields. Where a fitness check is needed, eClinicPro creates it, due on the right date, and it shows up in the due list like any other check.',
        [
            'Absences by reason category (illness, injury, maternity / paternity, other), no diagnosis',
            'Return-to-work check due on the day the person comes back',
            'Incident log: injury, near miss, exposure (chemical, noise, heat…), illness at work',
            'Post-incident fitness check created for the person involved, due today',
            'Incidents by branch, with open / closed status and a full history',
            'Short summaries only; the form reminds users not to enter medical details',
        ]],
    ['risks', 'Risk register', 'Know your hazards, and who is exposed to them',
        'Keep your workplace risk assessment in the same place as your screening, so you can see at a glance whether the people exposed to a hazard are actually up to date with their checks.',
        [
            'Hazards by category: physical, chemical, biological, ergonomic and more',
            'Scope each risk to a branch, a job role, or both',
            'Likelihood × severity scoring on a 5 × 5 matrix, plus residual risk after controls',
            'Owner, controls in place, review date and status (open, controlled, closed)',
            'Coverage: how many people are exposed and how many of them are overdue a check',
            'Export the register to a spreadsheet for audits',
        ]],
    ['reminders', 'Reminders & digests', 'Nobody has to chase anybody',
        'Reminder emails go out at the right time in each company’s local time zone. Every reminder type can be switched on or off in your settings.',
        [
            'Employees: 30 days and 7 days before a check is due, and when it is overdue',
            'Employees: the day before their clinic appointment',
            'Certificate expiry reminders',
            'HR and branch managers: a Monday digest of what is overdue and coming up in their branches',
            'Never sent twice for the same thing',
        ]],
    ['reports', 'Reports & spend', 'Proof of compliance in one click',
        'Reports are always up to date because they come from the same data your team works with every day.',
        [
            'Compliance by branch, department, job role or programme',
            'Export to CSV, Excel or PDF; every export is recorded in the activity log',
            'Outcome summaries hidden for groups of fewer than 5 people, so nobody can be identified',
            'Clinics send monthly statements of completed checks at your agreed prices',
            'Spend report: billed by month plus an estimate of what is not yet billed',
            'Query a statement line with the clinic directly from the portal',
        ]],
    ['security', 'Security & control', 'Enterprise controls, without the enterprise complexity',
        'Give each person exactly the access they need, and keep a record of who did what.',
        [
            'Ready-made roles: Company Admin, HR Manager, HSE Manager, Branch Manager, Billing Admin, Viewer',
            'Custom roles built from individual permissions',
            'Branch Managers see only their own branch',
            'Two-factor sign-in with any authenticator app',
            'Activity log of sign-ins, changes, reveals and exports',
            'Invite colleagues by email; deactivate leavers in one click',
        ]],
];

$cpEmployee = [
    ['phone', 'No app to install', 'Booking details and reminders arrive by email. Employees can sign in with their phone number if they want more.'],
    ['folder', 'Their checks, their way', 'A Work health tab in their eClinicPro account and app shows what is due, booked and done.'],
    ['form', 'Questionnaire on the phone', 'Answer the pre-exam questions from home, so the visit is quicker.'],
    ['upload', 'Upload test reports', 'Send lab or X-ray reports straight to the examining doctor.'],
    ['doc', 'Keep their certificates', 'Download their fitness certificates any time from their own account.'],
    ['share', 'They choose what to share', 'The employee decides whether the fitness outcome is shared with the employer.'],
];

$cpSteps = [
    ['Register & set up', 'Create your company account, add branches and job roles, and import employees from Excel.'],
    ['Choose the rules', 'Adopt screening templates for your industry and apply them to jobs, departments or branches.'],
    ['Link your clinics', 'Add the clinics that serve each branch and record the prices you agreed.'],
    ['Book the checks', 'Due checks appear automatically. Book them one by one or as a group.'],
    ['Stay compliant', 'Certificates come back after the visit, next due dates are set, reminders go out and reports stay current.'],
];

$cpChecks = [
    'Examinations' => ['Physical fitness exam', 'Vision (distance & near)', 'Colour vision', 'Audiometry (hearing)', 'Spirometry (lung function)', 'ECG', 'Musculoskeletal assessment', 'Skin examination', 'Psychological fitness'],
    'Lab & imaging' => ['Chest X-ray', 'Complete blood count', 'Blood sugar', 'Lipid profile', 'Liver function', 'Kidney function', 'Urine routine', 'Stool examination', 'Hepatitis B (HBsAg)', 'Blood lead', 'Cholinesterase'],
    'Fitness for duty' => ['Drug screen', 'Alcohol test', 'Health questionnaire', 'Return-to-work assessment', 'Post-incident assessment'],
    'Vaccinations' => ['Hepatitis B', 'Tetanus', 'Typhoid'],
];

$cpIndustries = ['Construction & infrastructure', 'Manufacturing & plants', 'Maritime & shipyards', 'Oil, gas & energy', 'Mining & quarrying', 'Chemicals & pharma', 'Logistics & warehousing', 'Transport & fleet drivers', 'Food handling & hospitality', 'Facilities & security', 'Hospitals & healthcare staff', 'Offices with field teams'];

$cpClinic = [
    'Company bookings land in your normal appointment calendar',
    'An occupational exam panel inside the visit screen you already use',
    'Sign fitness certificates with a built-in QR code and PDF',
    'See the pre-exam questionnaire and attach test reports',
    'Agreed price lists per company, and monthly statements generated for you',
    'Your doctors’ occupational health credentials verified once by us',
];

$cpRoadmap = [
    ['van', 'On-site health camps', 'Partner clinics run screening days at your site, with a camp schedule for each branch.'],
    ['radiation', 'Hazard-based screening', 'Link checks directly to the hazards in your risk register, e.g. everyone exposed to noise gets audiometry.'],
    ['flask', 'Lab partner network', 'Lab orders and results that flow straight to the examining doctor.'],
    ['globe', 'More countries', 'Reviewed screening templates for the UAE and other Gulf countries, then Africa and Europe.'],
    ['heart', 'Workplace wellness', 'Optional wellness programmes for office and field teams.'],
];

$cpFaqs = [
    ['Can we see our employees’ medical results?',
        'No. Your team sees whether each check is due, booked or done, and the fitness outcome with any work restrictions and its validity, only if the employee agrees to share it. Diagnoses, test values, questionnaire answers, prescriptions and notes stay between the employee and the doctor. This is enforced in the software.'],
    ['Do the screening templates make us legally compliant?',
        'They are a starting point for your country and industry, not legal advice. Your occupational health physician or safety adviser should confirm the rules for your sites. You can add checks, change frequencies, and remove recommended checks; removing a mandatory one needs a written reason that stays on record.'],
    ['Can we include contractors and temporary workers?',
        'Yes. Each person can be recorded as an employee, contractor (with the contractor company), temporary worker or intern, and gets the screening rules for their job role like everyone else.'],
    ['Which clinics can we use?',
        'Clinics on eClinicPro that do occupational health checks. You choose which clinics serve which branches. If you already work with a clinic, ask them to join eClinicPro, or tell us and we will bring them on.'],
    ['Can we book a whole team at once?',
        'Yes. Group booking places up to 40 people into consecutive free slots at a clinic in one go. Each person is booked for all of their open checks.'],
    ['What happens after an injury or long sick leave?',
        'Record the absence or incident in the portal (no medical details needed). If a fitness check is required, it is created automatically: a return-to-work check due on the day the person comes back, or a post-incident check due straight away.'],
    ['Does eClinicPro collect payment for the clinics?',
        'No. You pay your clinics directly under your own agreement. eClinicPro records the prices you agreed and the checks done, so clinics can send you monthly statements and you can see your spend.'],
    ['Do employees need to install an app?',
        'No. Employees get booking details and reminders by email. If they want, they can sign in to eClinicPro with their phone number to see their checks, fill in the questionnaire, upload test reports and download their certificates.'],
    ['What about lab tests and X-rays?',
        'Employees (or the clinic) can upload test reports for lab and X-ray checks. Only the examining doctor sees them; you are told that a report was received. A direct lab partner network is on our roadmap.'],
    ['How is our data protected?',
        'Two-factor sign-in, role-based access, branch-only access for branch managers, encrypted employee ID numbers and an activity log of sign-ins, changes and exports. Clinical data is stored separately from company data and is never sent to company accounts.'],
    ['Which countries do you support?',
        'India first, with branches in other countries supported (for example a Gulf company with a site in India). The UAE is next.'],
    ['How do we start, and what does it cost?',
        'Register your company; once we have checked your details your free 30-day trial starts. Talk to us about pricing for your workforce size before the trial ends.'],
];

$faqLd = [
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => array_map(static fn (array $f): array => [
        '@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
    ], $cpFaqs),
];

ob_start(); ?>
<script type="application/ld+json">
<?= json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
</script>
<?php
$extraHead = ob_get_clean();

// ── Line icons (24×24, stroke = currentColor) ──
$wfIco = [
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 10h6M9 14h6M9 18h3"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'plus' => '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8"/>',
    'form' => '<rect x="4" y="3" width="13" height="18" rx="2"/><path d="M8 8h5M8 12h5M8 16h2M15.5 14.5 20 10l1.5 1.5-4.5 4.5H15.5Z"/>',
    'badge' => '<path d="M12 3 14.4 5l3.1-.2.7 3 2.6 1.8-1.2 2.9 1.2 2.9-2.6 1.8-.7 3-3.1-.2L12 21l-2.4-2-3.1.2-.7-3L3.2 14.4l1.2-2.9-1.2-2.9 2.6-1.8.7-3 3.1.2Z"/><path d="m8.8 12 2.2 2.2 4.2-4.4"/>',
    'bandage' => '<rect x="2.5" y="8" width="19" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M10.5 10.5h.01M13.5 13.5h.01M10.5 13.5h.01M13.5 10.5h.01"/>',
    'alert' => '<path d="M12 4 2.5 20h19L12 4Z"/><path d="M12 10v4M12 17h.01"/>',
    'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
    'chart' => '<path d="M4 20h16"/><rect x="5" y="11" width="3" height="7" rx=".5"/><rect x="10.5" y="6" width="3" height="12" rx=".5"/><rect x="16" y="13" width="3" height="5" rx=".5"/>',
    'shieldkey' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><circle cx="12" cy="11" r="2"/><path d="M12 13v3"/>',
    'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    'phone' => '<rect x="7" y="2.5" width="10" height="19" rx="2.5"/><path d="M11 18.5h2"/>',
    'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/>',
    'upload' => '<path d="M12 16V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
    'doc' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
    'share' => '<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="m8.2 10.8 7.6-3.6M8.2 13.2l7.6 3.6"/>',
    'van' => '<path d="M3 6h11v10H3zM14 9h4l3 3.5V16h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    'radiation' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="1.6"/><path d="M12 3.5v5M4.6 16.3l4.3-2.5M19.4 16.3l-4.3-2.5"/>',
    'flask' => '<path d="M9 3h6M10 3v6L4.5 18.5A1.6 1.6 0 0 0 6 21h12a1.6 1.6 0 0 0 1.5-2.5L14 9V3"/><path d="M7 15h10"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3Z"/>',
    'heart' => '<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7a4.3 4.3 0 0 1 7.5 2.8C19.5 15.4 12 20 12 20Z"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    'eyeoff' => '<path d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0 1 12 6c5 0 8.5 4.5 9 6-.3.9-1.5 2.7-3.4 4.1M6.6 7.6C4.6 9 3.3 11 3 12c.5 1.5 4 6 9 6 1.4 0 2.7-.3 3.9-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    'qr' => '<rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 14h2v2h-2zM18 14h2M14 18h2v2M18 18h2v2"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'sheet' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M4 10h16M4 15h16M10 4v16"/>',
    'building' => '<rect x="4" y="3" width="10" height="18" rx="1"/><path d="M14 9h6v12h-6M7.5 7h3M7.5 11h3M7.5 15h3M17 13h.01M17 17h.01"/>',
    'filecheck' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5M9 14.5l2 2 4-4"/>',
    'rules' => '<path d="M4 7h9M4 12h9M4 17h6"/><path d="m15.5 15.5 4 4M19.5 15.5l-4 4M15 8l2 2 3.5-4"/>',
    'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4M15 3v4M8 14h2M14 14h2M8 17h2"/>',
    'sync' => '<path d="M20 11a8 8 0 0 0-14.5-4.5L4 8M4 13a8 8 0 0 0 14.5 4.5L20 16"/><path d="M4 4v4h4M20 20v-4h-4"/>',
    'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    'chev' => '<path d="m6 9 6 6 6-6"/>',
    // industries
    'hardhat' => '<path d="M3 17h18v2H3zM5 17a7 7 0 0 1 14 0"/><path d="M10 10V6h4v4"/>',
    'factory' => '<path d="M3 20V10l5 3V10l5 3V10l5 3V5h3v15Z"/><path d="M7 17h2M12 17h2M17 17h1"/>',
    'ship' => '<path d="M3 15l2 5h14l2-5H3ZM6 15V9h12v6M12 4v5"/><path d="M2 21c2 0 2-1 4-1s2 1 4 1"/>',
    'flame' => '<path d="M12 3c1 4 6 6 6 11a6 6 0 0 1-12 0c0-3 2-5 3-6 0 2 1 3 2 3-.5-3 0-6 1-8Z"/>',
    'mountain' => '<path d="m2 20 7-12 4 6 3-4 6 10Z"/>',
    'box' => '<path d="M3 7.5 12 3l9 4.5v9L12 21l-9-4.5Z"/><path d="M3 7.5 12 12l9-4.5M12 12v9"/>',
    'truck' => '<path d="M2 6h12v10H2zM14 9h4l3 3.5V16h-7"/><circle cx="6" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/>',
    'utensils' => '<path d="M6 3v8a2 2 0 0 0 2 2v8M10 3v8a2 2 0 0 1-2 2M8 3v6M17 21V3c-2 1.5-3 4-3 7v4h3"/>',
    'hospital' => '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M12 7v6M9 10h6M10 21v-4h4v4"/>',
    'briefcase' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2M3 13h18"/>',
];
$i = static fn(string $k, string $cls = ''): string =>
    '<svg' . ($cls !== '' ? ' class="' . $cls . '"' : '') . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $wfIco[$k] . '</svg>';

// Industry → icon (same order as $cpIndustries)
$cpIndIcons = ['hardhat', 'factory', 'ship', 'flame', 'mountain', 'flask', 'box', 'truck', 'utensils', 'shield', 'hospital', 'briefcase'];
$cpStepIcons = ['filecheck', 'rules', 'building', 'calendar', 'badge'];
// Feature cards drawn as highlighted (core / privacy)
$cpFeatureTag = [2 => 'Core', 11 => 'Privacy'];

// Status chip helper for the mockups
$chip = static fn(string $t, string $kind = ''): string => '<span class="wf-chip' . ($kind !== '' ? ' is-' . $kind : '') . '">' . e($t) . '</span>';

// ── Illustrated product mockups, one per module (decorative, labelled for screen readers) ──
$cpMocks = [
    'workforce' => ['Employee and contractor directory with branch and staff counts',
        '<div class="wf-mock-head"><b>Employee &amp; Contractor Directory</b>' . $chip('Excel / CSV Ready', 'line') . '</div>
        <div class="wf-kpis is-3"><div><small>Branches</small><b>4</b></div><div><small>Staff</small><b>640</b></div><div><small>Countries</small><b>2</b></div></div>
        <ul class="wf-rows">
            <li><div><b>A. Deshpande · Pune · Welder</b><span>Fabrication · Shop Floor B</span></div>' . $chip('Permanent', 'soft') . '</li>
            <li><div><b>K. Sharma · Mumbai · Crane Op</b><span>Yard Operations</span></div>' . $chip('Contractor', 'plain') . '</li>
            <li><div><b>F. Al-Rashid · Dubai · Fleet Driver</b><span>Logistics · UAE branch</span></div>' . $chip('Temp Staff', 'plain') . '</li>
        </ul>
        <div class="wf-mock-foot">' . $i('lock') . 'Employee IDs encrypted · every reveal logged</div>'],
    'screening' => ['Due-date and screening programme tracker with overdue, due soon and done counts',
        '<div class="wf-mock-head"><b>Due-Date &amp; Screening Programme Tracker</b>' . $chip('Auto-Scheduled', 'line') . '</div>
        <div class="wf-tabs"><span class="is-on">Overdue (4)</span><span>Due Soon (18)</span><span>Later (410)</span><span>Done (612)</span><span>Waived (2)</span></div>
        <ul class="wf-rows">
            <li><div><b>India · Welders &amp; Fabrication</b><span>Audiometry, Spirometry, Vision</span></div>' . $chip('12 mo', 'line') . '</li>
            <li><div><b>India · Work at Height &amp; Cranes</b><span>Vertigo, BP, ECG, Vision</span></div>' . $chip('6 mo', 'line') . '</li>
            <li><div><b>Food Handlers &amp; Office Staff</b><span>Pre-employment + Periodic</span></div>' . $chip('12–24 mo', 'plain') . '</li>
        </ul>'],
    'bookings' => ['Group booking at a partner clinic with booked and open time slots',
        '<div class="wf-mock-head"><div><b>Group Booking · Chakan Occupational Clinic</b><span class="wf-sub">Verified OH physicians · Rate card linked</span></div>' . $chip('Up to 40 / batch', 'line') . '</div>
        <div class="wf-slots"><div class="is-full"><small>09:00 AM</small><b>10 slots booked</b></div><div class="is-full"><small>10:30 AM</small><b>10 slots booked</b></div><div><small>12:00 PM</small><b>Open slots</b></div></div>
        <div class="wf-mock-foot is-box">Auto-syncs with the clinic calendar · reschedule any time' . $i('sync') . '</div>'],
    'questionnaire' => ['Pre-exam questionnaire visible only to the doctor; HR sees only that it is done',
        '<div class="wf-mock-head"><b>Pre-Exam Questionnaire</b>' . $chip('Doctor Only', 'line') . '</div>
        <ul class="wf-qa">
            <li>History of asthma or breathing issues?<span>No</span></li>
            <li class="is-yes">Recent ringing in ears / noise exposure?<span>Yes</span></li>
            <li>Current prescription medication?<span>No</span></li>
        </ul>
        <div class="wf-mock-foot is-box is-center">' . $i('eyeoff') . 'HR sees: Questionnaire done (answers hidden)</div>'],
    'certificates' => ['Digital fitness certificate with restriction, validity and QR verification',
        '<div class="wf-cert">
            <div class="wf-mock-head"><div><small class="wf-mono">Digital Fitness Certificate</small><b class="wf-cert-id">ECP-CERT-2026-8841</b></div>' . $chip('Fit with Restrictions', 'line') . '</div>
            <div class="wf-cert-grid"><div><small>Restriction</small><b>No work at height</b></div><div><small>Valid to</small><b class="wf-mono">15 Dec 2027</b></div></div>
            <div class="wf-mock-foot is-box">' . $i('qr') . 'Signed by the examining doctor · Public QR verification' . $chip('Genuine', 'soft') . '</div>
        </div>'],
    'reports-upload' => ['Doctor review queue for uploaded lab and X-ray reports',
        '<div class="wf-mock-head"><b>Doctor Review Queue</b>' . $chip('Encrypted Upload', 'line') . '</div>
        <ul class="wf-rows">
            <li><div><b>Chest_Xray_PA.pdf</b><span>Uploaded by clinic</span></div>' . $chip('Reviewed', 'soft') . '</li>
            <li><div><b>CBC_Lipid_Panel.pdf</b><span>Uploaded by employee</span></div><span class="wf-mono">HR sees: Received</span></li>
        </ul>'],
    'incidents' => ['Absence and incident follow-up queue with automatically created checks',
        '<div class="wf-mock-head"><b>Absence &amp; Incident Follow-Up Queue</b>' . $chip('Auto-Created', 'line') . '</div>
        <ul class="wf-rows">
            <li><div><b>Incident #INC-204 · Chemical Exposure</b><span>Post-incident fitness check · Pune Plant</span></div>' . $chip('Due Today', 'line') . '</li>
            <li><div><b>Absence #RTW-108 · Injury (14 days)</b><span>Return-to-work check · No diagnosis stored</span></div>' . $chip('Scheduled', 'plain') . '</li>
        </ul>'],
    'risks' => ['Workplace risk register with a 5 by 5 matrix and exposed headcount',
        '<div class="wf-mock-head"><b>Workplace Risk Register · 5 × 5 Matrix</b>' . $chip('Audit Export', 'line') . '</div>
        <div class="wf-risk">
            <div class="wf-matrix" aria-hidden="true">' . implode('', array_map(static function (int $n): string {
                $r = intdiv($n, 5); $c = $n % 5; $score = (5 - $r) * ($c + 1);
                $lvl = $score >= 15 ? 'h' : ($score >= 8 ? 'm' : 'l');
                $dot = in_array($n, [7, 13], true) ? '<i></i>' : '';
                return '<span class="is-' . $lvl . '">' . $dot . '</span>';
            }, range(0, 24))) . '</div>
            <ul class="wf-rows">
                <li><div><b>Physical Noise &gt; 85 dB · Fabrication</b><span>84 exposed · 2 overdue audiometry</span></div>' . $chip('Controlled', 'line') . '</li>
                <li><div><b>Chemical Solvent Vapour · Coating</b><span>36 exposed · 100% screening current</span></div>' . $chip('Controlled', 'line') . '</li>
            </ul>
        </div>'],
];
// Modules shown as alternating text + mockup rows (the rest become the dark three-card band)
$cpTrio = ['reminders', 'reports', 'security'];

require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&display=swap">
<link rel="stylesheet" href="/assets/css/corporate.css?v=<?= @filemtime(__DIR__ . '/assets/css/corporate.css') ?: 1 ?>">

<div class="wf">

<!-- ═══════════════ HERO ═══════════════ -->
<section class="wf-hero">
    <div class="wrap">
        <div class="wf-hero-copy">
            <span class="wf-tag"><?= $i('building') ?>For companies · Workforce Health</span>
            <h1>Every worker’s health check, on time, without seeing anyone’s medical records</h1>
            <p class="wf-lede">Occupational health software for HR and safety teams: the right checks for each job, due dates that run themselves, bookings at partner clinics, return-to-work checks, a risk register, and fitness certificates you can verify.</p>
            <div class="wf-btns">
                <a href="<?= e($trialUrl) ?>" class="wf-btn is-main">Start free 30-day trial</a>
                <a href="/book-a-demo" class="wf-btn">Book a demo <?= $i('arrow') ?></a>
            </div>
            <p class="wf-note">No card needed · India first, Gulf-ready · One site or many branches</p>
            <p class="wf-note">Already registered? <a href="<?= e($loginUrl) ?>">Sign in to your company account</a></p>
            <ul class="wf-trust">
                <li><?= $i('eyeoff') ?>Employer never sees medical data</li>
                <li><?= $i('qr') ?>QR-verifiable certificates</li>
                <li><?= $i('shield') ?>Two-factor sign-in</li>
                <li><?= $i('sheet') ?>Excel import in minutes</li>
            </ul>
        </div>

        <div class="wf-app" role="img" aria-label="Company portal showing workforce size, upcoming checks, valid certificates and upcoming bookings by team">
            <div class="wf-app-bar">
                <span class="wf-dots"><i></i><i></i><i></i></span>
                <span class="wf-url"><?= $i('lock') ?>eclinicpro.com/corporate</span>
                <span class="wf-chip is-line">Pune Plant</span>
            </div>
            <div class="wf-app-body">
                <ul class="wf-side"><li class="is-on">Workforce</li><li>Screening</li><li>Upcoming checks</li><li>Bookings</li><li>Certificates</li><li>Branches</li></ul>
                <div class="wf-app-main">
                    <div class="wf-kpis is-3">
                        <div><small>Workforce</small><b>640</b></div>
                        <div><small>Upcoming</small><b>24 Due</b></div>
                        <div><small>Certificates</small><b>612 Valid</b></div>
                    </div>
                    <div class="wf-panel">
                        <div class="wf-panel-head"><b>Bookings &amp; Upcoming Checks</b><span class="wf-mono">4 Branches</span></div>
                        <ul class="wf-rows is-flat">
                            <li><div><b>Welders · Shop Floor B</b><span>Audiometry &amp; Spirometry · 14 staff</span></div><?= $chip('Booked', 'line') ?></li>
                            <li><div><b>Crane Operators · Yard</b><span>Certificate valid · Due in 21d</span></div><?= $chip('Due Soon', 'plain') ?></li>
                            <li><div><b>Food Handlers · Canteen</b><span>QR-verified · Fit for work</span></div><?= $chip('Done', 'line') ?></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ WHAT YOU GET ═══════════════ -->
<section class="wf-sec is-dark" id="features">
    <div class="wrap">
        <div class="wf-head">
            <span class="wf-eyebrow">What you get</span>
            <h2>Occupational health, from hiring to exit, without the spreadsheets</h2>
            <p>Everything HR, HSE and site managers need to keep every person fit for their job, and to prove it to auditors, clients and regulators.</p>
        </div>
        <div class="wf-feats">
            <?php foreach ($cpFeatures as $n => [$ic, $title, $body, $anchor]):
                $tag = $cpFeatureTag[$n] ?? null; ?>
                <a class="wf-feat<?= $tag ? ' is-key' : '' ?>" href="#<?= e($anchor) ?>">
                    <span class="wf-feat-top">
                        <span class="wf-ico"><?= $i($ic) ?></span>
                        <span class="wf-num"><?= sprintf('%02d', $n + 1) ?><?= $tag ? ' · ' . e($tag) : '' ?></span>
                    </span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($body) ?></p>
                    <span class="wf-more">Learn more →</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════ HOW IT WORKS ═══════════════ -->
<section class="wf-sec is-soft">
    <div class="wrap">
        <div class="wf-head is-center">
            <span class="wf-tag">How it works</span>
            <h2>From spreadsheet to compliant in five steps</h2>
        </div>
        <ol class="wf-steps">
            <?php foreach ($cpSteps as $n => [$title, $body]): ?>
                <li<?= $n === count($cpSteps) - 1 ? ' class="is-last"' : '' ?>>
                    <span class="wf-step-top"><span class="wf-step-n"><?= sprintf('%02d', $n + 1) ?></span><span class="wf-step-ic"><?= $i($cpStepIcons[$n]) ?></span></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($body) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- ═══════════════ MODULE DEEP-DIVES ═══════════════ -->
<?php
$row = 0;
foreach ($cpModules as [$anchor, $eyebrow, $title, $intro, $bullets]):
    if (in_array($anchor, $cpTrio, true)) continue;
    [$mockLabel, $mockHtml] = $cpMocks[$anchor];
    $flip = $row % 2 === 1; $row++; ?>
<section class="wf-sec wf-mod<?= $flip ? ' is-mint is-flip' : '' ?>" id="<?= e($anchor) ?>">
    <div class="wrap">
        <div class="wf-mod-text">
            <span class="wf-tag"><?= e($eyebrow) ?></span>
            <h2><?= e($title) ?></h2>
            <p class="wf-intro"><?= e($intro) ?></p>
            <ul class="wf-ticks">
                <?php foreach ($bullets as $b): ?><li><?= $i('check') ?><span><?= e($b) ?></span></li><?php endforeach; ?>
            </ul>
        </div>
        <div class="wf-mock" role="img" aria-label="<?= e($mockLabel) ?>"><?= $mockHtml ?></div>
    </div>
</section>
<?php endforeach; ?>

<!-- ═══════════════ REMINDERS · REPORTS · SECURITY ═══════════════ -->
<section class="wf-sec is-dark">
    <div class="wrap">
        <div class="wf-trio">
            <?php foreach ($cpModules as [$anchor, $eyebrow, $title, $intro, $bullets]):
                if (!in_array($anchor, $cpTrio, true)) continue; ?>
                <article class="wf-trio-card" id="<?= e($anchor) ?>">
                    <span class="wf-tag is-soft"><?= e($eyebrow) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p class="wf-intro"><?= e($intro) ?></p>
                    <ul class="wf-ticks is-sm">
                        <?php foreach ($bullets as $b): ?><li><?= $i('check') ?><span><?= e($b) ?></span></li><?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════ FOR EMPLOYEES ═══════════════ -->
<section class="wf-sec" id="employees">
    <div class="wrap wf-emp">
        <div class="wf-phone" role="img" aria-label="Employee's Work health tab showing a booked check, a questionnaire to fill in and a downloadable certificate">
            <div class="wf-phone-notch"></div>
            <div class="wf-phone-head"><small>eClinicPro</small><b>Work health</b></div>
            <div class="wf-phone-card is-main"><small>Next check</small><b>Audiometry &amp; Spirometry</b><span>Tue 14 Jan · 09:30 · Chakan clinic</span></div>
            <div class="wf-phone-row"><?= $i('form') ?><span>Pre-exam questionnaire</span><?= $chip('To do', 'line') ?></div>
            <div class="wf-phone-row"><?= $i('upload') ?><span>Upload test report</span><?= $chip('Optional', 'plain') ?></div>
            <div class="wf-phone-row"><?= $i('badge') ?><span>Fitness certificate</span><?= $chip('Download', 'soft') ?></div>
            <div class="wf-phone-share"><span>Share outcome with employer</span><i class="wf-tog"></i></div>
        </div>
        <div>
            <div class="wf-head">
                <span class="wf-eyebrow is-ink">For your employees</span>
                <h2>Simple for the people being checked</h2>
                <p>Employees use their own free eClinicPro account, so their health records stay in their hands, not on a company spreadsheet.</p>
            </div>
            <div class="wf-emp-grid">
                <?php foreach ($cpEmployee as [$ic, $title, $body]): ?>
                    <div class="wf-emp-card"><h3><?= e($title) ?></h3><p><?= e($body) ?></p></div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ PRIVACY ═══════════════ -->
<section class="wf-sec is-dark" id="privacy">
    <div class="wrap">
        <div class="wf-head is-center">
            <span class="wf-eyebrow">Medical privacy</span>
            <h2>You see fitness for work. The doctor keeps the medical details.</h2>
            <p>Employees trust the process, and you never hold health data you shouldn’t. Clinical data is stored separately and never sent to company accounts.</p>
        </div>
        <div class="wf-split">
            <div class="wf-split-card">
                <h3>What your company sees</h3>
                <ul class="wf-ticks is-sm">
                    <?php foreach (['Which checks are due, booked, overdue or done', 'Fitness outcome, if the employee agrees', 'Work restrictions, e.g. “no work at height”', 'Certificate validity and expiry', 'That a questionnaire was completed', 'That a test report was received'] as $t): ?>
                        <li><?= $i('check') ?><span><?= e($t) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="wf-split-card is-locked">
                <h3>What stays with the doctor</h3>
                <ul class="wf-ticks is-sm">
                    <?php foreach (['Diagnoses and medical history', 'Test results and lab values', 'Questionnaire answers', 'Examination findings and notes', 'Prescriptions', 'Uploaded lab and X-ray reports'] as $t): ?>
                        <li><?= $i('lock') ?><span><?= e($t) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- ═══════════════ CHECK LIBRARY ═══════════════ -->
<section class="wf-sec is-mint" id="checks">
    <div class="wrap">
        <div class="wf-head">
            <span class="wf-tag">Check library</span>
            <h2>The checks you can schedule</h2>
            <p>Combine them into programmes for each job role, with your own frequencies.</p>
        </div>
        <div class="wf-lib">
            <?php foreach ($cpChecks as $group => $items): ?>
                <div class="wf-lib-card">
                    <h3><?= e($group) ?> <span><?= count($items) ?></span></h3>
                    <ul><?php foreach ($items as $it): ?><li><?= e($it) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="wf-fine">Checks are carried out by the clinics in your network. Which tests a clinic offers depends on the clinic.</p>
    </div>
</section>

<!-- ═══════════════ INDUSTRIES ═══════════════ -->
<section class="wf-sec">
    <div class="wrap">
        <div class="wf-head is-center">
            <span class="wf-eyebrow is-ink">Who it’s for</span>
            <h2>Built for workplaces where fitness matters</h2>
            <p>From a single factory to multi-site contractors with crews in more than one country.</p>
        </div>
        <ul class="wf-inds">
            <?php foreach ($cpIndustries as $n => $ind): ?>
                <li><?= $i($cpIndIcons[$n]) ?><span><?= e($ind) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- ═══════════════ FOR CLINICS ═══════════════ -->
<section class="wf-sec is-soft wf-mod is-flip" id="clinics">
    <div class="wrap">
        <div class="wf-mod-text">
            <span class="wf-eyebrow is-ink">For clinics</span>
            <h2>Run an occupational health clinic?</h2>
            <p class="wf-intro">Join the eClinicPro network and receive bookings from companies near you, with no extra software to learn.</p>
            <ul class="wf-ticks">
                <?php foreach ($cpClinic as $c): ?><li><?= $i('check') ?><span><?= e($c) ?></span></li><?php endforeach; ?>
            </ul>
            <a href="/contact" class="wf-btn is-main">Talk to us <?= $i('arrow') ?></a>
        </div>
        <div class="wf-mock" role="img" aria-label="Clinic visit screen with an occupational exam panel, the questionnaire and a certificate ready to sign">
            <div class="wf-mock-head"><div><b>Visit · Occupational Exam</b><span class="wf-sub">Company booking · Pune Plant · Welder</span></div><?= $chip('In your calendar', 'line') ?></div>
            <ul class="wf-rows">
                <li><div><b>Checks in this visit</b><span>Audiometry · Spirometry · Vision</span></div><?= $chip('3 of 3', 'soft') ?></li>
                <li><div><b>Pre-exam questionnaire</b><span>1 “Yes” answer highlighted</span></div><?= $chip('Review', 'line') ?></li>
                <li><div><b>Outcome</b><span>Fit with restrictions · No work at height</span></div><?= $chip('Sign + QR', 'line') ?></li>
            </ul>
            <div class="wf-mock-foot is-box"><?= $i('doc') ?>Monthly statement at the agreed company rate card</div>
        </div>
    </div>
</section>

<!-- ═══════════════ ROADMAP ═══════════════ -->
<section class="wf-sec is-dark" id="roadmap">
    <div class="wrap">
        <div class="wf-head">
            <span class="wf-eyebrow">What’s next</span>
            <h2>On our roadmap</h2>
            <p>These are not available yet. Tell us which ones matter to you; early customers shape what we build first.</p>
        </div>
        <div class="wf-road">
            <?php foreach ($cpRoadmap as [$ic, $title, $body]): ?>
                <div class="wf-road-card">
                    <span class="wf-road-top"><span class="wf-chip is-line">Planned</span><?= $i($ic) ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($body) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════ FAQ ═══════════════ -->
<section class="wf-sec" id="faq">
    <div class="wrap wf-faq">
        <div class="wf-head">
            <span class="wf-tag">Questions</span>
            <h2>Frequently asked questions</h2>
            <p>Still unsure? <a href="/contact">Talk to our team</a> about your sites and job roles.</p>
        </div>
        <div class="wf-faq-list">
            <?php foreach ($cpFaqs as $n => [$q, $a]): ?>
                <details<?= $n === 0 ? ' open' : '' ?>>
                    <summary><?= e($q) ?><?= $i('chev') ?></summary>
                    <p><?= e($a) ?></p>
                </details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ═══════════════ FINAL CTA ═══════════════ -->
<section class="wf-cta-sec">
    <div class="wrap">
        <div class="wf-cta">
            <div>
                <h2>Get your workforce screening under control</h2>
                <p>Start with a free 30-day trial, or let us show you around with your own job roles.</p>
            </div>
            <div class="wf-btns">
                <a href="<?= e($trialUrl) ?>" class="wf-btn is-light">Start free trial</a>
                <a href="/book-a-demo" class="wf-btn is-ghost">Book a demo <?= $i('arrow') ?></a>
            </div>
        </div>
    </div>
</section>

</div>

<?php
$hideFinalCta = true;
require __DIR__ . '/partials/footer.php';
?>
