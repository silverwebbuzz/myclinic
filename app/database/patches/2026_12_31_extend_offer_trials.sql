-- Christmas Offer extended to 15 Jan 2027: move clinics whose free trial was
-- set by the old offer date (31 Dec 2026) to the new date.
-- Clinics with a paid plan (plan_expires_at set) are not touched.
-- Safe to run more than once.
--
-- 1. See which clinics will change (save this list as your backup):
SELECT id, name, trial_ends_at FROM tenants
 WHERE trial_ends_at = '2026-12-31' AND plan_expires_at IS NULL;

-- 2. Extend them:
UPDATE tenants SET trial_ends_at = '2027-01-15'
 WHERE trial_ends_at = '2026-12-31' AND plan_expires_at IS NULL;

-- 3. Check (expect 0):
SELECT COUNT(*) AS still_old FROM tenants
 WHERE trial_ends_at = '2026-12-31' AND plan_expires_at IS NULL;
