-- Support chat in the doctor panel (bottom-left chat button).
--   channel 'ai'    : doctor <-> eClinic AI (how-to help; no clinic data is sent to the AI)
--   channel 'agent' : doctor <-> eClinicPro team member (from /admin/support-chats)
-- Safe to run more than once.

CREATE TABLE IF NOT EXISTS `support_chats` (
  `id`               BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `clinic_id`        BIGINT UNSIGNED NOT NULL,
  `user_id`          BIGINT UNSIGNED NOT NULL,
  `channel`          ENUM('ai','agent') NOT NULL,
  -- ai: open|closed. agent: waiting (no one joined yet) -> active (agent joined) -> closed
  `status`           ENUM('open','waiting','active','closed') NOT NULL DEFAULT 'open',
  `agent_admin_id`   BIGINT UNSIGNED NULL,
  `agent_name`       VARCHAR(120) NULL,
  `ai_chat_id`       BIGINT UNSIGNED NULL COMMENT 'AI conversation the doctor had just before asking for an agent',
  `requested_at`     DATETIME NULL,
  `joined_at`        DATETIME NULL,
  `closed_at`        DATETIME NULL,
  `closed_by`        ENUM('doctor','agent','system') NULL,
  `last_message_at`  DATETIME NULL,
  `created_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_support_chats_owner` (`clinic_id`, `user_id`, `channel`, `status`),
  KEY `idx_support_chats_queue` (`channel`, `status`, `last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `support_chat_messages` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chat_id`      BIGINT UNSIGNED NOT NULL,
  `sender`       ENUM('doctor','ai','agent','system') NOT NULL,
  `sender_name`  VARCHAR(120) NULL,
  `body`         TEXT NOT NULL,
  `created_at`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_support_chat_messages_chat` (`chat_id`, `id`),
  CONSTRAINT `fk_support_chat_messages_chat` FOREIGN KEY (`chat_id`) REFERENCES `support_chats` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
