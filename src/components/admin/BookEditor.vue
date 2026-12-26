<script setup>
import { computed, ref, watch } from 'vue';
import { languages, languageName } from '../../content/bookLanguages.js';
import LanguageSegment from '../books/LanguageSegment.vue';
import PurchaseLinkField from './PurchaseLinkField.vue';
import { Plus } from '@lucide/vue';
import EditorDialog from './EditorDialog.vue';
import FormattedTextarea from './FormattedTextarea.vue';
import ImageUpload from './ImageUpload.vue';
import ImagePlacement from '../images/ImagePlacement.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const { books, error, bookCategories, edit, busy, upload, move, closeEditor, saveBook, deleteBook } = usePortfolio();

const active = ref('');
const copyVersion = ref(0);
watch(edit, () => {
  active.value = '';
});
const draft = computed(() => edit.value.variants.find((item) => item.language === active.value) ?? edit.value);
const available = computed(() =>
  languages.filter(
    (code) => code !== edit.value.language && !edit.value.variants.some((item) => item.language === code),
  ),
);
const sources = computed(() => books.value.filter((book) => book.id !== edit.value.id));

function addLanguage(event) {
  const language = event.target.value;
  if (!language) return;
  edit.value.variants.push({
    language,
    title: '',
    description: '',
    purchase_url: '',
    chapters: [],
    cover: edit.value.cover,
    cover_fit: edit.value.cover_fit,
    cover_focus: edit.value.cover_focus,
  });
  active.value = language;
  event.target.value = '';
}

function copyBook(event) {
  const source = sources.value[event.target.value];
  event.target.value = '';
  if (
    !source ||
    !window.confirm(
      `Sostituire il contenuto in ${languageName(active.value)} con una copia di «${source.title}»? Il libro originale resterà invariato.`,
    )
  )
    return;
  for (const key of ['title', 'description', 'purchase_url', 'cover', 'cover_fit', 'cover_focus']) {
    draft.value[key] = source[key];
  }
  draft.value.chapters = source.chapters.map((chapter) => ({ ...chapter }));
  copyVersion.value++;
}

function removeLanguage() {
  if (!window.confirm(`Rimuovere la variante in ${languageName(active.value)} con tutti i suoi capitoli?`)) return;
  edit.value.variants.splice(edit.value.variants.indexOf(draft.value), 1);
  active.value = '';
}

function submit() {
  for (const item of [edit.value, ...edit.value.variants]) {
    const incomplete =
      !item.title.trim() || item.chapters.some((chapter) => !chapter.title.trim() || !chapter.text.trim());
    const invalidUrl =
      item.purchase_url && (!/^https?:\/\//i.test(item.purchase_url) || !URL.canParse(item.purchase_url));
    if (incomplete || invalidUrl) {
      active.value = item.language;
      error.value = `Controlla ${incomplete ? 'il titolo e i capitoli' : 'il link di acquisto'} della versione in ${languageName(item.language)}.`;
      return;
    }
  }
  saveBook();
}

function remove() {
  const message = `Eliminare il libro «${edit.value.title}» con tutte le lingue e i capitoli? L’operazione non si può annullare.`;
  if (window.confirm(message)) deleteBook(edit.value.id);
}
</script>

<template>
  <EditorDialog
    v-if="edit"
    class="editor--wide"
    :title="edit.id ? 'Modifica libro' : 'Nuovo libro'"
    @close="closeEditor"
    @submit="submit"
  >
    <div class="language-tools">
      <LanguageSegment :book="edit" :model-value="draft.language" @update:model-value="active = $event" />
      <select aria-label="Aggiungi lingua" :disabled="busy" @change="addLanguage">
        <option value="">+ Aggiungi lingua</option>
        <option v-for="code in available" :key="code" :value="code">{{ languageName(code) }}</option>
      </select>
      <label v-if="draft === edit"
        >Lingua principale
        <select v-model="edit.language" @change="active = ''">
          <option v-for="code in [edit.language, ...available]" :key="code" :value="code">
            {{ languageName(code) }}
          </option>
        </select>
      </label>
      <template v-else>
        <select v-if="sources.length" aria-label="Copia da un libro" :disabled="busy" @change="copyBook">
          <option value="">Copia da un libro…</option>
          <option v-for="(source, index) in sources" :key="source.id" :value="index">{{ source.title }}</option>
        </select>
        <button type="button" class="secondary danger" :disabled="busy" @click="removeLanguage">Rimuovi lingua</button>
      </template>
    </div>
    <div :key="draft.language" class="book-editor-overview">
      <section class="editor-group" aria-labelledby="book-details-title">
        <h3 id="book-details-title">Dettagli del libro</h3>
        <label>Titolo<input v-model="draft.title" maxlength="255" required autofocus /></label>
        <label
          >Categoria
          <select
            v-model="edit.category_id"
            :aria-describedby="bookCategories.length ? undefined : 'book-category-hint'"
          >
            <option :value="null">Senza categoria</option>
            <option v-for="category in bookCategories" :key="category.id" :value="category.id">
              {{ category.title }}{{ category.visible ? '' : ' (nascosta)' }}
            </option>
          </select>
        </label>
        <p v-if="!bookCategories.length" id="book-category-hint" class="field-hint">
          Puoi creare le categorie dalla pagina Libri.
        </p>
        <FormattedTextarea v-model="draft.description" label="Descrizione / sinossi" rows="5" />
        <PurchaseLinkField :key="copyVersion" v-model="draft.purchase_url" />
        <div class="editor-visibility">
          <label class="checkbox"
            ><input v-model="edit.visible" type="checkbox" aria-describedby="book-visibility-hint" />Visibile sul
            sito</label
          >
          <p id="book-visibility-hint" class="field-hint">Categoria e visibilità valgono per tutte le lingue.</p>
        </div>
      </section>

      <section class="editor-group" aria-labelledby="book-cover-title">
        <h3 id="book-cover-title">Copertina</h3>
        <ImageUpload
          label="Scegli copertina"
          :preview="draft.cover"
          :disabled="busy"
          @select="upload($event[0], draft)"
        />
        <details v-if="draft.cover" class="editor-placement">
          <summary>Posizionamento</summary>
          <ImagePlacement
            v-model:fit="draft.cover_fit"
            v-model:focus="draft.cover_focus"
            :src="draft.cover"
            ratio="4 / 5"
          />
        </details>
      </section>
    </div>

    <section
      :key="'chapters-' + draft.language"
      class="editor-group book-editor-chapters"
      aria-labelledby="book-chapters-title"
    >
      <h3 id="book-chapters-title">Capitoli ({{ draft.chapters.length }})</h3>
      <fieldset v-for="(chapter, i) in draft.chapters" :key="i">
        <legend>Capitolo {{ i + 1 }}</legend>
        <label>Titolo<input v-model="chapter.title" required /></label>
        <FormattedTextarea v-model="chapter.text" label="Testo" rows="10" required />
        <button type="button" class="secondary" :disabled="i === 0" @click="move(i, -1, draft)">Sposta su</button>
        <button type="button" class="secondary" :disabled="i === draft.chapters.length - 1" @click="move(i, 1, draft)">
          Sposta giù
        </button>
        <button type="button" class="secondary" @click="draft.chapters.splice(i, 1)">Rimuovi capitolo</button>
      </fieldset>
      <button type="button" class="secondary" @click="draft.chapters.push({ title: '', text: '' })">
        Aggiungi capitolo <Plus class="ui-icon" :size="18" aria-hidden="true" />
      </button>
    </section>

    <template #actions>
      <button v-if="edit.id" type="button" class="secondary danger editor-delete" :disabled="busy" @click="remove">
        Elimina libro
      </button>
      <button type="submit" :disabled="busy">{{ busy ? 'Attendi…' : 'Salva libro' }}</button>
    </template>
  </EditorDialog>
</template>

<style scoped>
.language-tools,
.language-tools label {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  min-width: 0;
}
.language-tools .languages {
  margin: 0;
}
.language-tools select {
  width: auto;
  max-width: 100%;
}

.book-editor-overview {
  display: grid;
  grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
  align-items: start;
  gap: 20px;
}
.editor-group {
  display: grid;
  gap: 16px;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: var(--field);
}
.editor-group h3 {
  margin: 0;
}
.editor-visibility {
  padding-top: 4px;
  border-top: 1px solid var(--line);
}
.editor-placement summary {
  width: fit-content;
  min-height: 44px;
  padding-block: 10px;
  cursor: pointer;
  font: 600 14px/1.7 var(--ui);
}
.book-editor-chapters legend {
  padding-inline: 8px;
  font: 600 14px/1.5 var(--ui);
}

@media (max-width: 600px) {
  .book-editor-overview {
    grid-template-columns: minmax(0, 1fr);
  }
  .editor-group {
    padding: 16px;
  }
}
</style>
