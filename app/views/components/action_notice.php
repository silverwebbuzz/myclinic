<?php
/**
 * Result line for actions whose own page doesn't show one. The action redirects
 * back with a query flag (?requested=1 …); this turns the flag into a sentence
 * at the top of the page. Included by layouts/base.php before the page content.
 *
 * Only list flags the page itself does NOT handle, or the message shows twice.
 * [path pattern, query key, value (null = any), text, isError]
 */
$__notices = [
    ['#^/staff/leaves$#',   'requested',     null, 'Leave request submitted.', false],
    ['#^/staff/leaves$#',   'approved',      null, 'Leave approved.', false],
    ['#^/staff/leaves$#',   'rejected',      null, 'Leave rejected.', false],
    ['#^/analytics$#',      'expense_added', null, 'Expense added.', false],
    ['#^/patients$#',       'message', 'patient_anonymized', 'Patient details anonymised.', false],
    ['#^/patients$#',       'error',   'anonymize_failed',   'Could not anonymise this patient. Nothing was changed.', true],
    ['#^/patients/\d+$#',   'updated',       null, 'Patient details saved.', false],
    ['#^/subscription$#',   'paid',          null, 'Payment received. Thank you! Your plan is active.', false],
    ['#^/subscription$#',   'payment', 'pending', 'We are still confirming your payment. If money was taken from your account, your plan will turn on by itself within a few minutes.', true],
    ['#^/visits/\d+$#',     'unlocked',      null, 'Visit unlocked. You can edit it now.', false],
    ['#^/visits/\d+$#',     'diet_error',    null, 'There is no diet plan saved for this visit yet. Save one first.', true],
];
$__path = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
foreach ($__notices as [$__re, $__key, $__val, $__text, $__isErr]) {
    $__got = $_GET[$__key] ?? null;
    if (!is_string($__got) || $__got === '' || ($__val !== null && $__got !== $__val) || !preg_match($__re, $__path)) {
        continue;
    }
    ?>
    <div class="mb-4 rounded-lg px-3 py-2 text-sm <?= $__isErr ? 'bg-red-50 text-red-800' : 'bg-emerald-50 text-emerald-800' ?>" role="status"><?= htmlspecialchars($__text) ?></div>
    <?php
}
unset($__notices, $__path, $__re, $__key, $__val, $__text, $__isErr, $__got);
