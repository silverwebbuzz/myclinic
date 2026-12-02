-- =====================================================================
-- App push notifications (Firebase): devices, settings and the send queue.
-- Run after 2026_12_02_mobile_api_accounts.sql. Safe to run more than once.
--   phpMyAdmin: select database → Import → this file ONLY.
-- Code: partials/app_push.php · sender: app/workers/push_worker.php
-- =====================================================================

-- 1. One row per signed-in app. Only a HASH of the session token is kept, and a
--    device gets nothing once that session ends (logout, deleted account, …).
CREATE TABLE IF NOT EXISTS `app_push_devices` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `identity_id`   BIGINT UNSIGNED NOT NULL,                 -- patient_identities.id
    `session_hash`  BINARY(32)      NOT NULL,                 -- SHA-256 of patient_sessions.id
    `token_hash`    BINARY(32)      NOT NULL,                 -- SHA-256 of fcm_token
    `fcm_token`     VARCHAR(512)    NOT NULL,
    `platform`      ENUM('android','ios') NOT NULL,
    `app_version`   VARCHAR(20)     DEFAULT NULL,
    `created_at`    DATETIME        NOT NULL,
    `updated_at`    DATETIME        NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_apd_session` (`session_hash`),
    UNIQUE KEY `uq_apd_token` (`token_hash`),
    KEY `idx_apd_identity` (`identity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Per-account switches. No row = everything on.
CREATE TABLE IF NOT EXISTS `app_push_prefs` (
    `identity_id`   BIGINT UNSIGNED NOT NULL,
    `appointments`  TINYINT(1)      NOT NULL DEFAULT 1,
    `orders`        TINYINT(1)      NOT NULL DEFAULT 1,
    `updated_at`    DATETIME        NOT NULL,
    PRIMARY KEY (`identity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Queue: one row per notification per device. Rows are removed after 30 days.
CREATE TABLE IF NOT EXISTS `app_push_outbox` (
    `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `device_id`        BIGINT UNSIGNED NOT NULL,              -- app_push_devices.id
    `identity_id`      BIGINT UNSIGNED NOT NULL,
    `category`         VARCHAR(20)     NOT NULL,              -- appointments | orders | test
    `event_key`        VARCHAR(100)    NOT NULL,              -- never sent twice to one device
    `tag`              VARCHAR(60)     NOT NULL,              -- a newer one replaces the older one on screen
    `title`            VARCHAR(100)    NOT NULL,
    `body`             VARCHAR(200)    NOT NULL,
    `data`             VARCHAR(500)    NOT NULL,              -- JSON, all values are strings
    `status`           ENUM('queued','sent','failed','skipped') NOT NULL DEFAULT 'queued',
    `attempts`         TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `next_attempt_at`  DATETIME        NOT NULL,
    `expires_at`       DATETIME        NOT NULL,
    `error`            VARCHAR(200)    DEFAULT NULL,
    `created_at`       DATETIME        NOT NULL,
    `sent_at`          DATETIME        DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_apo_event_device` (`event_key`, `device_id`),
    KEY `idx_apo_due` (`status`, `next_attempt_at`),
    KEY `idx_apo_identity` (`identity_id`),
    KEY `idx_apo_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
