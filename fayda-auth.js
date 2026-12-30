/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
const csrf = document.querySelector('input[name="csrf"]')?.value || "";
const fanForm = document.getElementById("fanForm");
const phoneForm = document.getElementById("phoneForm");
const otpForm = document.getElementById("otpForm");
const banner = document.getElementById("formMessage");
const profileReview = document.getElementById("profileReview");

function i18n(text, replace) {
    let out = (window.I18N && window.I18N[text]) || text;
    if (replace) {
        Object.keys(replace).forEach((key) => {
            out = out.replace("{" + key + "}", String(replace[key]));
        });
    }
    return out;
}

function publicAuthMessage(message, fallback) {
    const text = String(message || "").trim();
    if (!text) return fallback || "";
    if (/\/api\/v\d+\//i.test(text) || /proceed to \/api/i.test(text) || /dispatched to the registered phone/i.test(text)) {
        return fallback || "";
    }
    return text;
}

function showBanner(message, type) {
    if (!banner) return;
    const raw = String(message || "").trim();
    const safe = raw ? publicAuthMessage(raw, type === "error" ? i18n("Could not send OTP.") : i18n("OTP sent.")) : "";
    banner.hidden = !safe;
    banner.textContent = safe;
    banner.classList.toggle("is-error", type === "error");
    banner.classList.toggle("is-success", type === "success");
}

function setError(id, message) {
    const el = document.getElementById(id);
    if (el) el.textContent = message || "";
}

function digits(value) {
    return (value || "").replace(/\D+/g, "");
}

function isValidLoginPhone(value) {
    let digitsOnly = digits(value);
    if (digitsOnly.startsWith("00251")) digitsOnly = digitsOnly.slice(2);
    if (digitsOnly.startsWith("251") && digitsOnly.length === 12) {
        return digitsOnly.startsWith("2519") || digitsOnly.startsWith("2517");
    }
    if (digitsOnly.startsWith("0") && digitsOnly.length === 10) {
        return digitsOnly.startsWith("09") || digitsOnly.startsWith("07");
    }
    return digitsOnly.length === 9 && (digitsOnly.startsWith("9") || digitsOnly.startsWith("7"));
}

async function postJson(url, payload) {
    const response = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
    });
    const data = await response.json().catch(() => ({ ok: false, message: i18n("Unexpected server response.") }));
    return data;
}

function showOtpStep(form, message) {
    form.hidden = true;
    otpForm.hidden = false;
    showBanner(message || i18n("OTP sent."), "success");
    document.getElementById("otp")?.focus();
}

if (phoneForm) {
    phoneForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const phoneInput = document.getElementById("phone");
        const phone = phoneInput.value.trim();

        setError("phoneError", "");
        showBanner("");

        if (!isValidLoginPhone(phone)) {
            setError("phoneError", i18n("Enter a valid Ethiopian phone number."));
            return;
        }

        const button = phoneForm.querySelector("button[type='submit']");
        button.disabled = true;
        const result = await postJson("api/otp-start.php", { csrf, phone, purpose: "login" });
        button.disabled = false;

        if (!result.ok) {
            showBanner(result.message || i18n("Could not send OTP."), "error");
            return;
        }

        showOtpStep(phoneForm, result.message);
        startResendCountdown();
    });
}

function startResendCountdown() {
    const button = document.getElementById("resendOtp");
    if (!button) return;
    let left = 30;
    button.disabled = true;
    button.textContent = i18n("Resend OTP in {seconds}s", { seconds: left });
    const timer = setInterval(() => {
        left -= 1;
        if (left <= 0) {
            clearInterval(timer);
            button.disabled = false;
            button.textContent = i18n("Resend OTP");
            return;
        }
        button.textContent = i18n("Resend OTP in {seconds}s", { seconds: left });
    }, 1000);
}

document.getElementById("resendOtp")?.addEventListener("click", async () => {
    const phone = document.getElementById("phone")?.value.trim() || "";
    const button = document.getElementById("resendOtp");
    if (!phoneForm || !button) return;
    button.disabled = true;
    const result = await postJson("api/otp-start.php", { csrf, phone, purpose: "login" });
    if (!result.ok) {
        button.disabled = false;
        showBanner(result.message || i18n("Could not resend OTP."), "error");
        return;
    }
    showBanner(result.message || i18n("OTP sent."), "success");
    startResendCountdown();
});

if (fanForm) {
    fanForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const fanInput = document.getElementById("fan");
        const terms = document.getElementById("terms");
        const fan = digits(fanInput.value);
        const purpose = fanForm.dataset.purpose || "register";

        setError("fanError", "");
        setError("termsError", "");
        showBanner("");

        if (fan.length !== 16) {
            setError("fanError", i18n("Enter your 16-digit Fayda FAN."));
            return;
        }

        if (purpose === "register" && terms && !terms.checked) {
            setError("termsError", i18n("Please agree to the Terms and Privacy Policy."));
            return;
        }

        const button = fanForm.querySelector("button[type='submit']");
        button.disabled = true;
        const result = await postJson("api/otp-start.php", { csrf, fan, purpose });
        button.disabled = false;

        if (!result.ok) {
            showBanner(result.message || i18n("Could not send OTP."), "error");
            return;
        }

        showOtpStep(fanForm, result.message);
    });
}

if (otpForm) {
    otpForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const otp = digits(document.getElementById("otp").value);
        setError("otpError", "");
        showBanner("");

        if (otp.length !== 6) {
            setError("otpError", i18n("Enter the 6-digit OTP."));
            return;
        }

        const button = otpForm.querySelector("button[type='submit']");
        button.disabled = true;
        const result = await postJson("api/otp-verify.php", { csrf, otp });
        button.disabled = false;

        if (!result.ok) {
            showBanner(result.message || i18n("OTP verification failed."), "error");
            return;
        }

        if (result.redirect) {
            window.digitalequbMarkSession?.("member");
            window.location.href = result.redirect;
            return;
        }

        if (result.profile && result.profile.needs_face_check && window.startRegistrationFaceCheck) {
            window.startRegistrationFaceCheck(result.profile);
            return;
        }

        if (result.profile && profileReview) {
            otpForm.hidden = true;
            profileReview.hidden = false;
            fillProfile(result.profile);
            showBanner(i18n("Review your Fayda details, then confirm."), "success");
        }
    });
}

function resetAuthForms() {
    if (otpForm) otpForm.hidden = true;
    if (fanForm) fanForm.hidden = false;
    if (phoneForm) phoneForm.hidden = false;
    if (profileReview) profileReview.hidden = true;
    const faceCheckPanel = document.getElementById("faceCheck");
    if (faceCheckPanel) faceCheckPanel.hidden = true;
    if (window.stopRegistrationFaceCamera) window.stopRegistrationFaceCamera();
    showBanner("");
}

document.getElementById("backToFan")?.addEventListener("click", resetAuthForms);
document.getElementById("backToPhone")?.addEventListener("click", resetAuthForms);

document.getElementById("confirmRegister")?.addEventListener("click", async () => {
    const button = document.getElementById("confirmRegister");
    button.disabled = true;
    const result = await postJson("api/register-complete.php", { csrf });
    button.disabled = false;

    if (!result.ok) {
        showBanner(result.message || i18n("Could not create the account."), "error");
        return;
    }

    window.digitalequbMarkSession?.("member");
    window.location.href = result.redirect || "member.php";
});

function fillProfile(profile) {
    document.getElementById("profileName").textContent = profile.full_name || "";
    document.getElementById("profileNameAm").textContent = profile.full_name_am || "";
    document.getElementById("profileFan").textContent = profile.fan || "";
    document.getElementById("profilePhone").textContent = profile.phone || i18n("Not provided");
    document.getElementById("profileAddress").textContent = profile.address || i18n("Not provided");
    document.getElementById("profileDob").textContent = profile.dob || i18n("Not provided");
    document.getElementById("profileAge").textContent = profile.age ?? i18n("Not provided");
    document.getElementById("profileGender").textContent = profile.gender || i18n("Not provided");

    const photo = document.getElementById("profilePhoto");
    if (profile.photo) {
        photo.src = profile.photo;
        photo.hidden = false;
    } else {
        photo.hidden = true;
    }
}
