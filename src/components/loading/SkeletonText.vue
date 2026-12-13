<script setup>
/** Shimmering lines standing in for text that is still loading; they take the parent's font size. */
defineProps({ lines: { type: Number, default: 1 } });
</script>

<template>
  <span class="skeleton-text" aria-hidden="true">
    <span v-for="line in lines" :key="line" class="skeleton skeleton-line" />
  </span>
</template>

<style scoped>
/* A flex column, so the margins between lines add up instead of collapsing. */
.skeleton-text {
  display: flex;
  flex-direction: column;
}
/* One bar per line of text, as tall as the font and centred in the line height. */
.skeleton-line {
  height: 0.7em;
  margin-block: calc((1lh - 0.7em) / 2);
}
/* A single line has its own width, so it shows even where the text would size its box. */
.skeleton-text:has(> :only-child) {
  width: 9em;
  max-width: 100%;
}
.skeleton-line:last-child:not(:only-child) {
  width: 60%;
}
</style>
