<?php
// =====================================================================
// privacy-policy.php — eClinicPro Privacy Policy
// Brand of Silver Webbuzz Pvt Ltd. Aligned to India DPDP Act 2023,
// IT Act 2000 / SPDI Rules 2011, and IT Rules 2021 (grievance officer).
// eClinicPro is a DATA PROCESSOR for clinics (who are the data
// fiduciaries of their patients) and a controller for the public
// directory + its own account/billing data.
// =====================================================================
require_once __DIR__ . '/partials/helpers.php';

$pageTitle  = 'Privacy Policy — eClinicPro';
$metaDesc   = 'How eClinicPro (a brand of Silver Webbuzz Pvt Ltd) collects, uses, stores and protects personal and health data — DPDP, GDPR and HIPAA aligned.';
$activePage = 'legal';
$lastUpdated = 'December 31, 2026';

require __DIR__ . '/partials/header.php';
?>

<section class="legal-hero">
    <div class="wrap-narrow">
        <span class="eyebrow">Legal</span>
        <h1 class="h-display">Privacy Policy</h1>
        <p class="legal-meta">Last updated: <?= e($lastUpdated) ?></p>
        <p class="lede">
            eClinicPro is a brand operated by <strong>Silver Webbuzz Pvt Ltd</strong> ("eClinicPro",
            "we", "us", "our"). This policy explains what information we collect through
            <a href="https://eclinicpro.com">eclinicpro.com</a>, the eClinicPro mobile app and the eClinicPro
            clinic platform (the "Services"), how we use it, and the choices and rights you have.
        </p>
    </div>
</section>

<section class="legal-body">
    <div class="wrap-narrow legal-prose">

        <div class="legal-callout">
            <strong>Two roles, briefly.</strong> When a clinic uses eClinicPro to manage its
            patients, <em>the clinic</em> is the data fiduciary/controller of those patient records
            and eClinicPro acts as its <strong>data processor</strong> — we process patient data only
            on the clinic's instructions. For our public doctor directory, your account and our
            billing data, eClinicPro is the controller. This policy covers both.
        </div>

        <h2>1. Scope &amp; consent</h2>
        <p>
            By creating an account, browsing the directory, booking an appointment, or otherwise
            using the Services, you agree to this Privacy Policy and, where required, provide your
            consent to the processing described here. If you do not agree, please do not use the
            Services. Sensitive personal data (including health information) is collected and
            processed only with the relevant consent or a lawful basis.
        </p>

        <h2>2. Information we collect</h2>
        <h3>2.1 Information you provide</h3>
        <ul>
            <li><strong>Account &amp; clinic data:</strong> name, clinic name, email, phone, password (stored only as a hash), specialty, registration/qualification details, and clinic address.</li>
            <li><strong>Billing data:</strong> billing name, GSTIN, and payment confirmations. Card/UPI details are handled by our payment gateway (Razorpay) and are not stored on our servers.</li>
            <li><strong>Patient &amp; health data (entered by clinics):</strong> patient demographics, contact details, visit notes, vitals, diagnoses, prescriptions, lab/test results, invoices and uploaded documents. This is entered and controlled by the clinic.</li>
            <li><strong>Directory &amp; booking data:</strong> doctor profile details and, when a patient books, the patient's name, phone and reason for visit.</li>
            <li><strong>Patient account data (website and app):</strong> name, mobile number and, if you choose to add them, email, photo, date of birth, gender, address, emergency contact, blood group, lifestyle and medical notes, and profiles of family members.</li>
            <li><strong>Files you upload:</strong> prescriptions, lab reports, a profile photo, and photos you attach to a store return. The app reads only the photo or file you take or choose; it does not have access to the rest of your photos or files.</li>
            <li><strong>Store data:</strong> your orders, delivery addresses, wishlist, returns and reviews.</li>
            <li><strong>Communications:</strong> support requests, demo enquiries and feedback you send us.</li>
        </ul>
        <h3>2.2 Information collected automatically</h3>
        <ul>
            <li><strong>Technical data:</strong> IP address, device and browser type, and pages viewed, used for security, diagnostics and analytics.</li>
            <li><strong>Approximate location (app, only with your permission):</strong> if you ask the app to find doctors near you, it sends your approximate location to our server to find your city and show nearby doctors. We do not save it to your account, use it for advertising, or collect it in the background. The app remembers your city on your phone. You can choose a city yourself instead, or turn the permission off in your phone's settings.</li>
            <li><strong>App notifications:</strong> if you allow them, a notification token, your phone type and the app version, so we can send booking, record and order updates. You can turn them off in the app or in your phone's settings.</li>
            <li><strong>Cookies:</strong> see Section 8.</li>
        </ul>
        <p>
            We do not knowingly collect more than is necessary, and we exclude information that is
            publicly available or that you are not required to provide.
        </p>

        <h2>3. How we use information</h2>
        <ul>
            <li>To provide, operate, secure and improve the Services;</li>
            <li>To let clinics manage patients, appointments, prescriptions and billing;</li>
            <li>To power the public directory and appointment booking, including doctors near you;</li>
            <li>To keep the health records, family profiles and files you save in your patient account;</li>
            <li>To process, deliver and support store orders, returns and refunds;</li>
            <li>To process subscriptions, send invoices and apply GST;</li>
            <li>To send service, security and (with consent) product communications;</li>
            <li>To detect, prevent and investigate fraud, abuse and security incidents;</li>
            <li>To comply with legal, tax and healthcare record-keeping obligations.</li>
        </ul>
        <p>
            We do <strong>not</strong> sell personal data, and we do <strong>not</strong> use patient
            data to train AI models — ours or anyone else's.
        </p>

        <h2>4. How we share information</h2>
        <p>We share personal data only as needed and with appropriate safeguards:</p>
        <ul>
            <li><strong>With the clinic:</strong> patient data is accessible to the authorised staff of the clinic that created it, based on their role-based permissions.</li>
            <li><strong>When you book:</strong> the clinic receives the patient's name, phone number and the booking details you enter.</li>
            <li><strong>When you order from the store:</strong> the seller and the delivery company receive the name, phone number, address and order details they need to deliver it.</li>
            <li><strong>With sub-processors:</strong> vetted vendors who help us run the Services (hosting, messaging via Meta WhatsApp / MSG91, app notifications via Google Firebase and, on iPhones, Apple, email, and payments via Razorpay), under contract and only on a need-to-know basis.</li>
            <li><strong>For legal reasons:</strong> where required by law, court order, or a valid request from a competent authority, or to protect rights, safety and the integrity of the Services.</li>
            <li><strong>Business transfers:</strong> in connection with a merger, acquisition or reorganisation, subject to this policy.</li>
        </ul>

        <h2>5. Data storage, residency &amp; security</h2>
        <p>
            You choose your data residency region at signup (India, EU, US, UAE or Singapore) and
            your data — including backups and analytics — stays in that region. We protect data with
            encryption in transit (TLS) and at rest (AES-256), role-based access controls,
            audit logging, and regular security testing. No system is perfectly secure, and we cannot
            guarantee absolute security against hacking, phishing or unauthorised access beyond our
            reasonable control. Please keep your password confidential and log out of shared devices.
        </p>

        <h2>6. Data retention</h2>
        <p>
            We retain personal data only for as long as necessary for the purposes above, or as
            required by applicable law (including medical record-retention rules). When no longer
            needed, data is deleted or anonymised securely. Clinics control their patient data and
            can export or delete it; on account closure we erase production data within 30 days and
            from backups within the backup-rotation window, except where law requires retention.
        </p>
        <p>
            <strong>Patient accounts:</strong> you can delete your account in the app under
            <em>Profile &amp; Settings → Delete account</em>, or by email. It closes at once, and we delete
            its data after a 14-day period in which you can sign in again to keep it. See
            <a href="/delete-account">what we delete and what we must keep</a>.
        </p>

        <h2>7. Your rights</h2>
        <p>
            Subject to applicable law (including the Digital Personal Data Protection Act, 2023 in
            India, and GDPR where it applies), you may:
        </p>
        <ul>
            <li>access, correct, or update your personal data;</li>
            <li>request deletion / erasure of your personal data (patients: see <a href="/delete-account">how to delete your account</a>);</li>
            <li>withdraw consent (this won't affect prior lawful processing);</li>
            <li>request a portable copy of your data;</li>
            <li>nominate, where DPDP allows, another person to exercise your rights; and</li>
            <li>raise a grievance with our Grievance Officer (Section 11).</li>
        </ul>
        <p>
            If you are a <em>patient</em> whose data sits with a clinic, please contact that clinic
            (the fiduciary) first; we will assist the clinic in honouring your request.
            To exercise rights over data we control, email
            <a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a> with the subject
            "Data request" and your registered email/phone. We respond within 30 days.
        </p>

        <h2>8. Cookies</h2>
        <p>
            We use cookies and similar technologies to keep you signed in, remember preferences,
            keep the Services secure, and understand usage. You can control cookies through your
            browser settings; disabling some cookies may affect functionality. We do not control
            third-party cookies that those third parties may set.
        </p>
        <p>
            <strong>Analytics and advertising.</strong> On our public pages we use Google Analytics
            and the Meta (Facebook) Pixel to understand how visitors use the site and to measure and
            improve our advertising on Facebook and Instagram. These tools may set cookies and receive
            your IP address, browser details, the addresses of the public pages you visit (for
            example a doctor listing page), and general actions such as submitting a booking request,
            demo request or contact form, or creating an account. We do not send them your name,
            phone number, email, the reason for your visit, or any medical information, and they are
            not used in your logged-in patient account. You
            can limit ad tracking in your browser, in your device settings, or in your Facebook
            <a href="https://www.facebook.com/adpreferences" target="_blank" rel="noopener">ad preferences</a>.
        </p>

        <h2>9. Children</h2>
        <p>
            The Services are intended for clinics and adults. We do not knowingly create accounts for
            minors. Children's health records may be stored <em>by a clinic</em> as part of treatment,
            under the clinic's responsibility and the consent of a parent or guardian. A parent or
            guardian may also add a child as a family member in their own patient account.
        </p>

        <h2>10. Changes to this policy</h2>
        <p>
            We may update this policy from time to time. Material changes will be posted here with a
            new "Last updated" date. Your continued use of the Services after changes take effect
            means you accept the updated policy.
        </p>

        <h2 id="grievance">11. Grievance Officer &amp; contact</h2>
        <p>
            In accordance with the Information Technology Act, 2000, the IT (Intermediary Guidelines
            and Digital Media Ethics Code) Rules, 2021, and the DPDP Act, 2023, the contact details of
            our Grievance Officer are:
        </p>
        <div class="legal-contact">
            <p><strong>Grievance Officer — eClinicPro (Silver Webbuzz Pvt Ltd)</strong></p>
            <p>Email (privacy, grievances &amp; support): <a href="mailto:hello@eclinicpro.com">hello@eclinicpro.com</a></p>
            <p>Registered office: Ahmedabad, Gujarat, India</p>
        </div>
        <p class="legal-fine">
            We acknowledge grievances within 24 hours and aim to resolve them within 15 days as
            required under applicable Indian law.
        </p>

        <p class="legal-fine">
            See also our <a href="/terms">Terms of Service</a> and
            <a href="/refund-policy">Refund &amp; Cancellation Policy</a>.
        </p>
    </div>
</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
