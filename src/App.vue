<script setup>
import { defineAsyncComponent } from 'vue';
import PortfolioAlert from './components/PortfolioAlert.vue';
import SiteHeader from './components/layout/SiteHeader.vue';
import SiteFooter from './components/layout/SiteFooter.vue';
import BookEditor from './components/admin/BookEditor.vue';
import BookCategoryEditor from './components/admin/BookCategoryEditor.vue';
import CategoryEditor from './components/admin/CategoryEditor.vue';
import FieldEditor from './components/admin/FieldEditor.vue';
import { providePortfolio } from './composables/usePortfolio.js';

const AdminChat = defineAsyncComponent(() => import('./components/admin/AdminChat.vue'));
const { auth, edit, categoryEdit, bookCategoryEdit, field, loaded } = providePortfolio();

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
  <AdminChat v-if="auth" />
  <BookEditor />
  <CategoryEditor />
  <BookCategoryEditor />
  <FieldEditor />
</template>

<style scoped>
main {
  flex: 1;
  width: min(100%, var(--page-width));
  margin-inline: auto;
  padding-inline: var(--page-gutter);
}
/* The home hero spans the whole window. */
main:has(> .hero) {
  width: 100%;
  padding-inline: 0;
}
.page-alert {
  position: fixed;
  z-index: 6;
  inset-inline-end: clamp(12px, 4vw, 40px);
  bottom: max(16px, env(safe-area-inset-bottom));
  width: min(420px, calc(100% - 24px));
  box-shadow: 0 4px 24px #302e2826;
}
.skip-link {
  position: fixed;
  top: 8px;
  left: 16px;
  padding: 12px 20px;
  background: var(--ink);
  color: var(--paper);
  z-index: 20;
  transform: translateY(-160%);
  font-family: var(--ui);
}
.skip-link:focus {
  transform: translateY(0);
}
</style>
