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
      v-if="auth || readField(portrait)"
      v-slot="{ value }"
      class="about-portrait"
      kind="image"
      ratio="3 / 4"
      :target="portrait"
      label="ritratto dell’autore"
    >
      <FramedImage
        v-if="value"
        :src="value"
        alt="Ritratto di Riccardo Giusti"
        ratio="3 / 4"
        eager
        :fit="readField({ setting: 'aboutPortrait_fit' }) || 'cover'"
        :focus="readField({ setting: 'aboutPortrait_focus' }) || CENTER"
      />
      <span v-else class="blank-cover" style="--ratio: 3 / 4">Aggiungi ritratto</span>
    </Editable>
    <Editable as="p" class="prose" kind="multiline" :rows="14" :target="{ setting: 'biography' }" label="biografia" />
  </section>
</template>

<style scoped>
.about-page:has(> .about-portrait) {
  display: grid;
  grid-template: 'portrait title' auto 'portrait bio' 1fr / minmax(0, 1fr) minmax(0, 2fr);
  gap: 24px clamp(32px, 6vw, 80px);
  align-items: start;
  max-width: none;
}
.about-page > h1 {
  grid-area: title;
  margin: 0 0 24px;
}
.about-page:has(> .about-portrait) > h1 {
  margin: 0;
}
.about-page > .prose {
  grid-area: bio;
  max-width: 65ch;
  margin: 0;
}
.about-portrait {
  grid-area: portrait;
  width: 100%;
  max-width: 380px;
}
@media (width > 600px) {
  /* The portrait stays in view beside a long biography, and fits under the compact header. */
  .about-page > .about-portrait {
    --sticky-image-top: calc(var(--compact-header-content-height) + 1px + 24px);
    --sticky-image-ratio: 3 / 4;
    position: sticky;
    top: var(--sticky-image-top);
    align-self: start;
    width: min(100%, calc((100dvh - var(--sticky-image-top) - 24px) * var(--sticky-image-ratio)));
  }
}
@media (max-width: 600px) {
  .about-page:has(> .about-portrait) {
    grid-template: 'title' 'portrait' 'bio' / minmax(0, 1fr);
  }
}
</style>
