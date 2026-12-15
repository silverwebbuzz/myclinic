<?php
// =====================================================================
// partials/wellness_ui.php — small shared bits for Wellness Hub cards:
// inline SVG icons and stock photos for posts / camps with no upload.
// Required by partials/health_tips.php and partials/wellness_events.php.
// =====================================================================

if (function_exists('ecp_wh_icon')) {
    return;
}

/** Inline SVG icon (stroke = currentColor). Names: clock, bars, pin, building, search, calendar, bowl, run, people, bulb, play, heart, check. */
function ecp_wh_icon(string $name, int $size = 16): string
{
    static $paths = [
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'bars'     => '<path d="M6 20v-6M12 20V8M18 20V4"/>',
        'pin'      => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'building' => '<path d="M4 21h16M5 21V10l7-5 7 5v11M9 21v-6h6v6M3 10h18"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4M8 14h2M14 14h2M8 17h2"/>',
        'bowl'     => '<path d="M3 11h18a9 9 0 0 1-18 0z"/><path d="M8 8c0-2 2-2 2-4M12 8c0-2 2-2 2-4M16 8c0-2 2-2 2-4"/>',
        'run'      => '<circle cx="14.5" cy="4.5" r="2"/><path d="m6 21 3.5-6 3 2.5V22M8 11l3-3.5 3.5 2 2.5 3.5h3M11 7.5l-1.5 5"/>',
        'people'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2a5 5 0 0 1 5.5 4.8"/>',
        'bulb'     => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/>',
        'play'     => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m10 9 5 3-5 3z"/>',
        'heart'    => '<path d="M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.6 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10z"/>',
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16.5 9.5"/>',
        'home'     => '<path d="M3.5 11 12 4l8.5 7"/><path d="M5.5 9.5V20h4.5v-5.5h4V20h4.5V9.5"/>',
        'pulse'    => '<path d="M3 12h4l2-5 4 10 2.5-6.5L17 12h4"/>',
        'info'     => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.6v.1"/>',
        'doc'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'chat'     => '<path d="M20 11.5a8 8 0 0 1-11.6 7.1L4 20l1.3-4A8 8 0 1 1 20 11.5z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/>',
        'user-plus' => '<circle cx="10" cy="8" r="4"/><path d="M3 20.5a7 7 0 0 1 14 0M19 8v6M16 11h6"/>',
        'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3z"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'phone'    => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'external' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'bell'     => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15zM10 20.5a2 2 0 0 0 4 0"/>',
    ];
    $p = $paths[$name] ?? $paths['bulb'];
    return '<svg class="wh-ic wh-ic-' . $name . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/**
 * Stock photo for a post / camp that has no uploaded image.
 * $kind: recipe | exercise | tip | camp | creator. Known titles get their matching photo;
 * anything else rotates through the set by id. Null when the file is missing.
 */
function ecp_wh_stock_img(string $kind, int $id, string $title = ''): ?string
{
    static $byKeyword = [
        'recipe'   => ['khichdi' => 1, 'dalia' => 1, 'pancake' => 2, 'ragi' => 2, 'upma' => 3, 'oats' => 3, 'sprout' => 4, 'chaat' => 4],
        'exercise' => ['cat-cow' => 1, 'yoga' => 1, 'pose' => 1, 'stretch' => 1, 'walk' => 2, 'squat' => 3, 'push-up' => 4, 'pushup' => 4],
        'tip'      => ['vegetable' => 1, 'plate' => 1, 'bed' => 2, 'sleep' => 2, 'water' => 3, 'protein' => 4],
        'camp'     => ['diabetes' => 1, 'screening' => 1, 'vaccin' => 2, 'immunis' => 2, 'immuniz' => 2, 'antenatal' => [3, 4], 'pregnan' => [3, 4], 'health camp' => 4],
    ];
    $count = $kind === 'creator' ? 3 : 4;
    $n = null;
    $t = strtolower($title);
    foreach ($byKeyword[$kind] ?? [] as $word => $num) {
        if ($t !== '' && str_contains($t, $word)) {
            // a list means "several photos fit": vary by id so neighbours differ
            $n = is_array($num) ? $num[$id % count($num)] : $num;
            break;
        }
    }
    $n ??= ($id % $count) + 1;
    $rel = '/assets/img/wellness/' . $kind . '-' . $n . '.webp';
    return is_file(dirname(__DIR__) . $rel) ? $rel : null;
}

/**
 * Stock photo for the top of a recipe / exercise page. Large versions exist for some titles;
 * otherwise the card photo (436px wide) is used, and large = false tells the page to show it smaller.
 *
 * @return array{src: string, large: bool}|null
 */
function ecp_wh_stock_hero(string $kind, int $id, string $title): ?array
{
    $large = [
        'recipe'   => ['ragi banana pancake' => 'recipe-ragi-pancakes'],
        'exercise' => ['brisk walk' => 'exercise-brisk-walk'],
    ];
    foreach ($large[$kind] ?? [] as $word => $file) {
        $rel = '/assets/img/wellness/' . $file . '.webp';
        if (str_contains(strtolower($title), $word) && is_file(dirname(__DIR__) . $rel)) {
            return ['src' => $rel, 'large' => true];
        }
    }
    $src = ecp_wh_stock_img($kind, $id, $title);

    return $src ? ['src' => $src, 'large' => false] : null;
}
