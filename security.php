<?php
// =====================================================================
// security.php — security & compliance
// Styles: assets/css/security.css (this page only).
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle = 'Security & Compliance — eClinicPro';
$metaDesc = 'Real encryption, real compliance, real audit logs. HIPAA, GDPR, DPDP and more — built so cautious doctors stay cautious about everything except us.';
$activePage = 'security';

// Small inline line icons (24×24, stroke = currentColor).
$ico = [
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8.4 7.5 9.5 4.3-1.1 7.5-4.9 7.5-9.5V6L12 3Z"/><path d="m9 12 2 2 4-4"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    'cloud' => '<path d="M7 18a4.5 4.5 0 0 1-.6-9A6 6 0 0 1 18 9.5a4 4 0 0 1-.5 8.5H7Z"/><path d="m9.5 13.5 2 2 3.5-3.5"/>',
    'history' => '<path d="M3.5 12a8.5 8.5 0 1 0 2.5-6"/><path d="M3 4v4h4"/><path d="M12 8v4l3 2"/>',
    'bolt' => '<path d="M13 3 5 13.5h6L10 21l8-10.5h-6L13 3Z"/>',
    'key' => '<circle cx="8" cy="12" r="4"/><path d="M12 12h9M17 12v3M20 12v2"/>',
    'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.5 3.8 5.5 3.8 9s-1.3 6.5-3.8 9c-2.5-2.5-3.8-5.5-3.8-9S9.5 5.5 12 3Z"/>',
    'gavel' => '<path d="m14 4 6 6M11 7l6 6M12.5 5.5l-4 4 6 6 4-4M8.5 9.5 3 15l3 3 5.5-5.5"/><path d="M3 21h9"/>',
    'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M12 11v5M9.5 13.5 12 16l2.5-2.5"/>',
    'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
    'log' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
    'server' => '<rect x="4" y="4" width="16" height="7" rx="1.5"/><rect x="4" y="13" width="16" height="7" rx="1.5"/><path d="M8 7.5h.01M8 16.5h.01"/>',
    'bug' => '<rect x="8" y="8" width="8" height="12" rx="4"/><path d="M9.5 8a2.5 2.5 0 0 1 5 0M12 12v8M4 13h4M16 13h4M5 8l3 2M19 8l-3 2M5 19l3-2M19 19l-3-2"/>',
    'network' => '<circle cx="12" cy="12" r="2.5"/><circle cx="5" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="19" cy="19" r="2"/><path d="m6.5 6.5 3.7 3.7M17.5 6.5l-3.7 3.7M6.5 17.5l3.7-3.7M17.5 17.5l-3.7-3.7"/>',
    'pdf' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/><path d="M8.5 16.5v-4h1.2a1.2 1.2 0 0 1 0 2.4H8.5M12.5 12.5v4h.8a1.6 1.6 0 0 0 1.6-1.6v-.8a1.6 1.6 0 0 0-1.6-1.6h-.8M16.5 16.5v-4h1.8M16.5 14.5h1.4"/>',
    'download' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/><path d="M12 11v6M9.5 14.5 12 17l2.5-2.5"/>',
    'chev' => '<path d="m6 9 6 6 6-6"/>',
];
$svg = static fn(string $k, string $cls = ''): string =>
    '<svg' . ($cls !== '' ? ' class="' . $cls . '"' : '') . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ico[$k] . '</svg>';

$facts = [
    ['lock', 'At rest & in transit', '256-bit', 'AES Encryption'],
    ['cloud', 'High availability', '99.95%', 'Uptime SLA'],
    ['history', 'Point-in-time recovery', '15 Minutes', 'Backup Interval'],
    ['bolt', 'Vulnerability response', '< 24 Hours', 'Critical Patch SLA'],
];

// [badge key, name, region / scope]
$certs = [
    ['hipaa', 'HIPAA', 'US Healthcare Privacy'],
    ['gdpr', 'GDPR', 'EU Data Protection'],
    ['dpdp', 'DPDP 2023', 'India Digital Personal Data Protection'],
    ['soc2', 'SOC 2 Type II', 'Security & Availability'],
    ['iso', 'ISO 27001', 'Information Security Management'],
    ['fhir', 'HL7 FHIR R4', 'Interoperability Standard'],
    ['pipeda', 'PIPEDA', 'Canada Health Privacy'],
    ['popia', 'POPIA', 'South Africa Protection of Personal Information'],
    ['hds', 'HDS France', 'Health Data Hosting'],
];

// Drawn badges — simple flags and marks, no third-party logo files.
$badge = [
    'hipaa' => '<circle cx="24" cy="24" r="21" fill="#e8eefb"/><path d="M24 11v26" stroke="#2f4fa8" stroke-width="2.4" stroke-linecap="round"/><path d="M15 16c3-3 6-2 9 0s6 3 9 0M17 22c2.5 2 4.5 2 7 0s4.5-2 7 0M18 28c2 1.6 4 1.6 6 0s4-1.6 6 0" fill="none" stroke="#2f4fa8" stroke-width="2.2" stroke-linecap="round"/><circle cx="24" cy="10" r="2.6" fill="#2f4fa8"/>',
    'gdpr' => '<circle cx="24" cy="24" r="21" fill="#1f3f99"/>' . implode('', array_map(static function (int $i): string {
        $a = deg2rad($i * 30 - 90);
        return '<circle cx="' . round(24 + 12.5 * cos($a), 2) . '" cy="' . round(24 + 12.5 * sin($a), 2) . '" r="1.7" fill="#ffd43b"/>';
    }, range(0, 11))),
    'dpdp' => '<path d="M24 4 7 10v12c0 10.5 7.2 18.5 17 22 9.8-3.5 17-11.5 17-22V10L24 4Z" fill="#fff" stroke="#dfe5e4"/><path d="M7.4 10.2 24 4.4l16.6 5.8V17H7.4Z" fill="#ff9933"/><path d="M9 31h30c-3 6.5-8.3 10.6-15 13-6.7-2.4-12-6.5-15-13Z" fill="#138808"/><circle cx="24" cy="24" r="4.6" fill="none" stroke="#000080" stroke-width="1.4"/><circle cx="24" cy="24" r="1" fill="#000080"/>',
    'soc2' => '<circle cx="24" cy="24" r="21" fill="#1d6fb8"/><circle cx="24" cy="24" r="16" fill="#fff"/><text x="24" y="22.5" text-anchor="middle" font-family="Inter,Arial,sans-serif" font-weight="800" font-size="8.5" fill="#1d6fb8">SOC 2</text><text x="24" y="31" text-anchor="middle" font-family="Inter,Arial,sans-serif" font-weight="700" font-size="6" fill="#1d6fb8">TYPE II</text>',
    'iso' => '<circle cx="24" cy="24" r="20" fill="none" stroke="#8fb0d9" stroke-width="1.2"/><ellipse cx="24" cy="24" rx="9" ry="20" fill="none" stroke="#8fb0d9" stroke-width="1.2"/><path d="M5 17h38M5 31h38" stroke="#8fb0d9" stroke-width="1.2"/><text x="24" y="29" text-anchor="middle" font-family="Inter,Arial,sans-serif" font-weight="900" font-size="14" fill="#123a7a">ISO</text>',
    'fhir' => '<path d="M24 5c2 7 11 11 11 22a11 11 0 0 1-22 0c0-6 3-9 5-11 0 4 2 6 4 6-1-6 0-12 2-17Z" fill="#ef4a24"/><path d="M24 22c1 4 6 6 6 11a6 6 0 0 1-12 0c0-3 1.5-4.5 2.6-5.5.2 2 1.2 3 2.4 3-.6-3 0-6 1-8.5Z" fill="#ffb31a"/>',
    'pipeda' => '<path d="m24 6 3 6 3-1.5-1 8 5-4 1.5 3 5-1-2 6 3 1.5-9 7 1 3.5-8.5-1.2V42h-2V33.3L14.5 34.5l1-3.5-9-7 3-1.5-2-6 5 1 1.5-3 5 4-1-8L21 12Z" fill="#e1251b"/>',
    'popia' => '<clipPath id="sc-za"><circle cx="24" cy="24" r="21"/></clipPath><g clip-path="url(#sc-za)"><rect width="48" height="24" fill="#e03c31"/><rect y="24" width="48" height="24" fill="#001489"/><path d="M0 3 21 24 0 45h-6V3Z" fill="#fff"/><path d="M-6 0h8l24 21h22v6H26L2 48h-8Z" fill="#fff"/><path d="M-6 3h5l24 18h25v6H23L-1 45h-5Z" fill="#007749"/><path d="M0 9 15 24 0 39Z" fill="#ffb81c"/><path d="M0 12.5 11.5 24 0 35.5Z" fill="#000"/></g>',
    'hds' => '<circle cx="24" cy="24" r="21" fill="#1f3f99"/><circle cx="24" cy="24" r="17" fill="none" stroke="#fff" stroke-width=".8" stroke-dasharray="1.5 1.5"/><text x="24" y="28" text-anchor="middle" font-family="Inter,Arial,sans-serif" font-weight="800" font-size="11" fill="#fff">HDS</text>',
];

$practices = [
    ['Background Checks for Every Employee', 'Criminal background checks and signed confidentiality agreements for anyone with production access.'],
    ['Zero-Trust Internal Network', 'No long-lived credentials. Least-privilege access through a session broker, with every session recorded.'],
    ['Quarterly Disaster Recovery Drills', 'A full region failure is simulated every quarter, restored from backups, and the recovery time measured.'],
    ['Annual SOC 2 Type II Audit', 'Independent examination of security, availability, confidentiality and privacy controls.'],
    ['Subprocessor Transparency', 'Every vendor that touches customer data is vetted, listed publicly and bound by a data agreement.'],
    ['Phishing-Resistant MFA Mandatory', 'Passkeys and hardware keys for every employee. SMS-only sign-in is not allowed internally.'],
];

// [icon, title, subtitle, action label, action type]
$docs = [
    ['pdf', 'Business Associate Agreement (BAA)', 'HIPAA compliant standard agreement', 'View Document', 'view'],
    ['pdf', 'Data Processing Agreement (DPA)', 'GDPR standard contractual clauses', 'View Document', 'view'],
    ['pdf', 'India DPDP Processor Agreement', 'DPDP Act 2023 compliant data terms', 'View Document', 'view'],
    ['download', 'Subprocessor List', 'Current authorized subprocessor directory', 'Download PDF', 'down'],
    ['pdf', 'SOC 2 Type II Report', 'Independent audit executive summary', 'Request Access', 'view'],
    ['download', 'Penetration Test Summary', 'Annual third-party security assessment', 'Download PDF', 'down'],
];

$faqs = [
    ['Where is my data stored?', 'You choose your region at signup — US, EU (Frankfurt), India (Mumbai), UAE, or Singapore. Data, backups, and analytics never leave that region.'],
    ['Who can see my patients\' data?', 'Only the people you grant access to in your clinic, plus a tiny on-call team of engineers when responding to a support ticket you opened — and only with your explicit consent for that ticket. Every access is logged.'],
    ['What if a patient asks for their data to be deleted?', 'GDPR Article 17 / DPDP "right to erasure" is built in. Click delete on the patient record — the data is purged from production within 24 hours and from backups within 30 days, with a tamper-evident certificate.'],
    ['How does data export work if I want to leave?', 'Go to Settings → Export. You get a signed ZIP containing every patient record, prescription, invoice, and attachment as portable JSON + HL7 FHIR R4 + PDF. No fee, no lock-in.'],
    ['Do you train AI on my data?', 'No. Patient data is never used to train models — ours or anyone else\'s. AI assistants that work on your data run inside your data residency region and forget after each session.'],
    ['Can I get a signed Business Associate Agreement or DPA?', 'Yes. BAA (HIPAA), DPA (GDPR), and India DPDP processor agreement are available on all paid plans. Download instantly from your dashboard — no sales call.'],
];

require __DIR__ . '/partials/header.php';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@600;700;800&display=swap">
<link rel="stylesheet" href="/assets/css/security.css?v=<?= @filemtime(__DIR__ . '/assets/css/security.css') ?: 1 ?>">

<div class="sc">

    <!-- ── Hero ── -->
    <section class="sc-hero">
        <div class="wrap">
            <div class="sc-hero-copy">
                <span class="sc-kicker"><?= $svg('shield') ?>Trust &amp; Security</span>
                <h1>Patient Data Deserves Better Than ‘Trust Us’.</h1>
                <p class="sc-lede">Protect every patient record with enterprise-grade encryption, transparent security practices, and healthcare-focused compliance. Your clinic's data deserves complete protection.</p>
                <div class="sc-btns">
                    <a href="#framework" class="sc-btn is-main">Explore Our Security</a>
                    <a href="#compliance" class="sc-btn">View Compliance Standards</a>
                </div>
                <ul class="sc-ticks">
                    <li><?= $svg('check') ?>AES-256 Encryption</li>
                    <li><?= $svg('check') ?>Continuous Monitoring</li>
                    <li><?= $svg('check') ?>Transparent Security Practices</li>
                </ul>
            </div>

            <div class="sc-app" role="img" aria-label="eClinicPro security dashboard showing AES-256 encryption, role-based access, compliance status and audit log events">
                <div class="sc-app-bar">
                    <span class="sc-dots"><i></i><i></i><i></i></span>
                    <span class="sc-url"><?= $svg('lock') ?>eclinicpro.com</span>
                    <span class="sc-reload"><?= $svg('history') ?></span>
                </div>
                <div class="sc-app-top">
                    <span class="sc-logo"><b>+</b>eClinicPro</span>
                    <span class="sc-crumb">Clinic Security</span>
                    <span class="sc-avatar">DR</span>
                </div>
                <div class="sc-app-body">
                    <ul class="sc-side">
                        <li class="is-on">Overview</li><li>For Doctors</li><li>Patients</li><li>Visits</li><li>Management</li><li>Products</li><li>Pricing</li><li>Specialties</li><li>Settings</li>
                    </ul>
                    <div class="sc-main">
                        <div class="sc-main-head"><b>Security Command Center</b><span class="sc-live">Live Status</span></div>
                        <div class="sc-enc"><?= $svg('lock') ?>Active Encryption: AES-256</div>
                        <div class="sc-panels">
                            <div class="sc-panel">
                                <b>Patient Record Access Control</b>
                                <table class="sc-roles">
                                    <tr><th>Role</th><th>Permission</th><th></th></tr>
                                    <tr><td>Doctor</td><td>Full clinical &amp; lab records</td><td><i class="sc-tog"></i></td></tr>
                                    <tr><td>Nurse</td><td>Vitals &amp; triage only</td><td><i class="sc-tog"></i></td></tr>
                                    <tr><td>Admin</td><td>Billing &amp; schedule only</td><td><i class="sc-tog"></i></td></tr>
                                </table>
                            </div>
                            <div class="sc-panel sc-ring-panel">
                                <b>HIPAA Compliance Status</b>
                                <span class="sc-ring"><b>100%</b><small>Verified</small></span>
                                <span class="sc-bar"></span>
                            </div>
                            <div class="sc-panel">
                                <b>Log Events <small>View All</small></b>
                                <ul class="sc-log">
                                    <li><span>Record #88412 accessed</span><time>10:02 AM</time></li>
                                    <li><span>BAA signature verified</span><time>09:48 AM</time></li>
                                    <li><span>Encrypted backup sync</span><time>09:15 AM</time></li>
                                </ul>
                            </div>
                            <div class="sc-panel">
                                <b>Encrypted Data Pipeline</b>
                                <div class="sc-pipe"><span><?= $svg('log') ?></span><i></i><span><?= $svg('lock') ?></span><i></i><span><?= $svg('cloud') ?></span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Fact strip ── -->
    <section class="sc-facts">
        <div class="wrap">
            <?php foreach ($facts as [$ic, $tag, $num, $label]): ?>
                <div class="sc-fact">
                    <span class="sc-fact-tag"><?= $svg($ic) ?><?= e($tag) ?></span>
                    <b><?= e($num) ?></b>
                    <span><?= e($label) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ── Compliance ── -->
    <section class="sc-sec sc-comp" id="compliance">
        <div class="wrap">
            <div class="sc-head is-center">
                <span class="sc-eyebrow">Compliance &amp; Standards</span>
                <h2>Compliant in the Regions You Operate.</h2>
                <p>Healthcare privacy and security standards designed to support clinics and healthcare organizations across multiple regions.</p>
            </div>
            <ul class="sc-certs">
                <?php foreach ($certs as [$k, $name, $sub]): ?>
                    <li>
                        <svg class="sc-badge" viewBox="0 0 48 48" aria-hidden="true"><?= $badge[$k] ?></svg>
                        <div><b><?= e($name) ?></b><span><?= e($sub) ?></span></div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <!-- ── Framework ── -->
    <section class="sc-sec sc-frame" id="framework">
        <div class="wrap">
            <div class="sc-head is-split">
                <div>
                    <span class="sc-tag">Our Security Framework</span>
                    <h2>How We Protect Every Record.</h2>
                </div>
                <p>Nine verifiable layers of defense engineered for clinical data — from per-clinic cryptographic keys to regional sovereignty.</p>
            </div>

            <div class="sc-row is-top">
                <article class="sc-card is-green">
                    <span class="sc-card-ico is-light"><?= $svg('key') ?></span>
                    <span class="sc-num">01 · Cryptographic Core</span>
                    <h3>Encryption Everywhere</h3>
                    <p>AES-256 encryption at rest, TLS 1.3 in transit, per-clinic keys rotated quarterly, and additional field-level protection for sensitive patient information.</p>
                    <div class="sc-specs">
                        <div><small>In Transit</small><b>TLS 1.3</b><span>Perfect forward secrecy</span></div>
                        <div><small>At Rest</small><b>AES-256-GCM</b><span>Per-clinic KMS keys</span></div>
                        <div><small>Sensitive EHR</small><b>Field-Level</b><span>Diagnoses &amp; mental health</span></div>
                    </div>
                </article>
                <article class="sc-card">
                    <span class="sc-card-ico"><?= $svg('globe') ?></span>
                    <span class="sc-num">02 · Data Sovereignty</span>
                    <h3>Data Residency You Choose</h3>
                    <p>Regional data hosting options including US, EU, India, UAE, and Singapore. Backups and analytics never leave your chosen region.</p>
                    <ul class="sc-regions">
                        <li>India · Mumbai (ap-south-1)<span class="sc-chip">DPDP Isolated</span></li>
                        <li>EU · Frankfurt (eu-central-1)<span class="sc-chip">GDPR Isolated</span></li>
                        <li>US · UAE · Singapore<span class="sc-mono">0 Cross-Egress</span></li>
                    </ul>
                </article>
            </div>

            <div class="sc-row is-three">
                <article class="sc-card">
                    <div class="sc-card-top"><span class="sc-card-ico is-sm"><?= $svg('gavel') ?></span><span class="sc-num">03 · Compliance</span></div>
                    <h3>Compliant by Default</h3>
                    <p>Support for HIPAA, GDPR, DPDP, PIPEDA, POPIA, and regional healthcare privacy requirements.</p>
                    <div class="sc-pills"><span>HIPAA</span><span>GDPR</span><span>DPDP</span><span>PIPEDA</span><span>POPIA</span></div>
                </article>
                <article class="sc-card">
                    <div class="sc-card-top"><span class="sc-card-ico is-sm"><?= $svg('folder') ?></span><span class="sc-num">04 · Portability</span></div>
                    <h3>You Own Your Data</h3>
                    <p>Export patient data using JSON, CSV, or HL7 FHIR formats. Transparent deletion and portability practices.</p>
                    <div class="sc-strip"><span class="sc-mono">JSON · CSV · HL7 FHIR</span><span class="sc-chip">30d Erase</span></div>
                </article>
                <article class="sc-card">
                    <div class="sc-card-top"><span class="sc-card-ico is-sm"><?= $svg('users') ?></span><span class="sc-num">05 · Access Control</span></div>
                    <h3>Granular Access Control</h3>
                    <p>Role-based permissions for doctors, nurses, receptionists, accountants, and clinic owners.</p>
                    <div class="sc-strip"><span>5 Clinical &amp; Admin Roles</span><span class="sc-chip">RBAC</span></div>
                </article>
            </div>

            <div class="sc-row is-four">
                <?php foreach ([
                    ['log', 'Audit Trail Forever', 'Track record access, updates, and exports with user, device, IP, and timestamp information.', 'Tamper-Evident Log'],
                    ['server', 'Resilient Infrastructure', 'High availability, multi-region failover, scheduled backups, and recovery capabilities.', '99.95% Uptime SLA'],
                    ['bug', 'Independently Tested', 'Third-party penetration testing, security audits, and responsible vulnerability reporting.', 'Quarterly Pentests'],
                    ['network', 'Vendor Transparency', 'A transparent list of service providers that interact with customer data, with 30-day advance notice.', '14 Listed Vendors'],
                ] as [$ic, $t, $d, $foot]): ?>
                    <article class="sc-card is-mini">
                        <?= $svg($ic, 'sc-mini-ico') ?>
                        <h3><?= e($t) ?></h3>
                        <p><?= e($d) ?></p>
                        <span class="sc-foot"><?= e($foot) ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── Internal practices ── -->
    <section class="sc-sec sc-team">
        <div class="wrap">
            <div class="sc-team-left">
                <div class="sc-head">
                    <span class="sc-eyebrow">Internal Security Practices</span>
                    <h2>Security Is Built Into Everything We Do.</h2>
                    <p>Behind every secure patient record is a team, a process, and a culture dedicated to protecting healthcare information.</p>
                </div>
                <div class="sc-broker" role="img" aria-label="Example production access request: approved for 30 minutes after passkey sign-in, with the session recorded">
                    <div class="sc-broker-head"><span><?= $svg('shield') ?>Production Access Request</span><span class="sc-live">Approved</span></div>
                    <dl>
                        <div><dt>Engineer</dt><dd>On-call · Platform team</dd></div>
                        <div><dt>Reason</dt><dd>Support ticket #4821 · clinic consent given</dd></div>
                        <div><dt>Scope</dt><dd>Read-only · 1 clinic</dd></div>
                        <div><dt>Sign-in</dt><dd>Hardware passkey ✓</dd></div>
                        <div><dt>Expires</dt><dd>30 minutes · session recorded</dd></div>
                    </dl>
                    <div class="sc-broker-steps"><span class="is-done">Requested</span><span class="is-done">Reviewed</span><span class="is-done">Approved</span><span>Auto-revoked</span></div>
                </div>
            </div>
            <ul class="sc-practices">
                <?php foreach ($practices as [$t, $d]): ?>
                    <li><?= $svg('check') ?><div><b><?= e($t) ?></b><span><?= e($d) ?></span></div></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>

    <!-- ── Documents ── -->
    <section class="sc-sec sc-docs">
        <div class="wrap">
            <div class="sc-head is-center">
                <span class="sc-eyebrow">Transparency &amp; Documentation</span>
                <h2>The Documents Your Compliance Team Needs.</h2>
                <p>Access important security, privacy, and compliance documentation without unnecessary delays.</p>
            </div>
            <div class="sc-doc-grid">
                <?php foreach ($docs as [$ic, $t, $sub, $cta, $type]): ?>
                    <a href="/contact" class="sc-doc">
                        <span class="sc-doc-ico"><?= $svg($ic) ?></span>
                        <span class="sc-doc-txt">
                            <b><?= e($t) ?></b>
                            <span><?= e($sub) ?></span>
                            <em><?= e($cta) ?> <?= $type === 'down' ? '↓' : '→' ?></em>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── FAQ ── -->
    <section class="sc-sec sc-faq">
        <div class="wrap">
            <div class="sc-head">
                <span class="sc-tag">Frequently Asked Questions</span>
                <h2>The Hard Questions, Answered Honestly.</h2>
            </div>
            <div class="sc-faq-list">
                <?php foreach ($faqs as $i => [$q, $a]): ?>
                    <details<?= $i === 0 ? ' open' : '' ?>>
                        <summary><?= e($q) ?><?= $svg('chev') ?></summary>
                        <p><?= e($a) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
