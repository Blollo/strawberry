<script setup>
import { Pencil } from '@lucide/vue';
import { computed } from 'vue';
import { usePortfolio } from '../../composables/usePortfolio.js';
import { formatText } from '../../content/formatText.js';

/**
 * Renders a text or image from the site content. For an authenticated admin it
 * adds an edit button, shown on hover or keyboard focus, that opens FieldEditor.
 * Text renders the stored value (or `fallback` when empty) unless the default
 * slot, which receives `value`, overrides it; multiline text is rendered with
 * the bold/italic/scene-break syntax of formatText. Images always render the slot.
 */
const props = defineProps({
  target: { type: Object, required: true },
  label: { type: String, required: true },
  as: { type: String, default: 'div' },
  kind: { type: String, default: 'text', validator: kind => ['text', 'multiline', 'image'].includes(kind) },
  fallback: { type: String, default: '' },
  required: { type: Boolean, default: false },
  rows: { type: Number, default: 6 },
  /** Frame ratio of an image, so the editor previews it as it appears here. */
  ratio: { type: String, default: '4 / 5' },
});

const { auth, readField, openField } = usePortfolio();
const value = computed(() => readField(props.target));

function open(event) {
  const { label, kind, required, rows, ratio } = props;
  const image = kind === 'image' && event.currentTarget.parentElement.querySelector(':scope > img.framed');
  const bounds = image ? image.getBoundingClientRect() : null;
  const frameRatio = bounds?.width && bounds.height ? `${bounds.width} / ${bounds.height}` : ratio;
  openField(props.target, { label, kind, required, rows, ratio: frameRatio });
}
</script>

<template>
  <component :is="as" :class="{ 'can-edit': auth, editable: true }">
    <slot :value="value">
      <span v-if="kind === 'multiline' && (value || fallback)" v-html="formatText(value || fallback)" />
      <template v-else-if="value">{{ value }}</template>
      <template v-else-if="fallback">{{ fallback }}</template>
      <span v-else-if="auth" class="editable-placeholder">Aggiungi {{ label }}…</span>
    </slot>
    <button v-if="auth" type="button" class="edit-button" :class="{ 'edit-button--image': kind === 'image' }" :aria-label="'Modifica ' + label" :title="'Modifica ' + label" @click.prevent.stop="open">
      <Pencil :size="18" :stroke-width="1.8" aria-hidden="true" />
    </button>
  </component>
</template>
