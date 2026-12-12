<script setup>
import CreateActions from '../components/admin/CreateActions.vue';
import CategoryCard from '../components/photos/CategoryCard.vue';
import Editable from '../components/admin/Editable.vue';

import { usePortfolio } from '../composables/usePortfolio.js';

const { publicCategories } = usePortfolio();
</script>

<template>
  <section>
    <div class="section-heading">
      <Editable as="h1" :target="{ setting: 'photosTitle' }" label="titolo pagina foto" required />
      <CreateActions kind="photos" />
    </div>
    <div class="books">
      <CategoryCard v-for="category in publicCategories" :key="category.id" :category="category" />
    </div>
    <Editable v-if="!publicCategories.length" as="p" :target="{ setting: 'photosEmpty' }" label="messaggio senza foto" />
  </section>
</template>
