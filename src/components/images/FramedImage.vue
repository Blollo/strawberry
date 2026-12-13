<script setup>
import { computed, onMounted, ref, shallowRef, watch } from 'vue';
import { usePortfolio } from '../../composables/usePortfolio.js';
import { blurredPlaceholder } from '../../services/placeholder.js';

/**
 * An image inside a fixed-ratio frame, placed as the admin chose:
 * `fit` is a CSS object-fit value and `focus` an object-position ("x% y%").
 * Until it loads, the frame shows the image's blurred placeholder, placed the same
 * way, or a shimmer when the image has none.
 */
const props = defineProps({
  src: { type: String, required: true },
  alt: { type: String, default: '' },
  fit: { type: String, default: 'cover' },
  focus: { type: String, default: '50% 50%' },
  ratio: { type: String, default: '4 / 5' },
  eager: { type: Boolean, default: false },
});

const FITS = ['cover', 'contain', 'scale-down', 'fill'];
const BACKGROUND_SIZES = { cover: 'cover', contain: 'contain', 'scale-down': 'contain', fill: '100% 100%' };
const safeFit = computed(() => (FITS.includes(props.fit) ? props.fit : 'cover'));

const { placeholderFor } = usePortfolio();
const image = ref(null);
const complete = shallowRef(false);
watch(
  () => props.src,
  () => {
    complete.value = false;
  },
);
// A cached image can finish before the listener runs.
onMounted(() => {
  if (image.value?.complete && image.value.naturalWidth) complete.value = true;
});

const placeholder = computed(() => (complete.value ? null : blurredPlaceholder(placeholderFor(props.src))));
const style = computed(() => ({
  objectFit: safeFit.value,
  objectPosition: props.focus || '50% 50%',
  '--ratio': props.ratio,
  ...(placeholder.value && {
    backgroundImage: placeholder.value,
    backgroundSize: BACKGROUND_SIZES[safeFit.value],
    backgroundPosition: props.focus || '50% 50%',
  }),
}));
</script>

<template>
  <img
    ref="image"
    class="framed"
    :class="['framed--' + safeFit, { 'framed--loading': !complete, 'framed--placeholder': placeholder }]"
    :src="src"
    :alt="alt"
    :loading="eager ? 'eager' : 'lazy'"
    decoding="async"
    :style="style"
    @load="complete = true"
    @error="complete = true"
  />
</template>

<style scoped>
/* A fixed-ratio frame; the image's object-fit/position come from the admin's choice. */
.framed {
  display: block;
  width: 100%;
  aspect-ratio: var(--ratio, 4 / 5);
  background: var(--surface);
}
.framed--contain,
.framed--scale-down {
  padding: 28px;
}
/* Loading: a blurred placeholder placed like the image, or a shimmer when there is none. */
.framed--placeholder {
  background-origin: content-box;
  background-repeat: no-repeat;
}
.framed--loading:not(.framed--placeholder) {
  background: linear-gradient(100deg, var(--skeleton-base) 40%, var(--skeleton-shine) 50%, var(--skeleton-base) 60%)
    var(--skeleton-base);
  background-size: 300% 100%;
  /* The shimmer keyframes are global, in styles/skeleton.css. */
  animation: shimmer 1.6s linear infinite;
}
@media (prefers-reduced-motion: reduce) {
  .framed--loading {
    animation: none;
  }
}
</style>
