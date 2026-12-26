/** The site's image cap (handlers/upload.php); the server may report a lower real limit. */
export const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
/** Formats the server accepts. */
const STORED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
/** Longest side kept when an image must be compressed: ample for full-screen viewing. */
const MAX_EDGE = 4096;
const QUALITIES = [0.9, 0.8, 0.7];
const EXTENSIONS = { 'image/jpeg': 'jpg', 'image/webp': 'webp' };

// Keep clean, small pictures lossless. Re-encode when the file contains common
// EXIF, IPTC, XMP or text chunks, even when it already fits the upload limit.
async function hasMetadata(file) {
  const bytes = new TextDecoder('latin1').decode(await file.arrayBuffer());
  // APP1, APP13 and COM are segment markers only in JPEG.
  if (bytes.startsWith('\xff\xd8')) return /\xff[\xe1\xed\xfe]/.test(bytes);
  return /EXIF|XMP |eXIf|iTXt|tEXt|zTXt/.test(bytes);
}

export async function compressImage(file, options = {}) {
  const { maxBytes = MAX_UPLOAD_BYTES, maxEdge = MAX_EDGE, decode = decodeImage, encode = encodeImage } = options;
  if (!file) return file;
  const convert = file.type !== '' && !STORED_TYPES.includes(file.type);
  if (!convert && file.size <= maxBytes && !(await hasMetadata(file))) return file;
  const type = ['image/png', 'image/webp'].includes(file.type) ? 'image/webp' : 'image/jpeg';
  const image = await decode(file);
  try {
    let scale = Math.min(1, maxEdge / Math.max(image.width, image.height));
    for (let round = 0; round < 6; round++, scale *= 0.75) {
      const width = Math.max(1, Math.round(image.width * scale));
      const height = Math.max(1, Math.round(image.height * scale));
      for (const quality of QUALITIES) {
        const blob = await encode(image, width, height, type, quality);
        if (blob.size <= maxBytes) return new File([blob], rename(file.name, blob.type), { type: blob.type });
      }
    }
  } finally {
    image.close?.();
  }
  throw Error(`Impossibile ridurre «${file.name}» sotto i ${formatMB(maxBytes)}.`);
}

export function formatMB(bytes) {
  return `${(Math.floor((bytes / 1024 / 1024) * 10) / 10).toLocaleString('it-IT')} MB`;
}

function rename(name, type) {
  const base = (name || 'immagine').replace(/\.[^.]*$/, '');
  return `${base}.${EXTENSIONS[type] ?? 'jpg'}`;
}

/** Decodes a file into { source, width, height, close } with EXIF orientation applied. */
async function decodeImage(file) {
  try {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    return { source: bitmap, width: bitmap.width, height: bitmap.height, close: () => bitmap.close() };
  } catch {
    throw Error(`Impossibile leggere «${file.name}» in questo browser. Prova con un JPG, PNG o WebP.`);
  }
}

async function encodeImage(image, width, height, type, quality) {
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const context = canvas.getContext('2d');
  // JPEG has no transparency: paint white instead of letting it turn black.
  if (type === 'image/jpeg') {
    context.fillStyle = '#fff';
    context.fillRect(0, 0, width, height);
  }
  context.imageSmoothingQuality = 'high';
  context.drawImage(image.source, 0, 0, width, height);
  const blob = await new Promise((resolve) => canvas.toBlob(resolve, type, quality));
  // Browsers that cannot encode WebP silently return PNG; fall back to JPEG.
  if (!blob || blob.type !== type) {
    if (type !== 'image/jpeg') return encodeImage(image, width, height, 'image/jpeg', quality);
    throw Error('Compressione dell’immagine non riuscita.');
  }
  return blob;
}
