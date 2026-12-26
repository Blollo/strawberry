<script setup>
import PurchaseLinkField from './PurchaseLinkField.vue';
import EditorDialog from './EditorDialog.vue';
import FormattedTextarea from './FormattedTextarea.vue';
import ImageUpload from './ImageUpload.vue';
import ImagePlacement from '../images/ImagePlacement.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const { field, busy, saveField, closeField, uploadFieldImage } = usePortfolio();
</script>

<template>
  <EditorDialog
    v-if="field"
    :title="'Modifica ' + field.label"
    :class="{ 'editor--wide': field.kind === 'multiline' && field.rows > 10 }"
    @close="closeField"
    @submit="saveField"
  >
    <template v-if="field.kind === 'image'">
      <ImageUpload
        label="Scegli immagine"
        :preview="field.value"
        :disabled="busy"
        @select="uploadFieldImage($event[0])"
      />
      <ImagePlacement
        v-if="field.value"
        v-model:fit="field.fit"
        v-model:focus="field.focus"
        v-model:overlay="field.overlay"
        :src="field.value"
        :ratio="field.ratio"
      />
      <button v-if="field.value && !field.required" type="button" class="secondary" @click="field.value = ''">
        Rimuovi immagine
      </button>
    </template>
    <PurchaseLinkField v-else-if="field.kind === 'purchase'" v-model="field.value" />
    <FormattedTextarea
      v-else-if="field.kind === 'multiline'"
      v-model="field.value"
      label="Testo"
      :rows="field.rows"
      :required="field.required"
      autofocus
    />
    <label v-else>Testo<input v-model="field.value" maxlength="255" :required="field.required" autofocus /></label>
    <template #actions>
      <button type="button" class="secondary" @click="closeField">Annulla</button>
      <button type="submit" :disabled="busy">{{ busy ? 'Attendi…' : 'Salva' }}</button>
    </template>
  </EditorDialog>
</template>
