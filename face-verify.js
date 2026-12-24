const faceCheck = document.getElementById("faceCheck");
const faceVideo = document.getElementById("faceVideo");
const faceCanvas = document.getElementById("faceCanvas");
const faceStatus = document.getElementById("faceStatus");
const faceGuideTitle = document.getElementById("faceGuideTitle");
const faceStage = document.getElementById("faceStage");
const startFaceBtn = document.getElementById("startFaceCheck");
const retryFaceBtn = document.getElementById("retryFaceCheck");
const faceSteps = document.querySelectorAll(".face-steps li");

let faceStream = null;
let faceModelsReady = false;
let faceLoop = 0;
let faceCheckRunning = false;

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
    if (faceStream) {
        faceStream.getTracks().forEach((track) => track.stop());
        faceStream = null;
    }
    if (faceVideo) faceVideo.srcObject = null;
    document.body.classList.remove("face-check-active");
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
        throw new Error("Face verification library failed to load. Refresh the page and try again.");
    }
    const modelPath = "assets/face-models";
    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(modelPath),
        faceapi.nets.faceLandmark68Net.loadFromUri(modelPath),
        faceapi.nets.faceRecognitionNet.loadFromUri(modelPath),
    ]);
    faceModelsReady = true;
}

async function detectFace() {
    return faceapi
        .detectSingleFace(faceVideo, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.3 }))
        .withFaceLandmarks();
}

function waitForVideoReady() {
    return new Promise((resolve, reject) => {
        if (faceVideo.videoWidth > 0 && faceVideo.readyState >= 2) {
            resolve();
            return;
        }
        const timer = setTimeout(() => {
            reject(new Error("Camera preview did not start. Open this page in Chrome or Safari and try again."));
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
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        throw new Error("This browser cannot open the camera. Open the page in Chrome or Safari.");
    }
    if (!faceStream) {
        faceStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: "user",
                width: { ideal: 720 },
                height: { ideal: 960 },
            },
            audio: false,
        });
    }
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

    if (size < 0.26) return { ok: false, message: "Move closer. Fill the oval with your face." };
    if (size > 0.82) return { ok: false, message: "Move back a little so your whole face fits." };
    if (centerX < 0.30 || centerX > 0.70 || centerY < 0.26 || centerY > 0.74) {
        return { ok: false, message: "Center your face inside the oval." };
    }
    return { ok: true, message: "Perfect. Hold still." };
}

async function waitForPosition(loopId) {
    const started = Date.now();
    let steadySince = 0;

    while (Date.now() - started < 25000) {
        if (loopId !== faceLoop) throw new Error("Face check cancelled.");
        if (frameBrightness() < 14) {
            setGuide("Need more light", "The camera image is too dark. Face a light and keep the lens uncovered.", "position", "warn");
            await new Promise((resolve) => setTimeout(resolve, 180));
            continue;
        }

        const detection = await detectFace();
        if (!detection) {
            steadySince = 0;
            setGuide("Position your face", "Look at the camera and place your face inside the oval.", "position", "ready");
            await new Promise((resolve) => setTimeout(resolve, 140));
            continue;
        }

        const position = facePosition(detection);
        if (!position.ok) {
            steadySince = 0;
            setGuide("Adjust your position", position.message, "position", "warn");
            await new Promise((resolve) => setTimeout(resolve, 140));
            continue;
        }

        if (!steadySince) steadySince = Date.now();
        setGuide("Hold still", "Face found. Keep looking at the camera.", "position", "good");
        if (Date.now() - steadySince > 700) {
            return captureFaceFrame();
        }
        await new Promise((resolve) => setTimeout(resolve, 120));
    }

    throw new Error("Could not lock onto your face. Use good light and keep your face inside the oval.");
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
    setGuide("Look at the camera", "Keep your eyes open.", "blink", "ready");

    while (Date.now() - started < 8000) {
        if (loopId !== faceLoop) throw new Error("Face check cancelled.");
        const detection = await detectFace();
        if (!detection) {
            setGuide("Keep your face in view", "Place your face inside the oval and keep your eyes open.", "blink", "warn");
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
    setGuide("Close your eyes", "Close both eyes and hold them closed.", "blink", "ready");

    while (Date.now() - started < 14000) {
        if (loopId !== faceLoop) throw new Error("Face check cancelled.");
        const detection = await detectFace();
        if (!detection) {
            closedCount = 0;
            setGuide("Keep your face in view", "Place your face inside the oval, then close your eyes.", "blink", "warn");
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
            setGuide("Eyes closed", "Good. Keep them closed for a moment.", "blink", "good");
            if (closedCount >= 2) {
                return captureFaceFrame();
            }
        } else {
            closedCount = 0;
            setGuide("Close your eyes", "Close both eyes and hold them closed.", "blink", "ready");
        }
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    return sawFace ? null : false;
}

async function waitForOpenAgain(loopId, baseline) {
    const started = Date.now();
    setGuide("Open your eyes", "Now open your eyes and look at the camera.", "blink", "ready");

    while (Date.now() - started < 10000) {
        if (loopId !== faceLoop) throw new Error("Face check cancelled.");
        const detection = await detectFace();
        if (!detection) {
            setGuide("Open your eyes", "Look at the camera and open your eyes.", "blink", "warn");
            await new Promise((resolve) => setTimeout(resolve, 80));
            continue;
        }
        const left = eyeAspectRatio(detection.landmarks.getLeftEye());
        const right = eyeAspectRatio(detection.landmarks.getRightEye());
        const ear = (left + right) / 2;
        if (ear > baseline * 0.84) {
            setGuide("Liveness confirmed", "Hold still while we capture your face.", "blink", "good");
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
    setGuide("Turn your head", "Slowly turn your head to one side, then look back at the camera.", "blink", "ready");

    while (Date.now() - started < 18000) {
        if (loopId !== faceLoop) throw new Error("Face check cancelled.");
        const detection = await detectFace();
        if (!detection) {
            setGuide("Keep your face in view", "Turn your head slowly, then look back at the camera.", "blink", "warn");
            await new Promise((resolve) => setTimeout(resolve, 80));
            continue;
        }

        sawFace = true;
        const offset = noseOffset(detection);
        if (!turned && Math.abs(offset - 0.5) > 0.10) {
            turned = true;
            setGuide("Look back", "Good. Now look straight at the camera.", "blink", "good");
        } else if (turned && Math.abs(offset - 0.5) < 0.08) {
            setGuide("Liveness confirmed", "Hold still while we capture your face.", "blink", "good");
            return captureFaceFrame();
        } else if (!turned) {
            setGuide("Turn your head", "Slowly turn your head to one side.", "blink", "ready");
        }
        await new Promise((resolve) => setTimeout(resolve, 80));
    }

    if (!sawFace) {
        throw new Error("No face detected. Look at the camera in good light and keep your face inside the oval.");
    }
    throw new Error("Liveness check did not finish. Close your eyes and hold, or turn your head slowly, then try again.");
}

async function waitForLiveness(loopId) {
    const baseline = await waitForOpenEyes(loopId);
    const closedFrame = await waitForClosedEyes(loopId, baseline);
    if (closedFrame) {
        await waitForOpenAgain(loopId, baseline);
        return closedFrame;
    }
    if (closedFrame === false) {
        throw new Error("No face detected. Look at the camera in good light and keep your face inside the oval.");
    }
    setGuide("Try another check", "Eye close was not detected. Turn your head slowly instead.", "blink", "warn");
    return waitForHeadTurn(loopId);
}

async function runFaceCheck() {
    if (!faceCheck || faceCheckRunning) return;
    faceCheckRunning = true;
    startFaceBtn.disabled = true;
    retryFaceBtn.hidden = true;
    startFaceBtn.hidden = true;
    showBanner("");
    document.body.classList.add("face-check-active");
    setGuide("Starting camera", "Allow camera access when asked.", "position", "ready");

    try {
        await loadFaceModels();
        await ensureCamera();

        const loopId = ++faceLoop;
        const openFrame = await waitForPosition(loopId);
        const blinkFrame = await waitForLiveness(loopId);
        await new Promise((resolve) => setTimeout(resolve, 280));
        const liveFrame = captureFaceFrame();

        setGuide("Verifying", "Matching your live face with the Fayda photograph. This can take about 30 seconds.", "match", "good");
        showBanner("Face captured. Matching with your Fayda photograph...", "success");
        const result = await postJson("api/face-verify.php", {
            csrf,
            live_frame: liveFrame || openFrame,
            blink_frame: blinkFrame,
            liveness_passed: true,
        });

        if (!result.ok) {
            throw new Error(result.message || "Face verification failed.");
        }

        stopFaceCamera();
        faceCheck.hidden = true;
        if (window.pendingRegisterProfile && profileReview) {
            profileReview.hidden = false;
            fillProfile(window.pendingRegisterProfile);
        }
        showBanner("Face verification passed. Review your Fayda details, then confirm.", "success");
    } catch (error) {
        const raw = error && error.message ? error.message : "Face verification failed.";
        let message = raw;
        if (error && error.name === "NotAllowedError") {
            message = "Allow camera access to complete face verification.";
        } else if (error && (error.name === "NotFoundError" || error.name === "NotReadableError")) {
            message = "Could not open the camera. Close other apps using it and try again.";
        } else if (isInAppBrowser()) {
            message = raw + " If the camera stays black, open this page in Chrome or Safari.";
        }
        setGuide("Try again", message, "position", "warn");
        showBanner(message, "error");
        retryFaceBtn.hidden = false;
        startFaceBtn.hidden = false;
        startFaceBtn.textContent = "Start camera and verify face";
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
    startFaceBtn.hidden = true;
    document.body.classList.add("face-check-active");
    setGuide("Face verification", "We will guide you through a live camera check.", "position", "ready");
    showBanner("Fayda OTP verified. Follow the on-screen steps to verify your face.", "success");
    await runFaceCheck();
};

startFaceBtn?.addEventListener("click", runFaceCheck);
retryFaceBtn?.addEventListener("click", runFaceCheck);
