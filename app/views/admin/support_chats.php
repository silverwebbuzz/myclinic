<?php
/** @var string $status  waiting|active|closed */
/** @var array{waiting:int,active:int,newest_waiting_id:int} $counts */
/** @var list<array<string,mixed>> $chats */
$tabs = [
    'waiting' => ['Waiting', (int) $counts['waiting']],
    'active' => ['In progress', (int) $counts['active']],
    'closed' => ['Ended', null],
];
$ago = static function (?string $at): string {
    if (!$at) return '';
    $s = time() - (int) strtotime($at);
    if ($s < 60) return 'just now';
    if ($s < 3600) return intdiv($s, 60) . ' min ago';
    if ($s < 86400) return intdiv($s, 3600) . ' h ago';
    return date('d M, g:i A', (int) strtotime($at));
};
$roleLabel = static fn (?string $r): string => ucwords(str_replace('_', ' ', (string) $r));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Support chats — Super Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
<?php require __DIR__ . '/_nav.php'; ?>
<main class="mx-auto max-w-5xl space-y-5 p-6" x-data="{ perm: (window.Notification ? Notification.permission : 'unsupported') }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">Support chats</h1>
            <p class="text-sm text-slate-500">Doctors who asked to chat with a person from the chat button in their panel. Open a chat to join it.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" x-show="perm === 'default'" x-cloak
                    @click="Notification.requestPermission().then(p => perm = p)"
                    class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                Turn on desktop alerts
            </button>
            <span x-show="perm === 'granted'" x-cloak class="text-xs text-emerald-700">Desktop alerts are on</span>
            <span x-show="perm === 'denied'" x-cloak class="text-xs text-slate-500">Desktop alerts are blocked in this browser</span>
        </div>
    </div>

    <nav class="flex gap-1 border-b border-slate-200" aria-label="Chat status">
        <?php foreach ($tabs as $key => [$label, $count]): $on = $key === $status; ?>
            <a href="/admin/support-chats?status=<?= $key ?>" <?= $on ? 'aria-current="page"' : '' ?>
               class="-mb-px inline-flex items-center gap-2 border-b-2 px-3 pb-2 text-sm font-medium <?= $on ? 'border-emerald-600 text-emerald-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                <?= htmlspecialchars($label) ?>
                <?php if ($count !== null && $count > 0): ?>
                    <span class="rounded-full <?= $key === 'waiting' ? 'bg-amber-500 text-white' : 'bg-slate-200 text-slate-700' ?> px-1.5 text-[11px] font-semibold"><?= $count ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <section class="overflow-hidden rounded-xl border bg-white">
        <?php if ($chats === []): ?>
            <p class="px-6 py-12 text-center text-sm text-slate-500">
                <?= $status === 'waiting' ? 'No one is waiting right now. This page and the menu badge update on their own.' : ($status === 'active' ? 'No chats in progress.' : 'No ended chats yet.') ?>
            </p>
        <?php else: ?>
            <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5">Clinic</th>
                        <th class="px-4 py-2.5">Asked by</th>
                        <th class="px-4 py-2.5">First message</th>
                        <th class="px-4 py-2.5 whitespace-nowrap"><?= $status === 'waiting' ? 'Waiting since' : 'Last message' ?></th>
                        <th class="px-4 py-2.5">Agent</th>
                        <th class="px-4 py-2.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                <?php foreach ($chats as $c): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-900"><?= htmlspecialchars((string) ($c['clinic_name'] ?? '—')) ?></div>
                            <div class="text-xs text-slate-400"><?= htmlspecialchars((string) ($c['clinic_slug'] ?? '')) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="text-slate-800"><?= htmlspecialchars((string) ($c['user_name'] ?? '—')) ?></div>
                            <div class="text-xs text-slate-400"><?= htmlspecialchars($roleLabel($c['user_role'] ?? '')) ?></div>
                        </td>
                        <td class="max-w-xs px-4 py-3 text-slate-600">
                            <p class="line-clamp-2"><?= htmlspecialchars(mb_strimwidth((string) ($c['first_message'] ?? ''), 0, 160, '…')) ?></p>
                            <p class="mt-0.5 text-xs text-slate-400"><?= (int) ($c['message_count'] ?? 0) ?> message<?= (int) ($c['message_count'] ?? 0) === 1 ? '' : 's' ?></p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                            <?= htmlspecialchars($ago($status === 'waiting' ? ($c['requested_at'] ?? $c['created_at']) : ($c['last_message_at'] ?? $c['created_at']))) ?>
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars((string) ($c['agent_name'] ?? '—')) ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="/admin/support-chats/<?= (int) $c['id'] ?>"
                               class="inline-flex whitespace-nowrap rounded-lg px-3 py-1.5 text-sm font-medium <?= $status === 'waiting' ? 'bg-emerald-600 text-white hover:bg-emerald-700' : 'border border-slate-300 text-slate-700 hover:bg-slate-50' ?>">
                                <?= $status === 'waiting' ? 'Open & join' : 'Open' ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php if ($status !== 'closed'): ?>
<script>
// Refresh the list when the queue changes (the global poller in _nav.php fires this event).
window.addEventListener('ecp-support-queue', (e) => {
    const d = e.detail || {};
    const key = d.waiting + ':' + d.active;
    if (window.__ecpQueueKey === undefined) { window.__ecpQueueKey = <?= json_encode((int) $counts['waiting'] . ':' . (int) $counts['active']) ?>; }
    if (key !== window.__ecpQueueKey) location.reload();
});
</script>
<?php endif; ?>
</body>
</html>
