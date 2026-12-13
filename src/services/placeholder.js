/** Longest side of a placeholder: enough for the colors, a few hundred bytes as WebP. */
const EDGE = 16;

/**
 * Makes the placeholder of an image file or blob: a tiny copy as a data URL, shown
 * blurred while the real image loads. Returns '' when the browser cannot make one,
 * since a placeholder is never required.
 */
export async function makePlaceholder(file) {
  try {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    try {
      const scale = EDGE / Math.max(bitmap.width, bitmap.height);
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      const context = canvas.getContext('2d');
      context.imageSmoothingQuality = 'high';
      context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      const webp = canvas.toDataURL('image/webp', 0.6);
      // Browsers that cannot encode WebP return PNG; JPEG is smaller.
      return webp.startsWith('data:image/webp') ? webp : canvas.toDataURL('image/jpeg', 0.6);
    } finally {
      bitmap.close();
    }
  } catch {
    return '';
  }
}

/** Whether this browser can make placeholders at all. */
export const canMakePlaceholders = () => typeof createImageBitmap === 'function' && typeof document !== 'undefined';

/**
 * A CSS background-image that shows a placeholder ({ data, width, height }) blurred.
 * The blur runs inside an SVG, so only the background is blurred, not the image over it;
 * its edges are kept opaque so the blur does not fade out at the frame.
 */
export function blurredPlaceholder(placeholder) {
  if (!placeholder?.data) return null;
  const { data, width, height } = placeholder;
  const svg =
    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${width} ${height}">` +
    '<filter id="b" x="0" y="0" width="1" height="1" color-interpolation-filters="sRGB">' +
    '<feGaussianBlur stdDeviation="1" edgeMode="duplicate"/>' +
    '<feComponentTransfer><feFuncA type="discrete" tableValues="1 1"/></feComponentTransfer>' +
    `</filter><image width="${width}" height="${height}" preserveAspectRatio="none" filter="url(#b)" href="${data}"/></svg>`;
  return `url("data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}")`;
}
