<?php
// =====================================================================
// sitemap.php — auto-generated XML sitemap.
// .htaccess rewrites /sitemap.xml to here.
//
// Includes:
//   - Marketing pages (manual list)
//   - Every (city) and (specialty, city) combo with enough listings
//
// 50,000 URL cap per file is the spec. We're far below that.
// Cache the rendered XML for 6 hours so Googlebot hits don't pound the DB.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/db.php';
require_once __DIR__ . '/partials/seo_slugs.php';
require_once __DIR__ . '/partials/lab_catalog.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=21600');   // 6 hours

$cachePath = __DIR__ . '/storage/cache/sitemap.xml';
$cacheTtl  = 6 * 3600;
if (is_file($cachePath) && (time() - filemtime($cachePath)) < $cacheTtl) {
    readfile($cachePath);
    exit;
}

$base = rtrim(ecp_site_url('/'), '/');
$now  = date('Y-m-d');

ob_start();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// ---- Marketing pages (manual list — keep in sync with what's public) ----
$marketing = [
    ['',                   1.0, 'weekly'],
    ['/find-a-doctor',     0.9, 'daily'],
    ['/for-patients',      0.8, 'monthly'],
    ['/corporate',         0.8, 'monthly'],
    ['/sell-on-eclinicpro', 0.7, 'monthly'],
    ['/clinic-management-software', 0.8, 'monthly'],
    ['/pricing', 0.8, 'monthly'],
    ['/product-tour',      0.7, 'monthly'],
    ['/security',          0.6, 'monthly'],
    ['/customer-stories',  0.7, 'monthly'],
    ['/book-a-demo',       0.7, 'monthly'],
    ['/about',             0.6, 'monthly'],
    ['/contact',           0.5, 'yearly'],
    ['/cervical-cancer',   0.7, 'monthly'],
    ['/store/',            0.6, 'weekly'],
    ['/become-a-partner',  0.5, 'monthly'],
    ['/privacy-policy',    0.3, 'yearly'],
    ['/delete-account',    0.2, 'yearly'],
    ['/terms',             0.3, 'yearly'],
    ['/refund-policy',     0.3, 'yearly'],
    ['/affiliate-disclosure', 0.3, 'yearly'],
    // Specialty landing pages (marketing — distinct from /find-a-doctor SEO city pages)
    ['/gps',               0.7, 'monthly'],
    ['/dentists',          0.7, 'monthly'],
    ['/dermatologists',    0.7, 'monthly'],
    ['/pediatricians',     0.7, 'monthly'],
    ['/homeopathy-clinic-management-software',        0.7, 'monthly'],
    ['/physiotherapists',  0.7, 'monthly'],
    // NOTE: /patient is private (noindex) — excluded from sitemap.
];
foreach ($marketing as [$path, $priority, $changefreq]) {
    // Root must be a fully-qualified URL with trailing slash for Search Console.
    $loc = $path === '' ? "{$base}/" : "{$base}{$path}";
    $pr  = number_format((float) $priority, 1);
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$now}</lastmod>\n";
    echo "    <changefreq>{$changefreq}</changefreq>\n";
    echo "    <priority>{$pr}</priority>\n";
    echo "  </url>\n";
}

// ---- City + (city, specialty) pages from live data ----
$db = ecp_db();
if ($db) {
    try {
        // Cities with enough doctors to be worth indexing.
        $rows = $db->prepare(
            "SELECT city, COUNT(*) AS n
             FROM directory_doctors
             WHERE is_active = 1 AND status = 'OPERATIONAL'
               AND city IS NOT NULL AND city <> ''
             GROUP BY city
             HAVING n >= :min
             ORDER BY n DESC"
        );
        $rows->bindValue(':min', ECP_SEO_MIN_LISTINGS, PDO::PARAM_INT);
        $rows->execute();
        $cities = $rows->fetchAll(PDO::FETCH_ASSOC);

        foreach ($cities as $c) {
            $citySlug = ecp_slug((string) $c['city']);
            if ($citySlug === '') continue;
            $url = "{$base}/find-a-doctor/{$citySlug}";
            echo "  <url>\n";
            echo "    <loc>{$url}</loc>\n";
            echo "    <lastmod>{$now}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.8</priority>\n";  // city pages
            echo "  </url>\n";
        }

        // Specialty-only pages (/find-a-doctor/cardiologist, all of India).
        // These render even when empty, so only list the ones with listings.
        foreach (ecp_specialty_map_safe() as $specSlug => $spec) {
            if (ecp_count_doctors(null, $spec['db']) < ECP_SEO_MIN_LISTINGS) continue;
            echo "  <url>\n";
            echo "    <loc>{$base}/find-a-doctor/{$specSlug}</loc>\n";
            echo "    <lastmod>{$now}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.8</priority>\n";
            echo "  </url>\n";
        }

        // (city, specialty) combos with enough listings.
        $combos = $db->prepare(
            "SELECT city, specialty, COUNT(*) AS n
             FROM directory_doctors
             WHERE is_active = 1 AND status = 'OPERATIONAL'
               AND city IS NOT NULL AND city <> ''
               AND specialty IS NOT NULL AND specialty <> ''
             GROUP BY city, specialty
             HAVING n >= :min"
        );
        $combos->bindValue(':min', ECP_SEO_MIN_LISTINGS, PDO::PARAM_INT);
        $combos->execute();

        foreach ($combos->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $citySlug = ecp_slug((string) $r['city']);
            $specSlug = ecp_slug_for_db_specialty((string) $r['specialty']);
            if (!$citySlug || !$specSlug) continue;

            $url = "{$base}/find-a-doctor/{$specSlug}-in-{$citySlug}";
            echo "  <url>\n";
            echo "    <loc>{$url}</loc>\n";
            echo "    <lastmod>{$now}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.7</priority>\n";
            echo "  </url>\n";
        }
    } catch (Throwable $e) {
        error_log('[sitemap] ' . $e->getMessage());
    }
}

// ---- Lab catalog: hub, category listings, packages/offers & test pages ----
// Every crawlable lab URL so Google indexes "diabetes test", "aarogyam",
// "full body checkup", "vitamin d test price", etc.
// Lab storefront is hidden for now (/lab* 302 → /patient?tab=labbook), so its
// URLs stay out of the sitemap. Set to true when the pages come back.
$ecpLabPagesLive = false;
if ($ecpLabPagesLive && function_exists('ecp_db') && ($labDb = ecp_db())) {
    $emit = static function (string $path, string $priority, string $freq) use ($base, $now): void {
        echo "  <url>\n";
        echo "    <loc>{$base}{$path}</loc>\n";
        echo "    <lastmod>{$now}</lastmod>\n";
        echo "    <changefreq>{$freq}</changefreq>\n";
        echo "    <priority>{$priority}</priority>\n";
        echo "  </url>\n";
    };
    try {
        // Browse hub.
        $emit('/lab/tests', '0.8', 'weekly');

        // Category listings — only categories with >= 3 products, so we don't
        // ship thin-content pages to Google (thin pages hurt SEO). Smaller
        // categories still work if linked, they're just not in the sitemap.
        foreach (ecp_lab_categories(3) as $c) {
            $emit('/lab/category/' . rawurlencode($c['slug']), '0.8', 'weekly');
        }

        // Book-by-symptom listings (curated concern pages; strong patient search).
        foreach (array_keys(ecp_lab_symptom_map()) as $symptomSlug) {
            $emit('/lab/symptom/' . rawurlencode($symptomSlug), '0.7', 'weekly');
        }

        // Every active product: packages/offers → /lab/package, tests → /lab/test.
        $stmt = $labDb->query(
            "SELECT product_type, slug FROM lab_products WHERE is_active = 1 ORDER BY product_type, slug"
        );
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
            $slug = rawurlencode((string) $p['slug']);
            if ($p['product_type'] === 'TEST') {
                $emit('/lab/test/' . $slug, '0.6', 'monthly');
            } else {
                $emit('/lab/package/' . $slug, '0.7', 'weekly');
            }
        }
    } catch (Throwable $e) {
        error_log('[sitemap lab] ' . $e->getMessage());
    }
}

// ---- Wellness Hub (Phase 3): hub, sections, every published post, creator pages.
//      Old /health-tips/* URLs 301 to these, so only the new ones are listed. ----
if (function_exists('ecp_db') && ecp_db()) {
    require_once __DIR__ . '/partials/health_tips.php';
    try {
        $htDb = ecp_db();
        echo "  <url>\n    <loc>{$base}/wellness</loc>\n    <lastmod>{$now}</lastmod>\n    <changefreq>daily</changefreq>\n    <priority>0.8</priority>\n  </url>\n";
        $live = $htDb->query(
            "SELECT DISTINCT t.type FROM health_tips t JOIN health_tip_contributors c ON c.id = t.contributor_id AND c.status = 'active'
             WHERE t.status = 'published' AND t.is_deleted = 0"
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach ($live as $type) {
            if (isset(ECP_HT_TYPES[$type])) {
                echo "  <url>\n    <loc>{$base}" . ecp_ht_section_url((string) $type) . "</loc>\n    <lastmod>{$now}</lastmod>\n    <changefreq>daily</changefreq>\n    <priority>0.7</priority>\n  </url>\n";
            }
        }
        $rows = $htDb->query(
            "SELECT t.type, t.slug, t.updated_at FROM health_tips t
             JOIN health_tip_contributors c ON c.id = t.contributor_id AND c.status = 'active'
             WHERE t.status = 'published' AND t.is_deleted = 0 ORDER BY t.published_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $loc = $base . ecp_ht_post_url($r);
            $mod = date('Y-m-d', strtotime((string) $r['updated_at']));
            echo "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$mod}</lastmod>\n    <changefreq>monthly</changefreq>\n    <priority>0.7</priority>\n  </url>\n";
        }
    } catch (Throwable $e) {
        error_log('[sitemap wellness tips] ' . $e->getMessage());
    }
    try {
        $creators = ecp_db()->query(
            "SELECT w.slug, w.updated_at FROM wh_creators w
             WHERE w.status = 'active' AND (
                 EXISTS (SELECT 1 FROM health_tips t WHERE t.contributor_id = w.legacy_contributor_id AND t.status = 'published' AND t.is_deleted = 0)
              OR EXISTS (SELECT 1 FROM wh_events e WHERE e.creator_id = w.id AND e.status IN ('published','cancelled') AND e.is_deleted = 0))"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($creators as $c) {
            $loc = $base . '/wellness/creators/' . rawurlencode((string) $c['slug']);
            $mod = date('Y-m-d', strtotime((string) $c['updated_at']));
            echo "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$mod}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.6</priority>\n  </url>\n";
        }
    } catch (Throwable $e) {
        error_log('[sitemap wellness creators] ' . $e->getMessage());   // patch not run yet
    }
}

// ---- Wellness Hub camps & events: hubs, city / city+category pages with
//      upcoming listings, and every public listing (ended ones too). ----
if (function_exists('ecp_db') && ecp_db()) {
    try {
        $weDb = ecp_db();
        foreach (['free_camp' => 'camps', 'event' => 'events'] as $weKind => $wePath) {
            echo "  <url>\n    <loc>{$base}/wellness/{$wePath}</loc>\n    <lastmod>{$now}</lastmod>\n    <changefreq>daily</changefreq>\n    <priority>0.8</priority>\n  </url>\n";
            $st = $weDb->prepare(
                "SELECT e.city_slug, e.category_slug FROM wh_events e JOIN wh_creators w ON w.id = e.creator_id
                 WHERE e.kind = :k AND e.status = 'published' AND e.is_deleted = 0 AND w.status = 'active'
                   AND e.end_at >= NOW() AND e.city_slug IS NOT NULL
                 GROUP BY e.city_slug, e.category_slug"
            );
            $st->execute(['k' => $weKind]);
            $weCities = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $weCities[(string) $r['city_slug']] = true;
                $loc = $base . '/wellness/' . $wePath . '/' . rawurlencode((string) $r['city_slug']) . '/' . rawurlencode((string) $r['category_slug']);
                echo "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$now}</lastmod>\n    <changefreq>daily</changefreq>\n    <priority>0.6</priority>\n  </url>\n";
            }
            foreach (array_keys($weCities) as $weCity) {
                $loc = $base . '/wellness/' . $wePath . '/' . rawurlencode($weCity);
                echo "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$now}</lastmod>\n    <changefreq>daily</changefreq>\n    <priority>0.7</priority>\n  </url>\n";
            }
        }
        $rows = $weDb->query(
            "SELECT e.kind, e.slug, e.updated_at FROM wh_events e JOIN wh_creators w ON w.id = e.creator_id
             WHERE e.status IN ('published','cancelled') AND e.is_deleted = 0 AND w.status = 'active' ORDER BY e.start_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $loc = $base . '/wellness/' . ($r['kind'] === 'free_camp' ? 'camp' : 'event') . '/' . rawurlencode((string) $r['slug']);
            $mod = date('Y-m-d', strtotime((string) $r['updated_at']));
            echo "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$mod}</lastmod>\n    <changefreq>weekly</changefreq>\n    <priority>0.6</priority>\n  </url>\n";
        }
    } catch (Throwable $e) {
        error_log('[sitemap wellness] ' . $e->getMessage());   // patch not run yet
    }
}

echo '</urlset>' . "\n";
$xml = ob_get_clean();

// Cache to disk for next time
$cacheDir = __DIR__ . '/storage/cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
@file_put_contents($cachePath, $xml, LOCK_EX);

echo $xml;
