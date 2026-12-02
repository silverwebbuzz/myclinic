<?php
// =====================================================================
// delete-account.php — how to delete an eClinicPro patient account.
// Google Play needs this public link. The lists come from
// partials/patient_account.php, so they always match what the app deletes.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/patient_account.php';

$pageTitle    = 'Delete your eClinicPro account';
$metaDesc     = 'How to delete your eClinicPro patient account and data, what is deleted, what must be kept, and how long it takes.';
$activePage   = 'legal';
$canonicalUrl = ecp_site_url('/delete-account');
$mailto = 'mailto:hello@eclinicpro.com?subject=' . rawurlencode('Delete my eClinicPro account')
    . '&body=' . rawurlencode("Please delete my eClinicPro patient account.\n\nMobile number on the account: ");

require __DIR__ . '/partials/header.php';
?>

<section class="legal-hero">
    <div class="wrap-narrow">
        <span class="eyebrow">Your account</span>
        <h1 class="h-display">Delete your account</h1>
        <p class="lede">For patients using the eClinicPro website or app, run by Silver Webbuzz Private Limited. Deleting your account is free, and you don’t have to give a reason.</p>
    </div>
</section>

<section class="legal-body">
    <div class="wrap-narrow legal-prose">
        <h2>How to ask</h2>
        <ul>
            <li><strong>In the app:</strong> if your version has a <em>Delete account</em> option in your profile, tap it and confirm with the code we send to your WhatsApp.</li>
            <li><strong>By email:</strong> write to <a href="<?= e($mailto) ?>">hello@eclinicpro.com</a> with the mobile number on your account. We’ll check that the account is yours before we delete anything. Please don’t send us any sign-in codes.</li>
        </ul>

        <h2>What happens next</h2>
        <p>
            When you confirm in the app, your account closes at once and you’re signed out on every device. You have
            <strong><?= (int) ECP_ACC_GRACE_DAYS ?> days</strong> to change your mind: just sign in again to keep your account.
            After that, we delete your data. Requests sent by email are completed within 30 days of us confirming the account is yours.
        </p>

        <h2>What we delete</h2>
        <ul><?php foreach (ECP_ACC_DELETED as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
        <p>Any eClinicPro Points and unused post credits are lost.</p>

        <h2>What we must keep</h2>
        <ul><?php foreach (ECP_ACC_KEPT as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ul>
        <p>Orders and invoices keep the name, phone number and address used for that order. Read our <a href="/privacy-policy">Privacy Policy</a> to learn more.</p>

        <div class="legal-callout">
            <strong>Do you run a clinic?</strong> This page is for patient accounts. To close a clinic account, email
            <a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a>.
        </div>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
