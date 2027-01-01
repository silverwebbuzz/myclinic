<?php
/**
 * Phone-width safety rules shared by every panel (clinic, admin, corporate,
 * seller, creator, partner). Emitted once per request; include it from any
 * layout head. Page-specific layout still belongs in the page itself.
 */
if (!defined('MOBILE_FIXES_EMITTED')) {
    define('MOBILE_FIXES_EMITTED', true);
?>
<style>
    /* Unbroken strings (emails, codes, links) wrap instead of widening the page. */
    body { overflow-wrap: break-word; }
    /* Long logins, emails and file paths inside sentences break anywhere. */
    p code, p strong, p .font-mono, dd { min-width: 0; overflow-wrap: anywhere; }
    @media (max-width: 1023px) {
        /* Grid children default to min-width:auto and refuse to get narrower than
           their content, which pushes the whole page sideways. */
        .grid > * { min-width: 0; }
        /* A wide table scrolls inside its own box; the page never does. */
        div:has(> table), section:has(> table), form:has(> table) { overflow-x: auto; }
        /* Dropdowns are as wide as their longest option unless told otherwise. */
        select, input[type="file"] { min-width: 0; max-width: 100%; }
        form:has(select), label:has(select), label:has(input[type="file"]) { min-width: 0; max-width: 100%; }
    }
</style>
<?php require_once __DIR__ . '/captcha_fit.php'; ?>
<?php } ?>
