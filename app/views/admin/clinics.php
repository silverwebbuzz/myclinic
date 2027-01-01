<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clinics — Super Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Clinics list: one row per clinic, doctor and contact details stacked in the first column. */
        .ui-card.clx-card { border: 1px solid #dfe7f5; border-radius: 14px; background: #fff; box-shadow: 0 6px 18px rgb(37 99 235 / .07); }
        .clx-card .clx { color: #0b1437; }
        .clx-card .clx thead tr, .clx-card .clx thead th { background: #f0f4fe !important; border-color: #dfe7f5; }
        .clx-card .clx thead th { padding: 12px 10px !important; color: #33415f !important; font-size: 14px !important; font-weight: 600 !important; }
        .clx-card .clx tbody td { padding: 16px 10px; vertical-align: middle; white-space: nowrap; }
        .clx-card .clx tbody tr { border-bottom: 1px solid #e6ecf7; }
        .clx-card .clx tbody tr:last-child { border-bottom: 0; }
        .clx-card .clx tr > :first-child { padding-left: 18px !important; }
        .clx-card .clx tr > :last-child { padding-right: 16px !important; }
        .clx-card .clx td.clx-main { width: 100%; max-width: 0; }
        /* Wide screens: share the spare width between the columns instead of leaving a gap after the contact details. */
        @media (min-width: 1600px) {
            .clx-card .clx td.clx-main { width: 46%; }
            .clx-card .clx tr > :last-child { width: 1%; }
        }
        .clx-name { overflow: hidden; text-overflow: ellipsis; font-size: 16px; font-weight: 700; line-height: 1.35; }
        .clx-doc { overflow: hidden; text-overflow: ellipsis; color: #4b5a78; font-size: 13.5px; line-height: 1.5; }
        .clx-meta { display: flex; align-items: center; margin-top: 5px; color: #4b5a78; font-size: 13px; line-height: 20px; }
        .clx-meta > * { display: flex; align-items: center; gap: 6px; min-width: 0; }
        .clx-meta > * + * { margin-left: 11px; padding-left: 12px; border-left: 1px solid #d5deee; }
        .clx-meta svg { flex: none; width: 16px; height: 16px; }
        .clx-meta a:hover { text-decoration: underline; }
        .clx-meta .clx-t { overflow: hidden; text-overflow: ellipsis; }
        .clx-meta .clx-loc { flex: none; max-width: 45%; }
        .clx-meta .clx-phone { flex: none; color: #0a9a5b; font-weight: 500; }
        .clx-card .clx td.clx-reg { position: relative; padding-left: 22px; }
        .clx-card .clx td.clx-reg::before { content: ""; position: absolute; left: 0; top: 16px; bottom: 16px; width: 1px; background: #dfe7f5; }
        .clx-card .clx th.clx-reg-h { padding-left: 22px !important; }
        .clx-date { display: flex; gap: 10px; font-size: 14px; font-weight: 500; line-height: 20px; }
        .clx-date svg { flex: none; width: 18px; height: 18px; color: #4b5a78; }
        .clx-date small { display: block; color: #5b6a88; font-size: 13px; font-weight: 400; }
        .clx-pill { display: inline-flex; align-items: center; height: 30px; padding: 0 9px; border-radius: 7px; font-size: 13px; font-weight: 600; }
        .clx-plan { border: 1px solid #e3e9fb; background: #eff3fe; }
        .clx-trial { background: #e0edff; color: #1554e0; }
        .clx-paid { background: #dcfce9; color: #047857; }
        .clx-expired { background: #ffe4e6; color: #be123c; }
        .clx-free { background: #f1f5f9; color: #475569; }
        .clx-churn { display: flex; width: max-content; height: 22px; margin-top: 5px; font-size: 12px; background: #fef3c7; color: #b45309; }
        .clx-mrr { font-size: 14px; font-weight: 600; }
        .clx-acts { display: flex; align-items: center; gap: 12px; }
        .clx-card .clx .clx-acts .clx-btn.clx-btn { display: inline-flex; align-items: center; height: 34px; margin: 0; padding: 0 14px; border: 1px solid #dbe2ef; border-radius: 9px; background: #fff; color: #0b1437; font-size: 13px; font-weight: 600; box-shadow: 0 1px 3px rgb(15 23 42 / .1); }
        .clx-card .clx .clx-acts .clx-btn.clx-btn:hover { background: #f5f8ff; }
        .clx-card .clx .clx-acts .clx-btn.clx-imp { padding: 0 9px; border-color: #c5ecd7; background: #f1fdf6; color: #0a8a50; box-shadow: none; }
        .clx-card .clx .clx-acts .clx-btn.clx-imp:hover { background: #dff9ea; }
        /* Laptop: let the contact details wrap instead of cutting the email. */
        @media (max-width: 1599px) {
            .clx-meta { flex-wrap: wrap; gap: 2px 16px; }
            .clx-meta > * + * { margin-left: 0; padding-left: 0; border-left: 0; }
            .clx-meta > * { max-width: 100%; }
            .clx-meta .clx-loc { max-width: 100%; }
        }
        /* Tablet and phone: each clinic becomes a card, no sideways scrolling. */
        @media (max-width: 1199px) {
            .clx-card .clx, .clx-card .clx tbody { display: block; }
            .clx-card .clx thead { display: none; }
            .clx-card .clx tbody tr { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 18px; padding: 16px; }
            .clx-card .clx tbody tr > td:nth-child(n) { display: block; width: auto; padding: 0 !important; }
            .clx-card .clx tbody tr > td.clx-main { flex: 0 0 100%; width: 100%; max-width: 100%; }
            .clx-card .clx tbody tr > td[colspan]:nth-child(n) { flex: 1; padding: 20px 0 !important; }
            .clx-card .clx td.clx-reg::before { display: none; }
            .clx-card .clx td.clx-mrr::before { content: "MRR "; color: #5b6a88; font-size: 13px; font-weight: 400; }
            .clx-card .clx tbody tr > td:last-child:not([colspan]) { margin-left: auto; }
            .clx-name, .clx-doc { white-space: normal; overflow-wrap: anywhere; }
            .clx-churn { display: inline-flex; margin: 0 0 0 4px; }
        }
        @media (max-width: 640px) {
            .clx-card .clx tbody tr { gap: 12px; padding: 14px; }
            .clx-card .clx tbody tr > td.clx-reg { flex: 0 0 100%; }
            .clx-date small { display: inline; margin-left: 6px; }
            .clx-meta { flex-direction: column; align-items: flex-start; gap: 4px; }
            .clx-card .clx tbody tr > td:last-child:not([colspan]) { flex: 0 0 100%; }
            .clx-acts > * { flex: 1 1 0; }
            .clx-card .clx .clx-acts .clx-btn.clx-btn { width: 100%; height: 40px; justify-content: center; }
        }
    </style>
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
        <div class="mt-4 overflow-x-auto ui-card clx-card">
            <table data-filter="Plan,Status,churn:Churn,state:State,city:City" class="clx w-full text-left">
                <thead>
                    <tr>
                        <th>Clinic &amp; Doctor</th>
                        <th class="clx-reg-h">Registered</th>
                        <th>Plan</th>
                        <th>Status</th>
                        <th>MRR</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clinics as $c): ?>
                    <?php
                    $email = (string) ($c['contact_email'] ?? '');
                    $phone = (string) ($c['contact_phone'] ?? '');
                    $phoneLabel = preg_match('/^(?:\+?91)?([6-9]\d{4})(\d{5})$/', (string) preg_replace('/[\s-]+/', '', $phone), $m)
                        ? '+91 ' . $m[1] . ' ' . $m[2]
                        : $phone;
                    $registered = !empty($c['created_at']) ? strtotime((string) $c['created_at']) : false;
                    $docs = $c['doctor_names'] ?? [];
                    $location = implode(', ', array_filter([(string) ($c['city'] ?? ''), (string) ($c['state'] ?? '')]));
                    $churn = !empty($c['churn_flag']) ? (string) ($c['churn_risk_level'] ?? 'risk') : '';
                    $status = (string) ($c['billing_status'] ?? '—');
                    $statusClass = match ($status) {
                        'Paid' => 'clx-paid',
                        'Trial' => 'clx-trial',
                        'Expired' => 'clx-expired',
                        default => 'clx-free',
                    };
                    ?>
                    <tr data-f-state="<?= htmlspecialchars((string) ($c['state'] ?? '')) ?>" data-f-city="<?= htmlspecialchars((string) ($c['city'] ?? '')) ?>" data-f-churn="<?= htmlspecialchars($churn !== '' ? $churn : '—') ?>">
                        <td class="clx-main">
                            <div class="clx-name" title="<?= htmlspecialchars((string) ($c['name'] ?? '')) ?>"><?= htmlspecialchars((string) ($c['name'] ?? '')) ?></div>
                            <?php /* Not shown, but keeps the list searchable by slug. */ ?>
                            <span class="sr-only"><?= htmlspecialchars((string) ($c['slug'] ?? '')) ?></span>
                            <?php if ($docs): ?>
                            <div class="clx-doc" title="<?= htmlspecialchars(implode(', ', $docs)) ?>"><?= htmlspecialchars((string) $docs[0]) ?><?= count($docs) > 1 ? ' +' . (count($docs) - 1) . ' more' : '' ?></div>
                            <?php endif; ?>
                            <div class="clx-meta">
                                <?php if ($location !== ''): ?>
                                <span class="clx-loc" title="<?= htmlspecialchars($location) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12s-8-7-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg><span class="clx-t"><?= htmlspecialchars($location) ?></span></span>
                                <?php endif; ?>
                                <?php if ($email !== ''): ?>
                                <a href="mailto:<?= htmlspecialchars($email) ?>" title="<?= htmlspecialchars($email) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 7L22 7"/></svg><span class="clx-t"><?= htmlspecialchars($email) ?></span></a>
                                <?php endif; ?>
                                <?php if ($phone !== ''): ?>
                                <a href="tel:<?= htmlspecialchars($phone) ?>" class="clx-phone"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.5 2.8.7a2 2 0 0 1 1.7 2z"/></svg><?= htmlspecialchars($phoneLabel) ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="clx-reg">
                            <?php if ($registered): ?>
                            <div class="clx-date"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg><span><?= date('d M Y', $registered) ?><small><?= date('h:i A', $registered) ?></small></span></div>
                            <?php else: ?>
                            —
                            <?php endif; ?>
                        </td>
                        <td data-f="<?= htmlspecialchars((string) ($c['plan_label'] ?? '')) ?>"><span class="clx-pill clx-plan"><?= htmlspecialchars((string) preg_replace('/\s+plan$/i', '', (string) ($c['plan_label'] ?? ''))) ?></span></td>
                        <td data-f="<?= htmlspecialchars($status) ?>">
                            <span class="clx-pill <?= $statusClass ?>"><?= htmlspecialchars($status) ?></span>
                            <?php if ($churn !== ''): ?>
                            <span class="clx-pill clx-churn" title="<?= htmlspecialchars('Churn risk: ' . ($c['churn_risk_reason'] ?? '')) ?>"><?= htmlspecialchars($churn) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="clx-mrr">₹<?= number_format((float) ($c['mrr_inr'] ?? 0), 0) ?></td>
                        <td>
                            <div class="clx-acts">
                                <a href="/admin/clinics/<?= (int) ($c['id'] ?? 0) ?>" class="clx-btn">Manage</a>
                                <form method="post" action="/admin/impersonate">
                                    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf ?? '') ?>">
                                    <input type="hidden" name="clinic_id" value="<?= (int) ($c['id'] ?? 0) ?>">
                                    <button type="submit" class="clx-btn clx-imp">Impersonate</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
