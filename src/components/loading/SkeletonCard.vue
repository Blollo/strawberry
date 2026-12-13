<script setup>
import SkeletonText from './SkeletonText.vue';

/** Stands in for a BookCard or CategoryCard, with the same layout, while content loads. */
defineProps({
  featured: { type: Boolean, default: false },
  ratio: { type: String, default: '4 / 5' },
});
</script>

<template>
  <div class="book skeleton-card" aria-hidden="true">
    <span class="skeleton skeleton-image" :style="{ '--ratio': ratio }" />
    <component :is="featured ? 'h3' : 'h2'"><SkeletonText /></component>
    <p class="card-meta"><SkeletonText /></p>
    <p v-if="!featured"><SkeletonText :lines="2" /></p>
  </div>
</template>

<style scoped src="../card.css"></style>
