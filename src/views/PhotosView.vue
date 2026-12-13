<script setup>
import CreateActions from '../components/admin/CreateActions.vue';
import CategoryCard from '../components/photos/CategoryCard.vue';
import Editable from '../components/admin/Editable.vue';
import SkeletonCard from '../components/loading/SkeletonCard.vue';

import { usePortfolio } from '../composables/usePortfolio.js';

const { publicCategories, loaded } = usePortfolio();
</script>

<template>
  <section>
    <div class="section-heading">
      <Editable as="h1" :target="{ setting: 'photosTitle' }" label="titolo pagina foto" required />
      <CreateActions kind="photos" />
    </div>
    <div class="books">
      <template v-if="!loaded"><SkeletonCard v-for="n in 3" :key="n" /></template>
      <CategoryCard v-for="category in publicCategories" :key="category.id" :category="category" />
    </div>
    <Editable
      v-if="loaded && !publicCategories.length"
      as="p"
      :target="{ setting: 'photosEmpty' }"
      label="messaggio senza foto"
    />
  </section>
</template>
