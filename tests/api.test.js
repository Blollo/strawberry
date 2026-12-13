import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { createApi } from '../src/services/api.js';

const originalFetch = globalThis.fetch;
afterEach(() => {
  globalThis.fetch = originalFetch;
});

// Exercise the transport contract independently of a configured PHP server.
test('reads use GET and mutations read the latest CSRF token', async () => {
  const requests = [];
  globalThis.fetch = async (...request) => {
    requests.push(request);
    return { ok: true, json: async () => ({ ok: true }) };
  };
  let token = 'first';
  const api = createApi(() => token);
  await api('content');
  token = 'second';
  await api('save', { title: 'Book' });
  assert.deepEqual(requests, [
    ['/api/index.php?action=content', {}],
    [
      '/api/index.php?action=save',
      {
        method: 'POST',
        headers: { 'X-CSRF-Token': 'second', 'Content-Type': 'application/json' },
        body: '{"title":"Book"}',
      },
    ],
  ]);
});

test('uploads preserve FormData and let the browser supply its boundary', async () => {
  const form = new FormData();
  form.append('cover', new Blob(['image']), 'cover.png');
  globalThis.fetch = async (url, options) => {
    assert.equal(url, '/api/index.php?action=upload');
    assert.equal(options.body, form);
    assert.deepEqual(options.headers, { 'X-CSRF-Token': 'token' });
    return { ok: true, json: async () => ({ url: '/uploads/cover.png' }) };
  };
  assert.deepEqual(await createApi(() => 'token')('upload', form), { url: '/uploads/cover.png' });
});

test('API errors preserve the server message and fallback', async () => {
  const api = createApi(() => '');
  globalThis.fetch = async () => ({ ok: false, json: async () => ({ error: 'Accesso richiesto.' }) });
  await assert.rejects(api('save', {}), { message: 'Accesso richiesto.' });
  globalThis.fetch = async () => ({ ok: false, json: async () => ({}) });
  await assert.rejects(api('save', {}), { message: 'Operazione non riuscita.' });
});

test('non-JSON responses retain the backend configuration message', async () => {
  globalThis.fetch = async () => ({
    ok: true,
    json: async () => {
      throw new SyntaxError();
    },
  });
  await assert.rejects(createApi(() => '')('session'), {
    message: 'Servizio non disponibile: configura il backend PHP.',
  });
});

test('every editable site text is accepted by the PHP settings whitelist', async () => {
  const { readFile } = await import('node:fs/promises');
  const { siteTextDefaults } = await import('../src/content/siteTexts.js');
  const php = await readFile(new URL('../public/api/handlers/content.php', import.meta.url), 'utf8');
  const list = php.match(/const SITE_TEXT_KEYS = \[([\s\S]*?)\];/)[1];
  const keys = [...list.matchAll(/'([^']+)'/g)].map((match) => match[1]);
  assert.deepEqual(
    Object.keys(siteTextDefaults).filter((key) => !keys.includes(key)),
    [],
  );
});
