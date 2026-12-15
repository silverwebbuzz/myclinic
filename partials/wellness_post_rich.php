<?php
// =====================================================================
// partials/wellness_post_rich.php — recipe + exercise post layout
// (/wellness/recipe/{slug}, /wellness/exercise/{slug}).
//
// Included by health-tips.php inside <article>; it prints everything from the
// breadcrumb down to the disclaimer. Quick tips and videos keep the simple layout.
// Uses: $tip, $typeMeta, $video, $videoPoster, $authorUrl, $authorBadge,
//       $canSave, $isSaved, $saveCount, $disclaimer.
// Styles: assets/css/wellness-post.css (hd-*). Behaviour: assets/js/wellness-post.js.
// =====================================================================
require_once __DIR__ . '/wellness_ui.php';

function hd_icon(string $name, int $size = 20): string
{
    static $p = [
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'timer' => '<circle cx="12" cy="13.5" r="7.5"/><path d="M12 9.500v4M9.5 2.500h5M12 2.500V6"/>',
        'pot' => '<path d="M5 11h14v7a2.5 2.5 0 0 1-2.5 2.500h-9A2.5 2.5 0 0 1 5 18zM2.5 13H5M19 13h2.500M8.5 7.500c0-1.5 1-1.5 1-3M12 7.500c0-1.5 1-1.5 1-3M15.5 7.500c0-1.5 1-1.5 1-3"/>',
        'share' => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.800l7.6-4.500M8.2 13.200l7.6 4.5"/>',
        'print' => '<path d="M7 8V3.500h10V8M7 17H4.500v-7A2 2 0 0 1 6.5 8h11a2 2 0 0 1 2 2v7H17"/><path d="M7 14h10v6.500H7z"/>',
        'cook' => '<rect x="2.5" y="6" width="13" height="12" rx="2"/><path d="M15.5 10.500L21.5 7v10l-6-3.5"/>',
        'audio' => '<path d="M4 9.500v5h3.500L12 18.500v-13L7.5 9.500zM15.5 9a4.2 4.2 0 0 1 0 6M18 6.500a8 8 0 0 1 0 11"/>',
        'warn' => '<path d="M12 4L2.8 19.500h18.400zM12 10v4.500M12 17v.1"/>',
        'bulb' => '<path d="M9 18h6M10 21h4M12 3a6 6 0 0 0-3.5 10.900c.6.5 1 1.2 1 2.100h5c0-.9.4-1.6 1-2.100A6 6 0 0 0 12 3z"/>',
        'run' => '<circle cx="15" cy="4.5" r="2"/><path d="M7 20.500l3.5-5.500M15.5 21l-1-5-4-3 2.5-5-4 .5-2 3M13 8l2.5 3.500h3.500M2 8h3M1.5 12H4"/>',
        'walk' => '<circle cx="12.5" cy="4" r="2"/><path d="M12.5 8L11 14l3.5 3 1 4.500M11 14l-1.5 4-2.5 3M12.5 8L9 10l-1 3.500M12.5 8l2 3 3 1.5"/>',
        'stretch' => '<circle cx="15.5" cy="6.5" r="2"/><path d="M8 21l2.5-7.500M15 21l-1.5-5-3-2.500L9 8l3-4.5 4-.5"/>',
        'cool' => '<path d="M10 14V5.500a2.2 2.2 0 0 0-4.4 0V14a4 4 0 1 0 4.4 0zM7.8 9v7M17 6v8M14 11l3 3 3-3"/>',
        'gauge' => '<path d="M3.5 17a8.5 8.5 0 1 1 17 0M12 17l3.5-6"/>',
        'shoe' => '<path d="M3 8l2.5-2 3 4c1.5 1.8 3.5 2.2 6 3 3 1 6 1.5 6 4.500H7C4.5 17.5 3 14 3 8zM10 10.500l1.5-1.500M12.5 11.500l1.5-1.500M4 20h16.5"/>',
        'gear' => '<path d="M8 12h8M5.5 7.500H8v9H5.500zM16 7.500h2.500v9H16zM3 10v4M21 10v4"/>',
        'body' => '<circle cx="12" cy="4" r="2"/><path d="M8.5 8.500h7l1 6.500M8.5 8.500l-1 6.500M9.5 9v12M14.5 9v12M12 14.500V21"/>',
    ];

    return '<svg class="hd-ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$name] ?? '') . '</svg>';
}

/**
 * Cooking / exercise times mentioned in a step: "rest it for 5 minutes", "cook 1 more minute", "3–4 minutes".
 * A range starts the timer at the shorter time. Very short holds (under 20 seconds) are skipped.
 *
 * @return list<array{sec: int, label: string}>
 */
function hd_step_times(string $step): array
{
    preg_match_all('/(\d+)(?:\s*[–-]\s*(\d+))?\s+(?:more\s+)?(hours?|hrs?|minutes?|mins?|seconds?|secs?)\b/iu', $step, $m, PREG_SET_ORDER);
    $out = [];
    foreach ($m as $t) {
        $u = strtolower($t[3][0]);
        [$mult, $word] = $u === 'h' ? [3600, 'hr'] : ($u === 'm' ? [60, 'min'] : [1, 'sec']);
        $sec = (int) $t[1] * $mult;
        if ($sec >= 20 && $sec <= 86400) {
            $out[] = ['sec' => $sec, 'label' => $t[1] . ($t[2] !== '' ? '–' . $t[2] : '') . ' ' . $word];
        }
    }

    return $out;
}

/**
 * Ingredient → [quantity (scales with servings), bold words after it, the rest].
 * "¾ cup" + "milk" → ¾ cup — milk;  "1" + "ripe banana, mashed" → 1 ripe banana — mashed.
 *
 * @return array{0: string, 1: string, 2: string}
 */
function hd_ingredient(array $ing): array
{
    $q = trim((string) $ing['quantity']);
    $item = trim((string) $ing['item']);
    if ($q !== '' && preg_match('/^[\d\s.,\/–¼½¾⅓⅔⅛⅜⅝⅞-]+$/u', $q)) {
        $parts = preg_split('/,\s*/u', $item, 2);

        return [$q, $parts[0], $parts[1] ?? ''];
    }

    return [$q, '', $item];
}

$isRecipe = $tip['type'] === 'recipe';
$num = static fn ($v) => rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
$steps = $tip['steps'];
$servings = (int) $tip['servings'];
$hasTimes = $tip['prep_minutes'] !== null || $tip['cook_minutes'] !== null;
$totalMin = $isRecipe ? (int) $tip['prep_minutes'] + (int) $tip['cook_minutes'] : (int) $tip['duration_minutes'];

// Hero photo: the creator's own; else a stock photo unless there is a video to show instead.
$cover = $tip['media'] ? ecp_ht_image_url((int) $tip['media'][0]['id']) : null;
$stock = (!$cover && !$video) ? ecp_wh_stock_hero((string) $tip['type'], (int) $tip['id'], (string) $tip['title']) : null;

$mealTag = null;
foreach ($tip['tags'] as $tg) {
    if ($tg['tag_group'] === 'meal') {
        $mealTag = $tg;
        break;
    }
}
$sectionUrl = ecp_ht_section_url($tip['type']);
// "Full body" fits in a chip; "Neck, shoulders, back, wrists" does not.
$bodyArea = trim((string) $tip['body_area']);
$shortArea = $bodyArea !== '' && mb_strlen($bodyArea) <= 16 && !str_contains($bodyArea, ',') ? $bodyArea : '';

// A short note reads as a tip box; longer write-ups stay as normal text.
$note = trim((string) $tip['body']);
$noteIsTip = $note !== '' && mb_strlen($note) <= 400 && !preg_match('/\R\s*\R/', $note);

// "5 min easy + 20 min brisk + 5 min easy" → bar segments.
$segments = [];
if (!$isRecipe && substr_count((string) $tip['reps_sets'], '+') > 0) {
    foreach (explode('+', (string) $tip['reps_sets']) as $part) {
        if (!preg_match('/(\d+)\s*m(in)?/i', $part, $mm)) {
            $segments = [];
            break;
        }
        $segments[] = max(1, (int) $mm[1]);
    }
}
$saveWord = $isRecipe ? 'Save' : 'Save Plan';
?>
<div class="hd <?= $isRecipe ? 'is-recipe' : 'is-exercise' ?>" data-title="<?= e($tip['title']) ?>" data-servings="<?= $servings ?>">
  <header class="hd-head <?= ($cover || $stock || $video) ? '' : 'is-plain' ?>">
    <div class="hd-intro">
      <nav class="ht-crumbs" aria-label="Breadcrumb">
        <a href="/wellness">Wellness Hub</a> <span>›</span>
        <a href="<?= e($sectionUrl) ?>"><?= e($typeMeta['plural']) ?></a>
        <?php if ($mealTag): ?><span>›</span> <a href="<?= e($sectionUrl . '?tag=' . $mealTag['slug']) ?>"><?= e($mealTag['name']) ?></a><?php endif; ?>
      </nav>
      <div class="hd-chips">
        <span class="hd-chip is-kind"><?= $isRecipe ? $typeMeta['icon'] : hd_icon('run', 18) ?> <?= e($typeMeta['label']) ?></span>
        <?php foreach ($tip['tags'] as $tg): ?>
          <a class="hd-chip is-<?= e($tg['slug'] === 'kids-friendly' ? 'kids' : (string) $tg['tag_group']) ?>" href="<?= e($sectionUrl . '?tag=' . $tg['slug']) ?>"><?= e($tg['name']) ?></a>
        <?php endforeach; ?>
        <?php if (!$isRecipe && $shortArea !== ''): ?><span class="hd-chip"><?= e($shortArea) ?></span><?php endif; ?>
      </div>
      <h1><?= e($tip['title']) ?></h1>
      <?php if ($tip['summary']): ?><p class="hd-lede"><?= e($tip['summary']) ?></p><?php endif; ?>

      <div class="hd-by">
        <a class="ht-avatar" href="<?= e($authorUrl) ?>" tabindex="-1" aria-hidden="true">
          <?php if ($tip['author_has_avatar']): ?><img src="<?= e(ecp_ht_avatar_url($tip['author_slug'])) ?>" alt=""><?php else: ?><span><?= e(mb_strtoupper(mb_substr((string) $tip['author_name'], 0, 1))) ?></span><?php endif; ?>
        </a>
        <p>By <a href="<?= e($authorUrl) ?>"><strong><?= e($tip['author_name']) ?></strong></a>
          <?php if ($authorBadge): ?><span class="hd-verified">✓ <?= e($authorBadge) ?></span><?php endif; ?>
          <?php if ($tip['published_at']): ?><small>· <?= e(date('d M Y', strtotime((string) $tip['published_at']))) ?></small><?php endif; ?></p>
        <p class="hd-reviewed"><span>✓</span> Reviewed by the eClinicPro team before publishing</p>
      </div>

      <div class="hd-actions">
        <?php if ($canSave): ?>
        <div class="hd-save-wrap" x-data="htSave(<?= (int) $tip['id'] ?>, <?= $isSaved ? 'true' : 'false' ?>, <?= $saveCount ?>)">
          <button type="button" class="hd-btn hd-save <?= $isSaved ? 'is-saved' : '' ?>" :class="{ 'is-saved': saved }" :aria-pressed="saved ? 'true' : 'false'" :disabled="busy" @click="toggle()">
            <span class="hd-heart" aria-hidden="true">♥</span>
            <span x-text="saved ? 'Saved' : '<?= $saveWord ?>'"><?= $isSaved ? 'Saved' : $saveWord ?></span>
            <span class="hd-count" x-show="count > 0" x-text="count > 999 ? (count / 1000).toFixed(1).replace('.0', '') + 'k' : count"<?= $saveCount > 0 ? '' : ' style="display:none"' ?>><?= $saveCount ?></span>
          </button>
        </div>
        <?php endif; ?>
        <button type="button" class="hd-btn" data-hd="share"><?= hd_icon('share') ?><span>Share</span></button>
        <button type="button" class="hd-btn" data-hd="print"><?= hd_icon('print') ?><span>Print</span></button>
        <?php if ($isRecipe && $steps): ?><button type="button" class="hd-btn" data-hd="cook"><?= hd_icon('cook') ?><span>Cook Mode</span> <span aria-hidden="true">🍳</span></button><?php endif; ?>
        <?php if (!$isRecipe && $steps): ?><button type="button" class="hd-btn" data-hd="audio" aria-pressed="false" hidden><?= hd_icon('audio') ?><span>Start Audio Guide</span></button><?php endif; ?>
      </div>
    </div>

    <?php if ($cover || $stock): ?>
      <figure class="hd-photo <?= $stock && !$stock['large'] ? 'is-wide' : '' ?>">
        <img src="<?= e($cover ?? $stock['src']) ?>" alt="<?= $cover ? e($tip['title']) : '' ?>" fetchpriority="high">
        <?php if (!$isRecipe && $shortArea !== ''): ?><figcaption><?= e($shortArea . ($tip['difficulty'] ? ' • ' . ucfirst((string) $tip['difficulty']) : '')) ?></figcaption><?php endif; ?>
      </figure>
    <?php elseif ($video): ?>
      <?php require __DIR__ . '/wellness_video_player.php'; ?>
    <?php endif; ?>
  </header>

  <?php if ($isRecipe): ?>
    <?php $hasFacts = $hasTimes || $servings || $tip['protein_g'] !== null || $tip['calories_kcal'] !== null; ?>
    <?php if ($hasFacts): ?>
    <dl class="hd-bar">
      <?php if ($tip['prep_minutes'] !== null): ?><div><dt>Prep Time</dt><dd><?= e(ecp_ht_minutes((int) $tip['prep_minutes']) ?: '—') ?></dd><i><?= hd_icon('clock', 24) ?></i></div><?php endif; ?>
      <?php if ($tip['cook_minutes'] !== null): ?><div><dt>Cook Time</dt><dd><?= e(ecp_ht_minutes((int) $tip['cook_minutes']) ?: 'No cooking') ?></dd><i><?= hd_icon('pot', 25) ?></i></div><?php endif; ?>
      <?php if ($servings): ?>
      <div><dt>Servings</dt><dd data-hd-servings><?= $servings ?></dd>
        <?php if ($tip['ingredients']): ?>
        <i class="hd-stepper" role="group" aria-label="Change servings">
          <button type="button" data-hd="less" aria-label="Fewer servings">−</button>
          <button type="button" data-hd="more" aria-label="More servings">+</button>
        </i>
        <?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if ($tip['protein_g'] !== null): ?>
      <?php $pct = min(100, (int) round((float) $tip['protein_g'] / 50 * 100));   // share of a 50 g daily reference ?>
      <div><dt>Protein</dt><dd>~<?= e($num($tip['protein_g'])) ?> g / serving</dd><i class="hd-meter" role="img" aria-label="About <?= $pct ?>% of a 50 g daily protein reference" title="About <?= $pct ?>% of a 50 g daily protein reference"><b style="width:<?= $pct ?>%"></b></i></div>
      <?php endif; ?>
      <?php if ($tip['calories_kcal'] !== null): ?><div><dt>Energy</dt><dd>~<?= (int) $tip['calories_kcal'] ?> kcal / serving</dd><i class="hd-cal">Calories</i></div><?php endif; ?>
    </dl>
    <?php endif; ?>
  <?php else: ?>
    <?php
      $level = ['easy' => 1, 'medium' => 2, 'moderate' => 2, 'intermediate' => 2, 'hard' => 3, 'advanced' => 3][strtolower((string) $tip['difficulty'])] ?? 0;
      $beginner = in_array('beginner', array_column($tip['tags'], 'slug'), true);
      $equipment = trim((string) $tip['equipment']);
    ?>
    <?php if ($totalMin || $tip['difficulty'] || $tip['reps_sets'] || $equipment !== '' || $bodyArea !== ''): ?>
    <dl class="hd-cards">
      <?php if ($totalMin): ?>
      <div><dt>Duration</dt><dd><?= e(ecp_ht_minutes($totalMin)) ?></dd>
        <i><svg width="50" height="50" viewBox="0 0 50 50" fill="none" stroke-width="4.5" stroke-linecap="round" aria-hidden="true"><circle cx="25" cy="25" r="21" stroke="#e2e4e3"/><circle cx="25" cy="25" r="21" stroke="#1aa37a" pathLength="60" stroke-dasharray="<?= min(60, $totalMin) ?> 60" transform="rotate(-90 25 25)"/><path d="M25 15v10l5 4" stroke="#1aa37a" stroke-width="3"/></svg></i></div>
      <?php endif; ?>
      <?php if ($tip['difficulty']): ?>
      <div><dt>Level</dt><dd><?= e(ucfirst((string) $tip['difficulty'])) ?></dd>
        <?php if ($level): ?><i class="hd-level" aria-hidden="true"><?php for ($i = 1; $i <= 3; $i++): ?><b class="<?= $i <= $level ? 'is-on' : '' ?>"></b><?php endfor; ?></i><?php endif; ?>
        <?php if ($beginner): ?><span class="hd-pill">Beginner friendly</span><?php endif; ?></div>
      <?php endif; ?>
      <?php if ($tip['reps_sets']): ?>
      <div class="is-full"><dt>Reps / Sets</dt><dd><?= e($tip['reps_sets']) ?></dd>
        <?php if ($segments): ?><span class="hd-segs" aria-hidden="true"><?php foreach ($segments as $s): ?><b class="<?= $s === max($segments) ? 'is-on' : '' ?>" style="flex-grow:<?= $s ?>"></b><?php endforeach; ?></span><?php endif; ?></div>
      <?php endif; ?>
      <?php if ($equipment !== ''): ?>
      <div><dt>Equipment</dt><dd><?= e($equipment) ?></dd><?php if ($gear = preg_match('/shoe|trainer/i', $equipment) ? 'shoe' : (preg_match('/dumbbell|barbell|kettlebell|weight/i', $equipment) ? 'gear' : '')): ?><i><?= hd_icon($gear, 42) ?></i><?php endif; ?>
        <?php if (preg_match('/^(a |an )?(comfortable |sturdy )?(walking |running )?(shoes|wall|none)$/i', $equipment)): ?><small>No gym gear needed</small><?php endif; ?></div>
      <?php endif; ?>
      <?php if ($bodyArea !== ''): ?><div><dt>Body Focus</dt><dd><?= e($bodyArea) ?></dd><i><?= hd_icon('body', 46) ?></i></div><?php endif; ?>
    </dl>
    <?php endif; ?>
    <?php if ($tip['precautions']): ?>
      <div class="hd-box is-warn"><?= hd_icon('warn', 24) ?><p><strong>Take care:</strong> <?= nl2br(e($tip['precautions'])) ?></p></div>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($note !== '' && $noteIsTip && $isRecipe): ?>
    <div class="hd-box is-tip"><span class="hd-emoji" aria-hidden="true">💡</span><p><strong>Chef’s Tip:</strong> <?= nl2br(e($note)) ?></p></div>
  <?php elseif ($note !== '' && $noteIsTip): ?>
    <div class="hd-box is-key"><?= hd_icon('bulb', 26) ?><div><strong>Key Concept</strong><p><?= nl2br(e($note)) ?></p></div></div>
  <?php elseif ($note !== ''): ?>
    <div class="ht-prose"><?= nl2br(e($note)) ?></div>
  <?php endif; ?>

  <?php if ($cover && $video): ?><div class="hd-video"><?php require __DIR__ . '/wellness_video_player.php'; ?></div><?php endif; ?>
  <?php if (count($tip['media']) > 1): ?>
    <div class="ht-gallery">
      <?php foreach (array_slice($tip['media'], 1) as $m): ?><img src="<?= e(ecp_ht_image_url((int) $m['id'])) ?>" alt="<?= e($tip['title']) ?>" loading="lazy"><?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($isRecipe && ($tip['ingredients'] || $steps)): ?>
  <div class="hd-recipe <?= ($tip['ingredients'] && $steps) ? '' : 'is-single' ?>">
    <?php if ($tip['ingredients']): ?>
    <section class="hd-panel hd-ings">
      <header><h2>Ingredients <small>(<?= count($tip['ingredients']) ?> item<?= count($tip['ingredients']) === 1 ? '' : 's' ?>)</small></h2>
        <?php if ($servings): ?><span class="hd-serves" data-hd-serves><?= $servings ?> Serving<?= $servings === 1 ? '' : 's' ?></span><?php endif; ?></header>
      <ul>
        <?php foreach ($tip['ingredients'] as $ing): ?>
          <?php [$q, $bold, $rest] = hd_ingredient($ing); ?>
          <li><label><input type="checkbox"><span><?php
            if ($q !== '') {
                echo '<strong><span data-q="' . e($q) . '">' . e($q) . '</span>' . ($bold !== '' ? ' ' . e($bold) : '') . '</strong>' . ($rest !== '' ? ' — ' : '');
            }
            echo e($rest);
          ?></span></label></li>
        <?php endforeach; ?>
      </ul>
      <p class="hd-scaled" hidden>Ingredients are adjusted. Amounts and times in the method are for <?= $servings ?> serving<?= $servings === 1 ? '' : 's' ?>.</p>
      <button type="button" class="hd-btn is-block" data-hd="list-add">Add all to shopping list</button>
      <button type="button" class="hd-link" data-hd="list-open" hidden>View shopping list</button>
    </section>
    <?php endif; ?>
    <?php if ($steps): ?>
    <section class="hd-panel hd-method">
      <header><h2>Method <small>(<?= count($steps) ?> step<?= count($steps) === 1 ? '' : 's' ?>)</small></h2>
        <?php if ($totalMin): ?><span class="hd-total"><?= hd_icon('timer', 19) ?><?= e(ecp_ht_minutes($totalMin)) ?> total</span><?php endif; ?></header>
      <ol class="hd-steps">
        <?php foreach ($steps as $i => $s): ?>
          <li><b class="hd-no"><?= sprintf('%02d', $i + 1) ?></b>
            <div><p><?= nl2br(e($s)) ?></p>
              <?php if ($times = hd_step_times($s)): ?><div class="hd-timers"><?php foreach ($times as $t): ?>
                <button type="button" class="hd-timer" data-sec="<?= $t['sec'] ?>" aria-label="Start a <?= e($t['label']) ?> timer"><?= hd_icon('timer', 17) ?><span><?= e($t['label']) ?><?= count($times) === 1 && preg_match('/\brest\b/i', $s) ? ' rest' : '' ?> timer</span></button>
              <?php endforeach; ?></div><?php endif; ?>
            </div></li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php endif; ?>
  </div>
  <?php elseif ($steps): ?>
  <section class="hd-how">
    <h2>How to do it</h2>
    <p class="hd-sub"><?= count($steps) ?> step<?= count($steps) === 1 ? '' : 's' ?><?= $totalMin ? ' • Complete ' . $totalMin . '-minute sequence' : '' ?></p>
    <ol class="hd-moves">
      <?php foreach ($steps as $i => $s): ?>
        <?php
          // "Warm up: walk at an easy pace" → heading + text. Steps without "Heading:" show the text only.
          $head = '';
          $text = $s;
          if (preg_match('/^([^:.\r\n]{3,40}):\s+(.+)$/us', $s, $mm)) {
              $head = $mm[1];
              $text = mb_strtoupper(mb_substr($mm[2], 0, 1)) . mb_substr($mm[2], 1);
          }
          $times = hd_step_times($s);
          $ic = match (true) {
              (bool) preg_match('/\bwarm[\s-]?up\b/i', $s) => 'gauge',
              (bool) preg_match('/\bcool[\s-]?down\b/i', $s) => 'cool',
              (bool) preg_match('/\b(brisk|jog|run|sprint)\b/i', $s) => 'run',
              (bool) preg_match('/\bstretch\b/i', $s) => 'stretch',
              (bool) preg_match('/\b(walk|heel|stand)\b/i', $s) => 'walk',
              default => '',
          };
        ?>
        <li><b class="hd-no"><?= sprintf('%02d', $i + 1) ?></b>
          <div><?php if ($head !== ''): ?><h3><?= e($head) ?><?= count($times) === 1 ? ' (' . e($times[0]['label']) . ')' : '' ?></h3><?php endif; ?>
            <p><?= nl2br(e($text)) ?></p></div>
          <span class="hd-move-end">
            <?php foreach ($times as $t): ?><button type="button" class="hd-timer" data-sec="<?= $t['sec'] ?>" aria-label="Start a <?= e($t['label']) ?> timer"><?= hd_icon('timer', 17) ?><span><?= e($t['label']) ?></span></button><?php endforeach; ?>
            <?php if ($ic !== ''): ?><i><?= hd_icon($ic, 30) ?></i><?php endif; ?>
          </span></li>
      <?php endforeach; ?>
    </ol>
  </section>
  <?php endif; ?>

  <p class="ht-disclaimer"><?= e($disclaimer) ?></p>

  <?php if ($isRecipe && $steps): ?>
  <dialog class="hd-cook" aria-label="Cook mode: <?= e($tip['title']) ?>">
    <header><strong><?= e($tip['title']) ?></strong><span data-hd-pos></span><button type="button" class="hd-btn" data-hd="cook-close">Close</button></header>
    <div class="hd-cook-steps"></div>
    <footer><button type="button" class="hd-btn" data-hd="cook-prev">← Back</button><button type="button" class="hd-btn is-green" data-hd="cook-next">Next step →</button></footer>
  </dialog>
  <?php endif; ?>
  <?php if ($tip['ingredients']): ?>
  <dialog class="hd-list" aria-label="Shopping list">
    <header><h2>Shopping list</h2><button type="button" class="hd-btn" data-hd="list-close">Close</button></header>
    <div class="hd-list-body"></div>
    <p class="hd-sub">Saved in this browser only.</p>
    <footer><button type="button" class="hd-btn" data-hd="list-clear">Clear list</button><button type="button" class="hd-btn is-green" data-hd="list-share">Share list</button></footer>
  </dialog>
  <?php endif; ?>
  <div class="hd-toast" role="status" hidden></div>
</div>
