<script setup>
import { ArrowLeft, ArrowRight, X } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';

/** Full-screen viewer for one photo of a list; `index` null means closed. */
const props = defineProps({
  photos: { type: Array, required: true },
  index: { type: Number, default: null },
  title: { type: String, default: '' },
});
const emit = defineEmits(['close', 'go']);

const dialog = ref(null);
const photo = computed(() => (props.index === null ? null : props.photos[props.index]));
const hasPrevious = computed(() => props.index > 0);
const hasNext = computed(() => props.index !== null && props.index < props.photos.length - 1);

// The native modal dialog traps focus, closes on Escape and restores focus on close.
function sync() {
  const element = dialog.value;
  if (!element) return;
  const isOpen = props.index !== null;
  if (isOpen && !element.open) element.showModal();
  if (!isOpen && element.open) element.close();
}
watch(() => props.index !== null, sync, { flush: 'post' });
onMounted(sync);

function close() {
  if (props.index !== null) emit('close');
}

function go(step) {
  const target = props.index + step;
  if (target >= 0 && target < props.photos.length) emit('go', target);
}

function onKeydown(event) {
  if (event.key === 'ArrowLeft') go(-1);
  else if (event.key === 'ArrowRight') go(1);
}

// Clicking the dark backdrop around the photo closes the viewer.
function onClick(event) {
  if (event.target === dialog.value || event.target.classList.contains('lightbox-stage')) close();
}

let touchX = null;
function onTouchEnd(event) {
  if (touchX === null) return;
  const distance = event.changedTouches[0].clientX - touchX;
  touchX = null;
  if (Math.abs(distance) > 50) go(distance < 0 ? 1 : -1);
}
</script>

<template>
  <dialog
    ref="dialog"
    class="lightbox"
    :aria-label="title ? 'Foto · ' + title : 'Foto'"
    @close="close"
    @keydown="onKeydown"
    @click="onClick"
    @touchstart.passive="touchX = $event.touches[0].clientX"
    @touchend="onTouchEnd"
  >
    <template v-if="photo">
      <div class="lightbox-stage">
        <img :src="photo.image" :alt="photo.alt || photo.caption || `Foto ${index + 1} di ${photos.length}`" />
      </div>
      <p class="lightbox-caption">
        <span v-if="photo.caption">{{ photo.caption }}</span>
        <span class="lightbox-count">{{ index + 1 }} / {{ photos.length }}</span>
      </p>
      <button type="button" class="lightbox-button lightbox-close" aria-label="Chiudi" @click="close">
        <X class="ui-icon" :size="24" :stroke-width="1.8" aria-hidden="true" />
      </button>
      <button
        type="button"
        class="lightbox-button lightbox-previous"
        aria-label="Foto precedente"
        :disabled="!hasPrevious"
        @click="go(-1)"
      >
        <ArrowLeft class="ui-icon" :size="24" :stroke-width="1.8" aria-hidden="true" />
      </button>
      <button
        type="button"
        class="lightbox-button lightbox-next"
        aria-label="Foto successiva"
        :disabled="!hasNext"
        @click="go(1)"
      >
        <ArrowRight class="ui-icon" :size="24" :stroke-width="1.8" aria-hidden="true" />
      </button>
    </template>
  </dialog>
</template>

<style scoped>
.lightbox {
  width: 100%;
  height: 100%;
  max-width: none;
  max-height: none;
  margin: 0;
  padding: 64px 80px 24px;
  border: 0;
  background: #161511;
  color: var(--on-photo);
  overscroll-behavior: contain;
}
.lightbox[open] {
  display: grid;
  grid-template-rows: minmax(0, 1fr) auto;
  gap: 16px;
}
.lightbox::backdrop {
  background: #161511;
}
.lightbox-stage {
  min-height: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}
.lightbox-stage img {
  display: block;
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.lightbox-caption {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 8px 20px;
  margin: 0;
  text-align: center;
  font: 15px/1.5 var(--ui);
}
.lightbox-count {
  color: #b9b3a6;
}
.lightbox-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  position: absolute;
  width: 48px;
  min-height: 48px;
  padding: 0;
  border: 1px solid #f8f6f155;
  border-radius: 50%;
  background: #16151199;
  color: var(--on-photo);
  font-size: 20px;
}
.lightbox-button:disabled {
  opacity: 0.25;
}
.lightbox-close {
  top: 12px;
  right: 12px;
}
.lightbox-previous,
.lightbox-next {
  top: 50%;
  transform: translateY(-50%);
}
.lightbox-previous {
  left: 16px;
}
.lightbox-next {
  right: 16px;
}

@media (max-width: 600px) {
  .lightbox {
    padding: 64px 12px 16px;
  }
  .lightbox-previous,
  .lightbox-next {
    top: auto;
    bottom: 12px;
    transform: none;
  }
}
</style>
