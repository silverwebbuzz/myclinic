<?php
/**
 * Keeps Google's reCAPTCHA checkbox inside its container. The widget is a fixed
 * 304x78 iframe, wider than our cards on phones, so it is scaled down to the
 * space available (never up). Used by the app (via mobile_fixes.php) and the
 * marketing site (via partials/auth-modal.php). Emitted once per request.
 *
 * Applies to .g-recaptcha, and to .ecp-captcha-slot for grecaptcha.render().
 */
if (!defined('CAPTCHA_FIT_EMITTED')) {
    define('CAPTCHA_FIT_EMITTED', true);
?>
<style>
    /* width:0 + min-width:100% fills the container without ever widening it. */
    .g-recaptcha, .ecp-captcha-slot { width: 0; min-width: 100%; height: calc(78px * var(--captcha-scale, 1)); }
    .g-recaptcha > div, .ecp-captcha-slot > div { margin: 0 auto; }
    .captcha-scaled > div { transform: scale(var(--captcha-scale, 1)); transform-origin: 0 0; }
</style>
<script>
(function () {
    function fit(el) {
        var box = el.parentElement, cs = getComputedStyle(box);
        var room = box.clientWidth - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight);
        if (!(room > 0)) return; // hidden for now; the observer fires again when shown
        var scale = Math.min(1, room / 304);
        el.style.setProperty('--captcha-scale', scale);
        el.classList.toggle('captcha-scaled', scale < 1);
    }
    window.ecpFitCaptcha = function () {
        document.querySelectorAll('.g-recaptcha, .ecp-captcha-slot').forEach(function (el) {
            if (!el.parentElement) return;
            fit(el);
            if (el.ecpFitted || !window.ResizeObserver) return;
            el.ecpFitted = true;
            new ResizeObserver(function () { if (el.parentElement) fit(el); }).observe(el.parentElement);
        });
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.ecpFitCaptcha);
    else window.ecpFitCaptcha();
})();
</script>
<?php } ?>
