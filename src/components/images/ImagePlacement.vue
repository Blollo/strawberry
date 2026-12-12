<script setup>
import { computed, shallowRef, useId, watch } from 'vue';
import FramedImage from './FramedImage.vue';

const props = defineProps({
  src: { type: String, required: true },
  ratio: { type: String, default: '4 / 5' },
});
const fit = defineModel('fit', { type: String, default: 'cover' });
const focus = defineModel('focus', { type: String, default: '50% 50%' });

const id = useId();
const fits = [
  { value: 'cover', label: 'Riempi' },
  { value: 'contain', label: 'Adatta' },
];
const photoRatio = shallowRef(0);
const dragging = shallowRef(false);
let drag;

watch(fit, value => {
  // Retire old modes when editing. Published images keep their saved fit until saved again.
  if (value === 'scale-down') fit.value = 'contain';
  if (value === 'fill') fit.value = 'cover';
  if (value !== 'cover') endDrag();
}, { immediate: true });

watch(() => props.src, () => {
  photoRatio.value = 0;
  endDrag();
});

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
    left: (100 - width) * position.value.x / 100 + '%',
    top: (100 - height) * position.value.y / 100 + '%',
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
    axis, travel, pointerId: event.pointerId,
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
  setPosition(axis, position + delta / travel * 100);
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
        <input v-model="fit" type="radio" :name="id + '-fit'" :value="option.value">{{ option.label }}
      </label>
    </div>
    <p class="placement-hint">{{ hint }}</p>
    <div class="placement-body">
      <div v-if="fit === 'cover'" class="placement-picker">
        <div class="placement-photo" aria-hidden="true">
          <img :key="src" :src="src" alt="" draggable="false" @load="readImageSize">
          <div
            v-if="crop" class="placement-crop"
            :class="{ 'placement-crop--movable': crop.axis, 'placement-crop--dragging': dragging }"
            :style="cropStyle"
            @pointerdown="startDrag" @pointermove="moveDrag" @lostpointercapture="endDrag"
          ></div>
        </div>
        <label v-if="crop?.axis" class="placement-adjust">
          {{ crop.axis === 'x' ? 'Sposta il ritaglio in orizzontale' : 'Sposta il ritaglio in verticale' }}
          <input
            type="range" min="0" max="100" :value="position[crop.axis]"
            @input="setPosition(crop.axis, $event.target.valueAsNumber)"
          >
        </label>
      </div>
      <figure class="placement-preview">
        <FramedImage :src="src" :fit="fit" :focus="focus" :ratio="ratio" eager />
        <figcaption>Anteprima sul sito</figcaption>
      </figure>
    </div>
  </div>
</template>
