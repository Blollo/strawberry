<script setup>
import { Plus } from '@lucide/vue';
import EditorDialog from './EditorDialog.vue';
import FormattedTextarea from './FormattedTextarea.vue';
import ImageUpload from './ImageUpload.vue';
import ImagePlacement from '../images/ImagePlacement.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const { bookCategories, edit, busy, upload, move, closeEditor, saveBook, deleteBook } = usePortfolio();

function remove() {
  const message = `Eliminare il libro «${edit.value.title}» con tutti i suoi capitoli? L’operazione non si può annullare.`;
  if (window.confirm(message)) deleteBook(edit.value.id);
}
</script>

<template>
  <EditorDialog
    v-if="edit" class="editor--wide" :title="edit.id ? 'Modifica libro' : 'Nuovo libro'"
    @close="closeEditor" @submit="saveBook"
  >
    <div class="book-editor-overview">
      <section class="editor-group" aria-labelledby="book-details-title">
        <h3 id="book-details-title">Dettagli del libro</h3>
        <label>Titolo<input v-model="edit.title" maxlength="255" required autofocus></label>
        <label>Categoria
          <select v-model="edit.category_id" :aria-describedby="bookCategories.length ? undefined : 'book-category-hint'">
            <option :value="null">Senza categoria</option>
            <option v-for="category in bookCategories" :key="category.id" :value="category.id">{{ category.title }}{{ category.visible ? '' : ' (nascosta)' }}</option>
          </select>
        </label>
        <p v-if="!bookCategories.length" id="book-category-hint" class="field-hint">Puoi creare le categorie dalla pagina Libri.</p>
        <FormattedTextarea v-model="edit.description" label="Descrizione / sinossi" rows="5" />
        <div class="editor-visibility">
          <label class="checkbox"><input v-model="edit.visible" type="checkbox" aria-describedby="book-visibility-hint">Visibile sul sito</label>
          <p id="book-visibility-hint" class="field-hint">Il salvataggio aggiorna subito il sito per i libri visibili.</p>
        </div>
      </section>

      <section class="editor-group" aria-labelledby="book-cover-title">
        <h3 id="book-cover-title">Copertina</h3>
        <ImageUpload label="Scegli copertina" :preview="edit.cover" :disabled="busy" @select="upload($event[0])" />
        <details v-if="edit.cover" class="editor-placement">
          <summary>Posizionamento</summary>
          <ImagePlacement v-model:fit="edit.cover_fit" v-model:focus="edit.cover_focus" :src="edit.cover" ratio="4 / 5" />
        </details>
      </section>
    </div>

    <section class="editor-group book-editor-chapters" aria-labelledby="book-chapters-title">
      <h3 id="book-chapters-title">Capitoli ({{ edit.chapters.length }})</h3>
      <fieldset v-for="(chapter, i) in edit.chapters" :key="i">
        <legend>Capitolo {{ i + 1 }}</legend>
        <label>Titolo<input v-model="chapter.title" required></label>
        <FormattedTextarea v-model="chapter.text" label="Testo" rows="10" required />
        <button type="button" class="secondary" :disabled="i === 0" @click="move(i, -1)">Sposta su</button>
        <button type="button" class="secondary" :disabled="i === edit.chapters.length - 1" @click="move(i, 1)">Sposta giù</button>
        <button type="button" class="secondary" @click="edit.chapters.splice(i, 1)">Rimuovi capitolo</button>
      </fieldset>
      <button type="button" class="secondary" @click="edit.chapters.push({ title: '', text: '' })">
        Aggiungi capitolo <Plus class="ui-icon" :size="18" aria-hidden="true" />
      </button>
    </section>

    <template #actions>
      <button v-if="edit.id" type="button" class="secondary danger editor-delete" :disabled="busy" @click="remove">Elimina libro</button>
      <button type="submit" :disabled="busy">{{ busy ? 'Attendi…' : 'Salva libro' }}</button>
    </template>
  </EditorDialog>
</template>
