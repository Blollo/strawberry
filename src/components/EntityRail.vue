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
      <button
        class="rail-arrow rail-arrow--previous"
        type="button"
        :aria-label="`${label}: precedenti`"
        :disabled="!canGoBack"
        @click="scroll(-1)"
      >
        <ArrowLeft :size="20" :stroke-width="1.8" aria-hidden="true" />
      </button>
      <button
        class="rail-arrow rail-arrow--next"
        type="button"
        :aria-label="`${label}: successive`"
        :disabled="!canGoForward"
        @click="scroll(1)"
      >
        <ArrowRight :size="20" :stroke-width="1.8" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.entity-rail {
  position: relative;
}
/* Only the horizontal axis scrolls here; vertical gestures continue on the page. */
.books--rail {
  overflow-y: hidden;
  overscroll-behavior-y: auto;
  scrollbar-width: none;
}
.books--rail::-webkit-scrollbar {
  display: none;
}
/* Keep the initial content alignment, but let scrolled covers reach either viewport edge.
   The cards are the parent's slot content, hence :deep(). */
@media (min-width: 601px) {
  .books--rail {
    --rail-bleed: calc((100vw - min(100vw, var(--page-width))) / 2 + var(--page-gutter));
    display: flex;
    overflow-x: auto;
    overscroll-behavior-x: contain;
    scroll-snap-type: x mandatory;
    margin-inline: calc(-1 * var(--rail-bleed));
    padding-block: 16px;
    padding-inline: var(--rail-bleed);
    scroll-padding-inline: var(--rail-bleed);
    margin-block: -16px;
  }
  .books--rail :deep(.book) {
    flex: 0 0 calc((100% - 80px) / 3);
    scroll-snap-align: start;
  }
}
@media (max-width: 900px) {
  .books--rail :deep(.book) {
    flex-basis: calc((100% - 32px) / 2);
  }
}
@media (max-width: 600px) {
  /* Books scroll sideways instead of stacking. The rail bleeds to the screen
     edges (cancelling main's padding) and the next cover peeks in to hint at scrolling. */
  .books--rail {
    display: flex;
    gap: 20px;
    overflow-x: auto;
    overscroll-behavior-x: contain;
    scroll-snap-type: x mandatory;
    --bleed: var(--page-gutter);
    margin-inline: calc(-1 * var(--bleed));
    padding: 16px var(--bleed);
    margin-block: -16px;
    scroll-padding-inline: var(--bleed);
  }
  .books--rail :deep(.book) {
    flex: 0 0 min(78%, 320px);
    scroll-snap-align: start;
  }
  .books--rail :deep(.book :is(.framed--contain, .framed--scale-down, .blank-cover)) {
    padding: 24px;
  }
}

.rail-navigation {
  display: none;
}
@media (min-width: 901px) {
  .rail-navigation {
    display: block;
    position: absolute;
    inset: 0 calc(-1 * ((100vw - min(100vw, var(--page-width))) / 2 + var(--page-gutter))) 0 0;
    pointer-events: none;
    opacity: 0;
    transition: opacity 0.18s ease;
  }
  section:hover .rail-navigation,
  .entity-rail:focus-within .rail-navigation {
    opacity: 1;
  }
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
  section:hover .rail-arrow,
  .entity-rail:focus-within .rail-arrow {
    pointer-events: auto;
  }
  .rail-arrow--previous {
    left: 16px;
  }
  .rail-arrow--next {
    right: 16px;
  }
}
@media (prefers-reduced-motion: reduce) {
  .rail-navigation {
    transition: none;
  }
}
</style>
