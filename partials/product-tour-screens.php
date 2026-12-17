<?php
// =====================================================================
// Illustrated product screens for /product-tour. Plain HTML + SVG, so they
// stay sharp at any size. Sample patients only — never paste real data here.
//
// Everything is sized in em: 1em = 10px at the screen's design width
// ($width), and the whole screen scales with its container like an image.
// Styles: /assets/css/product-tour.css
// =====================================================================
require_once __DIR__ . '/clinic-software-previews.php'; // cms_icon()

/** Wraps a screen so it scales with its container; $alt is what screen readers hear. */
function pt_frame(int $width, string $alt, string $html, string $class = ''): string
{
    return '<div class="tv ' . $class . '" role="img" aria-label="' . e($alt) . '"><div class="tv-in" style="--w:' . $width . '" aria-hidden="true">' . $html . '</div></div>';
}

function pt_bar(): string
{
    return '<div class="tv-bar"><img src="/assets/img/product-tour/logo.webp" alt="" width="420" height="89">' . cms_icon('bell') . '<i class="tv-av">DR</i></div>';
}

/** Clinic app window: logo bar, icon rail, body. */
function pt_app(string $active, string $body): string
{
    $rail = '';
    foreach (['home', 'calendar', 'users', 'rx', 'bill', 'chart', 'folder'] as $ic) {
        $rail .= '<i' . ($ic === $active ? ' class="on"' : '') . '>' . cms_icon($ic) . '</i>';
    }
    return '<div class="tv-app">' . pt_bar() . '<div class="tv-rail">' . $rail . '</div><div class="tv-body">' . $body . '</div></div>';
}

function pt_head(string $title, string $actions = ''): string
{
    return '<div class="tv-head"><b>' . $title . '</b><span>' . $actions . '</span></div>';
}

function pt_card(string $title, string $html, string $class = ''): string
{
    return '<div class="tv-card ' . $class . '"><h6>' . $title . '</h6>' . $html . '</div>';
}

/** Patient row: initials, name, sub-line, status tag. */
function pt_person(string $name, string $sub, string $tag = '', string $tone = 'g'): string
{
    $initials = implode('', array_map(static fn ($p) => $p[0], array_slice(explode(' ', $name), 0, 2)));
    return '<div class="tv-person"><i class="tv-av">' . $initials . '</i><span><b>' . $name . '</b><small>' . $sub . '</small></span>'
        . ($tag !== '' ? '<em class="tv-tag is-' . $tone . '">' . $tag . '</em>' : '') . '</div>';
}

function pt_kv(string $label, string $value, string $class = ''): string
{
    return '<div class="' . $class . '"><small>' . $label . '</small><b>' . $value . '</b></div>';
}

/** Label/value lines. A 'Total' label is emphasised. */
function pt_sum(array $rows, string $class = ''): string
{
    $out = '';
    foreach ($rows as $label => $value) {
        $out .= '<p' . ($label === 'Total' ? ' class="tot"' : '') . '><span>' . $label . '</span><b>' . $value . '</b></p>';
    }
    return '<div class="tv-sum ' . $class . '">' . $out . '</div>';
}

/** Line chart with axis labels. $series: colour => values. */
function pt_line(array $series, int $min, int $max, array $labels, int $h = 92): string
{
    $y = static fn ($v) => round(8 + ($max - $v) / ($max - $min) * ($h - 30), 1);
    $x = static fn ($i) => round(40 + $i * 284 / (count($labels) - 1), 1);
    $out = '<svg class="tv-line" viewBox="0 0 340 ' . $h . '">';
    foreach ([$max, ($max + $min) / 2, $min] as $g) {
        $out .= '<path d="M30 ' . $y($g) . 'h304" stroke="#e6ecea"/><text x="24" y="' . ($y($g) + 3.5) . '" text-anchor="end">' . $g . '</text>';
    }
    foreach ($labels as $i => $l) {
        $out .= '<text x="' . $x($i) . '" y="' . ($h - 4) . '" text-anchor="middle">' . $l . '</text>';
    }
    foreach ($series as $color => $vals) {
        $pts = implode(' ', array_map(static fn ($v, $i) => $x($i) . ',' . $y($v), $vals, array_keys($vals)));
        $out .= '<polyline points="' . $pts . '" fill="none" stroke="' . $color . '" stroke-width="2" stroke-linejoin="round"/>';
        foreach ($vals as $i => $v) {
            $out .= '<circle cx="' . $x($i) . '" cy="' . $y($v) . '" r="3.2" fill="' . $color . '"/>';
        }
    }
    return $out . '</svg>';
}

/** One tooth drawn crown-up in a box $w wide. */
function pt_tooth(int $fdi, int $w, string $fill): string
{
    $t = $fdi % 10;
    $a = $w - 2;
    $m = $w / 2;
    if ($t >= 6) { // molar, two roots
        $root = "M3 18C3 32 6 44 9 48C12 42 11 31 $m 27C" . ($w - 11) . ' 31 ' . ($w - 12) . ' 42 ' . ($w - 9) . ' 48C' . ($w - 6) . ' 44 ' . ($w - 3) . ' 32 ' . ($w - 3) . ' 18z';
        $crown = "M2 8C2 1 7 1 9 3Q$m 7 " . ($w - 9) . ' 3C' . ($w - 7) . " 1 $a 1 $a 8L" . ($w - 3) . " 17Q$m 25 3 17z";
    } else {
        $root = 'M4 18C5 34 ' . ($m - 2) . " 48 $m " . ($t === 3 ? 56 : 50) . 'C' . ($m + 2) . ' 48 ' . ($w - 5) . ' 34 ' . ($w - 4) . ' 18z';
        if ($t >= 4) { // premolar
            $crown = "M2 8C3 1 7 1 $m 4C" . ($w - 7) . ' 1 ' . ($w - 3) . " 1 $a 8L" . ($w - 4) . " 18Q$m 24 4 18z";
        } elseif ($t === 3) { // canine
            $crown = "M2 8L$m 0L$a 8L" . ($w - 4) . " 19Q$m 25 4 19z";
        } else { // incisor
            $crown = "M2 3Q$m 0 $a 3L" . ($w - 4) . " 19Q$m 25 4 19z";
        }
    }
    return '<path d="' . $root . '" fill="#f3d9b1" stroke="#a98e68"/><path d="' . $crown . '" fill="' . $fill . '" stroke="#7d8b91"/>';
}

/** Adult dentition, FDI numbering. $marks: tooth number => fill colour. */
function pt_teeth(array $marks): string
{
    $width = [1 => 21, 2 => 18, 3 => 20, 4 => 20, 5 => 20, 6 => 29, 7 => 28, 8 => 26]; // half arch = 182
    $svg = '<svg class="tv-teeth" viewBox="0 0 366 168">';
    foreach ([[1, 2, 62, -1], [4, 3, 106, 1]] as [$left, $right, $y, $dir]) {
        $x = 1;
        $row = array_merge(
            array_map(static fn ($n) => $left * 10 + $n, range(8, 1)),
            array_map(static fn ($n) => $right * 10 + $n, range(1, 8))
        );
        foreach ($row as $fdi) {
            $w = $width[$fdi % 10];
            $svg .= '<g transform="translate(' . $x . ' ' . $y . ') scale(1 ' . $dir . ')">' . pt_tooth($fdi, $w, $marks[$fdi] ?? '#fff') . '</g>'
                . '<text x="' . ($x + $w / 2) . '" y="' . ($dir < 0 ? 76 : 99) . '" text-anchor="middle">' . $fdi . '</text>';
            $x += $w;
        }
    }
    return $svg . '</svg>';
}

/** QR-style artwork. Deliberately not a scannable code. */
function pt_qr(): string
{
    $n = 25;
    $d = '';
    $bits = hash('sha512', 'eclinicpro-tour') . hash('sha512', 'sample-card');
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if (($r < 8 && $c < 8) || ($r < 8 && $c > 16) || ($r > 16 && $c < 8)) {
                continue;
            }
            $i = $r * $n + $c;
            if ((hexdec($bits[intdiv($i, 4)]) >> ($i % 4)) & 1) {
                $d .= "M$c {$r}h1v1h-1z";
            }
        }
    }
    foreach ([[0, 0], [18, 0], [0, 18]] as [$x, $y]) {
        $d .= "M$x {$y}h7v7h-7zM" . ($x + 1) . ' ' . ($y + 1) . 'v5h5v-5zM' . ($x + 2) . ' ' . ($y + 2) . 'h3v3h-3z';
    }
    return '<svg class="tv-qr" viewBox="0 0 25 25" shape-rendering="crispEdges"><path d="' . $d . '"/></svg>';
}

/** WHO weight-for-age, boys 0–5 years, with one sample child plotted. */
function pt_growth(): string
{
    $curves = [ // percentile => kg at each birthday (rounded)
        3 => [2.5, 7.8, 9.8, 11.4, 12.9, 14.3], 15 => [2.9, 8.6, 10.9, 12.7, 14.4, 16.0], 50 => [3.3, 9.6, 12.2, 14.3, 16.3, 18.3],
        85 => [3.9, 10.8, 13.7, 16.2, 18.7, 21.1], 97 => [4.3, 11.8, 15.1, 18.0, 20.9, 23.8],
    ];
    $x = static fn ($yr) => round(34 + $yr * 62, 1);
    $y = static fn ($kg) => round(250 - $kg * 9.2, 1);
    $points = static fn (array $a) => array_map(static fn ($v, $i) => $x($i) . ',' . $y($v), $a, array_keys($a));
    $s = '<svg viewBox="0 0 372 290">';
    foreach (range(0, 25, 5) as $k) {
        $s .= '<path d="M34 ' . $y($k) . 'h310" stroke="#dfe7e4"/><text x="27" y="' . ($y($k) + 4) . '" text-anchor="end">' . $k . '</text>';
    }
    foreach (range(0, 5) as $i) {
        $s .= '<path d="M' . $x($i) . ' 20V250" stroke="#dfe7e4"/><text x="' . $x($i) . '" y="267" text-anchor="middle">' . $i . '</text>';
    }
    $s .= '<polygon points="' . implode(' ', array_merge($points($curves[15]), array_reverse($points($curves[85])))) . '" fill="#bfe8d8"/>';
    foreach ($curves as $pc => $a) {
        $s .= '<polyline points="' . implode(' ', $points($a)) . '" fill="none" stroke="' . ($pc === 50 ? '#07875a' : '#62bd9c') . '" stroke-width="' . ($pc === 50 ? 2.6 : 1.3) . '"/>'
            . '<text x="349" y="' . ($y($a[5]) + 4) . '">' . $pc . '</text>';
    }
    foreach ([[0, 3.1], [1, 9.2], [2, 11.8], [3, 14.0]] as [$yr, $kg]) {
        $s .= '<circle cx="' . $x($yr) . '" cy="' . $y($kg) . '" r="4.5" fill="#14304a" stroke="#fff" stroke-width="1.5"/>';
    }
    return $s . '<text x="189" y="285" text-anchor="middle">Age (years)</text><text x="34" y="12">kg</text></svg>';
}

/** Week view: events sit on a half-hour grid from 09:00 to 16:00. */
function pt_week(): string
{
    $days = ['Mon 17', 'Tue 18', 'Wed 19', 'Thu 20', 'Fri 21', 'Sat 22'];
    $events = [ // day, start hour, length in hours, tone, patient, type
        [0, 9.5, 1, 'b', 'Asha Nair', 'Follow-up'], [0, 12, 1, 'v', 'Tara Sen', 'Video'], [0, 14.5, 1, 'g', 'Priya Patel', 'New visit'],
        [1, 11, 1, 'a', 'Dev Malhotra', 'Dressing'], [1, 14, 1, 'g', 'Sara Khan', 'New visit'],
        [2, 9, 1, 'r', 'Nikhil Rao', 'No-show'], [2, 11, 1.5, 'g', 'Meera Iyer', 'New visit'], [2, 14, 1, 'b', 'Karan Joshi', 'Follow-up'],
        [3, 10, 1, 'a', 'Isha Gupta', 'Procedure'], [3, 13, 1, 'v', 'Arjun Das', 'Video'],
        [4, 9.5, 1, 'g', 'Rohan Mehta', 'Follow-up'], [5, 9, 1, 'b', 'Neel Shah', 'Follow-up'],
    ];
    $out = '<div class="tv-week"><span class="day"></span>';
    foreach ($days as $i => $d) {
        $out .= '<span class="day' . ($i === 4 ? ' on' : '') . '">' . $d . '</span>';
    }
    for ($h = 9; $h < 16; $h++) {
        $row = 'style="grid-row:' . (($h - 9) * 2 + 2) . '/span 2"';
        $out .= '<span class="hr" ' . $row . '>' . sprintf('%02d:00', $h) . '</span><span class="ln" ' . $row . '></span>';
    }
    foreach ($events as [$d, $start, $len, $tone, $who, $what]) {
        $out .= '<span class="ev is-' . $tone . '" style="grid-column:' . ($d + 2) . ';grid-row:' . (int) (($start - 9) * 2 + 2) . '/span ' . (int) ($len * 2) . '"><b>' . $who . '</b><small>' . $what . '</small></span>';
    }
    return $out . '</div>';
}

function pt_screen(string $id): string
{
    $g = '#07875a';
    $blue = '#2c7fb8';
    $btn = static fn (string $t, bool $main = false) => '<i class="tv-btn' . ($main ? ' is-main' : '') . '">' . $t . '</i>';
    $tag = static fn (string $t, string $tone) => '<em class="tv-tag is-' . $tone . '">' . $t . '</em>';
    ob_start();

    switch ($id) {
        case 'hero':
            $cal = str_repeat('<i></i>', 5); // 1 Aug 2026 is a Saturday; grid starts on Monday
            for ($d = 1; $d <= 31; $d++) {
                $cal .= '<i' . ($d === 21 ? ' class="on"' : ($d === 24 ? ' class="soft"' : '')) . '>' . $d . '</i>';
            }
            $slot = static fn ($tone, $who, $what) => '<div class="tv-slot is-' . $tone . '"><b>' . $who . '</b><small>' . $what . '</small></div>';
            echo pt_app('home', pt_head('Patient scheduling', $btn('Export') . $btn('+ Book', true)) . '<div class="tv-cols is-3">'
                . pt_card('Payments today', pt_sum(['Rohan Mehta' => '₹736', 'Asha Nair' => '₹500', 'Karan Joshi' => '₹800']))
                . pt_card('In consultation', pt_person('Isha Gupta', 'Token 06 · 10:40', 'Now', 'b') . '<div class="tv-note">Next: Dev Malhotra</div>')
                . pt_card('Follow-ups', pt_sum(['Due today' => '4', 'This week' => '11']) . $btn('Send reminders', true), 'tv-x')
                . pt_card('Patient queue', pt_person('Dev Malhotra', 'Token 07', '8 min', 'a') . pt_person('Sara Khan', 'Token 08', '15 min', 'a') . pt_person('Tara Sen', 'Token 09', '24 min', 'a'))
                . pt_card('Friday, 21 Aug', $slot('r', 'Nikhil Rao', 'No-show · 10:30') . $slot('g', 'Meera Iyer', 'Follow-up · 11:00') . $slot('b', 'Arjun Das', 'New visit · 11:30'))
                . pt_card('August 2026', '<div class="tv-month"><u>M</u><u>T</u><u>W</u><u>T</u><u>F</u><u>S</u><u>S</u>' . $cal . '</div>', 'tv-x')
                . pt_card('Visits by month', pt_line([$g => [180, 210, 195, 240, 225, 264]], 150, 270, ['Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug'], 110), 'tv-span2')
                . pt_card('This week', pt_sum(['Visits' => '64', 'New patients' => '12', 'No-shows' => '3']), 'tv-x')
                . '</div>');
            break;

        case 'invoice-pop':
            echo '<div class="tv-pop"><h6>GST invoice</h6>' . pt_sum(['Consultation' => '₹500', 'Support brace' => '₹200', 'GST 18% on brace' => '₹36', 'Total' => '₹736'])
                . '<div class="tv-paid">' . cms_icon('check') . 'Paid by UPI</div></div>';
            break;

        case 'dashboard':
            echo pt_app('home', pt_head('Today’s dashboard', $btn('Walk-in') . $btn('+ New visit', true)) . '<div class="tv-cols is-side"><div>'
                . pt_card('Live patient queue', pt_person('Rohan Mehta', 'Token 12 · Arrived 10:05', 'In consult', 'b') . pt_person('Priya Patel', 'Token 13 · Arrived 10:20', 'Waiting', 'a') . pt_person('Karan Joshi', 'Token 14 · Arrived 10:25', 'Waiting', 'a'))
                . pt_card('Completed', pt_person('Asha Nair', 'Token 11 · Follow-up', 'Paid') . pt_person('Meera Iyer', 'Token 10 · New visit', 'Paid') . pt_person('Dev Malhotra', 'Token 09 · Dressing', 'Paid'))
                . '</div><div class="tv-x"><div class="tv-card tv-kvs">' . pt_kv('Patients today', '18') . pt_kv('Average wait', '14 min') . pt_kv('Collected', '₹9,200') . '</div>'
                . pt_card('Needs attention', '<div class="tv-todo"><p>' . cms_icon('bell') . '4 follow-ups due</p><p>' . cms_icon('bill') . '2 unpaid bills</p><p>' . cms_icon('folder') . '1 lab report in</p></div>')
                . '</div></div>');
            break;

        case 'calendar':
            echo pt_app('calendar', pt_head('Weekly calendar', '<i class="tv-seg"><i>Day</i><i class="on">Week</i><i>Month</i></i>' . $btn('+ Book', true)) . pt_week()
                . '<div class="tv-book"><b>Book a slot</b><small>Fri, 21 Aug</small><div><i>13:00</i><i class="on">13:30</i><i>14:00</i><i>14:30</i></div>' . $btn('Book appointment', true) . '</div>');
            break;

        case 'profile':
            $hist = '';
            foreach ([['21 Aug 2026', 'Follow-up visit', 'BP review, medicines continued'], ['02 Jul 2026', 'Lab report', 'Lipid profile attached'], ['18 May 2026', 'New visit', 'Headache, raised BP']] as [$d, $t, $s]) {
                $hist .= '<li><b>' . $d . '</b><span>' . $t . '</span><small>' . $s . '</small></li>';
            }
            echo pt_app('users', '<div class="tv-card tv-who"><i class="tv-av">AS</i><div><b>Aarav Sharma</b><small>UHID EC-00142 · 40 yrs, male</small>' . $tag('Allergy: penicillin', 'r') . '</div></div>'
                . '<div class="tv-card tv-kvs">' . pt_kv('Blood group', 'A+') . pt_kv('Visits', '7') . pt_kv('Due', '₹0') . '</div>'
                . pt_card('Latest vitals', pt_sum(['Blood pressure' => '124/82', 'Pulse' => '76 bpm', 'Weight' => '74 kg']))
                . pt_card('Medical history', '<ul class="tv-hist">' . $hist . '</ul>', 'tv-grow'));
            break;

        case 'notes':
            $soap = '';
            foreach ([
                'Subjective' => ['Headache on and off for 2 weeks', 'Sleeping 5 to 6 hours a night'],
                'Objective' => ['BP 146/94, pulse 84, SpO₂ 98%', 'No focal signs on examination'],
                'Assessment' => ['Essential hypertension (I10)'],
                'Plan' => ['Start amlodipine 5 mg once a day', 'Lipid profile and ECG', 'Review in 4 weeks'],
            ] as $k => $lines) {
                $soap .= '<h6>' . $k . '</h6><ul><li>' . implode('</li><li>', $lines) . '</li></ul>';
            }
            echo '<div class="tv-app is-plain">' . pt_bar() . '<div class="tv-body">'
                . '<div class="tv-tabs"><b>Notes</b><span>Prescription</span><span>Vitals</span><span>Files</span></div>'
                . '<div class="tv-pins"><span>BP <b>146/94</b></span><span>Pulse <b>84</b></span><span>SpO₂ <b>98%</b></span><span>Temp <b>98.2 °F</b></span></div>'
                . '<div class="tv-card tv-soap tv-grow">' . $soap . '</div>'
                . '<div class="tv-foot"><small>Saved just now</small>' . $btn('Template') . $btn('Save visit', true) . '</div></div></div>';
            break;

        case 'vitals':
            $m = ['Apr', 'May', 'Jun', 'Jul', 'Aug'];
            echo pt_app('chart', pt_head('Vitals trends', $btn('+ Record', true)) . '<div class="tv-card tv-grow">'
                . '<h6>Blood pressure <small><i style="background:' . $blue . '"></i>Systolic <i style="background:' . $g . '"></i>Diastolic</small></h6>' . pt_line([$blue => [146, 140, 134, 128, 124], $g => [94, 91, 88, 84, 82]], 70, 150, $m, 98)
                . '<h6>Pulse (bpm)</h6>' . pt_line([$blue => [84, 82, 80, 78, 76]], 60, 100, $m, 82)
                . '<h6>Weight (kg)</h6>' . pt_line([$blue => [78, 77, 76, 75, 74]], 70, 80, $m, 82) . '</div>'
                . '<table class="tv-table"><tr><th>Reading</th><th>First</th><th>Latest</th><th>Target</th></tr><tr><td>BP</td><td>146/94</td><td>124/82</td><td>130/85</td></tr><tr><td>Pulse</td><td>84</td><td>76</td><td>60 – 100</td></tr><tr><td>Weight</td><td>78 kg</td><td>74 kg</td><td>72 kg</td></tr></table>');
            break;

        case 'rx':
            echo pt_app('rx', pt_head('Prescription writer', $tag('Allergy: penicillin', 'r')) . '<div class="tv-cols is-side"><div class="tv-card tv-form">'
                . '<h6>Medicine search</h6><div class="tv-input">' . cms_icon('search') . 'Infection, oral antibiotic</div>'
                . '<div class="tv-drop"><p><span><b>Amoxicillin</b> 500 mg capsule</span>' . $tag('Allergy', 'r') . '</p><p><span><b>Co-amoxiclav</b> 625 mg tablet</span>' . $tag('Allergy', 'r') . '</p><p class="on"><span><b>Azithromycin</b> 500 mg tablet</span>' . $tag('No alerts', 'g') . '</p></div>'
                . '<div class="tv-two"><div><h6>Frequency</h6><div class="tv-dose"><i>1</i><i>0</i><i>0</i></div></div><div><h6>Duration</h6><div class="tv-input is-sel">3 days</div></div></div>'
                . '<h6>Also prescribed</h6><div class="tv-input"><span><b>Paracetamol</b> 650 mg · 1-1-1 · 3 days</span></div><h6>Advice</h6><div class="tv-input is-area">Plenty of fluids. Review after 3 days if the fever continues.</div></div><div class="tv-x">'
                . pt_card('Safety checks', '<div class="tv-todo"><p>' . cms_icon('check') . 'Interactions checked</p><p>' . cms_icon('check') . 'Dose within range</p><p class="bad">' . cms_icon('bell') . 'Penicillin allergy on file</p></div>')
                . pt_card('My templates', '<div class="tv-chips"><i class="on">Throat infection</i><i>Viral fever</i><i>Acidity</i><i>Hypertension</i></div>')
                . '</div></div><div class="tv-foot">' . $btn('Print') . $btn('Send on WhatsApp', true) . '</div>');
            break;

        case 'whatsapp': ?>
            <div class="tv-phone is-chat"><div class="tv-screen">
                <div class="wa-top"><i class="tv-av">SC</i><span><b>Sunrise Clinic</b><small>Business account</small></span></div>
                <div class="wa-chat">
                    <em>Today</em>
                    <div class="wa-in">
                        <div class="wa-pdf"><b>Sunrise Clinic</b><small>Dr. Ananya Sharma, MBBS, MD</small><hr>
                            <p><span>Priya Patel, 32 F</span><span>21 Aug 2026</span></p><strong>℞</strong>
                            <p><b>Paracetamol 650</b><span>1-1-1 · 3 days</span></p><p><b>Cetirizine 10</b><span>0-0-1 · 5 days</span></p><p><b>ORS sachet</b><span>As needed</span></p>
                            <hr><small>Rest and fluids. Review after 3 days.</small></div>
                        <p>Hi Priya, your prescription from today’s visit is ready.</p><small>10:42</small>
                    </div>
                    <div class="wa-out"><p>Received, thank you doctor!</p><small>10:44</small></div>
                </div>
                <div class="wa-type"><span>Message</span><i></i></div>
            </div></div>
            <?php break;

        case 'dental':
            echo '<div class="tv-dental">' . pt_teeth([16 => '#8edcbd', 36 => '#f39c94', 46 => '#ffd27a'])
                . '<div class="tv-key"><span style="--c:#f39c94">Decay</span><span style="--c:#ffd27a">Planned</span><span style="--c:#8edcbd">Crown done</span></div>'
                . pt_card('Tooth 36 ' . $tag('Deep caries', 'r'), pt_sum(['Root canal, 2 sittings' => '₹4,500', 'Zirconia crown' => '₹6,000'])) . '</div>';
            break;

        case 'derma':
            echo '<div class="tv-photos">';
            foreach ([['ear', 'Left ear', '04 May'], ['cheek', 'Cheek', '04 May'], ['arm', 'Forearm', '12 Jun'], ['face', 'Face', '21 Aug']] as [$file, $zone, $date]) {
                echo '<span><img src="/assets/img/product-tour/derma-' . $file . '.webp" alt="" width="372" height="272" loading="lazy"><b>' . $zone . '</b><small>' . $date . '</small></span>';
            }
            echo '</div>';
            break;

        case 'growth':
            echo '<div class="tv-growth"><b>Weight for age, boys (WHO)</b>' . pt_growth() . '</div>';
            break;

        case 'repertory':
            $rows = ['Mind: anxiety about health' => [3, 2, 1, 3], 'Head: pain, morning' => [1, 3, 2, 1], 'Stomach: great thirst' => [1, 1, 3, 3], 'Sleep: wakes after midnight' => [3, 2, 1, 1]];
            echo '<div class="tv-rep"><div class="tv-input">' . cms_icon('search') . 'Search a symptom or rubric…</div><table class="tv-table"><tr><th>Rubric</th><th>Ars.</th><th>Nux-v.</th><th>Bry.</th><th>Phos.</th></tr>';
            $total = [0, 0, 0, 0];
            foreach ($rows as $rubric => $grades) {
                echo '<tr><td>' . $rubric . '</td>';
                foreach ($grades as $i => $n) {
                    $total[$i] += $n;
                    echo '<td><i class="gr' . $n . '">' . $n . '</i></td>';
                }
                echo '</tr>';
            }
            echo '<tr class="tot"><td>Total</td><td>' . implode('</td><td>', $total) . '</td></tr></table>'
                . pt_card('Remedy details', '<div class="tv-chips"><i class="on">Potency</i><i>Antidotes</i><i>Miasm</i></div>') . '</div>';
            break;

        case 'physio':
            echo '<div class="tv-ex">';
            foreach ([[1, 'Cat-cow stretch', '10 reps · 2 sets · daily', true], [3, 'Squat', '12 reps · 3 sets · Mon, Wed, Fri', true], [4, 'Push-up', '8 reps · 2 sets · Tue, Thu', false], [2, 'Easy jog', '20 minutes · daily', false]] as [$n, $name, $plan, $done]) {
                echo '<div class="tv-card"><img src="/assets/img/wellness/exercise-' . $n . '.webp" alt="" width="436" height="184" loading="lazy"><span><b>' . $name . '</b><small>' . $plan . '</small></span><i class="tick' . ($done ? ' on">' . cms_icon('check') : '">') . '</i></div>';
            }
            echo '</div>';
            break;

        case 'analytics':
            $spark = static function (array $v, string $c): string {
                $pts = implode(' ', array_map(static fn ($n, $i) => (4 + $i * 28.4) . ',' . (50 - $n), $v, array_keys($v)));
                return '<svg viewBox="0 0 150 56"><polygon points="4,54 ' . $pts . ' 146,54" fill="' . $c . '" opacity=".14"/><polyline points="' . $pts . '" fill="none" stroke="' . $c . '" stroke-width="2.2"/></svg>';
            };
            echo '<div class="tv-stack"><div class="tv-card tv-four">' . pt_kv('Collected', '₹41,100') . pt_kv('Billed', '₹43,600') . pt_kv('GST', '₹1,240') . pt_kv('Outstanding', '₹2,500', 'is-bad') . '</div>'
                . '<div class="tv-card tv-duo"><div><h6>Visits</h6>' . $spark([10, 18, 14, 26, 30, 42], $g) . '</div><div><h6>No-shows</h6>' . $spark([38, 30, 32, 22, 18, 12], '#c93a33') . '</div></div></div>';
            break;

        case 'pharmacy':
            echo '<div class="tv-panel">' . pt_head('Pharmacy inventory', $btn('+ Add item', true)) . '<table class="tv-table"><tr><th>Item</th><th>Batch</th><th>Stock</th><th>Expiry</th></tr>';
            foreach ([['Paracetamol 650', 'PC118', '420', 'Mar 2028'], ['Azithromycin 500', 'AZ042', $tag('12 left', 'a'), 'Nov 2027'], ['ORS sachet', 'OR907', '85', $tag('Sep 2026', 'r')], ['Cetirizine 10', 'CT221', '260', 'Jan 2028'], ['Pantoprazole 40', 'PN310', '180', 'Jun 2027']] as $r) {
                echo '<tr><td>' . implode('</td><td>', $r) . '</td></tr>';
            }
            echo '</table></div>';
            break;

        case 'billing':
            echo '<div class="tv-panel">' . pt_head('Invoice INV-00086', $tag('Paid', 'g'))
                . pt_sum(['Consultation' => '₹500.00', 'Wound dressing' => '₹300.00', 'Support brace' => '₹200.00'])
                . pt_sum(['Subtotal' => '₹1,000.00', 'CGST 9% on brace' => '₹18.00', 'SGST 9% on brace' => '₹18.00', 'Total' => '₹1,036.00'], 'is-sub')
                . '<div class="tv-foot"><span class="tv-chips"><i class="on">UPI</i><i>Cash</i><i>Card</i></span>' . $btn('Print', true) . '</div></div>';
            break;

        case 'qr':
            echo '<div class="tv-phone is-cut is-dim"><div class="tv-screen"><div class="tv-scan"><b>Scan to check in</b>' . pt_qr() . '<span>Aarav Sharma</span><small>Sunrise Clinic</small></div></div></div>';
            break;

        case 'portal':
            echo '<div class="tv-phone is-cut"><div class="tv-screen"><div class="tv-portal"><small>Sunrise Clinic</small><b class="h">Hello, Aarav</b>'
                . '<div class="nx">' . cms_icon('calendar') . '<span><b>Fri, 21 Aug · 11:00</b><small>Dr. Ananya Sharma</small></span></div>';
            foreach ([['calendar', 'Book a visit', 'Pick a doctor and time'], ['rx', 'Prescriptions', '3 on record'], ['folder', 'Lab reports', '1 new report'], ['bill', 'Bills', 'Nothing due']] as [$ic, $t, $s]) {
                echo '<p>' . cms_icon($ic) . '<span><b>' . $t . '</b><small>' . $s . '</small></span></p>';
            }
            echo '</div></div></div>';
            break;

        case 'tele':
            echo '<div class="tv-tab"><div class="vid"><img src="/assets/img/product-tour/tele-doctor.webp" alt="" width="506" height="442" loading="lazy"><div class="ctl"><i></i><i class="g"></i><i class="r"></i></div></div>'
                . '<div class="side"><i class="me">AS</i><b>Visit notes</b><small>BP 124/82</small><small>Pulse 76 bpm</small><small>Allergy: penicillin</small>' . $btn('Send ℞', true) . '</div></div>';
            break;

        case 'setup':
            $roles = '';
            foreach ([['Doctor', 'Consultations, prescriptions, reports'], ['Nurse', 'Vitals and patient records'], ['Receptionist', 'Appointments, queue and billing'], ['Pharmacy', 'Stock and dispensing']] as $i => [$r, $s]) {
                $roles .= '<div class="tv-role' . ($i === 0 ? ' on' : '') . '"><i></i><span><b>' . $r . '</b><small>' . $s . '</small></span></div>';
            }
            echo pt_app('folder', pt_head('Specialty setup', $btn('General practice')) . '<div class="tv-cols is-3">'
                . pt_card('Role permissions', $roles)
                . pt_card('Clinic letterhead', '<div class="tv-paper"><b>Sunrise Clinic</b><small>Dr. Ananya Sharma, MBBS, MD</small><small>Navrangpura, Ahmedabad</small><hr><u style="width:60%"></u><u></u><u></u><u style="width:80%"></u><u></u><u style="width:45%"></u></div><div class="tv-foot">' . $btn('Upload logo') . $btn('Save', true) . '</div>')
                . '<div class="tv-card tv-form tv-x"><h6>Consultation fee</h6><div class="tv-input">₹500</div><h6>Follow-up fee</h6><div class="tv-input">₹300</div><h6>Slot length</h6><div class="tv-input is-sel">15 minutes</div><h6>Clinic hours</h6><div class="tv-input">10:00 AM – 7:00 PM</div></div></div>');
            break;
    }
    return ob_get_clean();
}
