<script setup>
import { ArrowLeft, ArrowRight } from '@lucide/vue';
import NotFoundView from './NotFoundView.vue';
import SkeletonText from '../components/loading/SkeletonText.vue';
import Editable from '../components/admin/Editable.vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { selected, chapterIndex, loaded } = usePortfolio();
</script>

<template>
  <section v-if="selected" class="reading">
    <RouterLink :to="{ name: 'book', params: { id: selected.id } }"
      ><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> {{ selected.title }}</RouterLink
    >
    <template v-if="selected.chapters[chapterIndex]">
      <Editable
        as="h1"
        :target="{ book: selected.id, chapter: chapterIndex, field: 'title' }"
        label="titolo del capitolo"
        required
      />
      <Editable
        as="p"
        class="prose"
        kind="multiline"
        :rows="20"
        :target="{ book: selected.id, chapter: chapterIndex, field: 'text' }"
        label="testo del capitolo"
        required
      />
      <nav class="reader-nav">
        <RouterLink
          v-if="chapterIndex > 0"
          :to="{ name: 'read', params: { id: selected.id, chapter: chapterIndex - 1 } }"
          ><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Precedente</RouterLink
        >
        <RouterLink
          v-if="chapterIndex + 1 < selected.chapters.length"
          :to="{ name: 'read', params: { id: selected.id, chapter: chapterIndex + 1 } }"
          >Successivo <ArrowRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true"
        /></RouterLink>
      </nav>
    </template>
    <p v-else>Capitolo non trovato.</p>
  </section>
  <section v-else-if="!loaded" class="reading" aria-hidden="true">
    <p><SkeletonText /></p>
    <h1><SkeletonText /></h1>
    <p class="prose"><SkeletonText :lines="10" /></p>
  </section>
  <NotFoundView v-else />
</template>

<style scoped>
.reader-nav {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  border-top: 1px solid var(--line);
  margin-top: 40px;
  padding-top: 24px;
  font: 14px/1.5 var(--ui);
}
.reader-nav a {
  padding-block: 12px;
}
@media (max-width: 900px) {
  .reader-nav {
    gap: 16px;
  }
}
</style>
