<script setup>
import { ArrowLeft } from '@lucide/vue';
import CreateActions from '../components/admin/CreateActions.vue';
import BookCard from '../components/books/BookCard.vue';
import Editable from '../components/admin/Editable.vue';
import NotFoundView from './NotFoundView.vue';
import SkeletonCard from '../components/loading/SkeletonCard.vue';
import SkeletonText from '../components/loading/SkeletonText.vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { selectedBookCategory: category, booksInCategory, auth, editBookCategory, loaded } = usePortfolio();
</script>

<template>
  <section v-if="category">
    <RouterLink :to="{ name: 'books' }"
      ><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Libri</RouterLink
    >
    <div class="section-heading category-heading">
      <Editable
        as="h1"
        :target="{ bookCategory: category.id, field: 'title' }"
        label="titolo della categoria"
        required
      />
      <div v-if="auth" class="section-heading-actions">
        <button type="button" class="secondary" @click="editBookCategory(category)">Gestisci categoria</button>
        <CreateActions kind="books" :category="category" />
      </div>
    </div>
    <Editable
      v-if="category.description || auth"
      as="p"
      class="pre-line category-intro"
      kind="multiline"
      :target="{ bookCategory: category.id, field: 'description' }"
      label="descrizione della categoria"
    />
    <div v-if="booksInCategory(category.id).length" class="books">
      <BookCard v-for="book in booksInCategory(category.id)" :key="book.id" :book="book" />
    </div>
    <p v-else class="empty">Nessun libro in questa categoria.</p>
  </section>
  <section v-else-if="!loaded" aria-hidden="true">
    <RouterLink :to="{ name: 'books' }"
      ><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Libri</RouterLink
    >
    <h1><SkeletonText /></h1>
    <div class="books"><SkeletonCard v-for="n in 3" :key="n" featured /></div>
  </section>
  <NotFoundView v-else />
</template>

<style scoped>
.category-heading {
  margin-top: 24px;
}
.category-intro {
  max-width: 62ch;
  color: var(--muted);
}
</style>
