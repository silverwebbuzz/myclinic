<?php
// =====================================================================
// api/locations.php — autocomplete for the location search box.
//
// Old behavior: ship all distinct areas/cities/states (~2,200 rows) in
// the page payload, filter client-side. Doesn't scale.
//
// New behavior: query as the user types. Returns 8 best matches across
// areas, cities, states. Cached by CloudFlare for 5 minutes per query.
//
//   GET /api/locations?q=ban&country=IN
//
// Returns:
//   { ok: true, items: [
//       { type: "AREA",  label: "Bandra",    sub: "Mumbai, Maharashtra",
//         value: { area: "Bandra", city: "Mumbai", state: "Maharashtra", country: "IN" },
//         flag: "🇮🇳" },
//       ...
//     ] }
// =====================================================================

declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');   // popular prefixes cache nicely
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../partials/location_search.php';

set_exception_handler(function (Throwable $e) {
    error_log('[api/locations] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'server_error']);
    exit;
});

$db = ecp_db();
if (!$db) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'db_unavailable']);
    exit;
}

echo json_encode([
    'ok'    => true,
    'items' => ecp_location_suggest($db, (string) ($_GET['q'] ?? ''), (string) ($_GET['country'] ?? 'IN')),
], JSON_UNESCAPED_UNICODE);
