<script setup>
import { X } from '@lucide/vue';
import { nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue';
import PortfolioAlert from '../PortfolioAlert.vue';

defineProps({ title: { type: String, required: true } });
defineEmits(['close', 'submit']);

const dialog = ref(null);
const titleId = useId();
let opener;

onMounted(() => {
  opener = document.activeElement;
  dialog.value.showModal();
});

onBeforeUnmount(() => {
  dialog.value.close();
  nextTick(() => {
    const target = opener instanceof HTMLElement && opener.isConnected && opener !== document.body
      ? opener : document.getElementById('main-content');
    target?.focus({ preventScroll: true });
  });
});
</script>

<template>
  <dialog ref="dialog" class="editor" :aria-labelledby="titleId" @cancel.prevent="$emit('close')">
    <form class="editor-form" @submit.prevent="$emit('submit')">
      <div class="editor-heading">
        <h2 :id="titleId">{{ title }}</h2>
        <button type="button" class="icon-button" aria-label="Chiudi" @click="$emit('close')">
          <X :size="22" aria-hidden="true" />
        </button>
      </div>
      <PortfolioAlert class="editor-feedback" />
      <div class="editor-body">
        <slot />
      </div>
      <div class="editor-footer">
        <slot name="actions" />
      </div>
    </form>
  </dialog>
</template>
