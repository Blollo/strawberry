<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { LogIn, UserRound } from '@lucide/vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const route = useRoute();
const { auth } = usePortfolio();
const isCompact = ref(false);

function updateScrollState() {
  // Separate thresholds prevent the height change from toggling the state repeatedly.
  if (window.scrollY > 64) isCompact.value = true;
  else if (window.scrollY <= 4) isCompact.value = false;
}

onMounted(() => {
  updateScrollState();
  window.addEventListener('scroll', updateScrollState, { passive: true });
});

onUnmounted(() => window.removeEventListener('scroll', updateScrollState));
</script>

<template>
  <header :class="{ 'header--compact': isCompact }">
    <div class="page-container header-content">
      <RouterLink class="wordmark" :to="{ name: 'home' }">Giusti Riccardo</RouterLink>
      <nav aria-label="Navigazione principale">
        <div class="nav-links">
          <RouterLink v-for="(label,key) in {home:'Home',books:'Libri',photos:'Foto',about:'Chi sono',contact:'Contatti'}" :key="key" :to="{ name: key }" :class="{active:route.name===key || (key==='books' && ['book', 'read', 'book-category'].includes(route.name)) || (key==='photos' && route.name==='photo-category')}" :aria-current="route.name===key ? 'page' : undefined">{{label}}</RouterLink>
        </div>
        <RouterLink class="nav-account" :to="{ name: 'admin' }" :class="{ active: route.name === 'admin' }" :aria-current="route.name === 'admin' ? 'page' : undefined" :aria-label="auth ? 'Area riservata' : 'Accedi all’area riservata'" :title="auth ? 'Area riservata' : 'Accedi'">
          <component :is="auth ? UserRound : LogIn" :size="20" :stroke-width="1.8" aria-hidden="true" />
          <span>{{ auth ? 'Area riservata' : 'Accedi' }}</span>
        </RouterLink>
      </nav>
    </div>
  </header>
</template>
