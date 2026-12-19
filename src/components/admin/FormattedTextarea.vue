<script setup>
import { Bold, Eye, EyeOff, Italic, SeparatorHorizontal } from '@lucide/vue';
import { computed, ref, useId } from 'vue';
import { formatText } from '../../content/formatText.js';

/**
 * A textarea for the small syntax in content/formatText.js, with buttons and
 * Ctrl/Cmd+B / Ctrl/Cmd+I for bold and italic, a scene-break button and a
 * preview. Other attributes (rows, required, autofocus…) go to the textarea.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps({ label: { type: String, required: true } });
const model = defineModel({ type: String, default: '' });

const id = useId();
const textarea = ref(null);
const preview = ref(false);
const previewHtml = computed(() => formatText(model.value));
const BOLD = '**';
const ITALIC = '*';

/** Replaces start..end, keeping the browser's undo history where supported. */
function replace(start, end, text, selectStart, selectEnd) {
  const field = textarea.value;
  field.focus();
  field.setSelectionRange(start, end);
  if (!document.execCommand?.('insertText', false, text)) {
    field.setRangeText(text, start, end);
    field.dispatchEvent(new Event('input', { bubbles: true }));
  }
  field.setSelectionRange(selectStart, selectEnd);
}

function runOfStars(text, from, step) {
  let count = 0;
  for (let i = from; text[i] === '*'; i += step) count++;
  return count;
}

/** Adds the marker around the selection, or removes it if it is already there. */
function toggle(marker) {
  if (preview.value) return;
  const { value } = textarea.value;
  let { selectionStart: start, selectionEnd: end } = textarea.value;
  // Markers must hug the text: leave out whitespace picked up by a double-click.
  while (start < end && /\s/.test(value[start])) start++;
  while (end > start && /\s/.test(value[end - 1])) end--;

  // A run of 3 stars is bold + italic, so either marker can come off it.
  const run = Math.min(runOfStars(value, start - 1, -1), runOfStars(value, end, 1));
  const wrapped = marker === BOLD ? run === 2 || run === 3 : run === 1 || run === 3;
  const size = marker.length;
  if (wrapped && start < end) {
    replace(start - size, end + size, value.slice(start, end), start - size, end - size);
    return;
  }

  // Markers never span lines, so each line of the selection gets its own pair.
  const selected = value.slice(start, end);
  const text = selected
    .split('\n')
    .map((line) => (line.trim() ? line.replace(/^(\s*)(.*?)(\s*)$/, `$1${marker}$2${marker}$3`) : line))
    .join('\n');
  if (start === end) replace(start, end, marker + marker, start + size, start + size);
  else replace(start, end, text, start + size, start + text.length - size);
}

function sceneBreak() {
  if (preview.value) return;
  const { value, selectionStart: start, selectionEnd: end } = textarea.value;
  const before = start === 0 || value[start - 1] === '\n' ? '' : '\n';
  const after = value[end] === '\n' ? '' : '\n';
  const text = `${before}***${after}`;
  replace(start, end, text, start + text.length, start + text.length);
}

function shortcut(event) {
  if (!(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey) return;
  const key = event.key.toLowerCase();
  if (key !== 'b' && key !== 'i') return;
  event.preventDefault();
  toggle(key === 'b' ? BOLD : ITALIC);
}
</script>

<template>
  <div class="formatted-field">
    <div class="formatted-field-head">
      <label :for="id">{{ props.label }}</label>
      <div class="formatted-toolbar" role="toolbar" :aria-label="'Formattazione ' + props.label" :aria-controls="id">
        <button
          type="button"
          class="icon-button"
          title="Grassetto (Ctrl+B)"
          aria-label="Grassetto"
          :disabled="preview"
          @mousedown.prevent
          @click="toggle(BOLD)"
        >
          <Bold :size="18" aria-hidden="true" />
        </button>
        <button
          type="button"
          class="icon-button"
          title="Corsivo (Ctrl+I)"
          aria-label="Corsivo"
          :disabled="preview"
          @mousedown.prevent
          @click="toggle(ITALIC)"
        >
          <Italic :size="18" aria-hidden="true" />
        </button>
        <button
          type="button"
          class="icon-button"
          title="Cambio scena"
          aria-label="Cambio scena"
          :disabled="preview"
          @mousedown.prevent
          @click="sceneBreak"
        >
          <SeparatorHorizontal :size="18" aria-hidden="true" />
        </button>
        <button
          type="button"
          class="icon-button"
          :title="preview ? 'Torna al testo' : 'Anteprima'"
          aria-label="Anteprima"
          :aria-pressed="preview"
          @click="preview = !preview"
        >
          <component :is="preview ? EyeOff : Eye" :size="18" aria-hidden="true" />
        </button>
      </div>
    </div>
    <textarea
      v-show="!preview"
      :id="id"
      ref="textarea"
      v-model="model"
      v-bind="$attrs"
      @keydown="shortcut"
      @invalid="preview = false"
    />
    <div v-if="preview" class="formatted-preview prose" :style="{ '--rows': $attrs.rows || 4 }" v-html="previewHtml" />
    <p class="field-hint">**grassetto** · *corsivo* · *** su una riga per il cambio scena</p>
  </div>
</template>

<style scoped>
.formatted-field {
  display: grid;
  gap: 8px;
  min-width: 0;
}
.formatted-field-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 4px 12px;
}
.formatted-toolbar {
  display: flex;
  gap: 2px;
}
.formatted-toolbar .icon-button {
  border-radius: 4px;
}
.formatted-toolbar .icon-button[aria-pressed='true'] {
  background: var(--surface);
}
.formatted-preview {
  min-height: calc(var(--rows) * 1.6em + 30px);
  max-height: 60dvh;
  overflow-y: auto;
  padding: 14px 16px;
  border: 1px dashed var(--field-border);
  border-radius: 4px;
  background: var(--field);
  font-size: 18px;
}
</style>
