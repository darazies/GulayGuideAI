/* gulayguide-auth.js */

/* ── CAPTCHA ── */
let captchaVerified = false;

function isCaptchaRequired() {
    return Boolean(document.querySelector('.g-recaptcha'));
}

function onCaptchaSuccess(token) {
    captchaVerified = true;
    // Store the token in the hidden input field
    const tokenInput = document.getElementById('g-recaptcha-response');
    if (tokenInput) {
        tokenInput.value = token;
    }
}

/* ── Password visibility toggle ── */
function togglePw(id, icon) {
    const inp = document.getElementById(id);
    inp.type = inp.type === 'password' ? 'text' : 'password';
    icon.textContent = inp.type === 'password' ? 'Show' : 'Hide';
}

/* ── Password requirements ── */
function getPasswordRequirements() {
    return {
        length: password => password.length >= 8,
        lowercase: password => /[a-z]/.test(password),
        uppercase: password => /[A-Z]/.test(password),
        number: password => /[0-9]/.test(password),
        special: password => /[!@#$%^&*(),.?":{}|<>\[\]\\/~`\-_=+;]/.test(password),
    };
}

function updateRegPasswordRequirements() {
    const reqElement = document.getElementById('regPasswordRequirements');
    if (!reqElement) return;
    const password = document.getElementById('password')?.value || '';
    const requirements = getPasswordRequirements();
    const hasInput = password.length > 0;

    Array.from(reqElement.querySelectorAll('.requirement-item')).forEach(item => {
        const key = item.dataset.requirement;
        const isValid = key && requirements[key] ? requirements[key](password) : false;
        item.classList.toggle('valid', hasInput && isValid);
        item.classList.toggle('invalid', hasInput && !isValid);
        const icon = item.querySelector('.requirement-icon');
        if (icon) {
            icon.textContent = isValid ? '✔' : '•';
        }
    });
}

function updateResetPasswordRequirements() {
    const reqElement = document.getElementById('resetPasswordRequirements');
    if (!reqElement) return;
    const password = document.getElementById('password')?.value || '';
    const requirements = getPasswordRequirements();
    const hasInput = password.length > 0;

    Array.from(reqElement.querySelectorAll('.requirement-item')).forEach(item => {
        const key = item.dataset.requirement;
        const isValid = key && requirements[key] ? requirements[key](password) : false;
        item.classList.toggle('valid', hasInput && isValid);
        item.classList.toggle('invalid', hasInput && !isValid);
        const icon = item.querySelector('.requirement-icon');
        if (icon) {
            icon.textContent = isValid ? '✔' : '•';
        }
    });
}

function validateRegisterPassword() {
    const password = document.getElementById('password')?.value || '';
    const requirements = getPasswordRequirements();
    return Object.values(requirements).every(fn => fn(password));
}

function validateResetPassword() {
    const password = document.getElementById('password')?.value || '';
    const requirements = getPasswordRequirements();
    return Object.values(requirements).every(fn => fn(password));
}

/* ── Password strength ── */
function checkStrength() {
    const v = document.getElementById('password') ? document.getElementById('password').value : '';
    const s = document.getElementById('pwStrength');
    if (!s) return;
    if (!v) { s.classList.remove('show'); return; }
    s.classList.add('show');

    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
    if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) score++;

    const bars  = ['bar1', 'bar2', 'bar3'];
    const cls   = ['weak', 'medium', 'strong'];
    const lbl   = ['Weak', 'Fair', 'Strong'];
    const colors = ['var(--error)', 'var(--warn)', 'var(--success)'];

    bars.forEach((b, i) => {
        const el = document.getElementById(b);
        if (!el) return;
        el.className = 'pw-bar';
        if (i < score) el.classList.add(cls[score - 1]);
    });

    const label = document.getElementById('pwLabel');
    if (label) {
        label.textContent = lbl[score - 1] || 'Weak';
        label.style.color = colors[score - 1] || 'var(--error)';
    }
}

/* ── Error helpers ── */
function showErr(id, msg) {
    const el = document.getElementById(id);
    if (!el) return;
    if (msg) el.textContent = msg;
    el.classList.add('show');
}

function hideErr(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('show');
}

function markInput(id, hasError) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('error', hasError);
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(e => e.classList.remove('show'));
    document.querySelectorAll('input').forEach(i => i.classList.remove('error'));
}

/* ── Toast ── */
function toast(msg) {
    const t = document.getElementById('toast');
    if (!t) return;
    document.getElementById('toastMsg').textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 3500);
}

/* ── Validate email format ── */
function isValidEmail(v) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v);
}

/* ── Form submit handlers ── */
document.addEventListener('DOMContentLoaded', () => {

    /* Login form */
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', function (e) {
            clearErrors();
            const login    = document.getElementById('login').value.trim();
            const password = document.getElementById('password').value;
            let valid = true;

            if (!login) {
                showErr('loginEmailErr', 'The username/email field is required.');
                markInput('login', true);
                valid = false;
            } else if (login.includes('@') && !isValidEmail(login)) {
                showErr('loginEmailErr', 'Invalid email format.');
                markInput('login', true);
                valid = false;
            }

            if (!password) {
                showErr('loginPassErr', 'Password is required.');
                markInput('password', true);
                valid = false;
            }

            if (isCaptchaRequired() && !captchaVerified) {
                showErr('loginCaptchaErr', 'Please complete the CAPTCHA verification.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }

    /* Register form */
    const registerForm = document.getElementById('register-form');
    if (registerForm) {
        registerForm.addEventListener('submit', function (e) {
            clearErrors();
            const name    = document.getElementById('name').value.trim();
            const email   = document.getElementById('email').value.trim();
            const pass    = document.getElementById('password').value;
            const confirm = document.getElementById('password_confirmation').value;
            let valid = true;

            if (!name) {
                showErr('regNameErr', 'Full name is required.');
                markInput('name', true);
                valid = false;
            }

            if (!email) {
                showErr('regEmailErr', 'Email is required.');
                markInput('email', true);
                valid = false;
            } else if (!isValidEmail(email)) {
                showErr('regEmailErr', 'Invalid email format.');
                markInput('email', true);
                valid = false;
            }

            if (!pass) {
                showErr('regPassErr', 'Password is required.');
                markInput('password', true);
                valid = false;
            } else if (!validateRegisterPassword()) {
                showErr('regPassErr', 'Password does not meet all requirements.');
                markInput('password', true);
                valid = false;
            }

            if (pass && !confirm) {
                showErr('regConfirmErr', 'Please confirm your password.');
                markInput('password_confirmation', true);
                valid = false;
            } else if (pass && confirm && pass !== confirm) {
                showErr('regConfirmErr', 'Passwords do not match.');
                markInput('password_confirmation', true);
                valid = false;
            }

            if (isCaptchaRequired() && !captchaVerified) {
                showErr('regCaptchaErr', 'Please complete the CAPTCHA verification.');
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }

    /* Forgot password form */
    const forgotForm = document.getElementById('forgot-form');
    if (forgotForm) {
        forgotForm.addEventListener('submit', function (e) {
            clearErrors();
            const email = document.getElementById('email').value.trim();

            if (!email) {
                showErr('forgotEmailErr', 'Email is required.');
                markInput('email', true);
                e.preventDefault();
                return;
            }
            if (!isValidEmail(email)) {
                showErr('forgotEmailErr', 'Invalid email format.');
                markInput('email', true);
                e.preventDefault();
            }
        });
    }

    /* Reset password form */
    const resetForm = document.getElementById('reset-form');
    if (resetForm) {
        resetForm.addEventListener('submit', function (e) {
            clearErrors();
            const np = document.getElementById('password').value;
            const nc = document.getElementById('password_confirmation').value;
            let valid = true;

            if (!np) {
                showErr('newPassErr', 'Password is required.');
                markInput('password', true);
                valid = false;
            } else if (!validateResetPassword()) {
                showErr('newPassErr', 'Password does not meet all requirements.');
                markInput('password', true);
                valid = false;
            }

            if (!nc) {
                showErr('confirmErr', 'Please confirm your new password.');
                markInput('password_confirmation', true);
                valid = false;
            } else if (np && np !== nc) {
                showErr('confirmErr', 'Passwords do not match.');
                markInput('password_confirmation', true);
                valid = false;
            }

            if (!valid) e.preventDefault();
        });
    }

    /* Email verification OTP input */
    const emailOtpInput = document.getElementById('email_verification_otp');
    if (emailOtpInput) {
        emailOtpInput.addEventListener('input', function (event) {
            const original = event.target.value;
            const digitsOnly = original.replace(/\D/g, '').slice(0, 6);
            if (digitsOnly !== original) {
                event.target.value = digitsOnly;
            }
        });

        const emailOtpForm = document.getElementById('emailVerificationForm');
        if (emailOtpForm) {
            emailOtpForm.addEventListener('submit', function (e) {
                if (emailOtpInput.value.trim().length !== 6) {
                    clearErrors();
                    showErr('otpError', 'Please enter the full 6-digit verification code.');
                    markInput('email_verification_otp', true);
                    e.preventDefault();
                }
            });
        }
    }

});
