const csrf = document.querySelector('input[name="csrf"]')?.value || "";
const fanForm = document.getElementById("fanForm");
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

async function postJson(url, payload) {
    const response = await fetch(url, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload),
    });
    const data = await response.json().catch(() => ({ ok: false, message: "Unexpected server response." }));
    return data;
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

        fanForm.hidden = true;
        otpForm.hidden = false;
        showBanner(result.message || "OTP sent.", "success");
        document.getElementById("otp")?.focus();
    });
}

if (otpForm) {
    otpForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        const otp = digits(document.getElementById("otp").value);
        setError("otpError", "");
        showBanner("");

        if (otp.length !== 6) {
            setError("otpError", "Enter the 6-digit OTP.");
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

        if (result.profile && profileReview) {
            otpForm.hidden = true;
            profileReview.hidden = false;
            fillProfile(result.profile);
            showBanner("Review your Fayda details, then confirm.", "success");
        }
    });
}

document.getElementById("backToFan")?.addEventListener("click", () => {
    otpForm.hidden = true;
    fanForm.hidden = false;
    if (profileReview) profileReview.hidden = true;
    showBanner("");
});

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
