<?php
$title = 'Clinic setup — ManageClinic';
$config = $config ?? [];
$workingHours = $workingHours ?? [];
ob_start();
$uhid = htmlspecialchars($config['uhid_prefix'] ?? 'MC');
?>
<div class="ob">
<h1 class="ob-h1">Set up your clinic</h1>
<p class="ob-sub">Basic details patients and staff will see.</p>

<?php if (!empty($_GET['paid'])): ?>
<p class="ob-note ob-note-ok" role="status">Payment received. Thank you! Your plan is active. Now set up your clinic.</p>
<?php elseif (($_GET['payment'] ?? '') === 'pending'): ?>
<p class="ob-note ob-note-wait" role="status">We are still confirming your payment. If money was taken from your account, your plan will turn on by itself within a few minutes. You can carry on with the setup meanwhile.</p>
<?php endif; ?>

<?php if (!empty($newUsername)): ?>
<div class="ob-account">
    <span class="ob-account-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="m8.5 12 2.5 2.5 4.5-5"/></svg></span>
    <div class="ob-account-t">
        <strong>Your account is ready. Save your login username.</strong>
        <span>Use this with your password at the login page.</span>
    </div>
    <button type="button" class="ob-copy" data-copy="<?= htmlspecialchars((string) $newUsername) ?>" title="Copy username">
        <span><?= htmlspecialchars((string) $newUsername) ?></span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/></svg>
    </button>
</div>
<?php endif; ?>

<form method="post" action="/onboarding/clinic-setup" enctype="multipart/form-data"
      data-onboarding-draft="/onboarding/clinic-setup/draft" class="ob-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrf) ?>">

    <section class="ob-card">
        <h2>Clinic details</h2>
        <div class="ob-details">
            <div class="ob-fields">
                <div class="ob-fld">
                    <label for="clinic_name">Clinic name <i>*</i></label>
                    <input id="clinic_name" name="clinic_name" required value="<?= htmlspecialchars($clinic['name'] ?? '') ?>">
                </div>
                <div class="ob-fld">
                    <label for="address">Address <i>*</i></label>
                    <textarea id="address" name="address" rows="3"><?= htmlspecialchars($clinic['address'] ?? '') ?></textarea>
                </div>
                <div class="ob-two">
                    <div class="ob-fld">
                        <label for="phone">Phone <i>*</i></label>
                        <input id="phone" name="phone" value="<?= htmlspecialchars($clinic['phone'] ?? '') ?>">
                    </div>
                    <div class="ob-fld">
                        <label for="email">Email <i>*</i></label>
                        <input id="email" name="email" type="email" value="<?= htmlspecialchars($clinic['email'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div class="ob-fld">
                <label for="logo">Clinic Logo (PNG/JPG, max 2MB)</label>
                <label class="ob-drop" id="ob-drop" for="logo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M7 18a4.5 4.5 0 0 1-.5-9 6 6 0 0 1 11.500 1.500A3.5 3.5 0 0 1 17.5 18"/><path d="M12 12v8m-3.5-4.5L12 12l3.5 3.5"/></svg>
                    <span id="ob-drop-t">Drag and drop clinic logo here, or<br><u>browse files</u></span>
                    <input id="logo" name="logo" type="file" accept="image/png,image/jpeg">
                </label>
            </div>
        </div>
    </section>

    <section class="ob-card">
        <h2>Specialty</h2>
        <p class="ob-hint">Select your primary clinical specialty</p>
        <div class="ob-specs">
            <?php foreach ($specialties as $key => $spec): ?>
            <label class="ob-spec">
                <input type="radio" name="specialty" value="<?= htmlspecialchars($key) ?>"
                    <?= ($clinic['specialty'] ?? 'gp') === $key ? 'checked' : '' ?>>
                <span class="ob-spec-in">
                    <span class="ob-spec-ic" aria-hidden="true"><?= $spec['icon'] ?></span>
                    <span class="ob-spec-t"><?= htmlspecialchars($spec['label']) ?></span>
                    <svg class="ob-spec-ok" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m6 12.5 4 4 8-8.5"/></svg>
                </span>
            </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="ob-card">
        <h2>Billing &amp; IDs</h2>
        <div class="ob-three">
            <div class="ob-fld">
                <label for="uhid_prefix">Patient ID prefix</label>
                <input name="uhid_prefix" maxlength="6" value="<?= $uhid ?>" id="uhid_prefix" style="text-transform:uppercase">
                <p class="ob-hint">Preview: <span id="uhid_preview"><?= $uhid ?>-00001</span></p>
            </div>
            <div class="ob-fld">
                <label for="country_code">Country</label>
                <select id="country_code" name="country_code">
                    <?php foreach ($countries as $code => $name): ?>
                    <option value="<?= $code ?>" <?= ($clinic['country_code'] ?? 'IN') === $code ? 'selected' : '' ?>><?= htmlspecialchars($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ob-fld">
                <label for="currency">Currency</label>
                <select id="currency" name="currency">
                    <?php foreach (['INR','USD','GBP','AED','SGD','MYR'] as $c): ?>
                    <option value="<?= $c ?>" <?= ($clinic['currency'] ?? 'INR') === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="ob-fld">
                <label for="invoice_tax_label">Tax label</label>
                <input id="invoice_tax_label" name="invoice_tax_label" value="<?= htmlspecialchars($config['invoice_tax_label'] ?? 'GST') ?>">
            </div>
            <div class="ob-fld">
                <label for="invoice_tax_percent">Tax %</label>
                <input id="invoice_tax_percent" name="invoice_tax_percent" type="number" step="0.01" min="0" max="30" value="<?= htmlspecialchars((string) ($config['invoice_tax_percent'] ?? '0')) ?>">
            </div>
            <div class="ob-fld">
                <label for="consultation_fee">Default consultation fee</label>
                <input id="consultation_fee" name="consultation_fee" type="number" step="0.01" min="0" value="<?= htmlspecialchars((string) ($consultationFee ?? 0)) ?>">
            </div>
        </div>
    </section>

    <section class="ob-card">
        <h2>Working hours</h2>
        <p class="ob-hint">Configure your weekly schedule and breaks</p>
        <button type="button" class="ob-set" id="ob-copy-hours" title="Copy Monday's timings to every open day">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            Set timings
        </button>
        <div class="ob-days">
            <?php
            $dayLabels = ['mon'=>'Mon','tue'=>'Tue','wed'=>'Wed','thu'=>'Thu','fri'=>'Fri','sat'=>'Sat','sun'=>'Sun'];
            foreach ($dayLabels as $day => $label):
                $d = $workingHours[$day] ?? ['enabled' => false, 'sessions' => []];
                $sess = $d['sessions'] ?? [];
                $mStart = $sess[0]['start'] ?? '09:00';
                $mEnd = $sess[0]['end'] ?? '13:00';
                $eStart = $sess[1]['start'] ?? '16:00';
                $eEnd = $sess[1]['end'] ?? '20:00';
                $on = !empty($d['enabled']);
            ?>
            <div class="ob-day<?= $on ? '' : ' is-off' ?>" data-day="<?= $day ?>">
                <label class="ob-day-n">
                    <input type="checkbox" name="<?= $day ?>_enabled" value="1" <?= $on ? 'checked' : '' ?>>
                    <span class="ob-chk"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                    <?= $label ?>
                </label>
                <span class="ob-range">
                    <input type="time" name="<?= $day ?>_morning_start" value="<?= $mStart ?>">
                    <em>–</em>
                    <input type="time" name="<?= $day ?>_morning_end" value="<?= $mEnd ?>">
                </span>
                <i class="ob-sep"></i>
                <span class="ob-range">
                    <input type="time" name="<?= $day ?>_evening_start" value="<?= $eStart ?>">
                    <em>–</em>
                    <input type="time" name="<?= $day ?>_evening_end" value="<?= $eEnd ?>">
                </span>
                <span class="ob-closed">Closed</span>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <div class="ob-actions">
        <a href="/onboarding/plan-selection" class="ob-back">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m6-6-6 6 6 6"/></svg>Back to Plan
        </a>
        <button type="submit" class="ob-next">
            Continue
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
        </button>
    </div>
</form>
</div>
<script>
document.getElementById('uhid_prefix')?.addEventListener('input', function() {
    const v = this.value.toUpperCase().replace(/[^A-Z0-9]/g,'').slice(0,6) || 'MC';
    document.getElementById('uhid_preview').textContent = v + '-00001';
});

document.querySelectorAll('.ob-copy').forEach(function (b) {
    b.addEventListener('click', function () {
        navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy || '');
        b.classList.add('is-copied');
        setTimeout(function () { b.classList.remove('is-copied'); }, 1500);
    });
});
(function () {
    var logo = document.getElementById('logo'), t = document.getElementById('ob-drop-t'), drop = document.getElementById('ob-drop');
    if (logo && t) {
        logo.addEventListener('change', function () { if (logo.files[0]) t.textContent = logo.files[0].name; });
        ['dragover', 'dragenter'].forEach(function (ev) { drop.addEventListener(ev, function (e) { e.preventDefault(); drop.classList.add('is-over'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { drop.addEventListener(ev, function () { drop.classList.remove('is-over'); }); });
        drop.addEventListener('drop', function (e) {
            e.preventDefault();
            if (e.dataTransfer.files.length) { logo.files = e.dataTransfer.files; logo.dispatchEvent(new Event('change', { bubbles: true })); }
        });
    }
    document.querySelectorAll('.ob-day').forEach(function (row) {
        var cb = row.querySelector('input[type=checkbox]');
        function sync() { row.classList.toggle('is-off', !cb.checked); }
        cb.addEventListener('change', sync); sync();
    });
    var setBtn = document.getElementById('ob-copy-hours');
    if (setBtn) setBtn.addEventListener('click', function () {
        var mon = document.querySelector('.ob-day[data-day=mon]');
        if (!mon) return;
        var src = mon.querySelectorAll('input[type=time]');
        document.querySelectorAll('.ob-day:not(.is-off)').forEach(function (row) {
            row.querySelectorAll('input[type=time]').forEach(function (inp, i) { inp.value = src[i].value; });
        });
        var f = document.querySelector('form[data-onboarding-draft]'); if (f) f.dispatchEvent(new Event('change', { bubbles: true }));
    });
})();
</script>
<?php
$innerContent = ob_get_clean();
require __DIR__ . '/_layout.php';
