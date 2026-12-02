<?php
// =====================================================================
// partials/location_search.php — location autocomplete (areas, cities, states).
// Shared by api/locations.php (website) and the mobile API. Prefix match, max 8
// results; an empty query returns the cities with the most doctors.
// =====================================================================

declare(strict_types=1);

require_once __DIR__ . '/db.php';

/** @return list<array{type:string,label:string,sub:string,value:array<string,mixed>,flag:string}> */
function ecp_location_suggest(PDO $db, string $q, string $country = 'IN'): array
{
    $q       = trim($q);
    $country = strtoupper(trim($country));

    $q = mb_substr($q, 0, 80);

    $flags = ['IN' => '🇮🇳', 'US' => '🇺🇸', 'GB' => '🇬🇧', 'AE' => '🇦🇪',
              'CA' => '🇨🇦', 'AU' => '🇦🇺', 'SG' => '🇸🇬'];
    $flag  = $flags[$country] ?? '🌐';

    $items = [];

    // Empty query → return a few popular places (top cities by doctor count).
    // This populates the dropdown on focus, before the user types.
    if ($q === '') {
        $stmt = $db->prepare(
            "SELECT city, state, COUNT(*) AS n
             FROM directory_doctors
             WHERE country = :c AND is_active = 1 AND city IS NOT NULL AND city <> ''
             GROUP BY city, state
             ORDER BY n DESC
             LIMIT 8"
        );
        $stmt->execute(['c' => $country]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $items[] = [
                'type'  => 'CITY',
                'label' => $r['city'],
                'sub'   => $r['state'] ?? '',
                'value' => ['city' => $r['city'], 'state' => $r['state'], 'country' => $country],
                'flag'  => $flag,
            ];
        }
        return $items;
    }

    $like = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';

    // 1. AREAS matching prefix (most specific → show first).
    $areas = $db->prepare(
        "SELECT DISTINCT area, city, state
         FROM directory_doctors
         WHERE country = :c AND is_active = 1
           AND area IS NOT NULL AND area <> ''
           AND area LIKE :q
         ORDER BY area
         LIMIT 6"
    );
    $areas->execute(['c' => $country, 'q' => $like]);
    foreach ($areas->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $items[] = [
            'type'  => 'AREA',
            'label' => $r['area'],
            'sub'   => trim(($r['city'] ?? '') . ($r['state'] ? ', ' . $r['state'] : '')),
            'value' => ['area' => $r['area'], 'city' => $r['city'],
                        'state' => $r['state'], 'country' => $country],
            'flag'  => $flag,
        ];
    }

    // 2. CITIES matching prefix.
    $cities = $db->prepare(
        "SELECT DISTINCT city, state
         FROM directory_doctors
         WHERE country = :c AND is_active = 1
           AND city IS NOT NULL AND city <> ''
           AND city LIKE :q
         ORDER BY city
         LIMIT 6"
    );
    $cities->execute(['c' => $country, 'q' => $like]);
    $seenCity = [];
    foreach ($cities->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $key = strtolower((string) $r['city']);
        if (isset($seenCity[$key])) continue;
        $seenCity[$key] = true;
        $items[] = [
            'type'  => 'CITY',
            'label' => $r['city'],
            'sub'   => $r['state'] ?? '',
            'value' => ['city' => $r['city'], 'state' => $r['state'], 'country' => $country],
            'flag'  => $flag,
        ];
    }

    // 3. STATES matching prefix.
    $states = $db->prepare(
        "SELECT DISTINCT state
         FROM directory_doctors
         WHERE country = :c AND is_active = 1
           AND state IS NOT NULL AND state <> ''
           AND state LIKE :q
         ORDER BY state
         LIMIT 4"
    );
    $states->execute(['c' => $country, 'q' => $like]);
    $seenState = [];
    foreach ($states->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $key = strtolower((string) $r['state']);
        if (isset($seenState[$key])) continue;
        $seenState[$key] = true;
        $items[] = [
            'type'  => 'STATE',
            'label' => $r['state'],
            'sub'   => '',
            'value' => ['state' => $r['state'], 'country' => $country],
            'flag'  => $flag,
        ];
    }

    // Cap at 8 total, areas-first.
    return array_slice($items, 0, 8);
}
