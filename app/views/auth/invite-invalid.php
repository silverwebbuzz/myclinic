<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invalid invitation</title>
    <script src="https://cdn.tailwindcss.com"></script>
<?php require_once dirname(__DIR__) . '/components/mobile_fixes.php'; ?>
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4">
    <div class="max-w-md rounded-xl border bg-white p-8 text-center">
        <h1 class="ui-section-title">Invitation invalid or expired</h1>
        <p class="mt-2 text-sm text-slate-500">Ask your clinic admin to send a new invite.</p>
        <a href="/login" class="mt-6 inline-block text-emerald-600 hover:underline">Go to login</a>
    </div>
</body>
</html>
