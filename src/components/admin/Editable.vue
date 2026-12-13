<script setup>
import { Pencil } from '@lucide/vue';
import { computed } from 'vue';
import { usePortfolio } from '../../composables/usePortfolio.js';
import { formatText } from '../../content/formatText.js';
import SkeletonText from '../loading/SkeletonText.vue';

/**
 * Renders a text or image from the site content. For an authenticated admin it
 * adds an edit button, shown on hover or keyboard focus, that opens FieldEditor.
 * Text renders the stored value (or `fallback` when empty) unless the default
 * slot, which receives `value`, overrides it; multiline text is rendered with
 * the bold/italic/scene-break syntax of formatText. Images always render the slot.
 * Until the site content has loaded it shows a shimmering skeleton instead, so the
 * default copy never flashes before the saved one.
 */
const props = defineProps({
  target: { type: Object, required: true },
  label: { type: String, required: true },
  as: { type: String, default: 'div' },
  kind: { type: String, default: 'text', validator: (kind) => ['text', 'multiline', 'image'].includes(kind) },
  fallback: { type: String, default: '' },
  required: { type: Boolean, default: false },
  rows: { type: Number, default: 6 },
  /** Frame ratio of an image, so the editor previews it as it appears here. */
  ratio: { type: String, default: '4 / 5' },
  /** Lines of the loading skeleton, when the text usually takes a known number of them. */
  skeletonLines: { type: Number, default: 0 },
});

const { auth, loaded, readField, openField } = usePortfolio();
const value = computed(() => readField(props.target));
/** Skeleton lines for a multiline text: roughly half its editor rows, 2 to 6. */
const skeletonLines = computed(
  () => props.skeletonLines || (props.kind === 'multiline' ? Math.max(2, Math.min(6, Math.ceil(props.rows / 2))) : 1),
);

function open(event) {
  const { label, kind, required, rows, ratio } = props;
  const image =
    kind === 'image' && event.currentTarget.parentElement.querySelector(':scope > .framed-wrap > img.framed');
  const bounds = image ? image.getBoundingClientRect() : null;
  const frameRatio = bounds?.width && bounds.height ? `${bounds.width} / ${bounds.height}` : ratio;
  openField(props.target, { label, kind, required, rows, ratio: frameRatio });
}
</script>

<template>
  <component :is="as" v-if="!loaded" class="editable">
    <span v-if="kind === 'image'" class="skeleton skeleton-image" :style="{ '--ratio': ratio }" aria-hidden="true" />
    <SkeletonText v-else :lines="skeletonLines" />
  </component>
  <component :is="as" v-else :class="{ 'can-edit': auth, editable: true }">
    <slot :value="value">
      <span v-if="kind === 'multiline' && (value || fallback)" v-html="formatText(value || fallback)" />
      <template v-else-if="value">{{ value }}</template>
      <template v-else-if="fallback">{{ fallback }}</template>
      <span v-else-if="auth" class="editable-placeholder">Aggiungi {{ label }}…</span>
    </slot>
    <button
      v-if="auth"
      type="button"
      class="edit-button"
      :class="{ 'edit-button--image': kind === 'image' }"
      :aria-label="'Modifica ' + label"
      :title="'Modifica ' + label"
      @click.prevent.stop="open"
    >
      <Pencil :size="18" :stroke-width="1.8" aria-hidden="true" />
    </button>
  </component>
</template>

<style scoped>
.can-edit {
  position: relative;
}
.can-edit:hover,
.can-edit:has(> .edit-button:focus-visible) {
  outline: 1px dashed var(--accent);
  outline-offset: 6px;
}
.editable-placeholder {
  color: var(--muted);
  font-style: italic;
}
.edit-button {
  position: absolute;
  top: -14px;
  right: -14px;
  z-index: 2;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 36px;
  min-height: 36px;
  height: 36px;
  padding: 0;
  border-radius: 50%;
  background: var(--paper);
  color: var(--accent);
  border: 1px solid var(--accent);
  box-shadow: 0 2px 10px #302e2826;
  opacity: 0;
  transition:
    opacity 0.18s ease,
    background 0.18s ease,
    color 0.18s ease;
}
.edit-button--image {
  top: 12px;
  right: 12px;
}
.can-edit:hover > .edit-button,
.edit-button:focus-visible {
  opacity: 1;
}
.edit-button:focus-visible {
  outline-offset: 2px;
}
@media (hover: none) {
  .edit-button {
    opacity: 1;
    width: 44px;
    height: 44px;
    min-height: 44px;
  }
}
</style>
