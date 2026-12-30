<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'ManageClinic') ?></title>
    <link rel="stylesheet" href="/assets/app.css?v=<?= @filemtime(dirname(__DIR__, 2) . '/public/assets/app.css') ?: 1 ?>">
    <style>[x-cloak]{display:none!important}</style>
    <script defer src="/assets/alpine.min.js"></script>
<?php require_once dirname(__DIR__) . '/components/mobile_fixes.php'; ?>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <div class="flex min-h-screen items-center justify-center p-4">
        <div class="w-full <?= htmlspecialchars($maxWidth ?? 'max-w-md') ?>">
            <?= $content ?? '' ?>
        </div>
    </div>
</body>
</html>
