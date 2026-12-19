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
    const target =
      opener instanceof HTMLElement && opener.isConnected && opener !== document.body
        ? opener
        : document.getElementById('main-content');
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

<style scoped>
.editor {
  --editor-gutter: clamp(16px, 4vw, 32px);
  width: min(680px, calc(100% - 24px));
  max-height: calc(100dvh - 24px);
  padding: 0;
  border: 1px solid var(--line);
  border-radius: 12px;
  background: var(--paper);
  color: var(--ink);
  box-shadow: 0 16px 64px #302e2850;
  overflow: hidden;
}
.editor--wide {
  width: min(940px, calc(100% - 24px));
}
.editor::backdrop {
  background: var(--backdrop);
}
:global(html:has(.editor[open])) {
  overflow: hidden;
}
.editor-form {
  display: flex;
  flex-direction: column;
  max-height: calc(100dvh - 26px);
  gap: 0;
  margin: 0;
}
.editor-heading,
.editor-footer {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px var(--editor-gutter);
  background: var(--field);
}
.editor-heading {
  justify-content: space-between;
  border-bottom: 1px solid var(--line);
}
.editor-heading h2 {
  margin: 0;
  font-size: clamp(24px, 4vw, 34px);
}
.editor-footer {
  justify-content: flex-end;
  flex-wrap: wrap;
  border-top: 1px solid var(--line);
}
.editor-feedback {
  margin: 12px var(--editor-gutter) 0;
  max-height: 28dvh;
  overflow-y: auto;
}
.editor-body {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 20px;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: 24px var(--editor-gutter);
  scroll-padding-block: 16px;
}
/* The body and the actions are the editors' slot content. */
.editor-body :deep(label:not(.placement-fit)) {
  font-weight: 600;
}
.editor-body > :deep(p) {
  margin: 0;
}
.editor-body :deep(.editor-divider) {
  margin: 4px 0 0;
  padding-top: 20px;
  border-top: 1px solid var(--line);
}
.editor-footer :deep(.editor-delete) {
  margin-inline-end: auto;
}

@media (max-width: 600px) {
  .editor-footer :deep(button) {
    padding-inline: 14px;
  }
}
</style>
