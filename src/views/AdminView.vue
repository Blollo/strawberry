<script setup>
import { ArrowUp, ArrowDown, LogOut, Plus } from '@lucide/vue';
import { computed } from 'vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const {
  auth, email, password, busy, books, categories, login, logout, newBook, editBook,
  newCategory, editCategory, moveCategory,
  adminBooksInCategory, moveBook, bookCategories, newBookCategory, editBookCategory, moveBookCategory,
} = usePortfolio();
const bookGroups = computed(() => [...bookCategories.value, { id: null, title: 'Senza categoria' }]);
const workCount = category => {
  const total = books.value.filter(book => String(book.category_id) === String(category.id)).length;
  return total === 1 ? '1 opera' : `${total} opere`;
};
</script>

<template>
  <section>
    <template v-if="!auth">
      <div class="reading">
        <h1>Benvenuto.</h1>
        <p>Accedi al tuo spazio di scrittura.</p>
        <form @submit.prevent="login">
          <label>Email<input type="email" autocomplete="username" v-model="email" required></label>
          <label>Password<input type="password" autocomplete="current-password" v-model="password" required></label>
          <button :disabled="busy">Accedi</button>
          <RouterLink :to="{ name: 'forgot' }">Password dimenticata?</RouterLink>
        </form>
      </div>
    </template>
    <template v-else>
      <div class="section-heading admin-heading">
        <h1>Il tuo spazio</h1>
        <button type="button" class="secondary danger logout-button" :disabled="busy" @click="logout">
          <LogOut class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
          <span>Esci</span>
        </button>
      </div>
      <p class="admin-hint">Per modificare testi e immagini, naviga nel sito: passa sopra un elemento e premi la matita. Ogni modifica viene salvata subito.</p>
      <section class="admin-section" aria-labelledby="admin-books-title">
        <div class="admin-section-heading">
          <h2 id="admin-books-title">Libri</h2>
          <button @click="newBookCategory">Aggiungi categoria libri <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
        </div>
        <div class="admin-row" v-for="(category, i) in bookCategories" :key="category.id">
          <div class="admin-item-info">
            <strong>{{ category.title }}</strong>
            <span>{{ workCount(category) }} · {{ category.visible ? 'Pubblicata' : 'Nascosta' }}</span>
          </div>
          <div class="admin-actions">
            <button class="secondary" :disabled="busy || i === 0" :aria-label="'Sposta su ' + category.title" @click="moveBookCategory(i, -1)"><ArrowUp class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
            <button class="secondary" :disabled="busy || i === bookCategories.length - 1" :aria-label="'Sposta giù ' + category.title" @click="moveBookCategory(i, 1)"><ArrowDown class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
            <button class="secondary" @click="editBookCategory(category)">Modifica</button>
          </div>
        </div>
        <div class="admin-section-heading admin-subheading">
          <h3>Tutti i libri</h3>
          <button @click="newBook()">Aggiungi libro <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
        </div>
        <p class="field-hint">Usa le frecce per ordinare i libri in ogni categoria. I nuovi libri vengono aggiunti in fondo.</p>
        <div class="admin-book-group" v-for="group in bookGroups" :key="group.id ?? 'unassigned'">
          <template v-if="adminBooksInCategory(group.id).length">
            <h4 class="admin-group-title">{{ group.title }}</h4>
            <div class="admin-row" v-for="(book, i) in adminBooksInCategory(group.id)" :key="book.id">
              <div class="admin-item-info">
                <strong>{{ book.title }}</strong>
                <span>{{ book.visible ? 'Pubblicato' : 'Nascosto' }}</span>
              </div>
              <div class="admin-actions">
                <button class="secondary" :disabled="busy || i === 0" :aria-label="'Sposta su ' + book.title" title="Sposta su" @click="moveBook(group.id, i, -1)"><ArrowUp class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
                <button class="secondary" :disabled="busy || i === adminBooksInCategory(group.id).length - 1" :aria-label="'Sposta giù ' + book.title" title="Sposta giù" @click="moveBook(group.id, i, 1)"><ArrowDown class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
                <button class="secondary" @click="editBook(book)">Modifica</button>
              </div>
            </div>
          </template>
        </div>
      </section>
      <section class="admin-section" aria-labelledby="admin-photos-title">
        <div class="admin-section-heading">
          <h2 id="admin-photos-title">Foto</h2>
          <button @click="newCategory">Aggiungi categoria <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
        </div>
        <div class="admin-row" v-for="(category, i) in categories" :key="category.id">
          <div class="admin-item-info">
            <strong>{{ category.title }}</strong>
            <span>{{ category.photos.length }} foto · {{ category.visible ? 'Pubblicata' : 'Nascosta' }}</span>
          </div>
          <div class="admin-actions">
            <button class="secondary" :disabled="busy || i === 0" :aria-label="'Sposta su ' + category.title" title="Sposta su" @click="moveCategory(i, -1)"><ArrowUp class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
            <button class="secondary" :disabled="busy || i === categories.length - 1" :aria-label="'Sposta giù ' + category.title" title="Sposta giù" @click="moveCategory(i, 1)"><ArrowDown class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></button>
            <button class="secondary" @click="editCategory(category)">Modifica</button>
          </div>
        </div>
      </section>
    </template>
  </section>
</template>

<style scoped>
.admin-heading {
  align-items: center;
}

.logout-button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding-inline: 16px;
}
</style>
