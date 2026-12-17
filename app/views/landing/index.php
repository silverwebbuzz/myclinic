<?php
/** app.eclinicpro.com home page. Styles: public/assets/landing/landing.css */
$ic = static function (string $name, int $size): string {
    $paths = [
        'arrow' => '<path d="M4 12h16M13.5 5.5 20 12l-6.5 6.5"/>',
        'gift' => '<path fill="currentColor" stroke="none" d="M3 7h8v5H2V8a1 1 0 0 1 1-1zm10 0h8a1 1 0 0 1 1 1v4h-9zM3 14h8v8H4a1 1 0 0 1-1-1zm10 0h8v7a1 1 0 0 1-1 1h-7z"/><path d="M12 6.500C10 2 6 1.500 6 4.200c0 1.800 2.500 2.300 6 2.300zm0 0c2-4.500 6-5 6-2.300 0 1.800-2.500 2.300-6 2.300z"/>',
        'plus' => '<path d="M9 3.500h6V9h5.500v6H15v5.500H9V15H3.500V9H9z"/>',
        'user' => '<circle cx="12" cy="8" r="5"/><path d="M3.500 21.500c0-5 3.500-7.500 8.500-7.500s8.500 2.500 8.500 7.500z"/>',
        'phone' => '<rect x="5.500" y="2.500" width="13" height="19" rx="2"/><path d="M10.500 18.500h3"/>',
        'clinic' => '<path fill="currentColor" stroke="none" d="M4.500 6h15L22 12.500H2z"/><path d="M3.300 12v9.200h17.400V12M9.800 21v-4.500a2.200 2.200 0 0 1 4.400 0V21" stroke-width="1.500"/><circle cx="12" cy="6" r="3.700" fill="#f1fcf6" stroke-width="1.200"/><path d="M12 4v4M10 6h4" stroke-width="1.500"/>',
        'folder' => '<path d="M3 19V5.500A1.500 1.500 0 0 1 4.500 4H9l2.500 3h8A1.500 1.500 0 0 1 21 8.500V19a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1zM12 10.500v6M9 13.500h6"/>',
        'calendar' => '<rect x="3" y="4.500" width="18" height="16.500" rx="2"/><path d="M3 9.500h18M8 2.500v4M16 2.500v4M9 15l2.200 2.200L15.500 13"/>',
        'pill' => '<rect x="7.700" y="1.500" width="8.600" height="21" rx="4.300" transform="rotate(45 12 12)"/><path d="m9 9 6 6"/>',
        'bars' => '<path d="M4 20v-5h3v5M9 20v-9h3v9M14 20V8h3v12M19 20V4h2.500v16M2 21h20.500"/>',
    ];

    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
};
$rays = '<svg class="lp-rays" width="38" height="34" viewBox="0 0 38 34" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" aria-hidden="true"><path d="M5 4l2 11M27 8l-10 12M34 27l-12 3"/></svg>';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eClinicPro — The clinic OS doctors love</title>
    <meta name="description" content="Run your clinic on eClinicPro — patients, prescriptions, schedule, billing, all in one place. Free 30-day trial.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400..700&family=Inter:wght@300..900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; }
        .logo-grad {
            background: linear-gradient(135deg, #0F9B6E, #34D399);
            -webkit-background-clip: text; background-clip: text;
            color: transparent;
        }
    </style>
    <link rel="stylesheet" href="/assets/landing/landing.css?v=<?= @filemtime(dirname(__DIR__, 2) . '/public/assets/landing/landing.css') ?: 1 ?>">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">

    <!-- Top bar -->
    <header class="border-b border-slate-200 bg-white/70 backdrop-blur">
        <div class="mx-auto flex max-w-[1240px] items-center justify-between px-6 py-4">
            <a href="/" class="flex items-center gap-2">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600 text-base font-bold text-white">e</span>
                <span class="text-lg font-semibold">e<span class="logo-grad">ClinicPro</span></span>
            </a>
            <nav class="flex items-center gap-3 text-sm">
                <a href="https://eclinicpro.com" class="hidden text-slate-600 hover:text-slate-900 sm:inline">About</a>
                <a href="https://eclinicpro.com/pricing" class="hidden text-slate-600 hover:text-slate-900 sm:inline">Pricing</a>
                <a href="/login" class="rounded-lg border border-slate-200 bg-white px-4 py-2 font-medium hover:border-slate-400">Sign in</a>
            </nav>
        </div>
    </header>

    <main class="lp">
        <!-- Hero -->
        <section class="lp-hero">
            <div class="lp-wrap">
                <div>
                    <span class="lp-pill"><i></i>India's clinic operating system</span>
                    <h1>Run your clinic the way you'd actually <span class="hl">design&nbsp;it.</span></h1>
                    <p class="lp-lede">Patient records, prescriptions, appointments, billing — all in one place. Built by people who've worked in clinics, not someone who's never seen one.</p>
                    <div class="lp-ctas">
                        <a href="/register" class="lp-btn is-main">Register your clinic <?= $ic('arrow', 20) ?></a>
                        <a href="/login" class="lp-btn is-line">Sign in</a>
                    </div>
                    <p class="lp-trial"><?= $ic('gift', 20) ?>30-day free trial · No credit card needed · Cancel anytime</p>
                </div>

                <!-- Product illustration (sample data) -->
                <div class="lp-queue" role="img" aria-label="Example of today's patient queue in eClinicPro">
                    <div class="lp-queue-top">
                        <div><small>Today's queue</small><strong>12 patients</strong></div>
                        <span class="lp-wait">3 waiting</span>
                    </div>
                    <ul>
                        <li><span class="lp-av" style="background:#fdf1bf;color:#8a4b08">RM</span><div><b>Riya Mehta</b>Fever · Token 04</div><span class="lp-now">NOW</span></li>
                        <li><span class="lp-av" style="background:#d9e7fd;color:#1556cf">AK</span><div><b>Arjun Khanna</b>Follow-up · Token 05</div><span>3 min</span></li>
                        <li><span class="lp-av" style="background:#fddde2;color:#9b1030">SP</span><div><b>Sneha Patel</b>New consult · Token 06</div><span>8 min</span></li>
                    </ul>
                    <div class="lp-sums">
                        <div><b>₹14,200</b>Today's revenue</div>
                        <div><b>9 / 12</b>Completed</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Choose your path -->
        <section class="lp-path">
            <div class="lp-wrap">
                <div class="lp-path-copy">
                    <span class="lp-tag"><?= $ic('plus', 20) ?>Get started with eClinicPro</span>
                    <h2>Choose Your Path<br>to <span class="hl lp-under">Get Started<svg viewBox="0 0 120 11" preserveAspectRatio="none" fill="none" aria-hidden="true"><path d="M2 9C36 2 78 1 118 6" stroke="currentColor" stroke-width="3.5" stroke-linecap="round"/></svg></span></h2>
                    <p>Sign in, set up, or register your clinic — it takes just a few minutes.</p>
                    <div class="lp-laptop">
                        <div class="lp-screen"><img src="/assets/landing/dashboard.webp" width="1008" height="643" alt="eClinicPro dashboard on a laptop" loading="lazy"></div>
                        <div class="lp-base"></div>
                        <?= $rays ?>
                    </div>
                </div>

                <div class="lp-doors">
                    <a href="/login" class="lp-door">
                        <span class="lp-door-ic"><?= $ic('user', 38) ?></span><hr>
                        <div><h3>Already with us?</h3><p>Sign in with your email + password.</p></div>
                        <span class="lp-door-btn">Sign in <?= $ic('arrow', 18) ?></span>
                    </a>
                    <a href="/doctor/login" class="lp-door">
                        <span class="lp-door-ic is-blue"><?= $ic('phone', 38) ?></span><hr>
                        <div><h3>Claimed your clinic?</h3><p>Sign in with your phone — we'll text a code.</p></div>
                        <span class="lp-door-btn">OTP sign in <?= $ic('arrow', 18) ?></span>
                    </a>
                    <a href="/register" class="lp-door is-new">
                        <span class="lp-door-ic is-bare"><?= $ic('clinic', 56) ?></span><hr>
                        <div><h3>New to eClinicPro?</h3><p>Set up your clinic in under 5 minutes.</p></div>
                        <span class="lp-door-btn">Register now <?= $ic('arrow', 18) ?></span>
                        <?= $rays ?>
                    </a>
                </div>
            </div>
        </section>

        <!-- Core features -->
        <section class="lp-core">
            <div class="lp-wrap">
                <div class="lp-core-band">
                    <div class="lp-core-intro">
                        <span class="lp-core-tag">Core Features</span>
                        <h2>Everything You Need to Run <span>Your Clinic</span></h2>
                    </div>
                    <?php foreach ([
                        ['folder', 'Patient Records', 'EMR, history, prescriptions — searchable and shareable.'],
                        ['calendar', 'Online Booking', 'Patients book themselves. Token queue. WhatsApp reminders.'],
                        ['pill', 'e-Prescription', 'Beautiful prescriptions in 30 seconds. Print, SMS, or WhatsApp.'],
                        ['bars', 'Billing & Reports', 'GST-ready invoices. Daily, weekly, monthly insights.'],
                    ] as [$i, $t, $d]): ?>
                        <div class="lp-feat">
                            <span class="lp-feat-ic"><?= $ic($i, 28) ?></span>
                            <h3><?= htmlspecialchars($t) ?></h3>
                            <p><?= htmlspecialchars($d) ?></p>
                        </div>
                    <?php endforeach; ?>
                    <img class="lp-steth" src="/assets/landing/stethoscope.webp" width="159" height="259" alt="" loading="lazy">
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-[1240px] flex-wrap items-center justify-between gap-3 px-6 py-6 text-sm text-slate-500">
            <div>© <?= date('Y') ?> eClinicPro — a brand of <a href="https://silverwebbuzz.com" target="_blank" rel="noopener" class="hover:text-slate-700 underline">Silver Webbuzz Pvt Ltd</a> · Made with care for clinics across India 🌿</div>
            <div class="flex gap-4">
                <a href="https://eclinicpro.com/security" class="hover:text-slate-900">Security</a>
                <a href="https://eclinicpro.com/find-a-doctor" class="hover:text-slate-900">Find a doctor</a>
                <a href="mailto:hello@eclinicpro.com" class="hover:text-slate-900">Contact</a>
            </div>
        </div>
    </footer>
</body>
</html>
