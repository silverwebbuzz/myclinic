<?php
// =====================================================================
// partials/wellness_comments_block.php — Questions & comments section on a
// Wellness Hub post / camp / event page (Phase 5).
//
// Set before require:  $whcType ('tip'|'event'), $whcId (int),
//                      $whcOwnerIdentity (?int, the post creator's identity id),
//                      $viewer (?array, ecp_patient_current()).
// Styles: assets/css/health-tips.css (.whc-*).
// =====================================================================
require_once __DIR__ . '/wellness_comments.php';

$whcDb = ecp_db();
if (!$whcDb || !wh_c_enabled($whcDb)) {
    return;
}
$whcViewerId = $viewer ? (int) $viewer['id'] : null;
if (!isset($whcOwnerIdentity)) {
    $whcOwnerIdentity = wh_c_item($whcDb, $whcType, (int) $whcId)['owner_identity_id'] ?? null;
}
$whcThread = wh_c_thread($whcDb, $whcType, (int) $whcId, $whcViewerId);
$whcCount = wh_c_count($whcDb, $whcType, (int) $whcId);
$whcIsOwner = $whcViewerId !== null && $whcOwnerIdentity !== null && $whcViewerId === (int) $whcOwnerIdentity;
$whcRender = static function (array $c, bool $isReply) use ($whcViewerId, $whcIsOwner): void {
    $mine = $whcViewerId !== null && (int) $c['identity_id'] === $whcViewerId;
    ?>
    <div class="whc-item <?= $isReply ? 'is-reply' : '' ?> <?= $c['is_creator_answer'] ? 'is-creator' : '' ?>" id="c-<?= (int) $c['id'] ?>">
      <div class="whc-meta">
        <?php if ($c['author']['creator_slug']): ?>
          <a class="whc-name" href="/wellness/creators/<?= e($c['author']['creator_slug']) ?>"><?= e($c['author']['name']) ?></a>
        <?php else: ?>
          <span class="whc-name"><?= e($c['author']['name']) ?></span>
        <?php endif; ?>
        <?php if ($c['author']['badge']): ?><span class="ht-verified">✓ <?= e($c['author']['badge']) ?></span><?php endif; ?>
        <?php if ($c['is_creator_answer']): ?><span class="whc-tag is-creator">Creator’s answer</span><?php endif; ?>
        <?php if ($c['kind'] === 'question'): ?><span class="whc-tag">Question</span><?php endif; ?>
        <span class="whc-date"><?= e(date('d M Y', strtotime((string) $c['created_at']))) ?></span>
      </div>
      <?php if ($c['status'] === 'held'): ?><p class="whc-held">Only you can see this until our team checks it (it has a link, number or reported words).</p><?php endif; ?>
      <p class="whc-body"><?= nl2br(e((string) $c['body'])) ?></p>
      <?php if ($whcViewerId !== null && $c['status'] === 'visible'): ?>
        <div class="whc-actions">
          <?php if (!$isReply): ?><button type="button" @click="replyTo = <?= (int) $c['id'] ?>; $nextTick(() => $refs['r<?= (int) $c['id'] ?>'] && $refs['r<?= (int) $c['id'] ?>'].focus())">Reply</button><?php endif; ?>
          <?php if ($mine): ?><button type="button" @click="act('delete', <?= (int) $c['id'] ?>, 'Delete this?')">Delete</button><?php endif; ?>
          <?php if (!$mine && $whcIsOwner): ?><button type="button" @click="act('hide', <?= (int) $c['id'] ?>, 'Hide this from your post?')">Hide</button><?php endif; ?>
          <?php if (!$mine): ?><button type="button" @click="reportId = <?= (int) $c['id'] ?>">Report</button><?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if (!$isReply): ?>
        <?php foreach ($c['replies'] as $r) { ($GLOBALS['whcRenderRef'])($r, true); } ?>
        <form class="whc-replyform" x-show="replyTo === <?= (int) $c['id'] ?>" x-cloak @submit.prevent="send(<?= (int) $c['id'] ?>, $event.target)">
          <textarea name="body" rows="2" maxlength="2000" x-ref="r<?= (int) $c['id'] ?>" placeholder="Write a reply…" required></textarea>
          <div><button class="btn btn-primary" type="submit" :disabled="busy">Reply</button> <button type="button" class="whc-link" @click="replyTo = 0">Cancel</button></div>
        </form>
      <?php endif; ?>
    </div>
    <?php
};
$GLOBALS['whcRenderRef'] = $whcRender;
?>
<link rel="stylesheet" href="/assets/css/wellness-comments.css?v=<?= @filemtime(__DIR__ . '/../assets/css/wellness-comments.css') ?: 1 ?>">
<?php if (!empty($whcCard)): require_once __DIR__ . '/wellness_ui.php'; ?>
<section class="whc is-card" id="comments" x-data="whComments(<?= e(json_encode(['type' => $whcType, 'id' => (int) $whcId])) ?>)">
  <h2><span class="whc-hic"><?= ecp_wh_icon('chat', 30) ?></span>Questions &amp; Comments <?= $whcCount ? '<span>(' . $whcCount . ')</span>' : '' ?></h2>
  <div class="whc-intro">
    <svg class="whc-art" viewBox="0 0 120 84" aria-hidden="true">
      <rect x="44" y="22" width="68" height="44" rx="16" fill="#D8E9E2"/><path d="M92 64l10 14-2-14z" fill="#D8E9E2"/>
      <circle cx="68" cy="44" r="4" fill="#9DB8AD"/><circle cx="82" cy="44" r="4" fill="#9DB8AD"/>
      <rect x="4" y="4" width="70" height="44" rx="16" fill="#1aa37a"/><path d="M16 46l-6 16 18-16z" fill="#1aa37a"/>
      <circle cx="26" cy="26" r="5" fill="#fff"/><circle cx="39" cy="26" r="5" fill="#fff"/><circle cx="52" cy="26" r="5" fill="#fff"/>
    </svg>
    <div class="whc-intro-copy">
      <p>Answers here are general information, not medical advice. For your own symptoms or medicines, please talk to a doctor.</p>
      <a href="/find-a-doctor"><?= ecp_wh_icon('search', 20) ?>Find a doctor near you →</a>
    </div>
    <?php if ($whcViewerId === null): ?>
      <button type="button" class="btn btn-primary" aria-label="Sign in to ask a question or comment" onclick="window.ecpAuth ? window.ecpAuth.require('wellness_comment', () => location.reload()) : (location.href = '/patient')"><?= ecp_wh_icon('user', 20) ?>Sign in</button>
    <?php endif; ?>
  </div>
<?php else: ?>
<section class="whc" id="comments" x-data="whComments(<?= e(json_encode(['type' => $whcType, 'id' => (int) $whcId])) ?>)">
  <h2>Questions &amp; comments <?= $whcCount ? '<span>(' . $whcCount . ')</span>' : '' ?></h2>
  <p class="whc-banner">Answers here are general information, not medical advice. For your own symptoms or medicines, please talk to a doctor. <a href="/find-a-doctor">Find a doctor near you →</a></p>
<?php endif; ?>

  <?php if ($whcViewerId !== null): ?>
    <form class="whc-form" @submit.prevent="send(0, $event.target)">
      <div class="whc-kind">
        <label><input type="radio" name="kind" value="question" x-model="kind"> Ask a question</label>
        <label><input type="radio" name="kind" value="comment" x-model="kind"> Comment</label>
      </div>
      <textarea name="body" rows="3" maxlength="2000" required :placeholder="kind === 'question' ? 'Ask the creator something about this…' : 'Share how it went, a tip, or a thank-you…'"></textarea>
      <div class="whc-formfoot">
        <span>Shown as your first name. Please don’t share phone numbers, links or other people’s details.</span>
        <button class="btn btn-primary" type="submit" :disabled="busy" x-text="kind === 'question' ? 'Ask' : 'Post'">Ask</button>
      </div>
    </form>
  <?php elseif (empty($whcCard)): ?>
    <div class="whc-signin">
      <span>Sign in free to ask a question or comment.</span>
      <button type="button" class="btn btn-primary" onclick="window.ecpAuth ? window.ecpAuth.require('wellness_comment', () => location.reload()) : (location.href = '/patient')">Sign in</button>
    </div>
  <?php endif; ?>
  <p class="whc-msg" x-show="msg" x-text="msg"></p>

  <?php if ($whcThread): ?>
    <div class="whc-list"><?php foreach ($whcThread as $c) { $whcRender($c, false); } ?></div>
  <?php else: ?>
    <p class="whc-empty">No questions yet — be the first to ask.</p>
  <?php endif; ?>

  <div class="whc-report" x-show="reportId" x-cloak>
    <p><strong>Report this comment</strong></p>
    <select x-model="reportReason">
      <option value="">Why?</option>
      <?php foreach (WH_C_REPORT_REASONS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <button type="button" class="btn btn-primary" @click="report()" :disabled="busy">Send</button>
    <button type="button" class="whc-link" @click="reportId = 0">Cancel</button>
  </div>
</section>
<script>
  function whComments(cfg) {
    return {
      kind: 'question', replyTo: 0, reportId: 0, reportReason: '', busy: false, msg: '',
      async call(body) {
        const r = await fetch('/api/wellness_comments', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
        if (r.status === 401) { if (window.ecpAuth) window.ecpAuth.require('wellness_comment', () => location.reload()); return null; }
        return r.json().catch(() => ({}));
      },
      async send(parentId, form) {
        const text = form.body.value.trim();
        if (!text) return;
        this.busy = true; this.msg = '';
        try {
          const j = await this.call({ action: 'post', item_type: cfg.type, item_id: cfg.id, kind: parentId ? 'reply' : this.kind, body: text, parent_id: parentId || null });
          if (!j) return;
          if (!j.ok) { this.msg = j.message || 'Could not post. Please try again.'; return; }
          location.hash = 'c-' + j.id; location.reload();
        } catch (e) { this.msg = 'Network problem. Please try again.'; }
        finally { this.busy = false; }
      },
      async act(action, id, confirmText) {
        if (confirmText && !confirm(confirmText)) return;
        this.msg = '';
        let j = {};
        try { j = await this.call({ action, id }); } catch (e) { this.msg = 'Network problem. Please try again.'; return; }
        if (j && j.ok) { location.reload(); return; }
        if (j) this.msg = 'That didn’t work. Please try again.';
      },
      async report() {
        if (!this.reportReason) { this.msg = 'Please choose a reason.'; return; }
        this.busy = true;
        try {
          const j = await this.call({ action: 'report', id: this.reportId, reason: this.reportReason });
          this.msg = j && j.ok ? 'Thank you — our team will check it.' : ((j && j.message) || 'Could not send the report.');
          if (j && j.ok) { this.reportId = 0; this.reportReason = ''; }
        } catch (e) { this.msg = 'Network problem. Please try again.'; }
        finally { this.busy = false; }
      },
    };
  }
</script>
