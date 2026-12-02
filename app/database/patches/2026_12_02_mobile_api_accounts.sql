-- =====================================================================
-- Mobile API: account deletion requests + "block this person" in comments.
-- Run after 2026_12_01_wellness_hub_phase5.sql. Safe to run more than once.
--   phpMyAdmin: select database → Import → this file ONLY.
-- =====================================================================

-- 1. A patient asked to delete their account (app / website page → OTP).
--    The account closes at once. Signing in again before erase_after cancels
--    the request; after that, app/workers/account_erase.php removes the data.
CREATE TABLE IF NOT EXISTS `patient_deletion_requests` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `identity_id`   BIGINT UNSIGNED NOT NULL,                 -- patient_identities.id
    `status`        ENUM('pending','cancelled','erased') NOT NULL DEFAULT 'pending',
    `reason`        VARCHAR(500)    DEFAULT NULL,
    `requested_at`  DATETIME        NOT NULL,
    `erase_after`   DATETIME        NOT NULL,
    `cancelled_at`  DATETIME        DEFAULT NULL,
    `erased_at`     DATETIME        DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_pdr_identity` (`identity_id`, `status`),
    KEY `idx_pdr_due` (`status`, `erase_after`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. "Block this person": hides their comments from the person who blocked them.
CREATE TABLE IF NOT EXISTS `wh_user_blocks` (
    `identity_id`          BIGINT UNSIGNED NOT NULL,          -- who blocked
    `blocked_identity_id`  BIGINT UNSIGNED NOT NULL,          -- whose comments are hidden
    `created_at`           TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`identity_id`, `blocked_identity_id`),
    KEY `idx_whub_blocked` (`blocked_identity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
