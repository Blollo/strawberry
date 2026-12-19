<script setup>
import { computed, shallowRef, useId, watch } from 'vue';
import FramedImage from './FramedImage.vue';

const props = defineProps({
  src: { type: String, required: true },
  ratio: { type: String, default: '4 / 5' },
});
const fit = defineModel('fit', { type: String, default: 'cover' });
const overlay = defineModel('overlay', Number);
const focus = defineModel('focus', { type: String, default: '50% 50%' });

const id = useId();
const fits = [
  { value: 'cover', label: 'Riempi' },
  { value: 'contain', label: 'Adatta' },
];
const photoRatio = shallowRef(0);
const dragging = shallowRef(false);
let drag;

watch(
  fit,
  (value) => {
    // Retire old modes when editing. Published images keep their saved fit until saved again.
    if (value === 'scale-down') fit.value = 'contain';
    if (value === 'fill') fit.value = 'cover';
    if (value !== 'cover') endDrag();
  },
  { immediate: true },
);

watch(
  () => props.src,
  () => {
    photoRatio.value = 0;
    endDrag();
  },
);

function readImageSize({ currentTarget: image }) {
  photoRatio.value = image.naturalWidth / image.naturalHeight;
}

const position = computed(() => {
  const [x, y] = focus.value?.trim().split(/\s+/).map(parseFloat) ?? [];
  return { x: Number.isFinite(x) ? x : 50, y: Number.isFinite(y) ? y : 50 };
});

const crop = computed(() => {
  if (!photoRatio.value) return null;
  const [width, height = 1] = props.ratio.split('/').map(Number);
  const frameRatio = width / height;
  const ratio = frameRatio / photoRatio.value;
  if (Math.abs(ratio - 1) < 0.000001) return { width: 100, height: 100, axis: null };
  return {
    width: Math.min(ratio, 1) * 100,
    height: Math.min(1 / ratio, 1) * 100,
    axis: ratio < 1 ? 'x' : 'y',
  };
});

const cropStyle = computed(() => {
  const { width, height } = crop.value;
  // CSS object-position distributes the excess space, so 100% aligns the far edges.
  return {
    width: width + '%',
    height: height + '%',
    left: ((100 - width) * position.value.x) / 100 + '%',
    top: ((100 - height) * position.value.y) / 100 + '%',
  };
});

const hint = computed(() => {
  if (fit.value === 'contain') return 'Mostra l’immagine intera, con margini dove serve.';
  if (crop.value && !crop.value.axis) return 'L’immagine ha già le proporzioni della cornice.';
  return 'Trascina il riquadro per scegliere la parte della foto da mantenere.';
});

function setPosition(axis, value) {
  const percent = Math.round(Math.min(100, Math.max(0, value)));
  const { x, y } = { ...position.value, [axis]: percent };
  focus.value = `${x}% ${y}%`;
}

function startDrag(event) {
  const { axis, width, height } = crop.value;
  if (!axis || drag || !event.isPrimary || event.button !== 0) return;
  const selection = event.currentTarget;
  const photo = selection.parentElement.getBoundingClientRect();
  const travel = axis === 'x' ? photo.width * (1 - width / 100) : photo.height * (1 - height / 100);
  if (travel <= 0) return;

  drag = {
    axis,
    travel,
    pointerId: event.pointerId,
    start: axis === 'x' ? event.clientX : event.clientY,
    position: position.value[axis],
  };
  selection.setPointerCapture(event.pointerId);
}

function moveDrag(event) {
  if (event.pointerId !== drag?.pointerId) return;
  const { axis, travel, start, position } = drag;
  const delta = (axis === 'x' ? event.clientX : event.clientY) - start;
  if (!dragging.value && Math.abs(delta) < Math.min(3, travel / 2)) return;
  dragging.value = true;
  setPosition(axis, position + (delta / travel) * 100);
}

function endDrag(event) {
  if (event && event.pointerId !== drag?.pointerId) return;
  drag = undefined;
  dragging.value = false;
}
</script>

<template>
  <div class="placement" role="group" :aria-labelledby="id + '-title'">
    <p :id="id + '-title'" class="placement-title">Posizionamento</p>
    <div class="placement-fits">
      <label v-for="option in fits" :key="option.value" class="placement-fit">
        <input v-model="fit" type="radio" :name="id + '-fit'" :value="option.value" />{{ option.label }}
      </label>
    </div>
    <p class="placement-hint">{{ hint }}</p>
    <div class="placement-body">
      <div v-if="fit === 'cover'" class="placement-picker">
        <div class="placement-photo" aria-hidden="true">
          <img :key="src" :src="src" alt="" draggable="false" @load="readImageSize" />
          <div
            v-if="crop"
            class="placement-crop"
            :class="{ 'placement-crop--movable': crop.axis, 'placement-crop--dragging': dragging }"
            :style="cropStyle"
            @pointerdown="startDrag"
            @pointermove="moveDrag"
            @lostpointercapture="endDrag"
          ></div>
        </div>
        <label v-if="crop?.axis" class="placement-adjust">
          {{ crop.axis === 'x' ? 'Sposta il ritaglio in orizzontale' : 'Sposta il ritaglio in verticale' }}
          <input
            type="range"
            min="0"
            max="100"
            :value="position[crop.axis]"
            @input="setPosition(crop.axis, $event.target.valueAsNumber)"
          />
        </label>
      </div>
      <figure class="placement-preview">
        <FramedImage :src="src" :fit="fit" :focus="focus" :overlay="overlay" :ratio="ratio" eager />
        <figcaption>Anteprima sul sito</figcaption>
      </figure>
    </div>
    <label v-if="overlay != null" class="placement-adjust">
      Opacità overlay · {{ overlay.toFixed(2).replace('.', ',') }}
      <input v-model.number="overlay" type="range" min="0" max="1" step="0.05" />
    </label>
  </div>
</template>

<style scoped>
.placement {
  display: grid;
  gap: 12px;
  padding: 20px;
  border: 1px solid var(--line);
  border-radius: 4px;
  background: var(--field);
  font: 14px/1.5 var(--ui);
}
.placement p {
  margin: 0;
}
.placement-title {
  font-weight: 600;
}
.placement-fits {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.placement .placement-fit {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 44px;
  margin: 0;
  padding: 4px 14px;
  border: 1px solid var(--field-border);
  border-radius: 999px;
  cursor: pointer;
}
.placement-fit:has(input:checked) {
  border-color: var(--accent);
  background: var(--accent-soft);
  color: var(--accent);
}
.placement-fit:has(input:focus-visible) {
  outline: 2px solid var(--accent);
  outline-offset: 2px;
}
.placement-fit input {
  width: 16px;
  height: 16px;
  margin: 0;
  padding: 0;
  accent-color: var(--accent);
}
.placement-hint {
  color: var(--muted);
}
.placement-body {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 20px;
}
.placement-picker {
  flex: 1 1 220px;
  min-width: 0;
}
.placement-photo {
  position: relative;
  width: fit-content;
  max-width: 100%;
  overflow: hidden;
  border-radius: 4px;
  user-select: none;
}
.placement-photo img {
  display: block;
  max-width: 100%;
  max-height: 320px;
}
.placement-crop {
  position: absolute;
  border: 2px solid white;
  box-shadow:
    0 0 0 100vmax #0009,
    inset 0 0 0 1px #0008;
}
.placement-crop--movable {
  cursor: grab;
  touch-action: none;
}
.placement-crop--dragging {
  cursor: grabbing;
}
.placement-crop--movable::after {
  content: '';
  position: absolute;
  inset: 0;
  background:
    linear-gradient(#ffffff70, #ffffff70) 33.333% 0 / 1px 100%,
    linear-gradient(#ffffff70, #ffffff70) 66.667% 0 / 1px 100%,
    linear-gradient(#ffffff70, #ffffff70) 0 33.333% / 100% 1px,
    linear-gradient(#ffffff70, #ffffff70) 0 66.667% / 100% 1px;
  background-repeat: no-repeat;
  pointer-events: none;
}
.placement .placement-adjust {
  gap: 0;
  max-width: 320px;
  margin-top: 8px;
}
.placement-adjust input {
  min-height: 44px;
  margin: 0;
  padding: 0;
  border: 0;
  background: transparent;
  accent-color: var(--accent);
  cursor: pointer;
}
.placement-preview {
  width: min(160px, 100%);
  margin: 0;
}
.placement-preview :deep(:is(.framed--contain, .framed--scale-down)) {
  padding: 12px;
}
.placement-preview figcaption {
  margin-top: 6px;
  color: var(--muted);
  font-size: 13px;
}
</style>
