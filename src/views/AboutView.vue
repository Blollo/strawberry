<script setup>
import Editable from '../components/admin/Editable.vue';
import FramedImage from '../components/images/FramedImage.vue';
import { CENTER, usePortfolio } from '../composables/usePortfolio.js';

const { auth, readField } = usePortfolio();
const portrait = { setting: 'aboutPortrait' };
</script>

<template>
  <section class="about-page reading">
    <Editable as="h1" :target="{ setting: 'aboutTitle' }" label="titolo pagina chi sono" required />
    <Editable
      v-if="auth || readField(portrait)" v-slot="{ value }"
      class="about-portrait" kind="image" ratio="3 / 4" :target="portrait" label="ritratto dell’autore"
    >
      <FramedImage
        v-if="value" :src="value" alt="Ritratto di Riccardo Giusti" ratio="3 / 4" eager
        :fit="readField({ setting: 'aboutPortrait_fit' }) || 'cover'"
        :focus="readField({ setting: 'aboutPortrait_focus' }) || CENTER"
      />
      <span v-else class="blank-cover" style="--ratio: 3 / 4">Aggiungi ritratto</span>
    </Editable>
    <Editable as="p" class="prose" kind="multiline" :rows="14" :target="{ setting: 'biography' }" label="biografia" />
  </section>
</template>
