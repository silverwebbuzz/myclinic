-- =====================================================================
-- Wellness Hub - upcoming free health camps across India (2026-12-16).
--
-- RUN AFTER the Wellness Hub patches. Safe to run more than once
-- (a listing whose slug already exists is skipped).
--
-- 1. Announced camps, each checked against the article linked in its
--    description. The Mumbai camp is left "submitted" because its blood
--    tests are half price, not free: decide in /admin/wellness/events.
-- 2. PMSMA free antenatal check-up day, 9 January 2027: one listing per
--    state / major UT. Cities missing from directory_cities are skipped.
-- =====================================================================
SET NAMES utf8mb4;
SET @desk := (SELECT `id` FROM `wh_creators` WHERE `slug` = 'eclinicpro-desk' LIMIT 1);

-- 1. Announced camps
INSERT INTO `wh_events` (`creator_id`, `kind`, `category_slug`, `title`, `slug`, `summary`, `description`, `start_at`, `end_at`, `mode`, `venue_name`, `address`, `city_name`, `city_slug`, `state`, `map_url`, `fee_amount`, `join_mode`, `contact_name`, `contact_phone`, `audience`, `organised_by`, `status`, `submitted_at`, `reviewed_at`, `published_at`, `review_note`)
SELECT @desk, 'free_camp', 'eye-camp', 'Free eye screening and surgery camp, Chamundipuram', 'free-eye-screening-surgery-camp-chamundipuram-mysore-dec-2026', 'Free eye screening with surgery and lens support, plus free BP, sugar and ECG tests, in Chamundipuram, Mysuru.',
       'A free eye screening and surgery camp organised by Amrutanshu Trust with Spandana Hospital, the District Blindness Control Society and the Mysuru District Mobile Eye Clinic, K.R. Hospital.\n\nAlso announced: free lens, and free blood pressure, sugar and ECG tests.\n\nCall the organiser to register before you go.\n\nSource: Star of Mysore, 15 December 2026 — https://starofmysore.com/free-eye-camp-34/',
       '2026-12-17 10:00:00', '2026-12-17 13:00:00', 'in_person', 'Panchajanya', '#2767, 5th Main, Medarakeri, Chamundipuram', c.`name`, c.`slug`, 'Karnataka',
       'https://www.google.com/maps/search/?api=1&query=Medarakeri+Chamundipuram+Mysuru', 0, 'call', 'Amrutanshu Trust', '+919945270646', 'all', 'Amrutanshu Trust, Mysuru', 'published', NOW(), NOW(), NOW(), NULL
FROM `directory_cities` c
WHERE @desk IS NOT NULL AND c.`country_code` = 'IN' AND c.`slug` = 'mysore'
ON DUPLICATE KEY UPDATE `wh_events`.`id` = `wh_events`.`id`;

INSERT INTO `wh_events` (`creator_id`, `kind`, `category_slug`, `title`, `slug`, `summary`, `description`, `start_at`, `end_at`, `mode`, `venue_name`, `address`, `city_name`, `city_slug`, `state`, `map_url`, `fee_amount`, `join_mode`, `contact_name`, `contact_phone`, `audience`, `organised_by`, `status`, `submitted_at`, `reviewed_at`, `published_at`, `review_note`)
SELECT @desk, 'free_camp', 'eye-camp', 'Free eye surgery camp, Mandi Mohalla', 'free-eye-surgery-camp-mandi-mohalla-mysore-dec-2026', 'Free eye surgery camp with Aravind Eye Hospital, Coimbatore, at Kanti Mallanna Kalyana Mandira, Mysuru.',
       'A free eye surgery camp organised by NJS Charitable Trust with Mysuru Veerashaiva Sajjana Sangha and Aravind Eye Hospital, Coimbatore.\n\nCall the organiser to register before you go.\n\nSource: Star of Mysore, 13 December 2026 — https://starofmysore.com/free-eye-camp-33/',
       '2026-12-20 07:30:00', '2026-12-20 12:30:00', 'in_person', 'Kanti Mallanna Kalyana Mandira', 'Kabir Road, Mandi Mohalla', c.`name`, c.`slug`, 'Karnataka',
       'https://www.google.com/maps/search/?api=1&query=Kanti+Mallanna+Kalyana+Mandira+Mandi+Mohalla+Mysuru', 0, 'call', 'NJS Charitable Trust', '+919448753597', 'all', 'NJS Charitable Trust', 'published', NOW(), NOW(), NOW(), NULL
FROM `directory_cities` c
WHERE @desk IS NOT NULL AND c.`country_code` = 'IN' AND c.`slug` = 'mysore'
ON DUPLICATE KEY UPDATE `wh_events`.`id` = `wh_events`.`id`;

INSERT INTO `wh_events` (`creator_id`, `kind`, `category_slug`, `title`, `slug`, `summary`, `description`, `start_at`, `end_at`, `mode`, `venue_name`, `address`, `city_name`, `city_slug`, `state`, `map_url`, `fee_amount`, `join_mode`, `contact_name`, `contact_phone`, `audience`, `organised_by`, `status`, `submitted_at`, `reviewed_at`, `published_at`, `review_note`)
SELECT @desk, 'free_camp', 'general-checkup', 'Free Ayurveda health check-up and medicine camp', 'free-ayurveda-health-checkup-camp-mysore-dec-2026', 'Free Ayurveda check-up, consultation and medicine distribution, every day till 30 December.',
       'The Government Ayurveda College and Hospital, Mysuru, is holding a free health check-up and treatment camp with medicine distribution every day till 30 December, 9 am to 1 pm.\n\nConsultation covers concerns such as frozen shoulder, skin problems, thyroid, urinary problems and sciatica.\n\nDoctor-wise contact numbers are in the announcement below.\n\nSource: Star of Mysore, 7 December 2026 — https://starofmysore.com/free-ayurveda-camp-4/',
       '2026-12-07 09:00:00', '2026-12-30 13:00:00', 'in_person', 'Government Ayurveda College and Hospital', 'OPD, Room No. 10', c.`name`, c.`slug`, 'Karnataka',
       'https://www.google.com/maps/search/?api=1&query=Government+Ayurveda+College+and+Hospital+Mysuru', 0, 'walk_in', NULL, NULL, 'all', 'Government Ayurveda College and Hospital, Mysuru', 'published', NOW(), NOW(), NOW(), NULL
FROM `directory_cities` c
WHERE @desk IS NOT NULL AND c.`country_code` = 'IN' AND c.`slug` = 'mysore'
ON DUPLICATE KEY UPDATE `wh_events`.`id` = `wh_events`.`id`;

INSERT INTO `wh_events` (`creator_id`, `kind`, `category_slug`, `title`, `slug`, `summary`, `description`, `start_at`, `end_at`, `mode`, `venue_name`, `address`, `city_name`, `city_slug`, `state`, `map_url`, `fee_amount`, `join_mode`, `contact_name`, `contact_phone`, `audience`, `organised_by`, `status`, `submitted_at`, `reviewed_at`, `published_at`, `review_note`)
SELECT @desk, 'free_camp', 'general-checkup', 'Free Ayurveda camp for diabetes, asthma, sciatica and myopia', 'free-ayurveda-camp-diabetes-asthma-sciatica-mysore-dec-2026', 'Free Ayurveda check-up camp for people with diabetes, asthma, sciatica or myopia, every day till 31 December.',
       'The Government Ayurveda College and Hospital, Mysuru, is holding a free health check-up and special treatment camp for diabetes mellitus, bronchial asthma, sciatica and myopia every day till 31 December, 9 am to 4 pm.\n\nDo not stop or change medicines you already take without asking your own doctor.\n\nSource: Star of Mysore, 13 December 2026 — https://starofmysore.com/ayurveda-camps-12/',
       '2026-12-13 09:00:00', '2026-12-31 16:00:00', 'in_person', 'Government Ayurveda College and Hospital', 'OPD, Panchakarma, Room No. 14', c.`name`, c.`slug`, 'Karnataka',
       'https://www.google.com/maps/search/?api=1&query=Government+Ayurveda+College+and+Hospital+Mysuru', 0, 'walk_in', NULL, NULL, 'all', 'Government Ayurveda College and Hospital, Mysuru', 'published', NOW(), NOW(), NOW(), NULL
FROM `directory_cities` c
WHERE @desk IS NOT NULL AND c.`country_code` = 'IN' AND c.`slug` = 'mysore'
ON DUPLICATE KEY UPDATE `wh_events`.`id` = `wh_events`.`id`;

INSERT INTO `wh_events` (`creator_id`, `kind`, `category_slug`, `title`, `slug`, `summary`, `description`, `start_at`, `end_at`, `mode`, `venue_name`, `address`, `city_name`, `city_slug`, `state`, `map_url`, `fee_amount`, `join_mode`, `contact_name`, `contact_phone`, `audience`, `organised_by`, `status`, `submitted_at`, `reviewed_at`, `published_at`, `review_note`)
SELECT @desk, 'free_camp', 'general-checkup', 'Free medical camp, Matunga East', 'free-medical-camp-matunga-mumbai-dec-2026', 'General physician, orthopaedic, eye, child health and gynaecology consultations at Kerala Bhavanam, Matunga East.',
       'The Bombay Keraleeya Samaj is organising a free medical camp for the public with general physician, orthopaedic, eye, paediatric and gynaecology consultations.\n\nBlood tests are not free: they are offered at a 50 per cent concession.\n\nRegister with the organiser by 25 December 2026.\n\nSource: Kerala In Mumbai, 11 December 2026 — http://keralainmumbai.com/2026/12/11/bombay-keraleya-samaj-to-organise-free-medical-camp-in-matunga-on-december-27/',
       '2026-12-27 10:00:00', '2026-12-27 16:00:00', 'in_person', 'Kerala Bhavanam', '16-A, K. A. Subramaniam Road, Matunga (East)', c.`name`, c.`slug`, 'Maharashtra',
       'https://www.google.com/maps/search/?api=1&query=Kerala+Bhavanam+Matunga+East+Mumbai', 0, 'call', 'Bombay Keraleeya Samaj', '+918369349828', 'all', 'The Bombay Keraleeya Samaj', 'submitted', NOW(), NULL, NULL, 'Consultations are free but blood tests are charged at 50%. Our free-camp rule says no fee of any kind: decide whether to publish.'
FROM `directory_cities` c
WHERE @desk IS NOT NULL AND c.`country_code` = 'IN' AND c.`slug` = 'mumbai'
ON DUPLICATE KEY UPDATE `wh_events`.`id` = `wh_events`.`id`;

-- 2. PMSMA day, 9 January 2027 (alias slugs cover either spelling in directory_cities)
INSERT INTO `wh_events` (`creator_id`, `kind`, `category_slug`, `title`, `slug`, `summary`, `description`, `start_at`, `end_at`, `mode`, `venue_name`, `address`, `city_name`, `city_slug`, `state`, `map_url`, `fee_amount`, `join_mode`, `contact_name`, `contact_phone`, `audience`, `organised_by`, `status`, `submitted_at`, `reviewed_at`, `published_at`, `review_note`)
SELECT @desk, 'free_camp', 'womens-health', CONCAT('Free pregnancy check-up day (PMSMA) in ', c.`name`),
       CONCAT('free-antenatal-checkup-pmsma-', x.k, '-jan-2027'),
       CONCAT('Free antenatal check-up for pregnant women at designated government health facilities in ', c.`name`, ' on 9 January.'),
       'Under the Pradhan Mantri Surakshit Matritva Abhiyan (PMSMA), women in the 2nd and 3rd trimester of pregnancy can get a free antenatal check-up on the 9th of every month at designated government health facilities (PHCs, CHCs, district hospitals and urban health facilities), including investigations and medicines.\n\nWhat to carry: your Mother & Child Protection (MCP) card and any earlier reports.\n\n9 January 2027 is a second Saturday and timings differ between centres, so confirm the date and time with your nearest government health facility before you go.\n\nSource: Ministry of Health & Family Welfare — https://pmsma.mohfw.gov.in/about-scheme/',
       '2027-01-09 09:00:00', '2027-01-09 16:00:00', 'in_person', 'Government hospitals, CHCs and PHCs',
       CONCAT('Designated government health facilities in ', c.`name`), c.`name`, c.`slug`, x.st,
       CONCAT('https://www.google.com/maps/search/?api=1&query=government+hospital+in+', REPLACE(c.`name`, ' ', '+'), '+', REPLACE(x.st, ' ', '+')),
       0, 'walk_in', NULL, NULL, 'women', 'Ministry of Health & Family Welfare — PMSMA', 'published', NOW(), NOW(), NOW(), NULL
FROM (
    SELECT 'ahmedabad' AS k, 'ahmedabad' AS s, 'Gujarat' AS st UNION ALL
    SELECT 'mumbai', 'mumbai', 'Maharashtra' UNION ALL
    SELECT 'delhi', 'delhi', 'Delhi' UNION ALL
    SELECT 'delhi', 'new-delhi', 'Delhi' UNION ALL
    SELECT 'bengaluru', 'bengaluru', 'Karnataka' UNION ALL
    SELECT 'bengaluru', 'bangalore', 'Karnataka' UNION ALL
    SELECT 'chennai', 'chennai', 'Tamil Nadu' UNION ALL
    SELECT 'hyderabad', 'hyderabad', 'Telangana' UNION ALL
    SELECT 'visakhapatnam', 'visakhapatnam', 'Andhra Pradesh' UNION ALL
    SELECT 'thiruvananthapuram', 'thiruvananthapuram', 'Kerala' UNION ALL
    SELECT 'kolkata', 'kolkata', 'West Bengal' UNION ALL
    SELECT 'bhubaneswar', 'bhubaneswar', 'Odisha' UNION ALL
    SELECT 'patna', 'patna', 'Bihar' UNION ALL
    SELECT 'ranchi', 'ranchi', 'Jharkhand' UNION ALL
    SELECT 'lucknow', 'lucknow', 'Uttar Pradesh' UNION ALL
    SELECT 'dehradun', 'dehradun', 'Uttarakhand' UNION ALL
    SELECT 'jaipur', 'jaipur', 'Rajasthan' UNION ALL
    SELECT 'bhopal', 'bhopal', 'Madhya Pradesh' UNION ALL
    SELECT 'raipur', 'raipur', 'Chhattisgarh' UNION ALL
    SELECT 'chandigarh', 'chandigarh', 'Chandigarh' UNION ALL
    SELECT 'ludhiana', 'ludhiana', 'Punjab' UNION ALL
    SELECT 'gurgaon', 'gurgaon', 'Haryana' UNION ALL
    SELECT 'gurgaon', 'gurugram', 'Haryana' UNION ALL
    SELECT 'shimla', 'shimla', 'Himachal Pradesh' UNION ALL
    SELECT 'jammu', 'jammu', 'Jammu and Kashmir' UNION ALL
    SELECT 'panaji', 'panaji', 'Goa' UNION ALL
    SELECT 'guwahati', 'guwahati', 'Assam' UNION ALL
    SELECT 'agartala', 'agartala', 'Tripura' UNION ALL
    SELECT 'shillong', 'shillong', 'Meghalaya' UNION ALL
    SELECT 'imphal', 'imphal', 'Manipur' UNION ALL
    SELECT 'aizawl', 'aizawl', 'Mizoram' UNION ALL
    SELECT 'kohima', 'kohima', 'Nagaland' UNION ALL
    SELECT 'itanagar', 'itanagar', 'Arunachal Pradesh' UNION ALL
    SELECT 'gangtok', 'gangtok', 'Sikkim' UNION ALL
    SELECT 'leh', 'leh', 'Ladakh' UNION ALL
    SELECT 'puducherry', 'puducherry', 'Puducherry' UNION ALL
    SELECT 'puducherry', 'pondicherry', 'Puducherry'
) x
JOIN `directory_cities` c ON c.`slug` = x.s COLLATE utf8mb4_general_ci AND c.`country_code` = 'IN'
WHERE @desk IS NOT NULL
ON DUPLICATE KEY UPDATE `wh_events`.`id` = `wh_events`.`id`;

-- Then refresh the sitemap: php workers/sitemap_build.php
