<script setup>
import { ArrowUpRight } from '@lucide/vue';
import Editable from '../components/admin/Editable.vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { email, message, website, busy, sendContact } = usePortfolio();
</script>

<template>
  <section class="reading">
    <Editable as="h1" :target="{ setting: 'contactTitle' }" label="titolo pagina contatti" required />
    <Editable as="p" kind="multiline" :rows="3" :target="{ setting: 'contactIntro' }" label="introduzione contatti" />
    <form @submit.prevent="sendContact">
      <label>La tua email<input type="email" v-model="email" required maxlength="254" /></label>
      <label>Messaggio<textarea v-model="message" required minlength="10" maxlength="10000" rows="7" /></label>
      <label class="trap" aria-hidden="true"
        >Sito web<input v-model="website" tabindex="-1" autocomplete="off"
      /></label>
      <button :disabled="busy">
        Invia messaggio <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
      </button>
    </form>
  </section>
</template>

<style scoped>
/* A honeypot field, hidden from people but filled in by spam bots. */
.trap {
  position: absolute;
  left: -10000px;
}
</style>
