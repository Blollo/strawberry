import assert from 'node:assert/strict';
import { test } from 'node:test';
import { compressImage, formatMB, MAX_UPLOAD_BYTES } from '../src/services/compressImage.js';

const MB = 1024 * 1024;
const fileOf = (bytes, name, type) => new File([new Uint8Array(bytes)], name, { type });

/** Fake codec: the encoded size grows with pixel count and quality, like a real encoder. */
function fakeCodec({ width = 6000, height = 4000, bytesPerPixel = 0.5 } = {}) {
  const calls = [];
  let closed = false;
  return {
    calls,
    closed: () => closed,
    decode: async () => ({
      source: {},
      width,
      height,
      close: () => {
        closed = true;
      },
    }),
    encode: async (image, w, h, type, quality) => {
      calls.push({ w, h, type, quality });
      const size = Math.round(w * h * bytesPerPixel * quality);
      // Oversized results are always rejected, so only their size matters:
      // allocating them for real takes gigabytes and half a minute.
      if (size > 64 * MB) return { size, type };
      return new Blob([new Uint8Array(size)], { type });
    },
  };
}

test('clean images within the limit are uploaded untouched', async () => {
  const file = fileOf(MAX_UPLOAD_BYTES, 'ok.jpg', 'image/jpeg');
  const codec = fakeCodec();
  assert.equal(await compressImage(file, codec), file);
  assert.equal(codec.calls.length, 0);
});

test('large photos are re-encoded as JPEG under the limit, keeping their name', async () => {
  const codec = fakeCodec();
  const result = await compressImage(fileOf(9 * MB, 'bosco.HEIC.jpeg', 'image/jpeg'), codec);
  assert.ok(result.size <= MAX_UPLOAD_BYTES);
  assert.equal(result.type, 'image/jpeg');
  assert.equal(result.name, 'bosco.HEIC.jpg');
  // 6000×4000 is first capped to a 4096px long side.
  assert.deepEqual([codec.calls[0].w, codec.calls[0].h], [4096, 2731]);
  assert.ok(codec.closed());
});

test('quality drops before the image is shrunk further', async () => {
  const codec = fakeCodec({ width: 3000, height: 2000, bytesPerPixel: 1 });
  await compressImage(fileOf(7 * MB, 'a.jpg', 'image/jpeg'), codec);
  assert.deepEqual(
    codec.calls.map((call) => [call.w, call.quality]),
    [
      [3000, 0.9],
      [3000, 0.8],
    ],
  );
  const shrinking = fakeCodec({ width: 3000, height: 2000, bytesPerPixel: 2 });
  await compressImage(fileOf(12 * MB, 'b.jpg', 'image/jpeg'), shrinking);
  assert.deepEqual(
    shrinking.calls.slice(2, 4).map((call) => [call.w, call.quality]),
    [
      [3000, 0.7],
      [2250, 0.9],
    ],
  );
});

test('PNG keeps transparency by becoming WebP', async () => {
  const result = await compressImage(fileOf(8 * MB, 'logo.png', 'image/png'), fakeCodec());
  assert.equal(result.type, 'image/webp');
  assert.equal(result.name, 'logo.webp');
});

test('an image that cannot fit reports a clear error and releases the decoded image', async () => {
  const codec = fakeCodec({ bytesPerPixel: 1000 });
  await assert.rejects(compressImage(fileOf(6 * MB, 'enorme.jpg', 'image/jpeg'), codec), /enorme\.jpg.*5 MB/);
  assert.ok(codec.closed());
});

test('the limit can be lowered to what the server accepts', async () => {
  const codec = fakeCodec();
  const limit = 2 * MB;
  const result = await compressImage(fileOf(3 * MB, 'IMG_0001.jpg', 'image/jpeg'), { ...codec, maxBytes: limit });
  assert.ok(result.size <= limit);
  await assert.rejects(
    compressImage(fileOf(3 * MB, 'x.jpg', 'image/jpeg'), { ...fakeCodec({ bytesPerPixel: 1000 }), maxBytes: limit }),
    /2 MB/,
  );
  assert.equal(formatMB(8 * MB - 65536), '7,9 MB');
});

test('formats the server does not store, like HEIC, are converted even when small', async () => {
  const codec = fakeCodec({ width: 400, height: 300 });
  const result = await compressImage(fileOf(1 * MB, 'IMG_0002.HEIC', 'image/heic'), codec);
  assert.equal(result.type, 'image/jpeg');
  assert.equal(result.name, 'IMG_0002.jpg');
  const untyped = fileOf(1 * MB, 'blob', '');
  assert.equal(await compressImage(untyped, fakeCodec()), untyped);
});

test('small photos with metadata are re-encoded before upload', async () => {
  for (const [type, marker] of [
    ['image/jpeg', new Uint8Array([0xff, 0xd8, 0xff, 0xe1])],
    ['image/png', 'eXIf'],
    ['image/webp', 'XMP '],
  ]) {
    const codec = fakeCodec({ width: 30, height: 30 });
    const result = await compressImage(new File([marker, ' location'], 'small', { type }), codec);
    assert.equal(codec.calls.length, 1);
    assert.equal((await result.text()).includes('location'), false);
  }
});
