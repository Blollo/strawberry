<script setup>
import { computed } from 'vue';

/**
 * An image inside a fixed-ratio frame, placed as the admin chose:
 * `fit` is a CSS object-fit value and `focus` an object-position ("x% y%").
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
const safeFit = computed(() => FITS.includes(props.fit) ? props.fit : 'cover');
</script>

<template>
  <img
    class="framed" :class="'framed--' + safeFit" :src="src" :alt="alt"
    :loading="eager ? 'eager' : 'lazy'" decoding="async"
    :style="{ objectFit: safeFit, objectPosition: focus || '50% 50%', '--ratio': ratio }"
  >
</template>
