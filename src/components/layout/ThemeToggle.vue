<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { Moon, Sun } from '@lucide/vue';

const system = window.matchMedia('(prefers-color-scheme: dark)');
const { dataset } = document.documentElement;
const dark = ref(dataset.theme === 'dark');
const label = computed(() => (dark.value ? 'Passa al tema chiaro' : 'Passa al tema scuro'));

function applyTheme() {
  dataset.theme = dataset.preference || (system.matches ? 'dark' : 'light');
  dark.value = dataset.theme === 'dark';
}

function toggleTheme() {
  // Returning to the system theme also restores automatic changes.
  if (dark.value !== system.matches) delete dataset.preference;
  else dataset.preference = dark.value ? 'light' : 'dark';
  applyTheme();
  try {
    if (dataset.preference) sessionStorage.setItem('theme', dataset.preference);
    else sessionStorage.removeItem('theme');
  } catch {
    // The selection still works for this page.
  }
}

system.addEventListener('change', applyTheme);
onUnmounted(() => system.removeEventListener('change', applyTheme));
</script>

<template>
  <button type="button" class="icon-button" :aria-label="label" :title="label" @click="toggleTheme">
    <component :is="dark ? Sun : Moon" :size="20" :stroke-width="1.8" aria-hidden="true" />
  </button>
</template>
