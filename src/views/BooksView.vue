<script setup>
import CreateActions from '../components/admin/CreateActions.vue';
import CategoryCard from '../components/photos/CategoryCard.vue';
import BookCard from '../components/books/BookCard.vue';
import Editable from '../components/admin/Editable.vue';
import SkeletonCard from '../components/loading/SkeletonCard.vue';

import { usePortfolio } from '../composables/usePortfolio.js';

const { publicBookCategories, uncategorizedBooks, loaded } = usePortfolio();
</script>

<template>
  <section>
    <div class="section-heading">
      <Editable as="h1" :target="{ setting: 'booksTitle' }" label="titolo pagina libri" required />
      <CreateActions kind="books" />
    </div>
    <div class="books">
      <template v-if="!loaded"><SkeletonCard v-for="n in 3" :key="n" /></template>
      <CategoryCard v-for="category in publicBookCategories" :key="category.id" :category="category" kind="books" />
    </div>
    <Editable
      v-if="loaded && !publicBookCategories.length && !uncategorizedBooks.length"
      as="p"
      :target="{ setting: 'booksEmpty' }"
      label="messaggio senza libri"
    />
  </section>
  <section v-if="uncategorizedBooks.length">
    <h2>Altri libri</h2>
    <div class="books">
      <BookCard v-for="book in uncategorizedBooks" :key="book.id" :book="book" featured />
    </div>
  </section>
</template>
