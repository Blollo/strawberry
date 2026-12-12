<script setup>
import { onBeforeUnmount, onMounted, onUpdated, ref } from 'vue';
import { ArrowLeft, ArrowRight } from '@lucide/vue';

defineProps({ label: { type: String, required: true } });

const rail = ref(null);
const canGoBack = ref(false);
const canGoForward = ref(false);
let resizeObserver;

function updateNavigation() {
  const element = rail.value;
  if (!element) return;
  canGoBack.value = element.scrollLeft > 1;
  canGoForward.value = element.scrollLeft < element.scrollWidth - element.clientWidth - 1;
}

function scroll(direction) {
  const element = rail.value;
  const card = element?.firstElementChild;
  if (!card) return;
  const step = card.getBoundingClientRect().width + (parseFloat(getComputedStyle(element).columnGap) || 0);
  element.scrollBy({
    left: direction * step,
    behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
  });
}

onMounted(() => {
  resizeObserver = new ResizeObserver(updateNavigation);
  resizeObserver.observe(rail.value);
  updateNavigation();
});
onUpdated(updateNavigation);
onBeforeUnmount(() => resizeObserver?.disconnect());
</script>

<template>
  <div class="entity-rail">
    <div ref="rail" class="books books--rail" @scroll.passive="updateNavigation">
      <slot />
    </div>
    <div v-if="canGoBack || canGoForward" class="rail-navigation" role="group" :aria-label="label">
      <button class="rail-arrow rail-arrow--previous" type="button" :aria-label="`${label}: precedenti`" :disabled="!canGoBack" @click="scroll(-1)">
        <ArrowLeft :size="20" :stroke-width="1.8" aria-hidden="true" />
      </button>
      <button class="rail-arrow rail-arrow--next" type="button" :aria-label="`${label}: successive`" :disabled="!canGoForward" @click="scroll(1)">
        <ArrowRight :size="20" :stroke-width="1.8" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.entity-rail { position: relative; }
.rail-navigation { display: none; }
@media (min-width: 901px) {
  .rail-navigation {
    display: block;
    position: absolute;
    inset: 0 calc(-1 * ((100vw - min(100vw, 1240px)) / 2 + clamp(24px, 5vw, 64px))) 0 0;
    pointer-events: none;
    opacity: 0;
    transition: opacity .18s ease;
  }
  section:hover .rail-navigation, .entity-rail:focus-within .rail-navigation { opacity: 1; }
  .rail-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    padding: 0;
    border: 1px solid var(--line);
    border-radius: 50%;
    background: var(--paper);
    color: var(--ink);
    box-shadow: 0 2px 12px #302e2826;
    pointer-events: none;
  }
  section:hover .rail-arrow, .entity-rail:focus-within .rail-arrow { pointer-events: auto; }
  .rail-arrow--previous { left: 16px; }
  .rail-arrow--next { right: 16px; }
}
@media (prefers-reduced-motion: reduce) {
  .rail-navigation { transition: none; }
}
</style>
