/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
const eyeOffIcon = `
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M10.58 10.58a2 2 0 0 0 2.83 2.83"/>
        <path d="M16.68 16.68A10.94 10.94 0 0 1 12 18c-5 0-9.27-3.11-11-6 1.1-1.84 2.74-3.43 4.68-4.5"/>
        <path d="M22 12s-4.27-6-10-6c-1.06 0-2.07.19-3 .52"/>
        <path d="m2 2 20 20"/>
    </svg>`;

const eyeIcon = `
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
        <circle cx="12" cy="12" r="3"/>
    </svg>`;

function setFieldError(input, errorEl, message) {
    if (input) {
        input.classList.toggle("is-invalid", Boolean(message));
    }
    if (errorEl) {
        errorEl.textContent = message || "";
    }
}

function setBanner(banner, message, type) {
    if (!banner) {
        return;
    }

    if (!message) {
        banner.hidden = true;
        banner.textContent = "";
        banner.classList.remove("is-error", "is-success");
        return;
    }

    banner.hidden = false;
    banner.textContent = message;
    banner.classList.toggle("is-error", type === "error");
    banner.classList.toggle("is-success", type === "success");
}

function isValidEmail(value) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

document.querySelectorAll(".toggle-password").forEach((button) => {
    button.addEventListener("click", () => {
        const passwordInput = document.getElementById(button.getAttribute("data-target"));
        if (!passwordInput) {
            return;
        }

        const showing = passwordInput.type === "text";
        passwordInput.type = showing ? "password" : "text";
        button.innerHTML = showing ? eyeOffIcon : eyeIcon;
        button.setAttribute("aria-label", showing ? "Show password" : "Hide password");
    });
});

const loginForm = document.getElementById("loginForm");

if (loginForm) {
    const emailInput = document.getElementById("email");
    const passwordInput = document.getElementById("password");
    const rememberInput = document.getElementById("remember");
    const banner = document.getElementById("loginMessage");
    const savedEmail = localStorage.getItem("digitalequb.rememberedEmail");

    if (savedEmail && emailInput && rememberInput) {
        emailInput.value = savedEmail;
        rememberInput.checked = true;
    }

    loginForm.addEventListener("submit", (event) => {
        event.preventDefault();

        const email = emailInput.value.trim();
        const password = passwordInput.value;
        let valid = true;

        setBanner(banner, "");
        setFieldError(emailInput, document.getElementById("emailError"), "");
        setFieldError(passwordInput, document.getElementById("passwordError"), "");

        if (!email) {
            setFieldError(emailInput, document.getElementById("emailError"), "Enter your email address.");
            valid = false;
        } else if (!isValidEmail(email)) {
            setFieldError(emailInput, document.getElementById("emailError"), "Enter a valid email address.");
            valid = false;
        }

        if (!password) {
            setFieldError(passwordInput, document.getElementById("passwordError"), "Enter your password.");
            valid = false;
        }

        if (!valid) {
            setBanner(banner, "Please fix the highlighted fields.", "error");
            return;
        }

        if (rememberInput.checked) {
            localStorage.setItem("digitalequb.rememberedEmail", email);
        } else {
            localStorage.removeItem("digitalequb.rememberedEmail");
        }

        setBanner(banner, "Login details look good. Backend connection is still needed.", "success");
    });
}

const registerForm = document.getElementById("registerForm");

if (registerForm) {
    const fullNameInput = document.getElementById("fullname");
    const emailInput = document.getElementById("regEmail");
    const phoneInput = document.getElementById("phone");
    const faydaInput = document.getElementById("faydaNumber");
    const passwordInput = document.getElementById("regPassword");
    const confirmInput = document.getElementById("confirmPassword");
    const termsInput = document.getElementById("terms");
    const banner = document.getElementById("registerMessage");
    const strength = document.getElementById("passwordStrength");
    const ethiopianPhone = /^(09|07)\d{8}$|^\+251(9|7)\d{8}$/;
    const strongPassword = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{8,}$/;

    const updateStrength = () => {
        const value = passwordInput.value;
        if (!strength) {
            return;
        }

        if (!value) {
            strength.hidden = true;
            return;
        }

        let score = 0;
        if (value.length >= 8) score += 1;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score += 1;
        if (/\d/.test(value)) score += 1;
        if (/[@$!%*?&#]/.test(value)) score += 1;

        const level = score <= 2 ? "weak" : score === 3 ? "fair" : "strong";
        const width = score <= 2 ? "34%" : score === 3 ? "67%" : "100%";
        strength.hidden = false;
        strength.dataset.level = level;
        strength.querySelector(".strength-bar span").style.width = width;
        strength.querySelector(".strength-label").textContent = level[0].toUpperCase() + level.slice(1);
    };

    passwordInput.addEventListener("input", updateStrength);

    faydaInput.addEventListener("input", () => {
        faydaInput.value = faydaInput.value.replace(/\D/g, "").slice(0, 14);
    });

    registerForm.addEventListener("submit", (event) => {
        event.preventDefault();

        const fullName = fullNameInput.value.trim();
        const email = emailInput.value.trim();
        const phone = phoneInput.value.trim();
        const fayda = faydaInput.value.trim();
        const password = passwordInput.value;
        const confirmPassword = confirmInput.value;
        let valid = true;

        setBanner(banner, "");
        [
            [fullNameInput, "fullnameError"],
            [emailInput, "regEmailError"],
            [phoneInput, "phoneError"],
            [faydaInput, "faydaError"],
            [passwordInput, "regPasswordError"],
            [confirmInput, "confirmPasswordError"]
        ].forEach(([input, errorId]) => setFieldError(input, document.getElementById(errorId), ""));
        document.getElementById("termsError").textContent = "";

        if (!fullName) {
            setFieldError(fullNameInput, document.getElementById("fullnameError"), "Enter your full name.");
            valid = false;
        }

        if (!email) {
            setFieldError(emailInput, document.getElementById("regEmailError"), "Enter your email address.");
            valid = false;
        } else if (!isValidEmail(email)) {
            setFieldError(emailInput, document.getElementById("regEmailError"), "Enter a valid email address.");
            valid = false;
        }

        if (!phone) {
            setFieldError(phoneInput, document.getElementById("phoneError"), "Enter your phone number.");
            valid = false;
        } else if (!ethiopianPhone.test(phone)) {
            setFieldError(phoneInput, document.getElementById("phoneError"), "Use 0912345678 or +251912345678.");
            valid = false;
        }

        if (!/^\d{14}$/.test(fayda)) {
            setFieldError(faydaInput, document.getElementById("faydaError"), "Enter your 14-digit Fayda ID.");
            valid = false;
        }

        if (!strongPassword.test(password)) {
            setFieldError(passwordInput, document.getElementById("regPasswordError"), "Use 8+ characters with uppercase, lowercase, a number, and a special character.");
            valid = false;
        }

        if (password !== confirmPassword) {
            setFieldError(confirmInput, document.getElementById("confirmPasswordError"), "Passwords do not match.");
            valid = false;
        }

        if (!termsInput.checked) {
            document.getElementById("termsError").textContent = "Please agree to the Terms and Privacy Policy.";
            valid = false;
        }

        if (!valid) {
            setBanner(banner, "Please fix the highlighted fields.", "error");
            return;
        }

        setBanner(banner, "Registration details look good. Backend connection is still needed.", "success");
    });
}

const forgotForm = document.getElementById("forgotForm");

if (forgotForm) {
    const emailInput = document.getElementById("forgotEmail");
    const banner = document.getElementById("forgotMessage");

    forgotForm.addEventListener("submit", (event) => {
        event.preventDefault();
        const email = emailInput.value.trim();

        setFieldError(emailInput, document.getElementById("forgotEmailError"), "");
        setBanner(banner, "");

        if (!email) {
            setFieldError(emailInput, document.getElementById("forgotEmailError"), "Enter your email address.");
            setBanner(banner, "Please fix the highlighted field.", "error");
            return;
        }

        if (!isValidEmail(email)) {
            setFieldError(emailInput, document.getElementById("forgotEmailError"), "Enter a valid email address.");
            setBanner(banner, "Please fix the highlighted field.", "error");
            return;
        }

        setBanner(banner, "If an account exists for this email, reset instructions will be sent once the backend is connected.", "success");
    });
}

hi
