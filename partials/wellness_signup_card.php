<?php
// =====================================================================
// partials/wellness_signup_card.php — free-account card for logged-out
// visitors on Wellness Hub pages (plan §8A). Opens the site's OTP modal;
// the modal records signup_source = "wellness_cta" for new accounts.
// Styles live in assets/css/wellness-nav.css (.wh-signup), loaded on every Wellness page.
// =====================================================================
require_once __DIR__ . '/wellness_ui.php';
?>
<aside class="wh-signup" aria-label="Free eClinicPro account">
  <div class="wh-signup-copy">
    <h2>Free eClinicPro account</h2>
    <ul>
      <li><?= ecp_wh_icon('check', 18) ?>Save recipes, exercises, camps and events</li>
      <li><?= ecp_wh_icon('check', 18) ?>See organiser numbers and joining links for health camps</li>
      <li><?= ecp_wh_icon('check', 18) ?>Keep prescriptions, lab reports and family health records in one place</li>
    </ul>
  </div>
  <img class="wh-signup-img" src="/assets/img/wellness/signup-laptop.webp" alt="" loading="lazy" width="262" height="90">
  <button type="button" class="btn btn-primary" onclick="window.ecpAuth ? window.ecpAuth.require('wellness_cta', () => location.reload()) : (location.href = '/patient')">Sign up free</button>
</aside>
