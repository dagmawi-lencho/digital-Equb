/* Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe */
const faceCheck = document.getElementById("faceCheck");
const faceVideo = document.getElementById("faceVideo");
const faceCanvas = document.getElementById("faceCanvas");
const faceStatus = document.getElementById("faceStatus");
const faceGuideTitle = document.getElementById("faceGuideTitle");
const faceStage = document.getElementById("faceStage");
const startFaceBtn = document.getElementById("startFaceCheck");
const retryFaceBtn = document.getElementById("retryFaceCheck");
const facePreview = document.getElementById("facePreview");
const faceCaptureInput = document.getElementById("faceCaptureInput");
const faceSteps = document.querySelectorAll(".face-steps li");

function i18n(text, replace) {
    let out = (window.I18N && window.I18N[text]) || text;
    if (replace) {
        Object.keys(replace).forEach((key) => {
            out = out.replace("{" + key + "}", String(replace[key]));
        });
    }
    return out;
}

let faceStream = null;
let faceModelsReady = false;
let faceLoop = 0;
let faceCheckRunning = false;
let faceFallbackStep = "open";
let faceOpenPhoto = "";
let faceUsePhotoFallback = false;

function setFaceStatus(message) {
    if (faceStatus) faceStatus.textContent = message || "";
}

function setGuide(title, message, step, tone) {
    if (faceGuideTitle) faceGuideTitle.textContent = title || "";
    setFaceStatus(message);
    if (faceStage) {
        faceStage.classList.toggle("is-ready", tone === "ready");
        faceStage.classList.toggle("is-good", tone === "good");
        faceStage.classList.toggle("is-warn", tone === "warn");
    }
    faceSteps.forEach((item) => {
        item.classList.toggle("is-active", item.dataset.step === step);
        item.classList.toggle("is-done", ["position", "blink", "match"].indexOf(item.dataset.step) < ["position", "blink", "match"].indexOf(step));
    });
}

function stopFaceCamera() {
    faceLoop += 1;
    faceCheckRunning = false;
    faceFallbackStep = "open";
    faceOpenPhoto = "";
    faceUsePhotoFallback = false;
    if (faceStream) {
        faceStream.getTracks().forEach((track) => track.stop());
        faceStream = null;
    }
    if (faceVideo) {
        faceVideo.srcObject = null;
        faceVideo.hidden = false;
    }
    if (facePreview) {
        facePreview.hidden = true;
        facePreview.removeAttribute("src");
    }
    document.body.classList.remove("face-check-active");
}

function isLocalHost() {
    return /^(localhost|127\.0\.0\.1)$/i.test(location.hostname);
}

function redirectToHttps() {
    if (location.protocol === "http:" && !isLocalHost()) {
        location.replace("https://" + location.host + location.pathname + location.search + location.hash);
        return true;
    }
    return false;
}

function polyfillMediaDevices() {
    try {
        if (!navigator.mediaDevices) {
            navigator.mediaDevices = {};
        }
    } catch (error) {
        return;
    }
    if (!navigator.mediaDevices || navigator.mediaDevices.getUserMedia) {
        return;
    }
    const legacy = navigator.getUserMedia || navigator.webkitGetUserMedia || navigator.mozGetUserMedia || navigator.msGetUserMedia;
    if (!legacy) {
        return;
    }
    try {
        navigator.mediaDevices.getUserMedia = function (constraints) {
            return new Promise((resolve, reject) => {
                legacy.call(navigator, constraints, resolve, reject);
            });
        };
    } catch (error) {
        return;
    }
}

function canUseLiveCamera() {
    try {
        polyfillMediaDevices();
        return !!(window.isSecureContext && navigator.mediaDevices && typeof navigator.mediaDevices.getUserMedia === "function");
    } catch (error) {
        return false;
    }
}

function showFacePreview(dataUrl) {
    if (faceVideo) faceVideo.hidden = true;
    if (facePreview) {
        facePreview.src = dataUrl;
        facePreview.hidden = false;
    }
}

function captureFaceFrame() {
    const width = faceVideo.videoWidth || 640;
    const height = faceVideo.videoHeight || 480;
    faceCanvas.width = width;
    faceCanvas.height = height;
    const ctx = faceCanvas.getContext("2d");
    ctx.drawImage(faceVideo, 0, 0, width, height);
    return faceCanvas.toDataURL("image/jpeg", 0.9);
}

function frameBrightness() {
    const width = Math.min(faceVideo.videoWidth || 160, 160);
    const height = Math.min(faceVideo.videoHeight || 120, 120);
    faceCanvas.width = width;
    faceCanvas.height = height;
    const ctx = faceCanvas.getContext("2d");
    ctx.drawImage(faceVideo, 0, 0, width, height);
    const pixels = ctx.getImageData(0, 0, width, height).data;
    let total = 0;
    for (let i = 0; i < pixels.length; i += 16) {
        total += (pixels[i] + pixels[i + 1] + pixels[i + 2]) / 3;
    }
    return total / (pixels.length / 16);
}

function eyeAspectRatio(eye) {
    const dist = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
    const vertical = dist(eye[1], eye[5]) + dist(eye[2], eye[4]);
    const horizontal = dist(eye[0], eye[3]) * 2;
    return horizontal === 0 ? 0 : vertical / horizontal;
}

function median(values) {
    const sorted = [...values].sort((a, b) => a - b);
    return sorted[Math.floor(sorted.length / 2)] || 0;
}

function isInAppBrowser() {
    const ua = navigator.userAgent || "";
    return /Telegram|FBAN|FBAV|Instagram|Line\/|WhatsApp/i.test(ua);
}

async function loadFaceModels() {
    if (faceModelsReady) return;
    if (!window.faceapi) {
        throw new Error(i18n("Face verification library failed to load. Refresh the page and try again."));
    }
    const modelPath = "assets/face-models";
    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(modelPath),
        faceapi.nets.faceLandmark68Net.loadFromUri(modelPath),
        faceapi.nets.faceRecognitionNet.loadFromUri(modelPath),
    ]);
    faceModelsReady = true;
}

async function detectFace(source) {
    return faceapi
        .detectSingleFace(source || faceVideo, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.3 }))
        .withFaceLandmarks();
}

function loadImage(dataUrl) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = () => reject(new Error(i18n("Could not read that photo. Take another one.")));
        img.src = dataUrl;
    });
}

function fileToJpegDataUrl(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            const max = 960;
            let width = img.naturalWidth || img.width;
            let height = img.naturalHeight || img.height;
            const scale = Math.min(1, max / Math.max(width, height, 1));
            width = Math.max(1, Math.round(width * scale));
            height = Math.max(1, Math.round(height * scale));
            faceCanvas.width = width;
            faceCanvas.height = height;
            const ctx = faceCanvas.getContext("2d");
            ctx.drawImage(img, 0, 0, width, height);
            URL.revokeObjectURL(url);
            resolve(faceCanvas.toDataURL("image/jpeg", 0.9));
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error(i18n("Could not read that photo. Take another one.")));
        };
        img.src = url;
    });
}

function waitForPhonePhoto() {
    return new Promise((resolve, reject) => {
        if (!faceCaptureInput) {
            reject(new Error(i18n("This browser cannot open the camera. Open the page in Chrome or Safari.")));
            return;
        }
        const onChange = async () => {
            faceCaptureInput.removeEventListener("change", onChange);
            const file = faceCaptureInput.files && faceCaptureInput.files[0];
            faceCaptureInput.value = "";
            if (!file) {
                reject(new Error(i18n("No photo was taken. Try again.")));
                return;
            }
            try {
                resolve(await fileToJpegDataUrl(file));
            } catch (error) {
                reject(error);
            }
        };
        faceCaptureInput.addEventListener("change", onChange);
        faceCaptureInput.click();
    });
}

async function photoEyeState(dataUrl) {
    const img = await loadImage(dataUrl);
    const detection = await detectFace(img);
    if (!detection) {
        throw new Error(i18n("No face found in that photo. Take a clearer selfie in good light."));
    }
    const left = eyeAspectRatio(detection.landmarks.getLeftEye());
    const right = eyeAspectRatio(detection.landmarks.getRightEye());
    return (left + right) / 2;
}

function waitForVideoReady() {
    return new Promise((resolve, reject) => {
        if (faceVideo.videoWidth > 0 && faceVideo.readyState >= 2) {
            resolve();
            return;
        }
        const timer = setTimeout(() => {
            reject(new Error(i18n("Camera preview did not start. Open this page in Chrome or Safari and try again.")));
        }, 10000);
        const done = () => {
            if (faceVideo.videoWidth > 0) {
                clearTimeout(timer);
                faceVideo.removeEventListener("loadeddata", done);
                resolve();
            }
        };
        faceVideo.addEventListener("loadeddata", done);
    });
}

async function ensureCamera() {
    if (redirectToHttps()) {
        throw new Error(i18n("Opening the secure camera page..."));
    }
    polyfillMediaDevices();
    if (!canUseLiveCamera()) {
        throw new Error(i18n("This browser cannot open the camera. Open the page in Chrome or Safari."));
    }
    if (!faceStream) {
        const attempts = [
            {
                video: {
                    facingMode: { ideal: "user" },
                    width: { ideal: 720 },
                    height: { ideal: 960 },
                },
                audio: false,
            },
            { video: { facingMode: "user" }, audio: false },
            { video: true, audio: false },
        ];
        let lastError = null;
        for (const constraints of attempts) {
            try {
                faceStream = await navigator.mediaDevices.getUserMedia(constraints);
                lastError = null;
                break;
            } catch (error) {
                lastError = error;
            }
        }
        if (!faceStream) {
            throw lastError || new Error(i18n("Could not open the camera. Close other apps using it and try again."));
        }
    }
    if (facePreview) facePreview.hidden = true;
    faceVideo.hidden = false;
    faceVideo.setAttribute("playsinline", "true");
    faceVideo.setAttribute("webkit-playsinline", "true");
    faceVideo.muted = true;
    faceVideo.srcObject = faceStream;
    await faceVideo.play();
    await waitForVideoReady();
}

function facePosition(detection) {
    const box = detection.detection.box;
    const width = faceVideo.videoWidth || 1;
    const height = faceVideo.videoHeight || 1;
    const centerX = (box.x + box.width / 2) / width;
    const centerY = (box.y + box.height / 2) / height;
    const size = box.width / width;

    if (size < 0.26) return { ok: false, message: i18n("Move closer. Fill the oval with your face.") };
    if (size > 0.82) return { ok: false, message: i18n("Move back a little so your whole face fits.") };
    if (centerX < 0.30 || centerX > 0.70 || centerY < 0.26 || centerY > 0.74) {
        return { ok: false, message: i18n("Center your face inside the oval.") };
    }
    return { ok: true, message: i18n("Perfect. Hold still.") };
}

async function waitForPosition(loopId) {
    const started = Date.now();
    let steadySince = 0;

    while (Date.now() - started < 25000) {
        if (loopId !== faceLoop) throw new Error(i18n("Face check cancelled."));
        if (frameBrightness() < 14) {
            setGuide(i18n("Need more light"), i18n("The camera image is too dark. Face a light and keep the lens uncovered."), "position", "warn");
            await new Promise((resolve) => setTimeout(resolve, 180));
            continue;
        }

        const detection = await detectFace();
        if (!detection) {
            steadySince = 0;
            setGuide(i18n("Position your face"), i18n("Look at the camera and place your face inside the oval."), "position", "ready");
            await new Promise((resolve) => setTimeout(resolve, 140));
            continue;
        }

        const position = facePosition(detection);
        if (!position.ok) {
            steadySince = 0;
            setGuide(i18n("Adjust your position"), position.message, "position", "warn");
            await new Promise((resolve) => setTimeout(resolve, 140));
            continue;
        }

        if (!steadySince) steadySince = Date.now();
        setGuide(i18n("Hold still"), i18n("Face found. Keep looking at the camera."), "position", "good");
        if (Date.now() - steadySince > 700) {
            return captureFaceFrame();
        }
        await new Promise((resolve) => setTimeout(resolve, 120));
    }

    throw new Error(i18n("Could not lock onto your face. Use good light and keep your face inside the oval."));
}

function noseOffset(detection) {
    const nose = detection.landmarks.getNose();
    const tip = nose[Math.min(3, nose.length - 1)];
    const box = detection.detection.box;
    return box.width ? (tip.x - box.x) / box.width : 0.5;
}

async function waitForOpenEyes(loopId) {
    const samples = [];
    const started = Date.now();
    setGuide(i18n("Look at the camera"), i18n("Keep your eyes open."), "blink", "ready");

    while (Date.now() - started < 8000) {
        if (loopId !== faceLoop) throw new Error(i18n("Face check cancelled."));
        const detection = await detectFace();
        if (!detection) {
            setGuide(i18n("Keep your face in view"), i18n("Place your face inside the oval and keep your eyes open."), "blink", "warn");
            await new Promise((resolve) => setTimeout(resolve, 80));
            continue;
        }
        const left = eyeAspectRatio(detection.landmarks.getLeftEye());
        const right = eyeAspectRatio(detection.landmarks.getRightEye());
        samples.push((left + right) / 2);
        if (samples.length >= 4) {
            return Math.max(median(samples), 0.2);
        }
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    return 0.24;
}

async function waitForClosedEyes(loopId, baseline) {
    let closedCount = 0;
    let sawFace = false;
    const started = Date.now();
    setGuide(i18n("Close your eyes"), i18n("Close both eyes and hold them closed."), "blink", "ready");

    while (Date.now() - started < 14000) {
        if (loopId !== faceLoop) throw new Error(i18n("Face check cancelled."));
        const detection = await detectFace();
        if (!detection) {
            closedCount = 0;
            setGuide(i18n("Keep your face in view"), i18n("Place your face inside the oval, then close your eyes."), "blink", "warn");
            await new Promise((resolve) => setTimeout(resolve, 80));
            continue;
        }

        sawFace = true;
        const left = eyeAspectRatio(detection.landmarks.getLeftEye());
        const right = eyeAspectRatio(detection.landmarks.getRightEye());
        const ear = (left + right) / 2;
        const closed = ear < Math.max(0.19, baseline * 0.82) || ear < baseline - 0.035;

        if (closed) {
            closedCount += 1;
            setGuide(i18n("Eyes closed"), i18n("Good. Keep them closed for a moment."), "blink", "good");
            if (closedCount >= 2) {
                return captureFaceFrame();
            }
        } else {
            closedCount = 0;
            setGuide(i18n("Close your eyes"), i18n("Close both eyes and hold them closed."), "blink", "ready");
        }
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    return sawFace ? null : false;
}

async function waitForOpenAgain(loopId, baseline) {
    const started = Date.now();
    setGuide(i18n("Open your eyes"), i18n("Now open your eyes and look at the camera."), "blink", "ready");

    while (Date.now() - started < 10000) {
        if (loopId !== faceLoop) throw new Error(i18n("Face check cancelled."));
        const detection = await detectFace();
        if (!detection) {
            setGuide(i18n("Open your eyes"), i18n("Look at the camera and open your eyes."), "blink", "warn");
            await new Promise((resolve) => setTimeout(resolve, 80));
            continue;
        }
        const left = eyeAspectRatio(detection.landmarks.getLeftEye());
        const right = eyeAspectRatio(detection.landmarks.getRightEye());
        const ear = (left + right) / 2;
        if (ear > baseline * 0.84) {
            setGuide(i18n("Liveness confirmed"), i18n("Hold still while we capture your face."), "blink", "good");
            return captureFaceFrame();
        }
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    return captureFaceFrame();
}

async function waitForHeadTurn(loopId) {
    let turned = false;
    let sawFace = false;
    const started = Date.now();
    setGuide(i18n("Turn your head"), i18n("Slowly turn your head to one side, then look back at the camera."), "blink", "ready");

    while (Date.now() - started < 18000) {
        if (loopId !== faceLoop) throw new Error(i18n("Face check cancelled."));
        const detection = await detectFace();
        if (!detection) {
            setGuide(i18n("Keep your face in view"), i18n("Turn your head slowly, then look back at the camera."), "blink", "warn");
            await new Promise((resolve) => setTimeout(resolve, 80));
            continue;
        }

        sawFace = true;
        const offset = noseOffset(detection);
        if (!turned && Math.abs(offset - 0.5) > 0.10) {
            turned = true;
            setGuide(i18n("Look back"), i18n("Good. Now look straight at the camera."), "blink", "good");
        } else if (turned && Math.abs(offset - 0.5) < 0.08) {
            setGuide(i18n("Liveness confirmed"), i18n("Hold still while we capture your face."), "blink", "good");
            return captureFaceFrame();
        } else if (!turned) {
            setGuide(i18n("Turn your head"), i18n("Slowly turn your head to one side."), "blink", "ready");
        }
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    if (!sawFace) {
        throw new Error(i18n("No face detected. Look at the camera in good light and keep your face inside the oval."));
    }
    throw new Error(i18n("Liveness check did not finish. Close your eyes and hold, or turn your head slowly, then try again."));
}

async function waitForLiveness(loopId) {
    const baseline = await waitForOpenEyes(loopId);
    const closedFrame = await waitForClosedEyes(loopId, baseline);
    if (closedFrame) {
        await waitForOpenAgain(loopId, baseline);
        return closedFrame;
    }
    if (closedFrame === false) {
        throw new Error(i18n("No face detected. Look at the camera in good light and keep your face inside the oval."));
    }
    setGuide(i18n("Try another check"), i18n("Eye close was not detected. Turn your head slowly instead."), "blink", "warn");
    return waitForHeadTurn(loopId);
}

async function submitFaceFrames(liveFrame, blinkFrame) {
    setGuide(i18n("Verifying"), i18n("Matching your live face with the Fayda photograph. This can take about 30 seconds."), "match", "good");
    showBanner(i18n("Face captured. Matching with your Fayda photograph..."), "success");
    const result = await postJson("api/face-verify.php", {
        csrf,
        live_frame: liveFrame,
        blink_frame: blinkFrame,
        liveness_passed: true,
    });

    if (!result.ok) {
        throw new Error(result.message || i18n("Face verification failed."));
    }

    stopFaceCamera();
    faceCheck.hidden = true;
    if (window.pendingRegisterProfile && profileReview) {
        profileReview.hidden = false;
        fillProfile(window.pendingRegisterProfile);
    }
    showBanner(i18n("Face verification passed. Review your Fayda details, then confirm."), "success");
}

async function runPhotoFallback() {
    await loadFaceModels();
    setGuide(
        faceFallbackStep === "blink" ? i18n("Close your eyes") : i18n("Position your face"),
        faceFallbackStep === "blink"
            ? i18n("Close both eyes in the second photo.")
            : i18n("Take a photo with your phone camera. First with eyes open, then with eyes closed."),
        faceFallbackStep === "blink" ? "blink" : "position",
        "ready"
    );

    const photo = await waitForPhonePhoto();
    showFacePreview(photo);
    const ear = await photoEyeState(photo);

    if (faceFallbackStep !== "blink") {
        if (ear < 0.18) {
            throw new Error(i18n("Keep your eyes open in the first photo."));
        }
        faceOpenPhoto = photo;
        faceFallbackStep = "blink";
        setGuide(i18n("Close your eyes"), i18n("Close both eyes in the second photo."), "blink", "ready");
        showBanner(i18n("Use the phone camera to take two selfies: eyes open, then eyes closed."), "success");
        startFaceBtn.hidden = false;
        startFaceBtn.textContent = i18n("Take closed-eye photo");
        return;
    }

    if (ear > 0.23) {
        throw new Error(i18n("Close both eyes in the second photo."));
    }
    await submitFaceFrames(faceOpenPhoto, photo);
}

async function runFaceCheck() {
    if (!faceCheck || faceCheckRunning) return;
    faceCheckRunning = true;
    startFaceBtn.disabled = true;
    retryFaceBtn.hidden = true;
    startFaceBtn.hidden = true;
    showBanner("");
    document.body.classList.add("face-check-active");
    setGuide(i18n("Starting camera"), i18n("Allow camera access when asked."), "position", "ready");

    try {
        if (redirectToHttps()) {
            throw new Error(i18n("Opening the secure camera page..."));
        }

        if (faceUsePhotoFallback || !canUseLiveCamera() || faceFallbackStep === "blink") {
            faceUsePhotoFallback = true;
            await runPhotoFallback();
            return;
        }

        await loadFaceModels();
        try {
            await ensureCamera();
        } catch (cameraError) {
            if (!faceCaptureInput) throw cameraError;
            faceUsePhotoFallback = true;
            faceFallbackStep = "open";
            startFaceBtn.textContent = i18n("Take open-eye photo");
            throw new Error(i18n("Take a photo with your phone camera. First with eyes open, then with eyes closed."));
        }

        const loopId = ++faceLoop;
        const openFrame = await waitForPosition(loopId);
        const blinkFrame = await waitForLiveness(loopId);
        await new Promise((resolve) => setTimeout(resolve, 280));
        const liveFrame = captureFaceFrame();
        await submitFaceFrames(liveFrame || openFrame, blinkFrame);
    } catch (error) {
        const raw = error && error.message ? error.message : i18n("Face verification failed.");
        let message = raw;
        if (error && error.name === "NotAllowedError") {
            message = i18n("Allow camera access to complete face verification.");
        } else if (error && (error.name === "NotFoundError" || error.name === "NotReadableError")) {
            message = i18n("Could not open the camera. Close other apps using it and try again.");
        } else if (isInAppBrowser()) {
            message = raw + " " + i18n("If the camera stays black, open this page in Chrome or Safari.");
        }
        setGuide(i18n("Try again"), message, "position", "warn");
        showBanner(message, "error");
        retryFaceBtn.hidden = false;
        startFaceBtn.hidden = false;
        startFaceBtn.textContent = faceFallbackStep === "blink"
            ? i18n("Take closed-eye photo")
            : ((faceUsePhotoFallback || !canUseLiveCamera()) ? i18n("Take open-eye photo") : i18n("Start camera and verify face"));
    } finally {
        faceCheckRunning = false;
        startFaceBtn.disabled = false;
    }
}

window.stopRegistrationFaceCamera = stopFaceCamera;

window.startRegistrationFaceCheck = async function startRegistrationFaceCheck(profile) {
    window.pendingRegisterProfile = profile;
    if (fanForm) fanForm.hidden = true;
    if (otpForm) otpForm.hidden = true;
    if (profileReview) profileReview.hidden = true;
    if (!faceCheck) return;
    faceCheck.hidden = false;
    retryFaceBtn.hidden = true;
    startFaceBtn.hidden = false;
    faceFallbackStep = "open";
    faceOpenPhoto = "";
    faceUsePhotoFallback = !canUseLiveCamera();
    document.body.classList.add("face-check-active");
    if (redirectToHttps()) {
        setGuide(i18n("Face verification"), i18n("Opening the secure camera page..."), "position", "ready");
        return;
    }
    if (canUseLiveCamera()) {
        startFaceBtn.textContent = i18n("Start camera and verify face");
        setGuide(i18n("Face verification"), i18n("Tap Start camera and allow access when asked."), "position", "ready");
    } else {
        startFaceBtn.textContent = i18n("Take open-eye photo");
        setGuide(i18n("Face verification"), i18n("Take a photo with your phone camera. First with eyes open, then with eyes closed."), "position", "ready");
    }
    showBanner(i18n("Fayda OTP verified. Follow the on-screen steps to verify your face."), "success");
};

startFaceBtn?.addEventListener("click", runFaceCheck);
retryFaceBtn?.addEventListener("click", runFaceCheck);
