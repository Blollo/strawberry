<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { LogIn, UserRound } from '@lucide/vue';
import ThemeToggle from './ThemeToggle.vue';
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
          <RouterLink
            v-for="(label, key) in {
              home: 'Home',
              books: 'Libri',
              photos: 'Foto',
              about: 'Chi sono',
              contact: 'Contatti',
            }"
            :key="key"
            :to="{ name: key }"
            :class="{
              active:
                route.name === key ||
                (key === 'books' && ['book', 'read', 'book-category'].includes(route.name)) ||
                (key === 'photos' && route.name === 'photo-category'),
            }"
            :aria-current="route.name === key ? 'page' : undefined"
            >{{ label }}</RouterLink
          >
        </div>
        <ThemeToggle />
        <RouterLink
          class="nav-account"
          :to="{ name: 'admin' }"
          :class="{ active: route.name === 'admin' }"
          :aria-current="route.name === 'admin' ? 'page' : undefined"
          :aria-label="auth ? 'Area riservata' : 'Accedi all’area riservata'"
          :title="auth ? 'Area riservata' : 'Accedi'"
        >
          <component :is="auth ? UserRound : LogIn" :size="20" :stroke-width="1.8" aria-hidden="true" />
          <span>{{ auth ? 'Area riservata' : 'Accedi' }}</span>
        </RouterLink>
      </nav>
    </div>
  </header>
</template>

<style scoped>
header {
  position: sticky;
  top: 0;
  z-index: 5;
  border-bottom: 1px solid var(--line);
  background: var(--paper);
  transition:
    background-color 0.24s ease,
    box-shadow 0.24s ease;
}
.header-content {
  min-height: 111px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 32px;
  transition:
    min-height 0.24s ease,
    padding 0.24s ease,
    gap 0.24s ease;
}
header.header--compact {
  background: color-mix(in srgb, var(--paper) 95%, transparent);
  box-shadow: 0 4px 20px #302e280a;
}
.header--compact .header-content {
  min-height: var(--compact-header-content-height);
}
header .wordmark {
  transition: font-size 0.24s ease;
}
header.header--compact .wordmark {
  font-size: 22px;
}
@supports ((backdrop-filter: blur(16px)) or (-webkit-backdrop-filter: blur(16px))) {
  header.header--compact {
    background: color-mix(in srgb, var(--paper) 78%, transparent);
    -webkit-backdrop-filter: blur(16px) saturate(140%);
    backdrop-filter: blur(16px) saturate(140%);
  }
}
nav {
  display: flex;
  align-items: center;
  gap: 24px;
}
.nav-links {
  display: flex;
  flex-wrap: wrap;
  gap: 24px;
}
nav .nav-account {
  gap: 8px;
  flex-shrink: 0;
  justify-content: center;
  padding: 10px 18px;
  border-radius: 999px;
  font-weight: 600;
  transition:
    background-color 0.18s ease,
    color 0.18s ease;
}
nav .nav-account:is(:hover, :focus-visible, .active) {
  background: var(--accent);
  color: var(--paper);
}
nav .nav-account:active {
  background: var(--accent-pressed);
  color: var(--paper);
}
.nav-account svg {
  flex-shrink: 0;
}
nav a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  font: 14px/1.5 var(--ui);
  position: relative;
}
nav a:hover {
  text-decoration: none;
}
nav a.active {
  color: var(--accent);
}
nav a:not(.nav-account):is(.active, :hover, :focus-visible)::after {
  content: '';
  position: absolute;
  bottom: 3px;
  inset-inline: 0;
  height: 1px;
  background: currentColor;
}

@media (max-width: 980px) {
  .header-content {
    gap: 20px;
  }
  nav {
    gap: 16px;
  }
  .nav-links {
    gap: 16px;
  }
  nav .nav-account {
    padding: 12px;
    min-width: 44px;
  }
  .nav-account span {
    display: none;
  }
}
@media (max-width: 700px) {
  .header-content {
    flex-wrap: wrap;
    gap: 16px 8px;
    padding-block: 24px 16px;
  }
  header .wordmark {
    font-size: clamp(23px, 7.5vw, 28px);
    margin-right: auto;
  }
  .header--compact .header-content {
    gap: 2px 8px;
    padding-block: 6px 4px;
  }
  nav {
    display: contents;
  }
  .nav-links {
    order: 3;
    width: 100%;
    justify-content: space-between;
    gap: 8px;
  }
  nav .nav-account {
    padding: 0;
    border: 0;
    min-width: 44px;
    justify-content: center;
  }
  nav a {
    font-size: 14px;
    padding-inline: clamp(0px, 5vw - 16px, 4px);
  }
}
</style>
