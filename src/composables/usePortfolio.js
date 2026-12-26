import { computed, inject, onMounted, provide, ref, watch } from 'vue';
import { edition } from '../content/bookLanguages.js';
import { createApi } from '../services/api.js';
import { compressImage, MAX_UPLOAD_BYTES } from '../services/compressImage.js';
import { canMakePlaceholders, makePlaceholder } from '../services/placeholder.js';
import { useRoute, useRouter } from 'vue-router';
import { siteImageDefaults, siteTextDefaults } from '../content/siteTexts.js';

const portfolioKey = Symbol('portfolio');
/** Default focal point of an image: its center (a CSS object-position). */
export const CENTER = '50% 50%';

const clone = (value) => JSON.parse(JSON.stringify(value));

/** Moves list[index] by direction (-1 or 1) in place; returns false at the bounds. */
function moveItem(list, index, direction) {
  const target = index + direction;
  if (!list || target < 0 || target >= list.length) return false;
  list.splice(target, 0, list.splice(index, 1)[0]);
  return true;
}

/** App-owned state stays alive across page changes, including form drafts. */
export function providePortfolio() {
  const books = ref([]);
  const bookCategories = ref([]);
  const bookCategoryEdit = ref(null);
  /** Photo categories, each with its ordered `photos` list. */
  const categories = ref([]);
  const settings = ref({});
  const heroOverlay = computed(() => settings.value.heroImage_overlay ?? 1);
  /** False until the first content arrives: pages show skeletons instead of defaults until then. */
  const loaded = ref(false);
  /** Blurred stand-ins shown while images load: { [url]: { data, width, height } }. */
  const placeholders = ref({});
  const auth = ref(false);
  const csrf = ref('');
  const error = ref('');
  const notice = ref('');
  const noticeType = ref('success');
  const busy = ref(false);
  /** Largest image the server accepts, as it reports it; uploads are compressed to fit. */
  const uploadLimit = ref(MAX_UPLOAD_BYTES);
  const edit = ref(null);
  /** Draft of the category being edited in CategoryEditor. */
  const categoryEdit = ref(null);
  /**
   * In-place edit of one text or image: { target, label, kind, value, rows?, required?, ratio? }.
   * Images also carry their placement: { fit, focus }.
   */
  const field = ref(null);
  const email = ref('');
  const password = ref('');
  const message = ref('');
  const website = ref('');
  const route = useRoute();
  const router = useRouter();
  watch(
    () => route.fullPath,
    () => {
      error.value = '';
    },
  );
  const request = createApi(() => csrf.value);
  let pendingSession;
  async function api(action, data) {
    if (data !== undefined && !csrf.value) {
      pendingSession ??= request('session').finally(() => {
        pendingSession = undefined;
      });
      csrf.value = (await pendingSession).csrf;
    }
    return request(action, data);
  }

  const publicBookCategories = computed(() => bookCategories.value.filter((category) => category.visible));
  const publicBooks = computed(() =>
    books.value.filter(
      (book) =>
        book.visible &&
        (book.category_id == null ||
          publicBookCategories.value.some((category) => String(category.id) === String(book.category_id))),
    ),
  );
  const selectedBookCategory = computed(() =>
    publicBookCategories.value.find((category) => String(category.id) === route.params.id),
  );
  const booksInCategory = (id) => publicBooks.value.filter((book) => String(book.category_id) === String(id));
  const uncategorizedBooks = computed(() => publicBooks.value.filter((book) => book.category_id == null));
  const selectedBook = computed(() => publicBooks.value.find((book) => String(book.id) === route.params.id));
  const selected = computed(() => edition(selectedBook.value, route.query.lang));
  const bookQuery = computed(() => (selected.value === selectedBook.value ? {} : { lang: selected.value.language }));
  function selectLanguage(lang) {
    const book = edition(selectedBook.value, lang);
    const query = { ...route.query, lang: book === selectedBook.value ? undefined : book.language };
    if (route.name === 'read' && !book.chapters[chapterIndex.value]) {
      return router.push({ name: 'book', params: { id: book.id }, query });
    }
    return router.push({ query });
  }
  const chapterIndex = computed(() => Number(route.params.chapter || 0));
  const publicCategories = computed(() => categories.value.filter((category) => category.visible));
  const selectedCategory = computed(() =>
    publicCategories.value.find((category) => String(category.id) === route.params.id),
  );

  function clearFeedback() {
    error.value = '';
    notice.value = '';
  }

  async function run(operation) {
    busy.value = true;
    clearFeedback();
    noticeType.value = 'success';
    try {
      await operation();
    } catch (exception) {
      notice.value = '';
      error.value = exception.message;
    } finally {
      busy.value = false;
    }
  }

  async function refresh() {
    const result = await api('content');
    books.value = result.books;
    bookCategories.value = result.bookCategories ?? [];
    categories.value = result.categories ?? [];
    settings.value = result.settings;
    placeholders.value = result.placeholders ?? {};
    if (auth.value) backfillPlaceholders();
  }

  const placeholderFor = (src) => placeholders.value[src];

  function contentImages() {
    return [
      ...books.value.flatMap((book) => [book.cover, ...(book.variants ?? []).map((item) => item.cover)]),
      ...bookCategories.value.map((category) => category.cover),
      ...categories.value.flatMap((category) => [
        category.cover,
        ...(category.photos ?? []).map((photo) => photo.image),
      ]),
      ...Object.keys(siteImageDefaults).map((key) => settings.value?.[key]),
    ];
  }

  /**
   * Uploads made before placeholders existed have none: while an admin browses, make them
   * one at a time from the image itself. Best effort; each image is tried once per visit.
   */
  const backfillTried = new Set();
  let backfilling = false;
  async function backfillPlaceholders() {
    if (backfilling || !canMakePlaceholders()) return;
    backfilling = true;
    try {
      let url;
      while (
        auth.value &&
        (url = contentImages().find(
          (image) =>
            typeof image === 'string' &&
            image.startsWith('/uploads/') &&
            !placeholders.value[image] &&
            !backfillTried.has(image),
        ))
      ) {
        backfillTried.add(url);
        try {
          const response = await fetch(url);
          const placeholder = response.ok ? await makePlaceholder(await response.blob()) : '';
          if (!placeholder) continue;
          const result = await api('placeholder', { url, placeholder });
          placeholders.value = { ...placeholders.value, [url]: result.placeholder };
        } catch {
          // The image keeps its loading shimmer instead.
        }
      }
    } finally {
      backfilling = false;
    }
  }

  onMounted(async () => {
    await run(async () => {
      const session = await api('status');
      csrf.value = session.csrf;
      auth.value = session.authenticated;
      if (session.uploadLimit > 0) uploadLimit.value = Math.min(session.uploadLimit, MAX_UPLOAD_BYTES);
      await refresh();
    });
    // On failure the error shows and pages fall back to their default texts.
    loaded.value = true;
  });

  function sendContact() {
    return run(async () => {
      await api('contact', { email: email.value, message: message.value, website: website.value });
      message.value = '';
      notice.value = 'Messaggio inviato. Grazie per aver scritto!';
    });
  }

  function login() {
    return run(async () => {
      await api('login', { email: email.value, password: password.value });
      auth.value = true;
      password.value = '';
      await refresh();
    });
  }

  function logout() {
    return run(async () => {
      await api('logout', {});
      csrf.value = '';
      try {
        await router.replace({ name: 'home' });
      } finally {
        auth.value = false;
        field.value = null;
        edit.value = null;
        categoryEdit.value = null;
        bookCategoryEdit.value = null;
      }
      await refresh();
    });
  }

  function newBook(categoryId = null) {
    clearFeedback();
    edit.value = {
      category_id: categoryId,
      language: 'it',
      variants: [],
      title: '',
      purchase_url: '',
      description: '',
      cover: '',
      cover_fit: 'contain',
      cover_focus: CENTER,
      visible: true,
      chapters: [],
    };
  }

  function editBook(book) {
    clearFeedback();
    edit.value = {
      language: 'it',
      variants: [],
      category_id: null,
      cover_fit: 'contain',
      cover_focus: CENTER,
      ...clone(book),
    };
  }

  function closeEditor() {
    clearFeedback();
    edit.value = null;
  }

  /**
   * Uploads one image, first compressing or converting it to what the server accepts,
   * together with its placeholder.
   */
  async function uploadImage(file) {
    const form = new FormData();
    const image = await compressImage(file, { maxBytes: uploadLimit.value });
    form.append('cover', image);
    const placeholder = await makePlaceholder(image);
    if (placeholder) form.append('placeholder', placeholder);
    const result = await api('upload', form);
    if (result.placeholder) placeholders.value = { ...placeholders.value, [result.url]: result.placeholder };
    return result.url;
  }

  /** Uploads into draft[key]; a new image starts centred but keeps the chosen fit. */
  async function uploadInto(draft, key, file) {
    if (!file || !draft) return;
    await run(async () => {
      draft[key] = await uploadImage(file);
      draft[key + '_focus'] = CENTER;
    });
  }

  function upload(file, draft = edit.value) {
    return uploadInto(draft, 'cover', file);
  }

  /**
   * Targets name where a value lives:
   * { setting: 'intro' }, { book: id, field: 'title' | 'description' | 'cover' },
   * { book: id, chapter: index, field: 'title' | 'text' },
   * { category: id, field: 'title' | 'description' | 'cover' }
   * or { category: id, photo: index, field: 'image' | 'caption' }.
   * An image field `x` keeps its placement in `x_fit` and `x_focus`.
   */
  function locate(target) {
    if (target.bookCategory !== undefined)
      return {
        list: bookCategories.value,
        id: target.bookCategory,
        action: 'book-category-save',
        fit: 'cover',
        missing: 'Categoria non trovata.',
      };
    return target.category === undefined
      ? {
          list: books.value,
          id: target.book,
          language: target.language,
          children: 'chapters',
          index: target.chapter,
          action: 'save',
          fit: 'contain',
          missing: 'Libro non trovato.',
          missingChild: 'Capitolo non trovato.',
        }
      : {
          list: categories.value,
          id: target.category,
          children: 'photos',
          index: target.photo,
          action: 'category-save',
          fit: 'cover',
          missing: 'Categoria non trovata.',
          missingChild: 'Foto non trovata.',
        };
  }

  function ownerIn(root, place) {
    const owner =
      place.language && place.language !== root?.language
        ? root?.variants?.find((item) => item.language === place.language)
        : root;
    return place.index === undefined ? owner : owner?.[place.children]?.[place.index];
  }

  function readField(target) {
    if (target.setting)
      return (
        settings.value[target.setting] ?? siteTextDefaults[target.setting] ?? siteImageDefaults[target.setting] ?? ''
      );
    const place = locate(target);
    const owner = ownerIn(
      place.list.find((item) => item.id === place.id),
      place,
    );
    return owner?.[target.field] ?? '';
  }

  function placementTarget(target, suffix) {
    return target.setting ? { setting: target.setting + suffix } : { ...target, field: target.field + suffix };
  }

  function openField(target, options) {
    if (!auth.value) return;
    clearFeedback();
    const draft = { kind: 'text', ...options, target, value: readField(target) };
    if (draft.kind === 'image') {
      if (target.setting === 'heroImage') draft.overlay = heroOverlay.value;
      draft.fit = readField(placementTarget(target, '_fit')) || (target.setting ? 'cover' : locate(target).fit);
      draft.focus = readField(placementTarget(target, '_focus')) || CENTER;
    }
    field.value = draft;
  }

  function closeField() {
    clearFeedback();
    field.value = null;
  }

  async function uploadFieldImage(file) {
    const current = field.value;
    if (!file || !current) return;
    await run(async () => {
      current.value = await uploadImage(file);
      current.focus = CENTER;
    });
  }

  function saveField() {
    const current = field.value;
    if (!current) return;
    const { target, value } = current;
    return run(async () => {
      if (target.setting) {
        const changes = { [target.setting]: value };
        if (current.kind === 'image') {
          if (target.setting === 'heroImage') changes.heroImage_overlay = current.overlay;
          changes[target.setting + '_fit'] = current.fit;
          changes[target.setting + '_focus'] = current.focus;
        }
        const result = await api('settings', changes);
        settings.value = result.settings ?? { ...settings.value, ...changes };
      } else {
        const place = locate(target);
        const original = place.list.find((item) => item.id === place.id);
        if (!original) throw Error(place.missing);
        const copy = clone(original);
        const owner = ownerIn(copy, place);
        if (!owner) throw Error(place.missingChild);
        if (target.photo != null && target.field === 'image' && owner.image !== value) owner.alt = '';
        owner[target.field] = value;
        if (current.kind === 'image') {
          owner[target.field + '_fit'] = current.fit;
          owner[target.field + '_focus'] = current.focus;
        }
        await api(place.action, copy);
        await refresh();
      }
      if (field.value === current) field.value = null;
      if (target.setting && current.kind === 'image') notice.value = 'Immagine salvata.';
    });
  }

  function move(index, direction, draft = edit.value) {
    moveItem(draft?.chapters, index, direction);
  }

  function adminBooksInCategory(categoryId) {
    return books.value.filter((book) => String(book.category_id ?? '') === String(categoryId ?? ''));
  }

  function moveBook(categoryId, index, direction) {
    if (busy.value) return;
    const list = [...adminBooksInCategory(categoryId)];
    if (!moveItem(list, index, direction)) return;
    return run(async () => {
      await api('book-order', { category_id: categoryId, ids: list.map((book) => book.id) });
      await refresh();
    });
  }

  function saveBook() {
    return run(async () => {
      await api('save', edit.value);
      await refresh();
      edit.value = null;
      notice.value = 'Libro salvato.';
    });
  }

  /** After deleting what the current page shows, go to its list instead of a not-found page. */
  function leaveDeleted(id, routeNames, listName) {
    if (routeNames.includes(route.name) && route.params.id === String(id)) return router.push({ name: listName });
  }

  function deleteBook(id) {
    return run(async () => {
      await api('delete', { id });
      await refresh();
      if (edit.value?.id === id) edit.value = null;
      await leaveDeleted(id, ['book', 'read'], 'books');
      notice.value = 'Libro eliminato.';
    });
  }

  function newCategory() {
    clearFeedback();
    categoryEdit.value = {
      title: '',
      description: '',
      cover: '',
      cover_fit: 'cover',
      cover_focus: CENTER,
      visible: true,
      photos: [],
    };
  }

  function editCategory(category) {
    clearFeedback();
    categoryEdit.value = clone(category);
  }

  function closeCategoryEditor() {
    clearFeedback();
    categoryEdit.value = null;
  }

  function uploadCategoryCover(file) {
    return uploadInto(categoryEdit.value, 'cover', file);
  }

  /** Uploads files one at a time, appending each to the draft as soon as it is stored. */
  async function uploadPhotos(files) {
    const draft = categoryEdit.value;
    const list = [...(files ?? [])];
    if (!draft || !list.length) return;
    await run(async () => {
      noticeType.value = 'info';
      for (const [i, file] of list.entries()) {
        notice.value = `Caricamento ${i + 1}/${list.length}…`;
        draft.photos.push({ image: await uploadImage(file), image_fit: 'cover', image_focus: CENTER, caption: '' });
      }
      noticeType.value = 'success';
      notice.value =
        list.length === 1
          ? 'Foto caricata. Salva per pubblicarla.'
          : `${list.length} foto caricate. Salva per pubblicarle.`;
    });
  }

  function movePhoto(index, direction) {
    moveItem(categoryEdit.value?.photos, index, direction);
  }

  function removePhoto(index) {
    categoryEdit.value?.photos.splice(index, 1);
  }

  function saveCategory() {
    return run(async () => {
      await api('category-save', categoryEdit.value);
      await refresh();
      categoryEdit.value = null;
      notice.value = 'Categoria salvata.';
    });
  }

  function deleteCategory(id) {
    return run(async () => {
      await api('category-delete', { id });
      await refresh();
      if (categoryEdit.value?.id === id) categoryEdit.value = null;
      await leaveDeleted(id, ['photo-category'], 'photos');
      notice.value = 'Categoria eliminata.';
    });
  }

  /** Moves a category in the public order and saves the new order. */
  function moveCategory(index, direction) {
    const list = [...categories.value];
    if (!moveItem(list, index, direction)) return;
    return run(async () => {
      await api('category-order', { ids: list.map((category) => category.id) });
      await refresh();
    });
  }

  function newBookCategory() {
    clearFeedback();
    bookCategoryEdit.value = {
      title: '',
      description: '',
      cover: '',
      cover_fit: 'cover',
      cover_focus: CENTER,
      visible: true,
    };
  }

  function editBookCategory(category) {
    clearFeedback();
    bookCategoryEdit.value = clone(category);
  }

  function closeBookCategoryEditor() {
    clearFeedback();
    bookCategoryEdit.value = null;
  }
  function uploadBookCategoryCover(file) {
    return uploadInto(bookCategoryEdit.value, 'cover', file);
  }

  function saveBookCategory() {
    return run(async () => {
      await api('book-category-save', bookCategoryEdit.value);
      await refresh();
      bookCategoryEdit.value = null;
      notice.value = 'Categoria salvata.';
    });
  }

  function deleteBookCategory(id) {
    return run(async () => {
      await api('book-category-delete', { id });
      await refresh();
      if (bookCategoryEdit.value?.id === id) bookCategoryEdit.value = null;
      await leaveDeleted(id, ['book-category'], 'books');
      notice.value = 'Categoria eliminata. I libri sono stati conservati.';
    });
  }

  function moveBookCategory(index, direction) {
    const list = [...bookCategories.value];
    if (!moveItem(list, index, direction)) return;
    return run(async () => {
      await api('book-category-order', { ids: list.map((category) => category.id) });
      await refresh();
    });
  }

  const portfolio = {
    bookCategories,
    bookCategoryEdit,
    publicBookCategories,
    selectedBookCategory,
    booksInCategory,
    uncategorizedBooks,
    newBookCategory,
    editBookCategory,
    closeBookCategoryEditor,
    uploadBookCategoryCover,
    saveBookCategory,
    deleteBookCategory,
    moveBookCategory,
    books,
    categories,
    settings,
    heroOverlay,
    loaded,
    placeholderFor,
    auth,
    uploadLimit,
    error,
    notice,
    noticeType,
    busy,
    edit,
    categoryEdit,
    field,
    email,
    password,
    message,
    website,
    publicBooks,
    selected,
    selectedBook,
    bookQuery,
    selectLanguage,
    chapterIndex,
    publicCategories,
    selectedCategory,
    sendContact,
    api,
    refresh,
    uploadImage,
    run,
    login,
    logout,
    newBook,
    editBook,
    closeEditor,
    upload,
    adminBooksInCategory,
    moveBook,
    move,
    saveBook,
    deleteBook,
    readField,
    openField,
    closeField,
    uploadFieldImage,
    saveField,
    newCategory,
    editCategory,
    closeCategoryEditor,
    uploadCategoryCover,
    uploadPhotos,
    movePhoto,
    removePhoto,
    saveCategory,
    deleteCategory,
    moveCategory,
  };
  provide(portfolioKey, portfolio);
  return portfolio;
}

export function usePortfolio() {
  const portfolio = inject(portfolioKey);
  if (!portfolio) throw new Error('Portfolio components require providePortfolio().');
  return portfolio;
}
