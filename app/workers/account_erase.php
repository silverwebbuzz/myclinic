<?php

declare(strict_types=1);

// Cron: once a day, e.g. 4 AM — php workers/account_erase.php
//   (--dry-run lists the accounts that are due and changes nothing)
//
// Erases accounts whose owners asked for deletion (OTP confirmed) and didn't
// sign in again during the 14-day wait. Rules: partials/patient_account.php.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__, 2) . '/partials/patient_account.php';

$db = ecp_db();
if (!$db) {
    fwrite(STDERR, "account_erase: database unavailable\n");
    exit(1);
}
if (!ecp_acc_enabled($db)) {
    echo "patient_deletion_requests missing — run 2026_12_02_mobile_api_accounts.sql\n";
    exit(0);
}

$due = $db->query(
    "SELECT id, identity_id, requested_at FROM patient_deletion_requests
     WHERE status = 'pending' AND erase_after <= NOW() ORDER BY id LIMIT 200"
)->fetchAll(PDO::FETCH_ASSOC);

if (in_array('--dry-run', $argv, true)) {
    foreach ($due as $r) {
        echo 'would erase account #' . $r['identity_id'] . ' (requested ' . date('d M Y, h:i A', strtotime((string) $r['requested_at'])) . ")\n";
    }
    echo count($due) . " due. Nothing was changed.\n";
    exit(0);
}

$done = 0;
foreach ($due as $r) {
    if (ecp_acc_erase($db, (int) $r['id'])) {
        $done++;
    } else {
        fwrite(STDERR, 'account_erase: request #' . $r['id'] . " was not erased (see the error log); it will be tried again tomorrow\n");
    }
}
echo $done . ' of ' . count($due) . " account(s) erased.\n";
exit($done === count($due) ? 0 : 1);
