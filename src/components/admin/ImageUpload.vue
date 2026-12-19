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
    class="image-upload"
    :class="{ 'image-upload--dragging': dragging && !disabled }"
    @dragover.prevent="dragOver"
    @dragleave="dragLeave"
    @drop.prevent="drop"
  >
    <img v-if="preview" class="image-upload-preview" :src="preview" alt="Anteprima immagine" />
    <label class="image-upload-picker">
      <Upload :size="18" :stroke-width="1.8" aria-hidden="true" />
      {{ label }}
      <input
        type="file"
        accept="image/jpeg,image/png,image/webp"
        :multiple="multiple"
        :disabled="disabled"
        :aria-describedby="hintId"
        @change="choose"
      />
    </label>
    <p :id="hintId" class="image-upload-hint">
      <span class="image-upload-drag-hint">{{
        multiple ? 'Oppure trascina qui le immagini' : 'Oppure trascina qui un’immagine'
      }}</span>
      <span>JPG, PNG o WebP · compressione automatica</span>
    </p>
  </div>
</template>

<style scoped>
.image-upload {
  display: grid;
  justify-items: center;
  gap: 12px;
  padding: clamp(16px, 3vw, 24px);
  border: 1px dashed var(--field-border);
  border-radius: 8px;
  background: var(--surface);
  text-align: center;
  transition:
    background-color 0.18s ease,
    border-color 0.18s ease;
}
.image-upload--dragging {
  border-color: var(--accent);
  background: var(--accent-soft);
}
.image-upload-preview {
  display: block;
  max-width: 100%;
  max-height: 140px;
  object-fit: contain;
  border-radius: 4px;
}
.image-upload .image-upload-picker {
  position: relative;
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: center;
  gap: 8px;
  max-width: 100%;
  min-height: 44px;
  padding: 8px 14px;
  border: 1px solid var(--ink);
  border-radius: 4px;
  background: var(--paper);
  color: var(--ink);
  cursor: pointer;
  transition:
    background-color 0.18s ease,
    color 0.18s ease;
}
.image-upload-picker:not(:has(input:disabled)):hover {
  background: var(--ink);
  color: var(--paper);
}
.image-upload-picker:has(input:focus-visible) {
  outline: 2px solid var(--accent);
  outline-offset: 3px;
}
.image-upload-picker:has(input:disabled) {
  opacity: 0.5;
  cursor: not-allowed;
}
.image-upload-picker input {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  padding: 0;
  opacity: 0;
  pointer-events: none;
}
.image-upload-hint {
  display: grid;
  gap: 4px;
  margin: 0;
  color: var(--muted);
  font: 13px/1.5 var(--ui);
}
@media (hover: none) {
  .image-upload-drag-hint {
    display: none;
  }
}
</style>
