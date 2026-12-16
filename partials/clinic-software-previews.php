<?php
// =====================================================================
// Icons + illustrated product screens for /clinic-management-software.
// The screens are plain HTML (sharp at any size, no image weight) and use
// made-up sample patients only — never paste real clinic data in here.
// Styles: /assets/css/clinic-software.css
// =====================================================================

function cms_icon(string $name): string
{
    static $paths = [
        'folder'   => '<path d="M3 7a2 2 0 0 1 2-2h4l2 2.5h8a2 2 0 0 1 2 2V17a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M3 11h18"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01"/>',
        'rx'       => '<path d="M10.2 20.3a4.6 4.6 0 0 1-6.5-6.5l7.1-7.1a4.6 4.6 0 0 1 6.5 6.5z"/><path d="m7.2 10.2 6.5 6.5"/>',
        'bill'     => '<path d="M6 3h9l4 4v14H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14.5 3v4.5H19M9 11h6M9 14h6M11 17h4"/>',
        'pulse'    => '<path d="M3 12h4l2.5-6 4.5 12 2.5-6H21"/>',
        'chart'    => '<path d="M4 4v16h16"/><path d="M8.5 16v-4M12.5 16V8M16.5 16v-6"/>',
        'profile'  => '<rect x="4.5" y="4" width="15" height="12" rx="1.6"/><path d="M2.5 19.5h19M9 16a3 3 0 0 1 6 0"/><circle cx="12" cy="9.5" r="1.8"/>',
        'home'     => '<path d="m4 11 8-7 8 7v9h-5v-6H9v6H4z"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'doctor'   => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
        'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'bell'     => '<path d="M6 16v-5a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5h4"/>',
        'check'    => '<path d="m6.5 12.5 3.5 3.5 7.5-8"/>',
        'reel'     => '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="m10.5 9 4.5 3-4.5 3z"/>',
        'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Two-tone artwork for the "Problems we solve" cards. */
function cms_problem_art(string $name): string
{
    $ink = 'stroke="#14304a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"';
    $art = [
        'files' => '<ellipse cx="58" cy="62" rx="48" ry="30" fill="#d3f3e5"/>'
            . '<path d="m18 28 24-6 10 52-24 5z" fill="#fff" ' . $ink . '/><path d="m25 39 10-2M27 49l8-2" ' . $ink . '/>'
            . '<path d="M36 8h34l14 14v50H36z" fill="#fff" ' . $ink . '/><path d="M70 8v14h14z" fill="#8edcbd" ' . $ink . '/><path d="M45 21h15M45 32h29" ' . $ink . '/>'
            . '<path d="M40 48h24l7-8h30a3 3 0 0 1 3 4l-9 40a4 4 0 0 1-4 3H33a3 3 0 0 1-3-4l6-32a4 4 0 0 1 4-3z" fill="#1aa37a" ' . $ink . '/>',
        'waiting' => '<path d="M8 84a52 52 0 0 1 104 0z" fill="#d3f3e5"/>'
            . '<circle cx="60" cy="22" r="17" fill="#fff" ' . $ink . '/><path d="M60 12v11h8" fill="none" ' . $ink . '/>'
            . '<g fill="#1aa37a"><rect x="17" y="48" width="25" height="25" rx="6"/><rect x="47.5" y="48" width="25" height="25" rx="6"/><rect x="78" y="48" width="25" height="25" rx="6"/></g>'
            . '<path d="M12 86h96M24 86v6M96 86v6" ' . $ink . '/>'
            . '<g fill="#8edcbd" ' . $ink . '><rect x="14" y="75" width="31" height="9" rx="4"/><rect x="44.5" y="75" width="31" height="9" rx="4"/><rect x="75" y="75" width="31" height="9" rx="4"/></g>',
        'gst' => '<ellipse cx="60" cy="60" rx="50" ry="30" fill="#d3f3e5"/>'
            . '<rect x="30" y="68" width="60" height="24" rx="5" fill="#1aa37a" ' . $ink . '/>'
            . '<path d="M35 4h41l14 14v60a5 5 0 0 1-5 5H35a5 5 0 0 1-5-5V9a5 5 0 0 1 5-5z" fill="#fff" ' . $ink . '/><path d="M76 4v14h14z" fill="#8edcbd" ' . $ink . '/>'
            . '<text x="55" y="32" text-anchor="middle" font-size="17" font-weight="800" fill="#1aa37a">GST</text>'
            . '<path d="M40 43h40M40 53h40M40 63h18" ' . $ink . '/><text x="75" y="76" text-anchor="middle" font-size="17" font-weight="700" fill="#14304a">₹</text>',
        'online' => '<rect x="16" y="10" width="88" height="68" rx="6" fill="#1aa37a" ' . $ink . '/><path d="M23 24h74v47H23z" fill="#fff"/>'
            . '<g fill="#fff"><circle cx="26" cy="17" r="2"/><circle cx="33" cy="17" r="2"/><circle cx="40" cy="17" r="2"/></g>'
            . '<circle cx="60" cy="39" r="8" fill="#1aa37a"/><path d="M44 65a16 14 0 0 1 32 0z" fill="#1aa37a"/>'
            . '<path d="M6 79h108v3a6 6 0 0 1-6 6H12a6 6 0 0 1-6-6z" fill="#8edcbd" ' . $ink . '/><path d="M50 80h20" stroke="#fff" stroke-width="4" stroke-linecap="round"/>',
    ];
    return '<svg viewBox="0 0 120 96" aria-hidden="true">' . ($art[$name] ?? '') . '</svg>';
}

/** Product screen shown with each feature. Decorative: the copy above it says the same. */
function cms_preview(string $id): string
{
    $menu = [['home', 'Dashboard'], ['users', 'Patients'], ['calendar', 'Appointments'], ['rx', 'Prescriptions'], ['bill', 'Billing'], ['chart', 'Reports'], ['doctor', 'Staff']];
    $current = [
        'records' => 'Patients', 'appointments' => 'Appointments', 'rx' => 'Prescriptions',
        'billing' => 'Billing', 'clinical' => 'Patients', 'reports' => 'Reports', 'team' => 'Staff',
    ][$id] ?? null; // null = public web page, not the clinic app

    $patient = static fn (string $actions, string $meta): string =>
        '<div class="fx-row"><span class="fx-av">R</span><div><b class="fx-name">Rohan Mehta</b><small>UHID: EC-00086 · ' . $meta . '</small></div><div class="fx-acts">' . $actions . '</div></div>';

    ob_start();
    switch ($id) {
        case 'records': ?>
            <?= $patient('<i class="fx-btn">Edit patient</i><i class="fx-btn is-main">New visit</i>', '3 visits') ?>
            <div class="fx-tabs"><b>Overview</b><span>Visits</span><span>Prescriptions</span><span>Vitals</span><span>Documents</span></div>
            <div class="fx-grid4">
                <div class="fx-kv"><small>Age</small><b>32 years</b></div>
                <div class="fx-kv"><small>Gender</small><b>Male</b></div>
                <div class="fx-kv"><small>Blood group</small><b>B+</b></div>
                <div class="fx-kv"><small>Last visit</small><b>21 Aug 2026</b></div>
            </div>
            <div class="fx-split">
                <div class="fx-box"><b>Chief complaint</b><p>Fever for the last 2 days<br>Headache with cold and cough</p></div>
                <div class="fx-box"><b>Vitals (last visit)</b>
                    <dl class="fx-dl"><div><dt>BP</dt><dd>120/80</dd></div><div><dt>Temp</dt><dd>98.0 °F</dd></div><div><dt>Pulse</dt><dd>83 bpm</dd></div><div><dt>SpO₂</dt><dd>99%</dd></div></dl>
                </div>
            </div>
            <?php break;

        case 'appointments':
            $days = [['Mon', 17], ['Tue', 18], ['Wed', 19], ['Thu', 20], ['Fri', 21], ['Sat', 22]];
            $slots = [ // time => [day index => [status, patient]]
                '10:00' => [0 => ['done', 'Asha Nair'], 2 => ['done', 'Karan Joshi'], 4 => ['done', 'Meera Iyer']],
                '10:30' => [1 => ['done', 'Dev Malhotra'], 4 => ['now', 'Rohan Mehta'], 5 => ['book', 'Sara Khan']],
                '11:00' => [0 => ['miss', 'Nikhil Rao'], 3 => ['done', 'Tara Sen'], 4 => ['wait', 'Walk-in T-07']],
                '11:30' => [2 => ['done', 'Isha Gupta'], 4 => ['wait', 'Walk-in T-08'], 5 => ['book', 'Arjun Das']],
            ]; ?>
            <div class="fx-row"><b class="fx-name">17 – 22 August 2026</b><div class="fx-acts"><span class="fx-seg"><i>Day</i><i class="on">Week</i><i>Month</i><i>List</i></span><i class="fx-btn is-main">+ Book</i></div></div>
            <div class="fx-cal">
                <span></span><?php foreach ($days as [$d, $n]): ?><span class="fx-day<?= $n === 21 ? ' on' : '' ?>"><?= $d ?> <b><?= $n ?></b></span><?php endforeach; ?>
                <?php foreach ($slots as $time => $row): ?>
                    <span class="fx-time"><?= $time ?></span><?php foreach ($days as $i => $_): ?><span class="fx-cell"><?php if (isset($row[$i])): ?><i class="fx-ev is-<?= $row[$i][0] ?>"><?= $row[$i][1] ?></i><?php endif; ?></span><?php endforeach; ?>
                <?php endforeach; ?>
            </div>
            <div class="fx-legend"><span class="is-wait">Waiting</span><span class="is-now">In consult</span><span class="is-done">Completed</span><span class="is-book">Booked</span><span class="is-miss">No-show</span></div>
            <?php break;

        case 'rx': ?>
            <?= $patient('<i class="fx-btn">Print</i><i class="fx-btn is-main">Send on WhatsApp</i>', '32 years, male') ?>
            <div class="fx-row fx-chips"><span class="fx-field"><?= cms_icon('search') ?>Add a medicine…</span><i class="fx-chip on">Template: Viral fever</i><i class="fx-chip">Cough &amp; cold</i></div>
            <table class="fx-table">
                <thead><tr><th>Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th></tr></thead>
                <tbody>
                    <tr><td><b>Paracetamol</b> 650 mg</td><td>1 tab</td><td>1 – 1 – 1</td><td>3 days</td></tr>
                    <tr><td><b>Cetirizine</b> 10 mg</td><td>1 tab</td><td>0 – 0 – 1</td><td>5 days</td></tr>
                    <tr><td><b>ORS</b> sachet</td><td>1 sachet</td><td>As needed</td><td>3 days</td></tr>
                </tbody>
            </table>
            <div class="fx-box"><b>Advice</b><p>Rest and plenty of fluids. Review after 3 days if the fever continues.</p></div>
            <?php break;

        case 'billing': ?>
            <div class="fx-row"><div><b class="fx-name">Invoice INV-00086</b><small>Rohan Mehta · 21 Aug 2026</small></div><div class="fx-acts"><i class="fx-btn">Export</i><i class="fx-btn is-main">Download PDF</i></div></div>
            <div class="fx-split is-bill">
                <table class="fx-table">
                    <thead><tr><th>Charge</th><th>GST</th><th>Amount</th></tr></thead>
                    <tbody>
                        <tr><td><b>Consultation</b></td><td>–</td><td>₹500.00</td></tr>
                        <tr><td><b>Wound dressing</b></td><td>–</td><td>₹300.00</td></tr>
                        <tr><td><b>Support brace</b></td><td>18%</td><td>₹200.00</td></tr>
                    </tbody>
                </table>
                <div class="fx-box">
                    <dl class="fx-sum"><div><dt>Subtotal</dt><dd>₹1,000.00</dd></div><div><dt>Discount on consultation</dt><dd>– ₹100.00</dd></div><div><dt>GST</dt><dd>₹36.00</dd></div><div class="tot"><dt>Total</dt><dd>₹936.00</dd></div></dl>
                    <div class="fx-row fx-chips"><i class="fx-chip on">Cash</i><i class="fx-chip">Online</i><i class="fx-paid">Paid</i></div>
                </div>
            </div>
            <?php break;

        case 'clinical':
            // y = 18 + (150 - mmHg) * 34 / 35, matching the 150 / 115 / 80 grid lines
            $months = ['Apr', 'May', 'Jun', 'Jul', 'Aug'];
            $series = ['#1aa37a' => [146, 140, 134, 128, 124], '#14304a' => [94, 91, 88, 84, 82]]; ?>
            <?= $patient('<i class="fx-btn is-main">Record vitals</i>', '5 visits') ?>
            <div class="fx-split">
                <div class="fx-box"><b>Blood pressure</b><small>mmHg, last 5 visits</small>
                    <svg class="fx-line" viewBox="0 0 320 114">
                        <path d="M28 18h284M28 52h284M28 86h284" stroke="#e6edf0"/>
                        <?php foreach ($series as $color => $vals):
                            $pts = array_map(static fn ($v, $i) => [40 + $i * 66, round(18 + (150 - $v) * 34 / 35, 1)], $vals, array_keys($vals)); ?>
                            <polyline points="<?= implode(' ', array_map(static fn ($p) => $p[0] . ',' . $p[1], $pts)) ?>" fill="none" stroke="<?= $color ?>" stroke-width="2"/>
                            <?php foreach ($pts as [$x, $y]): ?><circle cx="<?= $x ?>" cy="<?= $y ?>" r="4" fill="<?= $color ?>"/><?php endforeach; ?>
                        <?php endforeach; ?>
                        <g font-size="10" fill="#5b6b78"><text x="2" y="21">150</text><text x="2" y="55">115</text><text x="8" y="89">80</text>
                            <?php foreach ($months as $i => $m): ?><text x="<?= 40 + $i * 66 ?>" y="108" text-anchor="middle"><?= $m ?></text><?php endforeach; ?></g>
                    </svg>
                    <div class="fx-legend"><span class="is-done">Systolic</span><span class="is-ink">Diastolic</span></div>
                </div>
                <div class="fx-box"><b>Follow-ups due</b>
                    <ul class="fx-list">
                        <li><span><b>Rohan Mehta</b><small>BP review</small></span><i class="fx-tag">Today</i></li>
                        <li><span><b>Asha Nair</b><small>Blood sugar check</small></span><i class="fx-tag">Tomorrow</i></li>
                        <li><span><b>Karan Joshi</b><small>Wound dressing</small></span><i class="fx-tag is-mute">24 Aug</i></li>
                    </ul>
                </div>
            </div>
            <div class="fx-box">Diagnosis: <b>I10</b> Essential hypertension</div>
            <?php break;

        case 'reports':
            $bars = ['Mon' => 5200, 'Tue' => 6800, 'Wed' => 4500, 'Thu' => 7400, 'Fri' => 9200, 'Sat' => 8000]; // = 41,100 ?>
            <div class="fx-row"><b class="fx-name">Income report</b><div class="fx-acts"><span class="fx-seg"><i>Today</i><i class="on">This week</i><i>This month</i></span><i class="fx-btn">Download CSV</i></div></div>
            <div class="fx-grid4">
                <div class="fx-kv is-g"><small>Collected</small><b>₹41,100</b></div>
                <div class="fx-kv"><small>Billed</small><b>₹43,600</b></div>
                <div class="fx-kv"><small>GST</small><b>₹1,240</b></div>
                <div class="fx-kv"><small>Outstanding</small><b>₹2,500</b></div>
            </div>
            <div class="fx-split">
                <div class="fx-box"><b>Collected by day</b>
                    <div class="fx-bars"><?php foreach ($bars as $d => $amt): ?><span><i style="height:<?= round($amt / 100) ?>px"></i><small><?= $d ?></small></span><?php endforeach; ?></div>
                </div>
                <div class="fx-box"><b>Collected by mode</b>
                    <div class="fx-meter"><i style="width:60%"></i></div>
                    <dl class="fx-sum"><div><dt>Online</dt><dd>₹24,660</dd></div><div><dt>Cash</dt><dd>₹16,440</dd></div><div class="tot"><dt>Total</dt><dd>₹41,100</dd></div></dl>
                </div>
            </div>
            <?php break;

        case 'profile': ?>
            <div class="fx-row"><span class="fx-av is-lg"><?= cms_icon('doctor') ?></span><div><b class="fx-name">Dr. Ananya Sharma</b><small>General Physician · MBBS, MD</small><small class="fx-loc"><?= cms_icon('pin') ?>Navrangpura, Ahmedabad</small></div><div class="fx-acts"><i class="fx-btn is-main">Book appointment</i></div></div>
            <div class="fx-tabs"><b>Overview</b><span>Services</span><span>Timings</span><span>Location</span></div>
            <div class="fx-split">
                <div class="fx-box"><b>Clinic timings</b>
                    <dl class="fx-sum"><div><dt>Mon – Fri</dt><dd>10:00 AM – 7:00 PM</dd></div><div><dt>Saturday</dt><dd>10:00 AM – 2:00 PM</dd></div><div><dt>Consultation fee</dt><dd>₹500</dd></div></dl>
                </div>
                <div class="fx-box"><b>Pick a time: Fri, 21 Aug</b>
                    <div class="fx-slots"><i>10:00 AM</i><i>10:30 AM</i><i class="on">11:00 AM</i><i>11:30 AM</i><i>4:00 PM</i><i>4:30 PM</i></div>
                </div>
            </div>
            <?php break;

        case 'team':
            $staff = [
                ['A', 'Dr. Ananya Sharma', 'Doctor', 'Consultations, prescriptions, reports'],
                ['V', 'Dr. Vivek Menon', 'Doctor', 'Consultations, prescriptions, reports'],
                ['P', 'Priya Nair', 'Nurse', 'Vitals and patient records'],
                ['S', 'Sameer Khan', 'Receptionist', 'Appointments, queue and billing'],
                ['L', 'Leena Das', 'Lab staff', 'Lab work only'],
            ]; ?>
            <div class="fx-row"><div><b class="fx-name">Staff</b><small>5 users · no limit</small></div><div class="fx-acts"><i class="fx-btn is-main">+ Add staff</i></div></div>
            <table class="fx-table fx-staff">
                <thead><tr><th>Name</th><th>Role</th><th>Can use</th></tr></thead>
                <tbody>
                    <?php foreach ($staff as [$initial, $name, $role, $access]): ?>
                        <tr><td><span class="fx-me"><?= $initial ?></span><b><?= $name ?></b></td><td><i class="fx-tag"><?= $role ?></i></td><td><?= $access ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php break;

        case 'reel': ?>
            <div class="fx-reel">
                <div class="fx-phone"><span class="fx-play"></span><b>5 tips for a healthy monsoon</b><small>Your Clinic</small></div>
                <div class="fx-post">
                    <div class="fx-row"><span class="fx-av">Y</span><div><b class="fx-name">Your Clinic</b><small>Reel · August 2026</small></div></div>
                    <p>Simple ways to keep your family well this rainy season. Save this Reel and share it with someone who needs it.</p>
                    <div class="fx-box"><b>Your Reels</b>
                        <ul class="fx-list">
                            <li><span>August: Healthy monsoon tips</span><i class="fx-tag">Posted</i></li>
                            <li><span>September: Heart health</span><i class="fx-tag is-mute">Next</i></li>
                        </ul>
                    </div>
                </div>
            </div>
            <?php break;
    }
    $content = ob_get_clean();

    ob_start(); ?>
    <div class="fx<?= $current === null ? ' is-web' : '' ?>" aria-hidden="true">
        <?php if ($current === null): ?>
            <div class="fx-url"><i></i><i></i><i></i><span><?= $id === 'reel' ? 'instagram.com' : 'eclinicpro.com' ?></span></div>
        <?php else: ?>
            <div class="fx-side"><b class="fx-logo"><i>+</i>eClinicPro</b>
                <?php foreach ($menu as [$ic, $label]): ?><span<?= $label === $current ? ' class="on"' : '' ?>><?= cms_icon($ic) ?><?= $label ?></span><?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="fx-main">
            <?php if ($current !== null): ?><div class="fx-top"><span class="fx-field"><?= cms_icon('search') ?>Search patient by name or phone…</span><?= cms_icon('bell') ?><span class="fx-me">D</span></div><?php endif; ?>
            <div class="fx-body"><?= $content ?></div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
