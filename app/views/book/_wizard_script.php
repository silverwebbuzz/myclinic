<script>
document.addEventListener('alpine:init', () => {
    Alpine.store('bookPatient', {
        loggedIn: <?= $patientLoggedIn ? 'true' : 'false' ?>,
        name: <?= json_encode((string) $patientName) ?>,
        firstName() {
            const n = (this.name || '').trim();
            if (!n) return 'Patient';
            return n.split(/\s+/)[0] || 'Patient';
        },
        initial() {
            const n = this.firstName();
            return n ? n.charAt(0).toUpperCase() : 'P';
        },
        setPatient(p) {
            this.loggedIn = true;
            this.name = p.name || p.first_name || '';
        },
        clear() {
            this.loggedIn = false;
            this.name = '';
        },
    });
});

<?php
$bookCaptchaOn  = class_exists(\App\Services\RecaptchaService::class) && \App\Services\RecaptchaService::enabled();
$bookCaptchaKey = $bookCaptchaOn ? \App\Services\RecaptchaService::siteKey() : '';
?>
function bookingWizard() {
    const bookApi = <?= json_encode($bookConfig, JSON_UNESCAPED_SLASHES) ?>;
    const AUTH_ERRORS = {
        captcha_failed: 'Please tick “I’m not a robot” and try again.',
        account_not_found: 'No account on this number. Switch to Create account.',
        account_exists: 'Account already exists. Switch to Sign in.',
        invalid_phone: 'That mobile number doesn’t look right.',
        invalid_code: 'Wrong code — try again.',
        expired: 'That code has expired. Go back and request a new one.',
        no_code_issued: 'No code was requested for this number. Go back and request one.',
        resend_too_soon: 'Please wait a moment before requesting another code.',
        otp_locked: 'Too many attempts. Please try again in a few minutes.',
        too_many_attempts: 'Too many attempts. Please try again in a few minutes.',
        not_whatsapp: 'This number isn’t on WhatsApp, so we can’t send the code.',
        account_disabled: 'This account has been disabled. Please contact support.',
        phone_required: 'Please enter your mobile number.',
        phone_and_code_required: 'Please enter the 6-digit code.',
    };
    return {
        step: 1,
        doctorId: '<?= (int) ($doctorId ?? 0) ?>',
        selectedDate: '<?= htmlspecialchars($days[0]['date'] ?? date('Y-m-d')) ?>',
        selectedSlot: '',
        selectedSlotLabel: '',
        allSlots: [],
        morningSlots: [],
        eveningSlots: [],
        loadingSlots: false,
        slotMeta: null,
        loggedIn: <?= $patientLoggedIn ? 'true' : 'false' ?>,
        phone: <?= json_encode($patientPhoneDisplay) ?>,
        phoneRaw: <?= json_encode((string) $patientPhone) ?>,
        bookerName: <?= json_encode((string) $patientName) ?>,
        name: <?= json_encode((string) $patientName) ?>,
        familyMembers: [],
        selectedFamilyMemberId: '',
        familyRelations: {
            self: 'Self', spouse: 'Spouse', mother: 'Mother', father: 'Father',
            son: 'Son', daughter: 'Daughter', guardian: 'Guardian', other: 'Other',
        },
        submitting: false,
        // Inline patient auth (step 2)
        authStep: 'phone',
        authIntent: 'signin',
        authPhoneDigits: '',
        authCode: '',
        authName: '',
        authNameHint: '',
        authExists: false,
        authError: '',
        authDevCode: '',
        authBusy: false,
        // reCAPTCHA (only when enabled in platform settings). One widget per step —
        // a token is single-use, so the code step needs a fresh one.
        captchaOn: <?= $bookCaptchaOn ? 'true' : 'false' ?>,
        captchaKey: <?= json_encode($bookCaptchaKey) ?>,
        capIds: { phone: null, code: null },

        ensureCaptcha(kind) {
            if (!this.captchaOn || !this.captchaKey || this.capIds[kind] !== null) return;
            if (!window.grecaptcha && window.ecpLoadRecaptcha) {
                window.ecpLoadRecaptcha();
            } else if (!window.grecaptcha && !document.getElementById('ecp-recaptcha-js')) {
                const sc = document.createElement('script');
                sc.id = 'ecp-recaptcha-js';
                sc.src = 'https://www.google.com/recaptcha/api.js';
                sc.async = true; sc.defer = true;
                document.head.appendChild(sc);
            }
            let tries = 0;
            const t = setInterval(() => {
                const el = this.$refs['cap_' + kind];
                if (this.capIds[kind] !== null || ++tries > 80) { clearInterval(t); return; }
                if (window.grecaptcha && typeof grecaptcha.render === 'function' && el) {
                    try {
                        this.capIds[kind] = grecaptcha.render(el, { sitekey: this.captchaKey });
                        if (window.ecpFitCaptcha) window.ecpFitCaptcha(); // slot is created after page load
                    } catch (e) { /* already rendered */ }
                    clearInterval(t);
                }
            }, 250);
        },
        captchaToken(kind) {
            if (!this.captchaOn || this.capIds[kind] === null || !window.grecaptcha) return '';
            try { return grecaptcha.getResponse(this.capIds[kind]) || ''; } catch (e) { return ''; }
        },
        resetCaptcha(kind) {
            if (!this.captchaOn || this.capIds[kind] === null || !window.grecaptcha) return;
            try { grecaptcha.reset(this.capIds[kind]); } catch (e) {}
        },

        init() {
            this.loadSlots();
            this.refreshSession().then(() => {
                if (this.loggedIn) this.loadFamilyMembers();
            });
        },

        displayPhoneFromE164(e164) {
            const d = String(e164 || '').replace(/\D/g, '');
            if (d.length >= 10) return d.slice(-10);
            return d;
        },

        async refreshSession() {
            try {
                const r = await fetch(bookApi.authMe, { credentials: 'same-origin' });
                const data = await r.json();
                if (data.ok && data.patient) {
                    this.applyPatient(data.patient);
                }
            } catch (e) { /* guest */ }
        },

        applyPatient(p) {
            this.loggedIn = true;
            this.bookerName = p.name || '';
            this.name = p.name || '';
            this.phoneRaw = p.phone || '';
            this.phone = this.displayPhoneFromE164(p.phone);
            this.authStep = 'phone';
            this.authError = '';
            this.loadFamilyMembers();
            if (typeof Alpine !== 'undefined' && Alpine.store('bookPatient')) {
                Alpine.store('bookPatient').setPatient(p);
            }
        },

        async loadFamilyMembers() {
            if (!this.loggedIn) {
                this.familyMembers = [];
                this.selectedFamilyMemberId = '';
                return;
            }
            try {
                const r = await fetch(bookApi.familyUrl, { credentials: 'same-origin' });
                const data = await r.json();
                this.familyMembers = data.ok ? (data.members || []) : [];
                if (this.familyMembers.length > 0) {
                    const selfRow = this.familyMembers.find(m => m.is_self) || this.familyMembers[0];
                    this.selectedFamilyMemberId = String(selfRow.id);
                    this.applyFamilySelection();
                } else {
                    this.name = this.bookerName;
                    this.selectedFamilyMemberId = '';
                }
            } catch (e) {
                this.familyMembers = [];
                this.name = this.bookerName;
                this.selectedFamilyMemberId = '';
            }
        },

        familyOptionLabel(m) {
            const rel = this.familyRelations[m.relation] || m.relation || 'Member';
            return m.name + ' (' + rel + ')';
        },

        applyFamilySelection() {
            const id = String(this.selectedFamilyMemberId || '');
            const m = this.familyMembers.find(row => String(row.id) === id);
            this.name = m ? (m.name || this.bookerName) : this.bookerName;
        },

        async sendAuthOtp() {
            if (this.authPhoneDigits.length < 10) return;
            this.authError = '';
            const cap = this.captchaToken('phone');
            if (this.captchaOn && !cap) {
                this.ensureCaptcha('phone');
                this.authError = AUTH_ERRORS.captcha_failed;
                return;
            }
            this.authBusy = true;
            this.authDevCode = '';
            try {
                const r = await fetch(bookApi.authSendOtp, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        phone: this.authPhoneDigits,
                        intent: this.authIntent,
                        'g-recaptcha-response': cap || undefined,
                    }),
                });
                const data = await r.json();
                if (!r.ok || !data.ok) {
                    this.resetCaptcha('phone');
                    this.authError = AUTH_ERRORS[data.error] || 'Could not send the code. Please try again.';
                    return;
                }
                this.authExists = !!data.exists;
                this.authNameHint = data.name_hint || '';
                if (!this.authExists && this.authName) { /* keep typed name */ }
                this.authDevCode = data.dev_code || '';
                this.authStep = 'code';
                this.resetCaptcha('phone');
                this.$nextTick(() => this.ensureCaptcha('code'));
            } catch (e) {
                this.authError = 'Network error — try again';
            } finally {
                this.authBusy = false;
            }
        },

        async verifyAuthOtp() {
            if (this.authCode.length < 6) return;
            this.authError = '';
            const cap = this.captchaToken('code');
            if (this.captchaOn && !cap) {
                this.ensureCaptcha('code');
                this.authError = AUTH_ERRORS.captcha_failed;
                return;
            }
            this.authBusy = true;
            try {
                const r = await fetch(bookApi.authVerifyOtp, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({
                        phone: this.authPhoneDigits,
                        code: this.authCode,
                        name: this.authExists ? undefined : this.authName,
                        'g-recaptcha-response': cap || undefined,
                    }),
                });
                const data = await r.json();
                if (!r.ok || !data.ok || !data.patient) {
                    this.resetCaptcha('code');
                    this.authError = AUTH_ERRORS[data.error] || 'Verification failed. Please try again.';
                    return;
                }
                this.applyPatient(data.patient);
            } catch (e) {
                this.authError = 'Network error — try again';
            } finally {
                this.authBusy = false;
            }
        },

        async logoutPatient() {
            try {
                await fetch(bookApi.authLogout, { method: 'POST', credentials: 'same-origin' });
            } catch (e) { /* ignore */ }
            this.loggedIn = false;
            this.bookerName = '';
            this.name = '';
            this.phone = '';
            this.phoneRaw = '';
            this.familyMembers = [];
            this.selectedFamilyMemberId = '';
            this.authStep = 'phone';
            this.authPhoneDigits = '';
            this.authCode = '';
            this.authName = '';
            this.authDevCode = '';
            if (typeof Alpine !== 'undefined' && Alpine.store('bookPatient')) {
                Alpine.store('bookPatient').clear();
            }
        },

        selectDate(d) {
            this.selectedDate = d;
            this.selectedSlot = '';
            this.loadSlots();
        },

        goNext() {
            if (!this.selectedSlot) return;
            this.step = 2;
            this.refreshSession();
            if (this.loggedIn) this.loadFamilyMembers();
            if (window.innerWidth < 1024) {
                this.$el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        async loadSlots() {
            if (!this.doctorId || !this.selectedDate) return;
            this.loadingSlots = true;
            try {
                const r = await fetch(bookApi.slotsUrl + '?doctor_id=' + this.doctorId + '&date=' + this.selectedDate);
                const data = await r.json();
                const all = (data.slots || []).map(s => ({
                    ...s,
                    label: this._formatTime(s.time),
                    hour: parseInt(s.time.split(':')[0], 10),
                }));
                this.allSlots = all;
                this.morningSlots = all.filter(s => s.hour < 13);
                this.eveningSlots = all.filter(s => s.hour >= 13);
                this.slotMeta = data.meta || null;
                if (data.meta) {
                    console.debug('[book slots]', data.meta);
                }
            } catch (e) {
                this.allSlots = [];
                this.morningSlots = [];
                this.eveningSlots = [];
                this.slotMeta = null;
            } finally {
                this.loadingSlots = false;
            }
        },

        async lookupPatient() { /* legacy — booking now uses OTP auth */ },

        _formatTime(hhmm) {
            const [h, m] = hhmm.split(':').map(n => parseInt(n, 10));
            const period = h >= 12 ? 'PM' : 'AM';
            const h12 = h === 0 ? 12 : (h > 12 ? h - 12 : h);
            return h12 + ':' + String(m).padStart(2, '0') + ' ' + period;
        },

        formatDate(dStr) {
            try {
                const d = new Date(dStr + 'T00:00');
                return d.toLocaleDateString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
            } catch (e) { return dStr; }
        },
    };
}
</script>
