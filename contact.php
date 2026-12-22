<?php
// =====================================================================
// contact.php — public "Contact us" page with a common enquiry form.
// Posts to /api/contact?action=submit which emails hello@eclinicpro.com
// (sent from noreply@eclinicpro.com, Reply-To = the visitor).
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';
require_once __DIR__ . '/partials/patient_auth.php';   // ecp_recaptcha_config()

$pageTitle  = 'Contact us — eClinicPro';
$metaDesc   = 'Get in touch with the eClinicPro team. Questions about the patient app, doctor onboarding, sales or support — we usually reply within one business day.';
$activePage = 'contact';

$contactCaptcha        = ecp_recaptcha_config();
$contactCaptchaEnabled = !empty($contactCaptcha['enabled']);
$contactCaptchaSiteKey = (string) ($contactCaptcha['site_key'] ?? '');

require __DIR__ . '/partials/header.php';
?>

<div class="ct" x-data="contactForm(<?= $contactCaptchaEnabled ? 'true' : 'false' ?>)">

  <!-- Hero -->
  <section class="ct-hero">
    <div class="wrap ct-hero-grid">
      <div class="ct-hero-copy">
        <span class="ct-eyebrow"><i></i>We’d love to hear from you</span>
        <h1>Contact us</h1>
        <p class="ct-lede">
          Whether you’re a patient with a question, a doctor exploring eClinicPro,
          or just want to say hello — drop us a message and we’ll get back to you,
          usually within one business day.
        </p>
      </div>
      <figure class="ct-photo">
        <img src="/assets/img/contact/hero.webp" alt="Support team member helping a patient at the front desk" width="991" height="654">
        <figcaption>Average response: &lt; 1 business day</figcaption>
      </figure>
    </div>

    <div class="wrap">
      <ul class="ct-channels">
        <li>
          <span class="ct-ch-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg></span>
          <div><span>Email support</span><a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a><small>We reply within one business day</small></div>
        </li>
        <li>
          <span class="ct-ch-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg></span>
          <div><span>Call us directly</span><a href="tel:+919998010029">+91 99980 10029</a><small>Mon – Sat, 9:00 AM – 6:00 PM</small></div>
        </li>
        <li>
          <span class="ct-ch-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></span>
          <div><span>Website &amp; solutions</span><a href="https://eclinicpro.com">eclinicpro.com</a><small>Explore product tours &amp; resources</small></div>
        </li>
      </ul>
    </div>
  </section>

  <!-- Form -->
  <section class="ct-main">
    <div class="wrap ct-grid">

      <div class="ct-intro">
        <h2>Get in touch with our team</h2>
        <p class="ct-lede">Fill out the form and our specialized healthcare tech team will connect with you. Have immediate questions? See our support options.</p>

        <div class="ct-success" x-show="sent" x-cloak role="status">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m7.5 12.5 3 3 6-6.5"/></svg>
          <div>
            <h3>Message sent</h3>
            <p x-text="successMsg"></p>
            <a href="/"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m6-6-6 6 6 6"/></svg>Back to home</a>
          </div>
        </div>

        <div class="ct-team">
          <p>Support contact available</p>
          <div class="ct-team-row">
            <img src="/assets/img/contact/team.webp" alt="" width="158" height="64">
            <div><b>Helpful support personnel</b><span><i></i>Online &amp; responsive</span></div>
          </div>
        </div>
      </div>

      <div class="ct-card">
        <form class="ct-form" @submit.prevent="submit()" x-show="!sent" novalidate>
          <label class="ct-fld">
            <span>Your name <em>*</em></span>
            <input type="text" x-model="form.name" :disabled="busy" maxlength="120" placeholder="Enter your full name" required @focus="loadCaptcha()">
          </label>
          <label class="ct-fld">
            <span>Email <em>*</em></span>
            <input type="email" x-model="form.email" :disabled="busy" placeholder="Enter your email address" required>
          </label>
          <label class="ct-fld">
            <span>Phone (optional)</span>
            <input type="tel" x-model="form.phone" :disabled="busy" placeholder="+91 99999 00000" inputmode="tel">
          </label>
          <label class="ct-fld">
            <span>I’m contacting about</span>
            <select x-model="form.subject" :disabled="busy">
              <option value="General enquiry">Select a topic</option>
              <option>General enquiry</option>
              <option>Patient app support</option>
              <option>Doctor / clinic onboarding</option>
              <option>Sales &amp; pricing</option>
              <option>Partnership</option>
              <option>Feedback</option>
            </select>
          </label>
          <label class="ct-fld">
            <span>Company</span>
            <input type="text" x-model="form.org" :disabled="busy" maxlength="150" placeholder="Clinic or organization name">
          </label>
          <label class="ct-fld">
            <span>Message <em>*</em></span>
            <textarea x-model="form.message" :disabled="busy" rows="4" maxlength="5000" placeholder="How can we help you?" required></textarea>
          </label>

          <!-- Honeypot: hidden from humans, tempting to bots -->
          <div class="ct-hp" aria-hidden="true">
            <label>Website <input type="text" x-model="form.company" tabindex="-1" autocomplete="off"></label>
          </div>

          <?php if ($contactCaptchaEnabled && $contactCaptchaSiteKey !== ''): ?>
            <div class="ct-captcha">
              <div class="g-recaptcha" data-sitekey="<?= htmlspecialchars($contactCaptchaSiteKey) ?>"></div>
            </div>
          <?php endif; ?>

          <p class="ct-err" x-show="errorMsg" x-text="errorMsg"></p>

          <button type="submit" class="ct-submit" :disabled="busy">
            <span x-show="!busy">Send message <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
            <span x-show="busy">Sending…</span>
          </button>
          <p class="ct-note">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            <span>We’ll only use your details to reply to this enquiry. See our <a href="/privacy-policy">privacy policy</a>.</span>
          </p>
        </form>

        <div class="ct-sent-card" x-show="sent" x-cloak>
          <h3>Thank you!</h3>
          <p>Your message is on its way to our team.</p>
        </div>
      </div>

    </div>
  </section>
</div>

<link rel="stylesheet" href="/assets/css/contact.css?v=<?= filemtime(__DIR__ . '/assets/css/contact.css') ?>">

<!-- reCAPTCHA is loaded lazily on first form interaction via the shared
     window.ecpLoadRecaptcha() (defined in partials/auth-modal.php), so it
     doesn't cost page-load time. See contactForm().loadCaptcha(). -->



<script>
  function contactForm(captchaEnabled) {
    return {
      captchaEnabled: !!captchaEnabled,
      busy: false,
      sent: false,
      errorMsg: '',
      successMsg: '',
      form: {
        name: '',
        email: '',
        phone: '',
        subject: 'General enquiry',
        message: '',
        company: '',
        org: ''
      },

      // Load reCAPTCHA on first interaction (not page load) via the shared loader.
      loadCaptcha() {
        if (this.captchaEnabled && window.ecpLoadRecaptcha) window.ecpLoadRecaptcha();
      },

      captchaToken() {
        if (!this.captchaEnabled || typeof grecaptcha === 'undefined') return '';
        try {
          return grecaptcha.getResponse() || '';
        } catch (e) {
          return '';
        }
      },
      resetCaptcha() {
        if (!this.captchaEnabled || typeof grecaptcha === 'undefined') return;
        try {
          grecaptcha.reset();
        } catch (e) {}
      },

      async submit() {
        this.errorMsg = '';
        if (!this.form.name.trim()) {
          this.errorMsg = 'Please enter your name.';
          return;
        }
        if (!this.form.email.trim()) {
          this.errorMsg = 'Please enter your email.';
          return;
        }
        if (this.form.message.trim().length < 10) {
          this.errorMsg = 'Please write a bit more so we can help.';
          return;
        }
        const captcha = this.captchaToken();
        if (this.captchaEnabled && !captcha) {
          this.errorMsg = 'Please complete the captcha.';
          return;
        }

        this.busy = true;
        try {
          const r = await fetch('/api/contact?action=submit', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
              'Content-Type': 'application/json'
            },
            body: JSON.stringify({
              ...this.form,
              message: this.form.message + (this.form.org.trim() ? '\n\nCompany: ' + this.form.org.trim() : ''),
              'g-recaptcha-response': captcha || undefined
            }),
          });
          const text = await r.text();
          let j;
          try {
            j = JSON.parse(text);
          } catch (e) {
            this.errorMsg = 'Server returned an unexpected response (HTTP ' + r.status + ').';
            return;
          }
          if (!j.ok) {
            this.resetCaptcha();
            this.errorMsg = this.errorText(j.error);
            return;
          }
          this.successMsg = j.message || "Thanks — we've received your message and will reply soon.";
          this.sent = true;
          if (window.ecpTrack) window.ecpTrack('Contact');
        } catch (e) {
          this.errorMsg = "Couldn't reach the server. Please try again, or email hello@eclinicpro.com directly.";
          this.resetCaptcha();
        } finally {
          this.busy = false;
        }
      },

      errorText(code) {
        switch (code) {
          case 'name_required':
            return 'Please enter your name.';
          case 'invalid_email':
            return 'That email address doesn’t look right.';
          case 'message_too_short':
            return 'Please write a bit more so we can help.';
          case 'message_too_long':
            return 'That message is a little too long — please shorten it.';
          case 'captcha_failed':
            return 'Captcha check failed. Please try again.';
          case 'send_failed':
            return "We couldn't send your message right now. Please email hello@eclinicpro.com directly.";
          case 'method_not_allowed':
          case 'unknown_action':
            return 'Something went wrong submitting the form. Please refresh and try again.';
          default:
            return 'Something went wrong. Please try again.';
        }
      },
    };
  }
</script>

<?php require __DIR__ . '/partials/footer.php'; ?>