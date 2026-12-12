<script setup>
import { X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { error, notice, noticeType, busy } = usePortfolio();
const message = computed(() => error.value || notice.value);
const type = computed(() => error.value ? 'error' : noticeType.value);
const hovered = ref(false);
const focused = ref(false);

function dismiss() {
  error.value = '';
  notice.value = '';
  hovered.value = false;
  focused.value = false;
}

watch([message, type, busy, hovered, focused], ([text, variant, pending, pointerInside, focusInside], _, onCleanup) => {
  if (!text) {
    hovered.value = false;
    focused.value = false;
    return;
  }
  if (pointerInside || focusInside || (pending && variant === 'info')) return;
  const timer = setTimeout(dismiss, variant === 'success' ? 6000 : 12000);
  onCleanup(() => clearTimeout(timer));
}, { immediate: true });
</script>

<template>
  <div
    v-if="message" class="alert" :class="'alert--' + type"
    @mouseenter="hovered = true" @mouseleave="hovered = false"
    @focusin="focused = true" @focusout="focused = false"
  >
    <span :role="type === 'error' ? 'alert' : 'status'">{{ message }}</span>
    <button type="button" class="icon-button" aria-label="Chiudi avviso" @click="dismiss">
      <X :size="18" aria-hidden="true" />
    </button>
  </div>
</template>
