-- =====================================================================
-- Fixed public URL for claimed directory listings.
-- Run BEFORE uploading the PHP files. Safe to run more than once.
--   phpMyAdmin: select database → Import → this file ONLY.
--
-- The profile URL is built from the clinic name, so renaming a listing
-- (claim approval, Settings) used to break its old link and QR code.
-- public_path stores the URL (e.g. /jaipur/clinic/abc-clinic) just before
-- the first rename, and the page keeps that address from then on.
-- NULL = never renamed: URL is still built from the name, as before.
-- No existing data is changed.
-- =====================================================================

SET @ddl = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'directory_doctors' AND COLUMN_NAME = 'public_path') = 0,
    'ALTER TABLE `directory_doctors` ADD COLUMN `public_path` VARCHAR(500) CHARACTER SET ascii COLLATE ascii_general_ci NULL DEFAULT NULL',
    'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

SET @ddl = IF(
    (SELECT COUNT(*) FROM information_schema.STATISTICS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'directory_doctors' AND INDEX_NAME = 'idx_dd_public_path') = 0,
    'ALTER TABLE `directory_doctors` ADD KEY `idx_dd_public_path` (`public_path`)',
    'SELECT 1');
PREPARE s FROM @ddl; EXECUTE s; DEALLOCATE PREPARE s;

-- Check: should return one row.
SHOW COLUMNS FROM `directory_doctors` LIKE 'public_path';
