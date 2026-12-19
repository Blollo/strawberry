<script setup>
import { computed, onMounted, ref, shallowRef, watch } from 'vue';
import { usePortfolio } from '../../composables/usePortfolio.js';
import { blurredPlaceholder } from '../../services/placeholder.js';

defineOptions({ inheritAttrs: false });

/**
 * An image inside a fixed-ratio frame, placed as the admin chose:
 * `fit` is a CSS object-fit value and `focus` an object-position ("x% y%").
 * Until it is loaded and decoded, a veil over it shows the image's blurred placeholder,
 * placed the same way, or a shimmer when the image has none; then the veil fades out.
 * The veil shares the image's classes, so the frame rules of the pages (padding, size)
 * apply to both.
 */
const props = defineProps({
  src: { type: String, required: true },
  alt: { type: String, default: '' },
  fit: { type: String, default: 'cover' },
  focus: { type: String, default: '50% 50%' },
  ratio: { type: String, default: '4 / 5' },
  overlay: Number,
  eager: { type: Boolean, default: false },
});

const FITS = ['cover', 'contain', 'scale-down', 'fill'];
const BACKGROUND_SIZES = { cover: 'cover', contain: 'contain', 'scale-down': 'contain', fill: '100% 100%' };
const safeFit = computed(() => (FITS.includes(props.fit) ? props.fit : 'cover'));
const position = computed(() => props.focus || '50% 50%');

const { placeholderFor } = usePortfolio();
const image = ref(null);
const complete = shallowRef(false);
/** An image already in the cache shows at once, without the fade. */
const instant = shallowRef(false);
watch(
  () => props.src,
  () => {
    complete.value = false;
    instant.value = false;
  },
);
onMounted(() => {
  if (image.value?.complete && image.value.naturalWidth) {
    instant.value = true;
    complete.value = true;
  }
});

/** Reveals the image once it can be painted whole, so it never shows half-decoded. */
async function reveal() {
  const element = image.value;
  const src = props.src;
  await element?.decode?.().catch(() => {});
  if (src === props.src) complete.value = true;
}

const placeholder = computed(() => blurredPlaceholder(placeholderFor(props.src)));
const frameStyle = computed(() => ({ '--ratio': props.ratio }));
const veilStyle = computed(() => ({
  ...frameStyle.value,
  ...(placeholder.value && {
    backgroundImage: placeholder.value,
    backgroundSize: BACKGROUND_SIZES[safeFit.value],
    backgroundPosition: position.value,
  }),
}));
</script>

<template>
  <span class="framed-wrap">
    <img
      ref="image"
      v-bind="$attrs"
      class="framed"
      :class="'framed--' + safeFit"
      :src="src"
      :alt="alt"
      :loading="eager ? 'eager' : 'lazy'"
      decoding="async"
      :style="{ ...frameStyle, objectFit: safeFit, objectPosition: position }"
      @load="reveal"
      @error="complete = true"
    />
    <Transition name="framed-veil" :css="!instant">
      <span
        v-if="!complete"
        class="framed framed-veil"
        :class="['framed--' + safeFit, placeholder ? 'framed-veil--placeholder' : 'framed-veil--shimmer']"
        :style="veilStyle"
        aria-hidden="true"
      />
    </Transition>
    <span v-if="overlay != null" class="framed-overlay" :style="{ opacity: overlay }" aria-hidden="true" />
  </span>
</template>

<style scoped>
/* The image and its veil share one grid cell, so the veil covers the image exactly. */
.framed-wrap {
  display: grid;
  grid-template: minmax(0, 1fr) / minmax(0, 1fr);
}
.framed-wrap > * {
  grid-area: 1 / 1;
}
.framed-overlay {
  pointer-events: none;
  background: linear-gradient(110deg, #171612c9, #171612a6);
}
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
/* The veil stretches to the image's box rather than keeping a ratio of its own. */
.framed-wrap > .framed-veil {
  align-self: stretch;
  height: auto;
  aspect-ratio: auto;
  pointer-events: none;
}
/* A blurred placeholder placed like the image, or a shimmer when there is none. */
.framed-veil--placeholder {
  background-origin: content-box;
  background-repeat: no-repeat;
}
.framed-veil--shimmer {
  background: linear-gradient(100deg, var(--skeleton-base) 40%, var(--skeleton-shine) 50%, var(--skeleton-base) 60%)
    var(--skeleton-base);
  background-size: 300% 100%;
  /* The shimmer keyframes are global, in styles/skeleton.css. */
  animation: shimmer 1.6s linear infinite;
}
.framed-wrap > .framed-veil.framed-veil-leave-active {
  transition: opacity 0.45s ease;
}
.framed-wrap > .framed-veil.framed-veil-leave-to {
  opacity: 0;
}
@media (prefers-reduced-motion: reduce) {
  .framed-veil--shimmer {
    animation: none;
  }
  .framed-wrap > .framed-veil.framed-veil-leave-active {
    transition-duration: 0.01s;
  }
}
</style>
