<script setup>
import { ArrowUpRight } from '@lucide/vue';
import CreateActions from '../components/admin/CreateActions.vue';
import CategoryCard from '../components/photos/CategoryCard.vue';
import Editable from '../components/admin/Editable.vue';
import EntityRail from '../components/EntityRail.vue';
import FramedImage from '../components/images/FramedImage.vue';
import SkeletonCard from '../components/loading/SkeletonCard.vue';

import { CENTER, usePortfolio } from '../composables/usePortfolio.js';

const { publicBookCategories, publicCategories, heroOverlay, readField, loaded } = usePortfolio();
</script>

<template>
  <section class="hero">
    <Editable
      class="hero-background"
      kind="image"
      ratio="3 / 1"
      :target="{ setting: 'heroImage' }"
      label="immagine di sfondo della homepage"
      v-slot="{ value }"
    >
      <FramedImage
        v-if="value"
        :src="value"
        :overlay="heroOverlay"
        :fit="readField({ setting: 'heroImage_fit' }) || 'cover'"
        :focus="readField({ setting: 'heroImage_focus' }) || CENTER"
        ratio="3 / 1"
        eager
      />
    </Editable>
    <div class="page-container hero-content">
      <Editable as="h1" :target="{ setting: 'intro' }" label="titolo in homepage" required :skeleton-lines="2" />
      <div class="hero-note">
        <span class="rule"></span>
        <Editable
          as="p"
          class="pre-line"
          kind="multiline"
          :rows="3"
          :target="{ setting: 'heroNote' }"
          label="sottotitolo in homepage"
        />
        <a class="amazon-link" rel="noreferrer" href="https://www.amazon.it/stores/author/B0HX5QXSZ2/allbooks">
          Acquista su Amazon
          <ArrowUpRight class="ui-icon" :size="19" :stroke-width="1.8" aria-hidden="true" />
        </a>
      </div>
    </div>
  </section>
  <div class="page-container">
    <section>
      <div class="section-heading">
        <Editable as="h2" :target="{ setting: 'homeBooksTitle' }" label="titolo sezione libri" required />
        <div class="section-heading-actions">
          <RouterLink :to="{ name: 'books' }"
            >Tutti i libri <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true"
          /></RouterLink>
          <CreateActions kind="books" />
        </div>
      </div>
      <EntityRail label="Categorie di libri">
        <template v-if="!loaded"><SkeletonCard v-for="n in 3" :key="n" featured /></template>
        <CategoryCard
          v-for="category in publicBookCategories"
          :key="category.id"
          :category="category"
          kind="books"
          featured
        />
      </EntityRail>
      <Editable
        v-if="loaded && !publicBookCategories.length"
        as="p"
        class="empty"
        :target="{ setting: 'homeBooksEmpty' }"
        label="messaggio senza categorie di libri"
      />
    </section>
    <section>
      <div class="section-heading">
        <Editable as="h2" :target="{ setting: 'homePhotosTitle' }" label="titolo sezione foto" required />
        <div class="section-heading-actions">
          <RouterLink :to="{ name: 'photos' }"
            >Tutte le foto <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true"
          /></RouterLink>
          <CreateActions kind="photos" />
        </div>
      </div>
      <EntityRail label="Categorie di foto">
        <template v-if="!loaded"><SkeletonCard v-for="n in 3" :key="n" featured /></template>
        <CategoryCard v-for="category in publicCategories" :key="category.id" :category="category" featured />
      </EntityRail>
      <Editable
        v-if="loaded && !publicCategories.length"
        as="p"
        class="empty"
        :target="{ setting: 'homePhotosEmpty' }"
        label="messaggio senza foto"
      />
    </section>
    <section class="about">
      <Editable as="h2" :target="{ setting: 'homeAboutTitle' }" label="titolo sezione chi sono" required />
      <Editable
        as="p"
        class="pre-line"
        kind="multiline"
        :rows="4"
        :target="{ setting: 'homeAbout' }"
        label="presentazione in homepage"
      />
      <div class="about-links">
        <RouterLink :to="{ name: 'about' }"
          >Leggi di più <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true"
        /></RouterLink>
        <RouterLink :to="{ name: 'contact' }"
          >Scrivimi <ArrowUpRight class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true"
        /></RouterLink>
      </div>
    </section>
  </div>
</template>

<style scoped>
.hero {
  position: relative;
  isolation: isolate;
  padding: 0;
  background: #282623;
  color: var(--on-photo);
  --skeleton-base: #ffffff12;
  --skeleton-shine: #ffffff26;
}
.hero-content {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
  align-items: end;
  gap: 64px;
  min-height: 390px;
  padding-block: clamp(64px, 8vw, 112px);
}
.hero .hero-background {
  position: absolute;
  inset: 0;
}
.hero-background .framed-wrap {
  height: 100%;
}
.hero-background :deep(.framed) {
  width: 100%;
  height: 100%;
  padding: 0;
  background-color: transparent;
}
/* The background bleeds to the window edges, so its edit outline goes inside. */
.hero .hero-background.can-edit {
  outline-offset: -2px;
}
/* The edit button and the loading skeleton are inside Editable, hence :deep(). */
.hero-background > :deep(.edit-button) {
  inset-inline-end: calc(max(0px, (100% - var(--page-width)) / 2) + var(--page-gutter));
}
.hero:hover .hero-background > :deep(.edit-button) {
  opacity: 1;
}
.hero-background > :deep(.skeleton-image) {
  height: 100%;
  aspect-ratio: auto;
}
.hero-content > h1,
.hero-note {
  position: relative;
  z-index: 1;
}
.hero a:focus-visible,
.hero :deep(.edit-button:focus-visible) {
  outline-color: var(--on-photo);
}
.hero :is(h1, p).can-edit {
  outline-color: currentColor;
}
.hero :deep(.editable-placeholder) {
  color: inherit;
}
.hero h1 {
  font-size: clamp(64px, 8.3vw, 108px);
  max-width: 720px;
  margin: 0;
  letter-spacing: -0.055em;
  line-height: 1.04;
}
.hero-note {
  padding-bottom: 4px;
  font-size: 22px;
}
.hero-note p {
  margin-block: 24px 16px;
  line-height: 1.55;
}
.about-links > a {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  gap: 6px;
  font: 14px/1.5 var(--ui);
  color: var(--accent);
}
.amazon-link {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  min-height: 48px;
  padding: 12px 20px;
  border-radius: 4px;
  background: var(--on-photo);
  color: #282623;
  font: 600 15px/1.5 var(--ui);
  box-shadow: 0 2px 8px #0002;
}
.amazon-link:hover {
  background: #fff;
  color: #282623;
  text-decoration: none;
  box-shadow: 0 6px 16px #0003;
}
@media (hover: hover) and (prefers-reduced-motion: no-preference) {
  .amazon-link {
    transition:
      transform 220ms ease,
      box-shadow 220ms ease,
      background-color 220ms ease;
  }
  .amazon-link .ui-icon {
    transition: transform 220ms ease;
  }
  .amazon-link:hover {
    transform: translateY(-2px);
  }
  .amazon-link:hover .ui-icon {
    transform: translate(3px, -3px);
  }
}
.rule {
  display: block;
  width: 40px;
  border-top: 1px solid currentColor;
}
.about {
  display: grid;
  grid-template-columns: 1fr 2fr auto;
  gap: 40px;
  border-top: 1px solid var(--line);
  align-items: baseline;
}
.about p {
  max-width: 52ch;
  color: var(--muted);
  margin: 0;
}
.about-links {
  display: flex;
  flex-wrap: wrap;
  gap: 0 24px;
}

@media (max-width: 900px) {
  .hero-content {
    gap: 32px;
    grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
  }
  .about {
    grid-template-columns: 1fr 2fr;
    gap: 24px;
  }
  .about-links {
    grid-column: 2;
  }
}
@media (max-width: 600px) {
  .hero-content {
    grid-template-columns: 1fr;
    gap: 32px;
    min-height: 0;
    padding-block: 56px 32px;
  }
  .hero h1 {
    font-size: clamp(42px, 12vw, 72px);
    letter-spacing: -0.05em;
    max-width: 10ch;
  }
  .hero-note {
    font-size: 20px;
  }
  .hero-note p {
    margin-top: 20px;
  }
  .about {
    grid-template-columns: 1fr;
    gap: 24px;
  }
  .about h2 {
    margin: 0;
  }
  .about-links {
    grid-column: auto;
  }
}
</style>
