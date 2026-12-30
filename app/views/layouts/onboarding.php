<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Setup — ManageClinic') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;600;700;800&display=swap">
    <link rel="stylesheet" href="/assets/app.css?v=<?= @filemtime(dirname(__DIR__, 2) . '/public/assets/app.css') ?: 1 ?>">
    <link rel="stylesheet" href="/assets/onboarding.css?v=<?= @filemtime(dirname(__DIR__, 2) . '/public/assets/onboarding.css') ?: 1 ?>">
    <script defer src="/assets/alpine.min.js"></script>
<?php require_once dirname(__DIR__) . '/components/mobile_fixes.php'; ?>
</head>
<body class="ob-body min-h-screen bg-slate-50 text-slate-900">
    <header class="ob-top">
        <div class="ob-wrap ob-top-row">
            <div class="ob-brand">
                <span>ManageClinic</span>
                <small>Setup</small>
            </div>
            <form method="post" action="/logout">
                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf ?? '') ?>">
                <button type="submit" class="ob-logout">Log out</button>
            </form>
        </div>
    </header>
    <main class="ob-wrap ob-main">
        <?php if (!empty($step)): ?>
        <?php
        $onboardingStep = (int) ($onboardingStep ?? $step ?? 1);
        $steps = [1 => ['Plan', 'Choose plan'], 2 => ['Clinic', 'Clinic setup'], 3 => ['Specialty', 'Specialty setup'], 4 => ['Notify', 'Notifications'], 5 => ['Done', 'All set']];
        ?>
        <nav class="ob-steps" aria-label="Setup progress">
            <?php foreach ($steps as $num => [$label, $sub]):
                $active = ($step ?? 0) === $num;
                $done = $onboardingStep > $num;
                $state = $done ? 'is-done' : ($active ? 'is-active' : 'is-todo');
                $caption = $done ? 'Completed' : ($active ? $sub : 'Upcoming');
            ?>
            <div class="ob-step <?= $state ?>"<?= $active ? ' aria-current="step"' : '' ?>>
                <span class="ob-dot"><?= $done ? '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>' : $num ?></span>
                <b><?= $num ?>. <?= $label ?></b>
                <small><?= $caption ?></small>
            </div>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>

        <?php if (!empty($onboardingResumed)): ?>
        <div class="ob-banner">Welcome back — your setup progress was saved. Continue where you left off.</div>
        <?php endif; ?>
        <?php if (!empty($step) && (int) ($step ?? 0) < 5): ?>
        <div class="ob-save">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/></svg>
            <p>Your progress is saved automatically. Click <strong>Continue</strong> when a step is complete.</p>
            <span id="onboarding-draft-status" class="ob-status"></span>
        </div>
        <?php endif; ?>
        <?= $content ?? '' ?>
    </main>
    <?php require dirname(__DIR__) . '/onboarding/_draft_script.php'; ?>
</body>
</html>
