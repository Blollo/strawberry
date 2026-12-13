<script setup>
import EditorDialog from './EditorDialog.vue';
import FormattedTextarea from './FormattedTextarea.vue';
import ImageUpload from './ImageUpload.vue';
import ImagePlacement from '../images/ImagePlacement.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const {
  bookCategoryEdit: edit,
  busy,
  closeBookCategoryEditor,
  uploadBookCategoryCover,
  saveBookCategory,
  deleteBookCategory,
} = usePortfolio();
function remove() {
  if (window.confirm(`Eliminare la categoria «${edit.value.title}»? I libri saranno conservati senza categoria.`))
    deleteBookCategory(edit.value.id);
}
</script>

<template>
  <EditorDialog
    v-if="edit"
    :title="edit.id ? 'Modifica categoria libri' : 'Nuova categoria libri'"
    @close="closeBookCategoryEditor"
    @submit="saveBookCategory"
  >
    <label>Titolo<input v-model="edit.title" maxlength="255" required /></label>
    <FormattedTextarea v-model="edit.description" label="Descrizione" rows="3" />
    <label class="checkbox"><input v-model="edit.visible" type="checkbox" />Visibile sul sito</label>
    <p class="field-hint">
      Una categoria nascosta nasconde anche i suoi libri. Assegna i libri a questa categoria dal loro editor.
    </p>
    <h3 class="editor-divider">Copertina</h3>
    <ImageUpload
      label="Scegli copertina"
      :preview="edit.cover"
      :disabled="busy"
      @select="uploadBookCategoryCover($event[0])"
    />
    <button v-if="edit.cover" type="button" class="secondary" @click="edit.cover = ''">Rimuovi copertina</button>
    <ImagePlacement
      v-if="edit.cover"
      v-model:fit="edit.cover_fit"
      v-model:focus="edit.cover_focus"
      :src="edit.cover"
      ratio="4 / 5"
    />
    <p v-else class="field-hint">
      Senza copertina, la categoria mostra la prima copertina disponibile tra i suoi libri pubblicati.
    </p>
    <template #actions>
      <button v-if="edit.id" type="button" class="secondary danger editor-delete" :disabled="busy" @click="remove">
        Elimina categoria
      </button>
      <button type="submit" :disabled="busy">{{ busy ? 'Attendi…' : 'Salva categoria' }}</button>
    </template>
  </EditorDialog>
</template>
