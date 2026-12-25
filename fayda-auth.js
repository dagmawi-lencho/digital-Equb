const csrf = document.querySelector('input[name="csrf"]')?.value || "";
const fanForm = document.getElementById("fanForm");
const phoneForm = document.getElementById("phoneForm");
const otpForm = document.getElementById("otpForm");
const banner = document.getElementById("formMessage");
const profileReview = document.getElementById("profileReview");

function showBanner(message, type) {
    if (!banner) return;
    banner.hidden = !message;
    banner.textContent = message || "";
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
    const data = await response.json().catch(() => ({ ok: false, message: "Unexpected server response." }));
    return data;
}

function showOtpStep(form, message) {
    form.hidden = true;
    otpForm.hidden = false;
    showBanner(message || "OTP sent.", "success");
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
            setError("phoneError", "Enter a valid Ethiopian phone number.");
            return;
        }

        const button = phoneForm.querySelector("button[type='submit']");
        button.disabled = true;
        const result = await postJson("api/otp-start.php", { csrf, phone, purpose: "login" });
        button.disabled = false;

        if (!result.ok) {
            showBanner(result.message || "Could not send OTP.", "error");
            return;
        }

        showOtpStep(phoneForm, result.message);
    });
}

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
            setError("fanError", "Enter your 16-digit Fayda FAN.");
            return;
        }

        if (purpose === "register" && terms && !terms.checked) {
            setError("termsError", "Please agree to the Terms and Privacy Policy.");
            return;
        }

        const button = fanForm.querySelector("button[type='submit']");
        button.disabled = true;
        const result = await postJson("api/otp-start.php", { csrf, fan, purpose });
        button.disabled = false;

        if (!result.ok) {
            showBanner(result.message || "Could not send OTP.", "error");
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

        const loginOtp = Boolean(phoneForm);
        if (loginOtp ? (otp.length < 4 || otp.length > 6) : otp.length !== 6) {
            setError("otpError", loginOtp ? "Enter the OTP sent to your phone." : "Enter the 6-digit OTP.");
            return;
        }

        const button = otpForm.querySelector("button[type='submit']");
        button.disabled = true;
        const result = await postJson("api/otp-verify.php", { csrf, otp });
        button.disabled = false;

        if (!result.ok) {
            showBanner(result.message || "OTP verification failed.", "error");
            return;
        }

        if (result.redirect) {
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
            showBanner("Review your Fayda details, then confirm.", "success");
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
        showBanner(result.message || "Could not create the account.", "error");
        return;
    }

    window.location.href = result.redirect || "member.php";
});

function fillProfile(profile) {
    document.getElementById("profileName").textContent = profile.full_name || "";
    document.getElementById("profileNameAm").textContent = profile.full_name_am || "";
    document.getElementById("profileFan").textContent = profile.fan || "";
    document.getElementById("profilePhone").textContent = profile.phone || "Not provided";
    document.getElementById("profileAddress").textContent = profile.address || "Not provided";
    document.getElementById("profileDob").textContent = profile.dob || "Not provided";
    document.getElementById("profileAge").textContent = profile.age ?? "Not provided";
    document.getElementById("profileGender").textContent = profile.gender || "Not provided";

    const photo = document.getElementById("profilePhoto");
    if (profile.photo) {
        photo.src = profile.photo;
        photo.hidden = false;
    } else {
        photo.hidden = true;
    }
}
