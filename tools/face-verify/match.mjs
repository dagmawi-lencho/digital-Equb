import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import jpeg from 'jpeg-js';
import { PNG } from 'pngjs';
import * as faceapi from 'face-api.js';

const [, , faydaPath, livePath, blinkPath] = process.argv;
if (!faydaPath || !livePath || !blinkPath) {
  console.log(JSON.stringify({ ok: false, message: 'Face match needs the Fayda photo and two live frames.' }));
  process.exit(0);
}

const modelPath = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../assets/face-models');

function fail(message, extra = {}) {
  console.log(JSON.stringify({ ok: false, message, ...extra }));
}

function decodeImage(filePath) {
  const buffer = fs.readFileSync(filePath);
  if (buffer[0] === 0x89 && buffer[1] === 0x50) {
    const png = PNG.sync.read(buffer);
    return { width: png.width, height: png.height, data: png.data };
  }

  const decoded = jpeg.decode(buffer, { useTArray: true, formatAsRGBA: true });
  return { width: decoded.width, height: decoded.height, data: decoded.data };
}

function imageTensor(filePath) {
  const image = decodeImage(filePath);
  const rgb = new Int32Array(image.width * image.height * 3);
  for (let i = 0, j = 0; i < image.data.length; i += 4, j += 3) {
    rgb[j] = image.data[i];
    rgb[j + 1] = image.data[i + 1];
    rgb[j + 2] = image.data[i + 2];
  }

  return faceapi.tf.tensor3d(rgb, [image.height, image.width, 3], 'int32');
}

async function describe(filePath) {
  const tensor = imageTensor(filePath);
  try {
    return await faceapi
      .detectSingleFace(tensor, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.4 }))
      .withFaceLandmarks()
      .withFaceDescriptor();
  } finally {
    tensor.dispose();
  }
}

try {
  await faceapi.tf.setBackend('cpu');
  await faceapi.tf.ready();
  await faceapi.nets.tinyFaceDetector.loadFromDisk(modelPath);
  await faceapi.nets.faceLandmark68Net.loadFromDisk(modelPath);
  await faceapi.nets.faceRecognitionNet.loadFromDisk(modelPath);

  const fayda = await describe(faydaPath);
  const live = await describe(livePath);
  const blink = await describe(blinkPath);

  if (!fayda) {
    fail('No face was found in the Fayda photograph.');
    process.exit(0);
  }
  if (!live || !blink) {
    fail('No live face was found in the camera frames. Look at the camera and try again.');
    process.exit(0);
  }

  const distance = faceapi.euclideanDistance(fayda.descriptor, live.descriptor);
  const blinkDistance = faceapi.euclideanDistance(fayda.descriptor, blink.descriptor);
  const best = Math.min(distance, blinkDistance);

  console.log(JSON.stringify({
    ok: true,
    distance: Number(best.toFixed(4)),
    live_distance: Number(distance.toFixed(4)),
    blink_distance: Number(blinkDistance.toFixed(4)),
  }));
} catch (error) {
  fail(error && error.message ? error.message : 'Face matching failed.');
}
