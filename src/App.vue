<script setup>
import PortfolioAlert from './components/PortfolioAlert.vue';
import SiteHeader from './components/layout/SiteHeader.vue';
import SiteFooter from './components/layout/SiteFooter.vue';
import BookEditor from './components/admin/BookEditor.vue';
import BookCategoryEditor from './components/admin/BookCategoryEditor.vue';
import CategoryEditor from './components/admin/CategoryEditor.vue';
import FieldEditor from './components/admin/FieldEditor.vue';
import { providePortfolio } from './composables/usePortfolio.js';

const { edit, categoryEdit, bookCategoryEdit, field, loaded } = providePortfolio();

function focusMain() {
  document.getElementById('main-content')?.focus();
}
</script>

<template>
  <a class="skip-link" href="#main-content" @click.prevent="focusMain">Vai al contenuto</a>
  <SiteHeader />
  <main id="main-content" tabindex="-1" :aria-busy="loaded ? null : 'true'">
    <PortfolioAlert v-if="!edit && !categoryEdit && !bookCategoryEdit && !field" class="page-alert" />
    <RouterView />
  </main>
  <SiteFooter />
  <BookEditor />
  <CategoryEditor />
  <BookCategoryEditor />
  <FieldEditor />
</template>
