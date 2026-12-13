<script setup>
/** Shimmering lines standing in for text that is still loading; they take the parent's font size. */
defineProps({ lines: { type: Number, default: 1 } });
</script>

<template>
  <span class="skeleton-text" aria-hidden="true">
    <span v-for="line in lines" :key="line" class="skeleton skeleton-line" />
  </span>
</template>
