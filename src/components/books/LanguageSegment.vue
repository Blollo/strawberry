<script setup>
import { languageName } from '../../content/bookLanguages.js';

defineProps({
  book: { type: Object, required: true },
  modelValue: String,
});
defineEmits(['update:modelValue']);
</script>

<template>
  <div class="languages" role="group" aria-label="Lingua del libro">
    <button
      v-for="item in [book, ...(book.variants ?? [])]"
      :key="item.language"
      type="button"
      :aria-pressed="item.language === (modelValue || book.language)"
      @click="$emit('update:modelValue', item.language)"
    >
      {{ languageName(item.language) }}
    </button>
  </div>
</template>

<style scoped>
.languages {
  position: relative;
  width: fit-content;
  max-width: 100%;
  display: flex;
  flex-wrap: wrap;
  padding: 3px;
  gap: 2px;
  border: 1px solid var(--line);
  border-radius: 8px;
  background: var(--field);
  margin-top: 16px;
}
.languages button {
  min-height: 38px;
  padding: 6px 12px;
  font-weight: 600;
  border: none;
}
.languages button::first-letter {
  text-transform: uppercase;
}
.languages button[aria-pressed='false']:not(:hover) {
  background: transparent;
  color: var(--ink);
}
.languages button[aria-pressed='false']:hover {
  background: var(--accent-soft);
  color: var(--ink);
}
</style>
