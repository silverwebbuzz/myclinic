<?php
// =====================================================================
// partials/patient_account.php — close and delete a patient account.
//
// Required by Google Play and the App Store for any app with sign-up.
//
//   1. The patient confirms with an OTP → the account closes at once: every
//      device is signed out, camp alerts stop and any Health Creator profile
//      (with its posts) is hidden.
//   2. Signing in within ECP_ACC_GRACE_DAYS cancels the request.
//   3. After that, app/workers/account_erase.php (daily cron) erases the data.
//
// Kept on purpose: clinic records (they belong to the clinic; only the link to
// this account is removed), store orders / payments / invoices (tax law),
// and Workforce Health records (the employer's legal record).
//
// Table: app/database/patches/2026_12_02_mobile_api_accounts.sql
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/db.php';

const ECP_ACC_GRACE_DAYS = 14;
const ECP_ACC_CREATOR_NOTE = 'Closed: account deletion requested by the creator';

/** What the app shows before someone confirms. */
const ECP_ACC_DELETED = [
    'Your profile, photo, address, emergency contact and medical notes',
    'Family profiles saved in your account',
    'Prescriptions and lab reports saved in your account, including the files',
    'Saved doctors, posts, camps, events and store products',
    'Your comments and questions, and your camp alerts',
    'Your app notification settings and device details',
    'Saved delivery addresses and your cart',
    'Your Health Creator profile and documents, if you have one (your posts are taken down)',
];
const ECP_ACC_KEPT = [
    'Records kept by clinics you visited. They belong to the clinic, so please ask the clinic about them.',
    'Store and lab orders, payments and invoices, which tax law requires us to keep',
    'Work health records, which your employer is legally required to keep',
];

function ecp_acc_enabled(PDO $db): bool
{
    static $on = null;
    if ($on === null) {
        try {
            $on = $db->query("SHOW TABLES LIKE 'patient_deletion_requests'")->fetchColumn() !== false;
        } catch (Throwable $e) {
            $on = false;
        }
    }

    return $on;
}

/**
 * Things the person should know first. They never block the request.
 *
 * @return list<string>
 */
function ecp_acc_warnings(PDO $db, int $identityId): array
{
    $count = static function (string $sql) use ($db, $identityId): int {
        try {
            $st = $db->prepare($sql);
            $st->execute(['i' => $identityId]);

            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            return 0;   // module not installed on this server
        }
    };
    $out = [];
    if ($count("SELECT COUNT(*) FROM store_orders WHERE identity_id = :i AND status IN ('paid','partially_shipped','shipped','partially_delivered')") > 0) {
        $out[] = 'You have store orders on the way. They will still be delivered, but you won’t be able to track or return them in the app.';
    }
    if ($count("SELECT COUNT(*) FROM appointments a JOIN patients p ON p.id = a.patient_id WHERE p.identity_id = :i AND a.scheduled_at > NOW() AND a.status IN ('scheduled','confirmed')") > 0) {
        $out[] = 'You have upcoming appointments. They are not cancelled, so please call the clinic if you can’t go.';
    }
    if ($count("SELECT COUNT(*) FROM wh_creators WHERE identity_id = :i AND status = 'active'") > 0) {
        $out[] = 'Your Health Creator profile and posts will be taken down, and unused post credits will be lost.';
    }
    $out[] = 'Any eClinicPro Points you have will be lost.';

    return $out;
}

/**
 * Close the account now and schedule the erase. The caller has already checked the OTP.
 *
 * @return array{ok:bool, error?:string, erase_after?:string}
 */
function ecp_acc_request_deletion(int $identityId, string $reason): array
{
    $db = ecp_db();
    if (!$db || $identityId <= 0 || !ecp_acc_enabled($db)) {
        return ['ok' => false, 'error' => 'not_available'];
    }
    $now = date('Y-m-d H:i:s');
    $eraseAfter = date('Y-m-d H:i:s', strtotime('+' . ECP_ACC_GRACE_DAYS . ' days'));
    $reason = mb_substr(trim($reason), 0, 500);

    $db->beginTransaction();
    try {
        $close = $db->prepare('UPDATE patient_identities SET is_active = 0 WHERE id = :id AND is_active = 1');
        $close->execute(['id' => $identityId]);
        if ($close->rowCount() !== 1) {
            $db->rollBack();

            return ['ok' => false, 'error' => 'not_found'];   // closed already, e.g. a double tap
        }
        $db->prepare(
            "INSERT INTO patient_deletion_requests (identity_id, status, reason, requested_at, erase_after)
             VALUES (:i, 'pending', :r, :now, :after)"
        )->execute(['i' => $identityId, 'r' => $reason !== '' ? $reason : null, 'now' => $now, 'after' => $eraseAfter]);
        $db->prepare('DELETE FROM patient_sessions WHERE identity_id = :i')->execute(['i' => $identityId]);
        ecp_acc_run($db, 'DELETE FROM app_push_devices WHERE identity_id = :i', ['i' => $identityId]);
        ecp_acc_run($db, 'UPDATE wh_camp_alerts SET is_active = 0 WHERE identity_id = :i', ['i' => $identityId]);
        // Hide the creator profile and its posts, only if admin hasn't already suspended it.
        ecp_acc_run($db,
            "UPDATE health_tip_contributors c JOIN wh_creators w ON w.legacy_contributor_id = c.id
             SET c.status = 'suspended' WHERE w.identity_id = :i AND w.status = 'active'", ['i' => $identityId]);
        ecp_acc_run($db, "UPDATE wh_creators SET status = 'suspended', status_reason = :n WHERE identity_id = :i AND status = 'active'",
            ['n' => ECP_ACC_CREATOR_NOTE, 'i' => $identityId]);
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        error_log('[account delete] ' . $e->getMessage());

        return ['ok' => false, 'error' => 'server_error'];
    }

    return ['ok' => true, 'erase_after' => $eraseAfter];
}

/**
 * Signing in (OTP already checked) during the waiting period cancels the request.
 * False = nothing to cancel, so the account stays closed. Camp alerts stay off.
 */
function ecp_acc_cancel_deletion(int $identityId): bool
{
    $db = ecp_db();
    if (!$db || !ecp_acc_enabled($db)) {
        return false;
    }
    $db->beginTransaction();
    try {
        // Locks the same row the erase job locks, so the two can never overlap.
        $st = $db->prepare(
            "UPDATE patient_deletion_requests SET status = 'cancelled', cancelled_at = NOW()
             WHERE identity_id = :i AND status = 'pending' AND erase_after > NOW()"
        );
        $st->execute(['i' => $identityId]);
        if ($st->rowCount() < 1) {
            $db->rollBack();

            return false;
        }
        $db->prepare('UPDATE patient_identities SET is_active = 1 WHERE id = :id')->execute(['id' => $identityId]);
        ecp_acc_run($db,
            "UPDATE health_tip_contributors c JOIN wh_creators w ON w.legacy_contributor_id = c.id
             SET c.status = 'active' WHERE w.identity_id = :i AND w.status = 'suspended' AND w.status_reason = :n",
            ['i' => $identityId, 'n' => ECP_ACC_CREATOR_NOTE]);
        ecp_acc_run($db,
            "UPDATE wh_creators SET status = 'active', status_reason = NULL
             WHERE identity_id = :i AND status = 'suspended' AND status_reason = :n",
            ['i' => $identityId, 'n' => ECP_ACC_CREATOR_NOTE]);
        $db->commit();

        return true;
    } catch (Throwable $e) {
        $db->rollBack();
        error_log('[account restore] ' . $e->getMessage());

        return false;
    }
}

/**
 * Erase one account whose waiting period is over (called by the daily job only).
 * Safe to run again: files go first, then everything else in one transaction.
 */
function ecp_acc_erase(PDO $db, int $requestId): bool
{
    $db->beginTransaction();
    try {
        $st = $db->prepare(
            "SELECT r.identity_id, pi.phone
               FROM patient_deletion_requests r JOIN patient_identities pi ON pi.id = r.identity_id
              WHERE r.id = :id AND r.status = 'pending' AND r.erase_after <= NOW() AND pi.is_active = 0
              FOR UPDATE"
        );
        $st->execute(['id' => $requestId]);
        $req = $st->fetch(PDO::FETCH_ASSOC);
        if (!$req) {
            $db->rollBack();

            return false;
        }
        $id = (int) $req['identity_id'];
        $phone = (string) $req['phone'];
        $i = ['i' => $id];

        // Files (never web-readable). If one can't be removed, stop and retry tomorrow.
        $root = dirname(__DIR__) . '/storage/';
        $dirs = ['patient_rx/' . $id, 'patient_labs/' . $id, 'patient_photos/' . $id];
        $creator = ecp_acc_row($db, 'SELECT id, legacy_contributor_id FROM wh_creators WHERE identity_id = :i', $i);
        $files = [];
        if ($creator) {
            $dirs[] = 'health_tips/creators/' . (int) $creator['id'];
            foreach (ecp_acc_rows($db, 'SELECT file_path FROM wh_creator_documents WHERE creator_id = :c', ['c' => (int) $creator['id']]) as $d) {
                $files[] = 'wellness_docs/' . ltrim((string) $d['file_path'], '/');
            }
        }
        foreach ($dirs as $d) {
            if (!ecp_acc_remove_dir($root . $d)) {
                throw new RuntimeException('could not remove storage/' . $d);
            }
        }
        $docsRoot = realpath($root . 'wellness_docs');
        foreach ($files as $f) {
            $abs = realpath($root . $f);
            if ($abs !== false && $docsRoot !== false && str_starts_with($abs, $docsRoot . DIRECTORY_SEPARATOR) && !@unlink($abs)) {
                throw new RuntimeException('could not remove storage/' . $f);
            }
        }

        foreach ([
            'DELETE FROM patient_prescriptions WHERE owner_identity_id = :i',
            'DELETE FROM patient_lab_reports WHERE owner_identity_id = :i',
            'DELETE FROM patient_wishlist WHERE identity_id = :i',
            'DELETE FROM health_tip_saves WHERE identity_id = :i',
            'DELETE FROM wh_saves WHERE identity_id = :i',
            'DELETE s FROM wh_camp_alert_sent s JOIN wh_camp_alerts a ON a.id = s.alert_id WHERE a.identity_id = :i',
            'DELETE FROM wh_camp_alerts WHERE identity_id = :i',
            'DELETE FROM wh_comment_reports WHERE identity_id = :i',
            "UPDATE wh_comments SET status = 'deleted', body = '' WHERE identity_id = :i",
            'UPDATE wh_item_reports SET identity_id = NULL, ip = NULL WHERE identity_id = :i',
            'DELETE FROM wh_user_blocks WHERE identity_id = :i',
            'DELETE FROM wh_user_blocks WHERE blocked_identity_id = :i',
            'DELETE FROM store_wishlist WHERE identity_id = :i',
            'DELETE FROM store_addresses WHERE identity_id = :i',
            'DELETE ci FROM store_cart_items ci JOIN store_carts c ON c.id = ci.cart_id WHERE c.identity_id = :i',
            'DELETE FROM store_carts WHERE identity_id = :i',
            "UPDATE store_referral_codes SET code = CONCAT('ECPX-', identity_id) WHERE identity_id = :i",   // the code contains their name
            'UPDATE store_affiliate_clicks SET identity_id = NULL WHERE identity_id = :i',
            'DELETE FROM messaging_consent WHERE patient_identity_id = :i',
            'UPDATE directory_leads SET reason = NULL, ip = NULL, user_agent = NULL WHERE patient_identity_id = :i',
            // Anonymised, not deleted: deleting would cascade into the clinics' own records.
            "UPDATE family_member_identities SET name = 'Deleted', dob = NULL, gender = NULL, blood_group = NULL, abha_id = NULL, is_active = 0 WHERE owner_identity_id = :i",
            'UPDATE patients SET identity_id = NULL WHERE identity_id = :i',
            'DELETE FROM app_push_outbox WHERE identity_id = :i',
            'DELETE FROM app_push_devices WHERE identity_id = :i',
            'DELETE FROM app_push_prefs WHERE identity_id = :i',
            'DELETE FROM patient_sessions WHERE identity_id = :i',
        ] as $sql) {
            ecp_acc_run($db, $sql, $i);
        }
        if ($phone !== '') {
            ecp_acc_run($db, 'DELETE FROM patient_otp_codes WHERE handle = :p', ['p' => $phone]);
            foreach (['profile_change', 'account_delete'] as $purpose) {
                ecp_acc_run($db, 'DELETE FROM patient_otp_codes WHERE handle = :p', ['p' => $purpose . ':' . $id . ':' . $phone]);
            }
            ecp_acc_run($db, 'DELETE FROM patient_otp_rate_limits WHERE phone = :p', ['p' => $phone]);
        }

        if ($creator) {
            ecp_acc_run($db, 'DELETE FROM wh_creator_documents WHERE creator_id = :c', ['c' => (int) $creator['id']]);
            ecp_acc_wipe_row($db, 'wh_creators', (int) $creator['id'], ['identity_id', 'legacy_contributor_id', 'gstin'],
                ['display_name' => 'Deleted creator', 'slug' => 'deleted-' . (int) $creator['id'], 'status' => 'suspended', 'verify_status' => 'none']);
        }
        $contributor = ecp_acc_row($db, 'SELECT id FROM health_tip_contributors WHERE identity_id = :i', $i);
        if ($contributor) {
            ecp_acc_wipe_row($db, 'health_tip_contributors', (int) $contributor['id'], [],
                ['display_name' => 'Deleted creator', 'slug' => 'deleted-' . (int) $contributor['id'], 'status' => 'suspended']);
        }

        // Clears every optional column, including any added later. The empty row stays
        // because orders and invoices point at it. The phone and email become free to use again.
        ecp_acc_wipe_row($db, 'patient_identities', $id, ['address_country'], ['name' => 'Deleted user', 'is_active' => 0]);

        $db->prepare("UPDATE patient_deletion_requests SET status = 'erased', erased_at = NOW(), reason = NULL WHERE id = :id")
           ->execute(['id' => $requestId]);
        $db->commit();

        return true;
    } catch (Throwable $e) {
        $db->rollBack();
        error_log('[account erase] request ' . $requestId . ': ' . $e->getMessage());

        return false;
    }
}

// ---------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------

/** Run one statement. A table or column this server doesn't have is skipped; any other error stops the caller. */
function ecp_acc_run(PDO $db, string $sql, array $params): void
{
    try {
        $db->prepare($sql)->execute($params);
    } catch (PDOException $e) {
        if (!in_array((string) $e->getCode(), ['42S02', '42S22'], true)) {
            throw $e;
        }
        error_log('[account] skipped (not installed here): ' . $e->getMessage());
    }
}

/** @return list<array<string,mixed>> */
function ecp_acc_rows(PDO $db, string $sql, array $params): array
{
    try {
        $st = $db->prepare($sql);
        $st->execute($params);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        if (!in_array((string) $e->getCode(), ['42S02', '42S22'], true)) {
            throw $e;
        }

        return [];
    }
}

/** @return array<string,mixed>|null */
function ecp_acc_row(PDO $db, string $sql, array $params): ?array
{
    return ecp_acc_rows($db, $sql, $params)[0] ?? null;
}

/**
 * Set every optional (NULL-able) column of one row to NULL, except $keep, and apply $set.
 * Table and column names come from our code and the database, never from a request.
 *
 * @param list<string>         $keep
 * @param array<string,mixed>  $set
 */
function ecp_acc_wipe_row(PDO $db, string $table, int $id, array $keep, array $set): void
{
    $keep = array_merge($keep, ['id', 'created_at', 'updated_at']);
    $assign = [];
    $params = ['id' => $id];
    foreach ($set as $col => $val) {
        $assign[] = "`$col` = :$col";
        $params[$col] = $val;
    }
    foreach ($db->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $col = (string) $c['Field'];
        if ($c['Null'] === 'YES' && !in_array($col, $keep, true) && !array_key_exists($col, $set)
            && !str_contains(strtoupper((string) ($c['Extra'] ?? '')), 'GENERATED')) {
            $assign[] = "`$col` = NULL";
        }
    }
    $db->prepare("UPDATE `$table` SET " . implode(', ', $assign) . ' WHERE id = :id')->execute($params);
}

/** Delete a folder inside storage/ and everything in it. True when it's gone. */
function ecp_acc_remove_dir(string $dir): bool
{
    if (is_link($dir)) {
        return @unlink($dir);
    }
    if (!is_dir($dir)) {
        return true;
    }
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $path = $dir . '/' . $f;
        if (is_dir($path) && !is_link($path)) {
            if (!ecp_acc_remove_dir($path)) {
                return false;
            }
        } elseif (!@unlink($path)) {
            return false;
        }
    }

    return @rmdir($dir);
}
