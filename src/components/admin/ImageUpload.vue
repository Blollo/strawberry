<script setup>
import { Upload } from '@lucide/vue';
import { ref, useId } from 'vue';

const props = defineProps({
  label: { type: String, required: true },
  preview: { type: String, default: '' },
  multiple: Boolean,
  disabled: Boolean,
});
const emit = defineEmits(['select']);

const hintId = useId();
const dragging = ref(false);

function select(files) {
  if (!props.disabled && files?.length) emit('select', Array.from(files));
}

function choose(event) {
  const input = event.currentTarget;
  select(input.files);
  input.value = '';
}

function dragOver(event) {
  if (!event.dataTransfer.types.includes('Files')) return;
  event.dataTransfer.dropEffect = props.disabled ? 'none' : 'copy';
  dragging.value = !props.disabled;
}

function dragLeave(event) {
  if (!event.currentTarget.contains(event.relatedTarget)) dragging.value = false;
}

function drop(event) {
  dragging.value = false;
  select(event.dataTransfer.files);
}
</script>

<template>
  <div
    class="image-upload" :class="{ 'image-upload--dragging': dragging && !disabled }"
    @dragover.prevent="dragOver" @dragleave="dragLeave" @drop.prevent="drop"
  >
    <img v-if="preview" class="image-upload-preview" :src="preview" alt="Anteprima immagine">
    <label class="image-upload-picker">
      <Upload :size="18" :stroke-width="1.8" aria-hidden="true" />
      {{ label }}
      <input
        type="file" accept="image/jpeg,image/png,image/webp" :multiple="multiple" :disabled="disabled"
        :aria-describedby="hintId" @change="choose"
      >
    </label>
    <p :id="hintId" class="image-upload-hint">
      <span class="image-upload-drag-hint">{{ multiple ? 'Oppure trascina qui le immagini' : 'Oppure trascina qui un’immagine' }}</span>
      <span>JPG, PNG o WebP · compressione automatica</span>
    </p>
  </div>
</template>
