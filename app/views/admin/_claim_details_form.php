<?php
/**
 * Editable "what goes live" fields inside the claim page's form.
 * Expects $claim, $final (DoctorClaimService::finalDetails) and $specialties.
 */
$h = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$cur = is_array($claim['_listing'] ?? null) ? $claim['_listing'] : null;
$inputCls = 'mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none';
$rows = [
    ['clinic_name', 'Clinic name', 150, 'name', true],
    ['doctor_name', 'Doctor name', 100, 'doctor_name', true],
    ['city', 'City', 80, 'city', true],
    ['state', 'State', 80, 'state', false],
];
$cityChanges = $cur !== null && trim((string) ($cur['city'] ?? '')) !== '' && $final['city'] !== trim((string) $cur['city']);
?>
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <?php foreach ($rows as [$field, $label, $max, $col, $required]): ?>
        <label class="block text-sm">
            <span class="font-medium text-slate-700"><?= $label ?></span>
            <input type="text" name="<?= $field ?>" maxlength="<?= $max ?>" <?= $required ? 'required' : '' ?>
                   value="<?= $h($final[$field]) ?>" class="<?= $inputCls ?>">
            <?php if ($cur !== null): ?>
                <span class="mt-1 block break-words text-xs text-slate-500">On the listing now: <?= $h(trim((string) ($cur[$col] ?? '')) ?: '—') ?></span>
            <?php endif; ?>
        </label>
    <?php endforeach; ?>
    <label class="block text-sm">
        <span class="font-medium text-slate-700">Specialty</span>
        <select name="specialty" required class="<?= $inputCls ?>">
            <?php if (!isset($specialties[$final['specialty']])): ?>
                <option value="<?= $h($final['specialty']) ?>" selected><?= $h($final['specialty']) ?></option>
            <?php endif; ?>
            <?php foreach ($specialties as $slug => $spec): ?>
                <option value="<?= $h($slug) ?>" <?= (string) $slug === $final['specialty'] ? 'selected' : '' ?>><?= $h($spec['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($cur !== null): ?>
            <span class="mt-1 block text-xs text-slate-500">On the listing now: <?= $h($specialties[$cur['specialty'] ?? '']['label'] ?? (($cur['specialty'] ?? '') ?: '—')) ?></span>
        <?php endif; ?>
    </label>
</div>
<?php if ($cityChanges): ?>
    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">The city is different from the listing. Check it against the address, because patients will find this doctor under the new city.</p>
<?php endif; ?>
