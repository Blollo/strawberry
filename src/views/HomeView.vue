<script setup>
import { ArrowUpRight } from '@lucide/vue';
import CreateActions from '../components/admin/CreateActions.vue';
import CategoryCard from '../components/photos/CategoryCard.vue';
import Editable from '../components/admin/Editable.vue';
import EntityRail from '../components/EntityRail.vue';
import FramedImage from '../components/images/FramedImage.vue';
import SkeletonCard from '../components/loading/SkeletonCard.vue';

import { CENTER, usePortfolio } from '../composables/usePortfolio.js';

const { publicBookCategories, publicCategories, readField, loaded } = usePortfolio();
</script>

<template>
  <section class="hero">
    <Editable class="hero-background" kind="image" ratio="3 / 1" :target="{ setting: 'heroImage' }" label="immagine di sfondo della homepage" v-slot="{ value }">
      <FramedImage v-if="value" :src="value" :fit="readField({ setting: 'heroImage_fit' }) || 'cover'" :focus="readField({ setting: 'heroImage_focus' }) || CENTER" ratio="3 / 1" eager />
    </Editable>
    <div class="page-container hero-content">
      <Editable as="h1" :target="{ setting: 'intro' }" label="titolo in homepage" required :skeleton-lines="2" />
      <div class="hero-note">
        <span class="rule"></span>
        <Editable as="p" class="pre-line" kind="multiline" :rows="3" :target="{ setting: 'heroNote' }" label="sottotitolo in homepage" />
        <RouterLink :to="{ name: 'books' }">Esplora i libri <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></RouterLink>
      </div>
    </div>
  </section>
  <div class="page-container">
    <section>
      <div class="section-heading">
        <Editable as="h2" :target="{ setting: 'homeBooksTitle' }" label="titolo sezione libri" required />
        <div class="section-heading-actions">
          <RouterLink :to="{ name: 'books' }">Tutti i libri <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></RouterLink>
          <CreateActions kind="books" />
        </div>
      </div>
      <EntityRail label="Categorie di libri">
        <template v-if="!loaded"><SkeletonCard v-for="n in 3" :key="n" featured /></template>
        <CategoryCard v-for="category in publicBookCategories" :key="category.id" :category="category" kind="books" featured />
      </EntityRail>
      <Editable v-if="loaded && !publicBookCategories.length" as="p" class="empty" :target="{ setting: 'homeBooksEmpty' }" label="messaggio senza categorie di libri" />
    </section>
    <section>
      <div class="section-heading">
        <Editable as="h2" :target="{ setting: 'homePhotosTitle' }" label="titolo sezione foto" required />
        <div class="section-heading-actions">
          <RouterLink :to="{ name: 'photos' }">Tutte le foto <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></RouterLink>
          <CreateActions kind="photos" />
        </div>
      </div>
      <EntityRail label="Categorie di foto">
        <template v-if="!loaded"><SkeletonCard v-for="n in 3" :key="n" featured /></template>
        <CategoryCard v-for="category in publicCategories" :key="category.id" :category="category" featured />
      </EntityRail>
      <Editable v-if="loaded && !publicCategories.length" as="p" class="empty" :target="{ setting: 'homePhotosEmpty' }" label="messaggio senza foto" />
    </section>
    <section class="about">
      <Editable as="h2" :target="{ setting: 'homeAboutTitle' }" label="titolo sezione chi sono" required />
      <Editable as="p" class="pre-line" kind="multiline" :rows="4" :target="{ setting: 'homeAbout' }" label="presentazione in homepage" />
      <div class="about-links">
        <RouterLink :to="{ name: 'about' }">Leggi di più <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></RouterLink>
        <RouterLink :to="{ name: 'contact' }">Scrivimi <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /></RouterLink>
      </div>
    </section>
  </div>
</template>
