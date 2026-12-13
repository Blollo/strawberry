<script setup>
import { useRoute, useRouter } from 'vue-router';
import { usePortfolio } from '../composables/usePortfolio.js';

const route = useRoute();
const router = useRouter();

const { email, password, busy, notice, api, run } = usePortfolio();
</script>

<template>
  <section class="reading">
    <h1>Recupera l’accesso</h1>
    <form
      @submit.prevent="
        run(async () => {
          if (route.name === 'forgot') {
            await api('forgot', { email });
            notice = 'Se l’indirizzo è autorizzato, riceverai un link per reimpostare la password.';
          } else {
            await api('reset', { token: route.params.token, password });
            password = '';
            await router.push({ name: 'admin' });
            notice = 'Password aggiornata.';
          }
        })
      "
    >
      <label v-if="route.name === 'forgot'"
        >Email<input v-model="email" type="email" required autocomplete="email"
      /></label>
      <label v-else
        >Nuova password<input v-model="password" type="password" minlength="12" required autocomplete="new-password"
      /></label>
      <button :disabled="busy">Continua</button>
      <RouterLink :to="{ name: 'admin' }">Torna all’accesso</RouterLink>
    </form>
  </section>
</template>
