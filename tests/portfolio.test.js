import assert from 'node:assert/strict';
import { afterEach, test } from 'node:test';
import { createRenderer, nextTick } from 'vue';
import { createRouter, createMemoryHistory } from 'vue-router';
import { routes } from '../src/router/routes.js';
import { providePortfolio } from '../src/composables/usePortfolio.js';

const originals = { fetch: globalThis.fetch, window: globalThis.window, location: globalThis.location };
let app;
afterEach(() => {
  app?.unmount();
  Object.assign(globalThis, originals);
});

async function mount(authenticated = true) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: routes.map((route) => (route.component ? { ...route, component: { render: () => null } } : route)),
  });
  await router.push('/home');
  await router.isReady();
  const requests = [];
  globalThis.fetch = async (url, options = {}) => {
    requests.push({ action: url.split('=')[1], options });
    return {
      ok: true,
      json: async () =>
        url.endsWith('status') || url.endsWith('session')
          ? {
              csrf: authenticated || url.endsWith('session') ? 'session-token' : null,
              authenticated,
              uploadLimit: 2 * 1024 * 1024,
            }
          : {
              books: [
                { id: 1, title: 'Public', visible: true, chapters: [{ title: 'One', text: 'Text' }] },
                { id: 2, title: 'Private', visible: false, chapters: [] },
              ],
              categories: [
                {
                  id: 7,
                  title: 'Natura',
                  description: '',
                  cover: '',
                  cover_fit: 'cover',
                  cover_focus: '50% 50%',
                  visible: true,
                  photos: [
                    { image: '/uploads/a.jpg', image_fit: 'cover', image_focus: '20% 30%', caption: 'Bosco' },
                    { image: '/uploads/b.jpg', image_fit: 'contain', image_focus: '50% 50%', caption: '' },
                  ],
                },
                { id: 8, title: 'Bozze', description: '', cover: '', visible: false, photos: [] },
              ],
              settings: { intro: 'Hello', biography: '', email: '' },
            },
    };
  };
  // Mount the state provider without a browser or DOM; these tests exercise state/actions.
  const renderer = createRenderer({ createComment: () => ({}), insert() {}, remove() {} });
  let state;
  app = renderer.createApp({
    setup() {
      state = providePortfolio();
      return () => null;
    },
  });
  app.use(router);
  app.mount({});
  for (let i = 0; i < 12; i++) {
    await Promise.resolve();
    await nextTick();
  }
  return { state, router, requests };
}

test('session initializes before content and hidden books cannot be selected publicly', async () => {
  const { state, requests, router } = await mount();
  assert.deepEqual(
    requests.map((request) => request.action),
    ['status', 'content'],
  );
  assert.equal(state.auth.value, true);
  assert.deepEqual(
    state.publicBooks.value.map((book) => book.id),
    [1],
  );
  await router.push('/book/2');
  assert.equal(state.selected.value, undefined);
});

test('navigation preserves drafts and notices and clears errors across router changes', async () => {
  const { state, router } = await mount();
  state.email.value = 'draft@example.com';
  state.message.value = 'Unsent message';
  state.notice.value = 'Saved';
  state.error.value = 'Old error';
  await router.push({ name: 'contact' });
  assert.equal(router.currentRoute.value.name, 'contact');
  assert.equal(state.email.value, 'draft@example.com');
  assert.equal(state.message.value, 'Unsent message');
  assert.equal(state.notice.value, 'Saved');
  assert.equal(state.error.value, '');
  app.unmount();
  app = null;
});

test('editor drafts are isolated, chapter moves respect bounds, and closing discards edits', async () => {
  const { state } = await mount();
  const book = state.books.value[0];
  state.editBook(book);
  state.edit.value.title = 'Draft';
  state.edit.value.chapters.push({ title: 'Two', text: 'Second' });
  state.move(0, -1);
  assert.equal(state.edit.value.chapters[0].title, 'One');
  state.move(0, 1);
  state.move(1, 1);
  assert.deepEqual(
    state.edit.value.chapters.map((chapter) => chapter.title),
    ['Two', 'One'],
  );
  assert.equal(book.title, 'Public');
  assert.equal(book.chapters.length, 1);
  state.closeEditor();
  assert.equal(state.edit.value, null);
});

test('failed submissions retain drafts and clear busy state; success clears only the message', async () => {
  const { state } = await mount();
  state.email.value = 'person@example.com';
  state.message.value = 'A message to send';
  globalThis.fetch = async () => ({ ok: false, json: async () => ({ error: 'Try again' }) });
  await state.sendContact();
  assert.equal(state.error.value, 'Try again');
  assert.equal(state.busy.value, false);
  assert.equal(state.message.value, 'A message to send');
  globalThis.fetch = async () => ({ ok: true, json: async () => ({ ok: true }) });
  await state.sendContact();
  assert.equal(state.error.value, '');
  assert.equal(state.message.value, '');
  assert.equal(state.email.value, 'person@example.com');
  assert.equal(state.notice.value, 'Messaggio inviato. Grazie per aver scritto!');
});

test('route parameters update selected books and chapters without losing app state', async () => {
  const { state, router } = await mount();
  await router.push({ name: 'book', params: { id: 1 } });
  assert.equal(state.selected.value.title, 'Public');
  await router.push('/read/1');
  assert.equal(state.chapterIndex.value, 0);
  await router.push('/read/1/2');
  assert.equal(state.chapterIndex.value, 2);
  assert.equal(state.selected.value.id, 1);
  await router.push('/read/1/invalid');
  assert.equal(router.currentRoute.value.name, 'not-found');
  await router.push('/does-not-exist');
  assert.equal(router.currentRoute.value.name, 'not-found');
  await router.push('/reset/recovery-token');
  assert.equal(router.currentRoute.value.params.token, 'recovery-token');
  await router.push('/');
  assert.equal(router.currentRoute.value.name, 'home');
});

test('fields read settings with code defaults and book or chapter values', async () => {
  const { state } = await mount();
  assert.equal(state.readField({ setting: 'intro' }), 'Hello');
  assert.equal(state.readField({ setting: 'contactTitle' }), 'Parliamone.');
  assert.equal(state.readField({ setting: 'biography' }), '');
  assert.equal(state.readField({ book: 1, field: 'title' }), 'Public');
  assert.equal(state.readField({ book: 1, chapter: 0, field: 'text' }), 'Text');
  assert.equal(state.readField({ book: 99, field: 'title' }), '');
});

test('saving a site text sends only that key and adopts the stored settings', async () => {
  const { state } = await mount();
  state.openField({ setting: 'heroNote' }, { label: 'sottotitolo', kind: 'multiline' });
  assert.equal(state.field.value.value, 'Parole, pagine.\nUn mondo da scoprire.');
  state.field.value.value = 'Nuove parole';
  const requests = [];
  globalThis.fetch = async (url, options) => {
    requests.push({ url, body: JSON.parse(options.body) });
    return { ok: true, json: async () => ({ ok: true, settings: { intro: 'Hello', heroNote: 'Nuove parole' } }) };
  };
  await state.saveField();
  assert.deepEqual(requests, [{ url: '/api/index.php?action=settings', body: { heroNote: 'Nuove parole' } }]);
  assert.equal(state.readField({ setting: 'heroNote' }), 'Nuove parole');
  assert.equal(state.field.value, null);
});

test('hero image settings support legacy defaults, upload placement, and removal', async () => {
  const { state } = await mount();
  const target = { setting: 'heroImage' };
  const image = '/uploads/0123456789abcdef0123456789abcdef.webp';
  const saves = [];
  globalThis.fetch = async (url, options) => {
    if (url.endsWith('upload')) return { ok: true, json: async () => ({ url: image }) };
    const body = JSON.parse(options.body);
    saves.push(body);
    return { ok: true, json: async () => ({ settings: { ...state.settings.value, ...body } }) };
  };
  state.openField(target, { kind: 'image', ratio: '3 / 1' });
  assert.equal(state.field.value.value, '/images/home-hero.webp');
  assert.equal(state.field.value.fit, 'cover');
  assert.equal(state.field.value.overlay, 1);
  state.field.value.overlay = 0;
  await state.uploadFieldImage(new Blob(['image']));
  state.field.value.focus = '30% 65%';
  await state.saveField();
  assert.deepEqual(saves[0], {
    heroImage: image,
    heroImage_fit: 'cover',
    heroImage_focus: '30% 65%',
    heroImage_overlay: 0,
  });
  state.openField(target, { kind: 'image' });
  assert.equal(state.heroOverlay.value, 0);
  assert.equal(state.field.value.overlay, 0);
  assert.equal(state.field.value.value, image);
  assert.equal(state.field.value.focus, '30% 65%');
  state.field.value.value = '';
  await state.saveField();
  assert.equal(state.readField(target), '');
  assert.equal(state.readField({ setting: 'intro' }), 'Hello');
});

test('saving a book field posts the whole book and leaves state untouched until saved', async () => {
  const { state } = await mount();
  state.openField({ book: 1, chapter: 0, field: 'text' }, { label: 'testo', kind: 'multiline' });
  state.field.value.value = 'Riscritto';
  assert.equal(state.books.value[0].chapters[0].text, 'Text');
  const saved = [];
  globalThis.fetch = async (url, options = {}) => {
    if (url.endsWith('save')) saved.push(JSON.parse(options.body));
    return { ok: true, json: async () => (url.endsWith('save') ? { ok: true } : { books: [], settings: {} }) };
  };
  await state.saveField();
  assert.equal(saved.length, 1);
  assert.equal(saved[0].id, 1);
  assert.equal(saved[0].title, 'Public');
  assert.deepEqual(saved[0].chapters, [{ title: 'One', text: 'Riscritto' }]);
  assert.equal(state.field.value, null);
});

test('failed field saves keep the modal open with the draft and error', async () => {
  const { state } = await mount();
  state.openField({ book: 1, field: 'title' }, { label: 'titolo' });
  state.field.value.value = '';
  globalThis.fetch = async () => ({ ok: false, json: async () => ({ error: 'Titolo obbligatorio' }) });
  await state.saveField();
  assert.equal(state.error.value, 'Titolo obbligatorio');
  assert.equal(state.field.value.value, '');
  assert.equal(state.busy.value, false);
});

test('image uploads only update the draft and logout closes the editor and returns home', async () => {
  const { state, router } = await mount();
  await router.push({ name: 'admin' });
  state.openField({ book: 1, field: 'cover' }, { label: 'copertina', kind: 'image' });
  globalThis.fetch = async () => ({ ok: true, json: async () => ({ url: '/uploads/new.jpg' }) });
  await state.uploadFieldImage(new Blob(['image']));
  assert.equal(state.field.value.value, '/uploads/new.jpg');
  assert.equal(state.books.value[0].cover, undefined);
  globalThis.fetch = async () => ({ ok: true, json: async () => ({ books: [], settings: {} }) });
  await state.logout();
  assert.equal(router.currentRoute.value.name, 'home');
  assert.equal(state.field.value, null);
  state.openField({ setting: 'intro' }, { label: 'titolo' });
  assert.equal(state.field.value, null);
});

test('hidden photo categories are not public and category routes select by id', async () => {
  const { state, router } = await mount();
  assert.deepEqual(
    state.publicCategories.value.map((category) => category.id),
    [7],
  );
  await router.push({ name: 'photo-category', params: { id: 7 } });
  assert.equal(state.selectedCategory.value.title, 'Natura');
  await router.push('/photos/8');
  assert.equal(state.selectedCategory.value, undefined);
  await router.push('/photos/not-a-number');
  assert.equal(router.currentRoute.value.name, 'not-found');
});

test('fields read categories and photos, and image fields carry their placement', async () => {
  const { state } = await mount();
  assert.equal(state.readField({ category: 7, field: 'title' }), 'Natura');
  assert.equal(state.readField({ category: 7, photo: 0, field: 'caption' }), 'Bosco');
  state.openField({ category: 7, photo: 0, field: 'image' }, { label: 'foto', kind: 'image', ratio: '1 / 1' });
  assert.equal(state.field.value.value, '/uploads/a.jpg');
  assert.equal(state.field.value.fit, 'cover');
  assert.equal(state.field.value.focus, '20% 30%');
  assert.equal(state.field.value.ratio, '1 / 1');
  // Book covers saved before placement existed default to the old "contain" look.
  state.openField({ book: 1, field: 'cover' }, { label: 'copertina', kind: 'image' });
  assert.equal(state.field.value.fit, 'contain');
  assert.equal(state.field.value.focus, '50% 50%');
});

test('saving a photo image posts the whole category with the new placement', async () => {
  const { state } = await mount();
  state.openField({ category: 7, photo: 1, field: 'image' }, { label: 'foto', kind: 'image' });
  state.field.value.fit = 'cover';
  state.field.value.focus = '10% 90%';
  const saved = [];
  globalThis.fetch = async (url, options = {}) => {
    if (url.endsWith('category-save')) saved.push(JSON.parse(options.body));
    return {
      ok: true,
      json: async () => (url.endsWith('category-save') ? { ok: true } : { books: [], categories: [], settings: {} }),
    };
  };
  await state.saveField();
  assert.equal(saved.length, 1);
  assert.equal(saved[0].id, 7);
  assert.equal(saved[0].photos.length, 2);
  assert.deepEqual(saved[0].photos[1], {
    image: '/uploads/b.jpg',
    image_fit: 'cover',
    image_focus: '10% 90%',
    caption: '',
  });
  assert.deepEqual(saved[0].photos[0].image_focus, '20% 30%');
  assert.equal(state.field.value, null);
});

test('a new image upload keeps the chosen fit and recentres the focal point', async () => {
  const { state } = await mount();
  state.openField({ category: 7, photo: 0, field: 'image' }, { label: 'foto', kind: 'image' });
  state.field.value.fit = 'contain';
  globalThis.fetch = async () => ({ ok: true, json: async () => ({ url: '/uploads/c.jpg' }) });
  await state.uploadFieldImage(new Blob(['image']));
  assert.equal(state.field.value.value, '/uploads/c.jpg');
  assert.equal(state.field.value.fit, 'contain');
  assert.equal(state.field.value.focus, '50% 50%');
  assert.equal(state.categories.value[0].photos[0].image, '/uploads/a.jpg');
});

test('category drafts are isolated, uploads append in order and photos reorder within bounds', async () => {
  const { state } = await mount();
  state.editCategory(state.categories.value[0]);
  let next = 0;
  globalThis.fetch = async () => ({ ok: true, json: async () => ({ url: `/uploads/new${++next}.jpg` }) });
  await state.uploadPhotos([new Blob(['1']), new Blob(['2'])]);
  assert.deepEqual(
    state.categoryEdit.value.photos.map((photo) => photo.image),
    ['/uploads/a.jpg', '/uploads/b.jpg', '/uploads/new1.jpg', '/uploads/new2.jpg'],
  );
  assert.deepEqual(state.categoryEdit.value.photos[2], {
    image: '/uploads/new1.jpg',
    image_fit: 'cover',
    image_focus: '50% 50%',
    caption: '',
  });
  state.movePhoto(0, -1);
  state.movePhoto(3, 1);
  state.movePhoto(3, -1);
  state.removePhoto(0);
  assert.deepEqual(
    state.categoryEdit.value.photos.map((photo) => photo.image),
    ['/uploads/b.jpg', '/uploads/new2.jpg', '/uploads/new1.jpg'],
  );
  assert.equal(state.categories.value[0].photos.length, 2);
  state.closeCategoryEditor();
  assert.equal(state.categoryEdit.value, null);
});

test('saving, deleting and reordering categories call their actions', async () => {
  const { state } = await mount();
  const calls = [];
  globalThis.fetch = async (url, options = {}) => {
    const action = url.split('=')[1];
    calls.push([action, options.body ? JSON.parse(options.body) : undefined]);
    return {
      ok: true,
      json: async () =>
        action === 'content' ? { books: [], categories: state.categories.value, settings: {} } : { ok: true },
    };
  };
  state.newCategory();
  state.categoryEdit.value.title = 'Persone';
  await state.saveCategory();
  assert.equal(calls[0][0], 'category-save');
  assert.equal(calls[0][1].title, 'Persone');
  assert.equal(calls[0][1].visible, true);
  assert.equal(state.categoryEdit.value, null);
  calls.length = 0;
  await state.moveCategory(0, 1);
  assert.deepEqual(calls[0], ['category-order', { ids: [8, 7] }]);
  assert.equal(state.moveCategory(0, -1), undefined);
  calls.length = 0;
  await state.deleteCategory(8);
  assert.deepEqual(calls[0], ['category-delete', { id: 8 }]);
});

test('deleting the book on screen closes its editor and returns to the book list', async () => {
  const { state, router } = await mount();
  await router.push({ name: 'book', params: { id: 1 } });
  state.editBook(state.books.value[0]);
  const calls = [];
  globalThis.fetch = async (url, options = {}) => {
    const action = url.split('=')[1];
    calls.push([action, options.body ? JSON.parse(options.body) : undefined]);
    return {
      ok: true,
      json: async () => (action === 'content' ? { books: [], categories: [], settings: {} } : { ok: true }),
    };
  };
  await state.deleteBook(1);
  assert.deepEqual(calls[0], ['delete', { id: 1 }]);
  assert.equal(state.edit.value, null);
  assert.equal(state.notice.value, 'Libro eliminato.');
  assert.equal(router.currentRoute.value.name, 'books');
});

test('uploads are compressed to the limit the server reports, before anything is sent', async () => {
  const { state } = await mount();
  assert.equal(state.uploadLimit.value, 2 * 1024 * 1024);
  state.editCategory(state.categories.value[0]);
  const sent = [];
  globalThis.fetch = async (url) => {
    sent.push(url);
    return { ok: true, json: async () => ({ url: '/uploads/x.jpg' }) };
  };
  // A 3 MB iPhone-sized JPEG exceeds a 2 MB server limit, so the browser must re-encode it
  // (Node has no image decoder, so the attempt surfaces as the decode error).
  await state.uploadPhotos([new File([new Uint8Array(3 * 1024 * 1024)], 'IMG_0001.jpg', { type: 'image/jpeg' })]);
  assert.match(state.error.value, /IMG_0001\.jpg/);
  assert.deepEqual(sent, []);
  await state.uploadPhotos([new File([new Uint8Array(1024)], 'small.jpg', { type: 'image/jpeg' })]);
  assert.equal(sent.length, 1);
});

test('book categories filter public books, preserve unassigned books, and resolve category routes', async () => {
  const { state, router } = await mount();
  state.bookCategories.value = [
    { id: 10, title: 'Narrativa', visible: true },
    { id: 11, title: 'Bozze', visible: false },
  ];
  state.books.value = [
    { id: 1, title: 'Novel', visible: true, category_id: '10' },
    { id: 2, title: 'Draft', visible: false, category_id: 10 },
    { id: 3, title: 'Hidden category', visible: true, category_id: 11 },
    { id: 4, title: 'Existing book', visible: true, category_id: null },
  ];
  assert.deepEqual(
    state.publicBookCategories.value.map((category) => category.id),
    [10],
  );
  assert.deepEqual(
    state.publicBooks.value.map((book) => book.id),
    [1, 4],
  );
  assert.deepEqual(
    state.uncategorizedBooks.value.map((book) => book.id),
    [4],
  );
  assert.deepEqual(
    state.booksInCategory(10).map((book) => book.id),
    [1],
  );
  await router.push('/books/10');
  assert.equal(router.currentRoute.value.name, 'book-category');
  assert.equal(state.selectedBookCategory.value.title, 'Narrativa');
  await router.push('/books/11');
  assert.equal(state.selectedBookCategory.value, undefined);
  await router.push('/book/3');
  assert.equal(state.selected.value, undefined);
});

test('book category drafts and inline edits save separately from photo categories', async () => {
  const { state, requests } = await mount();
  const category = { id: 10, title: 'Horror', description: '', cover: '', visible: true };
  state.bookCategories.value = [category];
  state.editBookCategory(category);
  state.bookCategoryEdit.value.title = 'Romanzi';
  assert.equal(category.title, 'Horror');
  state.closeBookCategoryEditor();
  assert.equal(state.bookCategoryEdit.value, null);
  state.openField({ bookCategory: 10, field: 'title' }, { label: 'titolo' });
  assert.equal(state.field.value.value, 'Horror');
  state.field.value.value = 'Narrativa';
  await state.saveField();
  const request = requests.find((request) => request.action === 'book-category-save');
  assert.equal(JSON.parse(request.options.body).title, 'Narrativa');
  assert.equal(state.field.value, null);
  state.newBookCategory();
  assert.equal(state.bookCategoryEdit.value.visible, true);
  state.bookCategoryEdit.value.title = 'Romanzi';
  await state.saveBookCategory();
  assert.equal(state.bookCategoryEdit.value, null);
  state.newBookCategory();
  await state.logout();
  assert.equal(state.bookCategoryEdit.value, null);
});

test('book assignment survives saving and category deletion returns to the book index', async () => {
  const { state, requests, router } = await mount();
  state.editBook(state.books.value[0]);
  state.edit.value.category_id = 10;
  await state.saveBook();
  assert.equal(JSON.parse(requests.find((request) => request.action === 'save').options.body).category_id, 10);
  state.bookCategories.value = [{ id: 10 }, { id: 11 }];
  await state.moveBookCategory(0, -1);
  assert.equal(
    requests.some((request) => request.action === 'book-category-order'),
    false,
  );
  await state.moveBookCategory(0, 1);
  assert.deepEqual(
    JSON.parse(requests.find((request) => request.action === 'book-category-order').options.body).ids,
    [11, 10],
  );
  await router.push('/books/10');
  state.editBookCategory({ id: 10 });
  await state.deleteBookCategory(10);
  assert.equal(router.currentRoute.value.name, 'books');
  assert.equal(state.bookCategoryEdit.value, null);
  assert.deepEqual(JSON.parse(requests.find((request) => request.action === 'book-category-delete').options.body), {
    id: 10,
  });
});

test('book ordering includes hidden books and sends only the selected category', async () => {
  const { state, requests } = await mount();
  state.books.value = [
    { id: 1, category_id: 10, visible: true },
    { id: 2, category_id: 11, visible: true },
    { id: 3, category_id: '10', visible: false },
    { id: 4, category_id: null, visible: true },
  ];
  assert.deepEqual(
    state.adminBooksInCategory(10).map((book) => book.id),
    [1, 3],
  );
  assert.deepEqual(
    state.adminBooksInCategory(null).map((book) => book.id),
    [4],
  );
  await state.moveBook(10, 0, -1);
  await state.moveBook(10, 1, 1);
  assert.equal(
    requests.some((request) => request.action === 'book-order'),
    false,
  );
  await state.moveBook(10, 0, 1);
  assert.deepEqual(JSON.parse(requests.find((request) => request.action === 'book-order').options.body), {
    category_id: 10,
    ids: [3, 1],
  });
});

test('failed book ordering preserves the current list and reports the error', async () => {
  const { state } = await mount();
  state.books.value = [
    { id: 1, category_id: null },
    { id: 2, category_id: null },
  ];
  globalThis.fetch = async () => ({ ok: false, json: async () => ({ error: 'Order changed. Reload.' }) });
  await state.moveBook(null, 0, 1);
  assert.deepEqual(
    state.books.value.map((book) => book.id),
    [1, 2],
  );
  assert.equal(state.error.value, 'Order changed. Reload.');
  assert.equal(state.busy.value, false);
});

test('new books inherit the selected category while general creation stays unassigned', async () => {
  const { state, requests } = await mount();
  const count = requests.length;
  state.newBook(12);
  assert.equal(state.edit.value.category_id, 12);
  assert.equal(state.edit.value.visible, true);
  state.closeEditor();
  state.newBook();
  assert.equal(state.edit.value.category_id, null);
  assert.equal(requests.length, count, 'opening a draft does not publish or save it');
});

test('language selection keeps a single catalog entry and falls back when a chapter is missing', async () => {
  const { state, router } = await mount();
  Object.assign(state.books.value[0], {
    language: 'it',
    variants: [{ language: 'en', title: 'Journey', chapters: [] }],
  });
  await router.push('/read/1/0');
  await state.selectLanguage('en');
  assert.equal(router.currentRoute.value.name, 'book');
  assert.deepEqual(state.bookQuery.value, { lang: 'en' });
  assert.equal(state.selected.value.title, 'Journey');
  assert.equal(state.publicBooks.value.length, 1);
  await router.push('/book/1?lang=fr');
  assert.equal(state.selected.value.title, 'Public');
  assert.deepEqual(state.bookQuery.value, {});
});

test('inline edits change only the requested translation', async () => {
  const { state, requests, router } = await mount();
  Object.assign(state.books.value[0], {
    language: 'it',
    variants: [{ language: 'en', title: 'Journey', chapters: [{ title: 'Departure', text: 'Night' }] }],
  });
  await router.push('/read/1/0?lang=en');
  assert.equal(state.selected.value.chapters[0].title, 'Departure');
  state.openField({ book: 1, language: 'en', chapter: 0, field: 'text' }, { kind: 'multiline' });
  assert.equal(state.field.value.value, 'Night');
  state.field.value.value = 'Day';
  await state.saveField();
  const saved = JSON.parse(requests.find((request) => request.action === 'save').options.body);
  assert.equal(saved.chapters[0].text, 'Text');
  assert.equal(saved.variants[0].chapters[0].text, 'Day');
});

test('anonymous visitors request a CSRF session only on first submission', async () => {
  const { state, requests } = await mount(false);
  assert.deepEqual(
    requests.map((r) => r.action),
    ['status', 'content'],
  );
  await state.sendContact();
  await state.sendContact();
  assert.deepEqual(
    requests.map((r) => r.action),
    ['status', 'content', 'session', 'contact', 'contact'],
  );
  assert.equal(requests[3].options.headers['X-CSRF-Token'], 'session-token');
});
