<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clinics — Super Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-slate-100">
    <?php require __DIR__ . '/_nav.php'; ?>
    <main class="mx-auto max-w-7xl p-6">
        <h1 class="text-xl font-semibold">All clinics</h1>
        <?php if (!empty($_GET['message']) && $_GET['message'] === 'clinic_deleted'): ?>
        <p class="mt-2 text-sm text-emerald-700">Clinic and all related data were deleted.</p>
        <?php endif; ?>
        <?php if (!empty($_GET['error'])): ?>
        <p class="mt-2 text-sm text-red-600"><?= htmlspecialchars((string) $_GET['error']) ?></p>
        <?php endif; ?>
        <p class="mt-1 text-xs text-slate-500">MRR shows monthly revenue from <strong>paid</strong> subscriptions only (₹/mo). Trials and free plans count as ₹0.</p>
        <div class="mt-4 overflow-x-auto ui-card">
            <table data-filter="Plan,Status,Churn,state:State,city:City" class="w-full text-left text-sm">
                <thead class="border-b bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Clinic</th>
                        <th class="px-4 py-3">Doctor</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Contact</th>
                        <th class="px-4 py-3">Registered</th>
                        <th class="px-4 py-3">Plan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">MRR</th>
                        <th class="px-4 py-3">Churn</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clinics as $c): ?>
                    <?php
                    $email = (string) ($c['contact_email'] ?? '');
                    $phone = (string) ($c['contact_phone'] ?? '');
                    $registered = !empty($c['created_at']) ? strtotime((string) $c['created_at']) : false;
                    ?>
                    <tr class="border-b align-top" data-f-state="<?= htmlspecialchars((string) ($c['state'] ?? '')) ?>" data-f-city="<?= htmlspecialchars((string) ($c['city'] ?? '')) ?>">
                        <td class="px-4 py-3">
                            <span class="font-medium"><?= htmlspecialchars($c['name'] ?? '') ?></span>
                            <span class="block text-xs text-slate-500"><?= htmlspecialchars($c['slug'] ?? '') ?></span>
                        </td>
                        <td class="px-4 py-3">
                            <?php $docs = $c['doctor_names'] ?? []; ?>
                            <?php if ($docs): ?>
                            <span class="block"><?= htmlspecialchars((string) $docs[0]) ?></span>
                            <?php if (count($docs) > 1): ?>
                            <span class="block text-xs text-slate-500" title="<?= htmlspecialchars(implode(', ', array_slice($docs, 1))) ?>">+<?= count($docs) - 1 ?> more</span>
                            <?php endif; ?>
                            <?php else: ?>
                            <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if (!empty($c['city']) || !empty($c['state'])): ?>
                            <span class="block"><?= htmlspecialchars((string) ($c['city'] ?: '—')) ?></span>
                            <span class="block text-xs text-slate-500"><?= htmlspecialchars((string) ($c['state'] ?? '')) ?></span>
                            <?php else: ?>
                            <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if ($email !== ''): ?>
                            <a href="mailto:<?= htmlspecialchars($email) ?>" class="block max-w-[14rem] truncate text-slate-700 hover:underline" title="<?= htmlspecialchars($email) ?>"><?= htmlspecialchars($email) ?></a>
                            <?php endif; ?>
                            <?php if ($phone !== ''): ?>
                            <a href="tel:<?= htmlspecialchars($phone) ?>" class="block whitespace-nowrap text-xs text-emerald-700 hover:underline"><?= htmlspecialchars($phone) ?></a>
                            <?php endif; ?>
                            <?php if ($email === '' && $phone === ''): ?>
                            <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <?php if ($registered): ?>
                            <span class="block"><?= date('d M Y', $registered) ?></span>
                            <span class="block text-xs text-slate-500"><?= date('h:i A', $registered) ?></span>
                            <?php else: ?>
                            <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3"><?= htmlspecialchars($c['plan_label'] ?? '') ?></td>
                        <td class="px-4 py-3">
                            <?php
                            $status = $c['billing_status'] ?? '—';
                            $statusClass = match ($status) {
                                'Paid' => 'bg-emerald-100 text-emerald-800',
                                'Trial' => 'bg-sky-100 text-sky-800',
                                'Free' => 'bg-slate-100 text-slate-600',
                                'Expired' => 'bg-rose-100 text-rose-800',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            ?>
                            <span class="rounded px-2 py-0.5 text-xs font-medium <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span>
                        </td>
                        <td class="px-4 py-3">₹<?= number_format((float) ($c['mrr_inr'] ?? 0), 0) ?></td>
                        <td class="px-4 py-3">
                            <?php if (!empty($c['churn_flag'])): ?>
                            <span class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-800" title="<?= htmlspecialchars($c['churn_risk_reason'] ?? '') ?>">
                                <?= htmlspecialchars($c['churn_risk_level'] ?? 'risk') ?>
                            </span>
                            <?php else: ?>
                            <span class="text-slate-400">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 space-x-3 whitespace-nowrap">
                            <a href="/admin/clinics/<?= (int) ($c['id'] ?? 0) ?>" class="text-slate-700 hover:underline">Manage</a>
                            <form method="post" action="/admin/impersonate" class="inline">
                                <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf ?? '') ?>">
                                <input type="hidden" name="clinic_id" value="<?= (int) ($c['id'] ?? 0) ?>">
                                <button type="submit" class="text-emerald-700 hover:underline">Impersonate</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
