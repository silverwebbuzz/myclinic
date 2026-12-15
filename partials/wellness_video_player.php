<?php
// Click-to-load video on a Wellness post: the YouTube / Instagram player (heavy) loads only
// when someone presses play. Uses $video, $videoPoster, $tip (see health-tips.php).
?>
<div class="ht-video ht-video-<?= e($video['kind']) ?>" x-data="{ on: false }">
  <template x-if="on">
    <iframe src="<?= e($video['src']) ?><?= $video['kind'] === 'youtube' ? '?autoplay=1' : '' ?>" title="<?= e($tip['title']) ?> — video" allowfullscreen
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin"></iframe>
  </template>
  <button type="button" class="ht-video-facade" x-show="!on" @click="on = true" aria-label="Play video: <?= e($tip['title']) ?>">
    <?php if ($videoPoster): ?><img src="<?= e($videoPoster) ?>" alt="" loading="lazy"><?php endif; ?>
    <span class="ht-play">▶</span>
    <span class="ht-video-src"><?= $video['kind'] === 'youtube' ? 'YouTube' : 'Instagram' ?> · tap to play</span>
  </button>
  <noscript><a href="<?= e((string) $tip['video_url']) ?>" target="_blank" rel="noopener">Watch the video ↗</a></noscript>
</div>
