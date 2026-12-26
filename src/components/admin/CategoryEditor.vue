<script setup>
import { ref, watch } from 'vue';
import EditorDialog from './EditorDialog.vue';
import FormattedTextarea from './FormattedTextarea.vue';
import ImageUpload from './ImageUpload.vue';
import ImagePlacement from '../images/ImagePlacement.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const {
  categoryEdit: edit,
  busy,
  uploadCategoryCover,
  uploadPhotos,
  movePhoto,
  removePhoto,
  closeCategoryEditor,
  saveCategory,
  deleteCategory,
} = usePortfolio();

/** Whether the cover picker is open, and which photo's placement panel is open (by image URL). */
const picking = ref(false);
const placing = ref(null);
watch(edit, () => {
  picking.value = false;
  placing.value = null;
});

function pickCover(photo) {
  edit.value.cover = photo.image;
  edit.value.cover_focus = photo.image_focus;
  picking.value = false;
}

function remove() {
  const message = `Eliminare la categoria «${edit.value.title}» e tutte le sue foto? L’operazione non si può annullare.`;
  if (window.confirm(message)) deleteCategory(edit.value.id);
}
</script>

<template>
  <EditorDialog
    v-if="edit"
    :title="edit.id ? 'Modifica categoria' : 'Nuova categoria'"
    @close="closeCategoryEditor"
    @submit="saveCategory"
  >
    <label>Titolo<input v-model="edit.title" maxlength="255" required /></label>
    <FormattedTextarea v-model="edit.description" label="Descrizione" rows="3" />
    <label class="checkbox"><input v-model="edit.visible" type="checkbox" />Visibile sul sito</label>

    <h3 class="editor-divider">Copertina</h3>
    <ImageUpload
      label="Scegli copertina"
      :preview="edit.cover"
      :disabled="busy"
      @select="uploadCategoryCover($event[0])"
    />
    <div class="dialog-actions">
      <button
        v-if="edit.photos.length"
        type="button"
        class="secondary"
        :aria-expanded="picking"
        @click="picking = !picking"
      >
        Scegli tra le foto
      </button>
      <button v-if="edit.cover" type="button" class="secondary" @click="edit.cover = ''">Rimuovi copertina</button>
    </div>
    <div v-if="picking" class="cover-picker" role="group" aria-label="Scegli la copertina tra le foto">
      <button
        v-for="(photo, i) in edit.photos"
        :key="photo.image"
        type="button"
        :aria-pressed="edit.cover === photo.image"
        @click="pickCover(photo)"
      >
        <img :src="photo.image" :alt="photo.alt || photo.caption || 'Foto ' + (i + 1)" />
      </button>
    </div>
    <p v-if="!edit.cover" class="field-hint">Senza copertina, la categoria mostra la sua prima foto.</p>
    <ImagePlacement
      v-else
      v-model:fit="edit.cover_fit"
      v-model:focus="edit.cover_focus"
      :src="edit.cover"
      ratio="4 / 5"
    />

    <h3 class="editor-divider">Foto ({{ edit.photos.length }})</h3>
    <ImageUpload label="Scegli foto" multiple :disabled="busy" @select="uploadPhotos" />
    <p class="field-hint">
      Il caricamento può rimuovere i metadati. Riporta eventuali crediti richiesti nella didascalia.
    </p>
    <fieldset v-for="(photo, i) in edit.photos" :key="photo.image" class="photo-row">
      <legend>Foto {{ i + 1 }}</legend>
      <div class="photo-row-main">
        <img class="photo-row-thumb" :src="photo.image" alt="" loading="lazy" />
        <div class="photo-text">
          <label
            >Testo alternativo<input
              v-model.trim="photo.alt"
              maxlength="500"
              placeholder="Descrivi la foto per chi non la vede"
          /></label>
          <label>Didascalia (facoltativa)<input v-model="photo.caption" maxlength="500" /></label>
          <small v-if="!photo.alt && !photo.caption?.trim()">Manca una descrizione accessibile.</small>
        </div>
      </div>
      <ImagePlacement
        v-if="placing === photo.image"
        v-model:fit="photo.image_fit"
        v-model:focus="photo.image_focus"
        :src="photo.image"
        ratio="1 / 1"
      />
      <button
        type="button"
        class="secondary"
        :aria-expanded="placing === photo.image"
        @click="placing = placing === photo.image ? null : photo.image"
      >
        Posizionamento
      </button>
      <button type="button" class="secondary" :disabled="i === 0" @click="movePhoto(i, -1)">Sposta su</button>
      <button type="button" class="secondary" :disabled="i === edit.photos.length - 1" @click="movePhoto(i, 1)">
        Sposta giù
      </button>
      <button type="button" class="secondary" @click="removePhoto(i)">Rimuovi foto</button>
    </fieldset>

    <p>
      Il salvataggio aggiorna subito il sito se la categoria è visibile. Le foto rimosse vengono cancellate dal server.
    </p>
    <template #actions>
      <button v-if="edit.id" type="button" class="secondary danger editor-delete" :disabled="busy" @click="remove">
        Elimina categoria
      </button>
      <button type="submit" :disabled="busy">{{ busy ? 'Attendi…' : 'Salva categoria' }}</button>
    </template>
  </EditorDialog>
</template>

<style scoped>
.dialog-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}
.cover-picker {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
  gap: 8px;
}
.cover-picker button {
  width: 100%;
  min-height: 0;
  margin: 0;
  padding: 0;
  border: 2px solid transparent;
  border-radius: 4px;
  background: none;
  overflow: hidden;
}
.cover-picker button:hover:not(:disabled),
.cover-picker button[aria-pressed='true'] {
  background: none;
  border-color: var(--accent);
}
.cover-picker img {
  display: block;
  width: 100%;
  aspect-ratio: 1;
  object-fit: cover;
}
.photo-row-main {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 16px;
}
.photo-text {
  display: grid;
  gap: 12px;
  min-width: 0;
  flex: 1;
}
.photo-row-main label {
  margin-bottom: 0;
}
.photo-row-thumb {
  flex: none;
  width: 88px;
  height: 88px;
  object-fit: cover;
  background: var(--surface);
}
.photo-row .placement {
  margin-bottom: 16px;
}
</style>
