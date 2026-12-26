<script setup>
import LanguageSegment from '../components/books/LanguageSegment.vue';
import { ArrowLeft, ArrowUpRight, Pencil } from '@lucide/vue';
import { computed } from 'vue';
import NotFoundView from './NotFoundView.vue';
import SkeletonText from '../components/loading/SkeletonText.vue';
import Editable from '../components/admin/Editable.vue';
import FramedImage from '../components/images/FramedImage.vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { selectedBook, bookQuery, selectLanguage, selected, auth, openField, publicBookCategories, loaded } =
  usePortfolio();
const sellerHost = computed(() => {
  const url = selected.value?.purchase_url;
  try {
    const link = new URL(url);
    return ['https:', 'http:'].includes(link.protocol) ? link.hostname.replace(/^www\./, '') : '';
  } catch {
    return '';
  }
});
const category = computed(() =>
  publicBookCategories.value.find((category) => String(category.id) === String(selected.value?.category_id)),
);
</script>

<template>
  <section v-if="selected" class="detail">
    <div
      v-if="selected.cover || selected.purchase_url || auth"
      class="detail-cover"
      :class="{ 'has-actions': selected.purchase_url || auth }"
    >
      <Editable
        kind="image"
        :target="{ book: selected.id, language: selected.language, field: 'cover' }"
        label="copertina"
      >
        <FramedImage
          v-if="selected.cover"
          :src="selected.cover"
          :fit="selected.cover_fit || 'contain'"
          :focus="selected.cover_focus"
          :alt="selected.title"
          eager
        />
        <div v-else class="blank-cover">{{ selected.title }}</div>
      </Editable>
      <div v-if="selected.purchase_url || auth" class="purchase-actions">
        <a v-if="sellerHost" :href="selected.purchase_url" rel="noreferrer">
          Acquista su {{ sellerHost }} <ArrowUpRight :size="18" aria-hidden="true" />
        </a>
        <button
          v-if="auth"
          type="button"
          class="secondary"
          :aria-label="selected.purchase_url ? 'Modifica link di acquisto' : 'Aggiungi link di acquisto'"
          @click="
            openField(
              { book: selected.id, language: selected.language, field: 'purchase_url' },
              { kind: 'purchase', label: 'link di acquisto' },
            )
          "
        >
          <Pencil :size="16" aria-hidden="true" />
          <span v-if="!selected.purchase_url">Aggiungi link di acquisto</span>
        </button>
      </div>
    </div>
    <div>
      <RouterLink v-if="category" :to="{ name: 'book-category', params: { id: category.id } }"
        ><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
        {{ category.title }}</RouterLink
      >
      <RouterLink v-else :to="{ name: 'books' }"
        ><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Libri</RouterLink
      >
      <LanguageSegment
        v-if="selectedBook.variants?.length"
        :book="selectedBook"
        :model-value="selected.language"
        @update:model-value="selectLanguage"
      />
      <Editable
        :lang="selected.language"
        as="h1"
        :target="{ book: selected.id, language: selected.language, field: 'title' }"
        label="titolo del libro"
        required
      />
      <Editable
        as="p"
        :lang="selected.language"
        class="prose"
        kind="multiline"
        :rows="12"
        :target="{ book: selected.id, language: selected.language, field: 'description' }"
        label="descrizione del libro"
      />
      <Editable
        v-if="selected.chapters.length"
        as="h2"
        :target="{ setting: 'bookReadTitle' }"
        label="titolo elenco capitoli"
        required
      />
      <ol :lang="selected.language">
        <li v-for="(chapter, i) in selected.chapters" :key="i">
          <RouterLink :to="{ name: 'read', query: bookQuery, params: { id: selected.id, chapter: i } }">{{
            chapter.title
          }}</RouterLink>
        </li>
      </ol>
    </div>
  </section>
  <section v-else-if="!loaded" class="detail" aria-hidden="true">
    <div class="detail-cover"><span class="skeleton skeleton-image" /></div>
    <div>
      <p><SkeletonText /></p>
      <h1><SkeletonText /></h1>
      <p class="prose"><SkeletonText :lines="5" /></p>
    </div>
  </section>
  <NotFoundView v-else />
</template>

<style scoped>
.detail {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
  gap: 64px;
}
.detail > div:only-child {
  grid-column: 1 / -1;
  max-width: 720px;
  margin-inline: auto;
  width: 100%;
}
.detail h1 {
  margin-top: 24px;
}
.purchase-actions {
  display: flex;
  gap: 8px;
  margin-top: 16px;
}
.purchase-actions :is(a, button) {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-height: 48px;
  padding: 8px 12px;
  border-radius: 4px;
  font: 600 14px/1.5 var(--ui);
}
.purchase-actions a {
  flex: 1;
  overflow-wrap: anywhere;
  background: var(--ink);
  color: var(--paper);
}
.purchase-actions button:only-child {
  width: 100%;
}
@media (width > 600px) {
  .has-actions {
    --actions-height: 64px;
  }
  /* The cover stays in view beside a long description, and fits under the compact header. */
  .detail > .detail-cover {
    --sticky-image-top: calc(var(--compact-header-content-height) + 1px + 24px);
    --sticky-image-ratio: 4 / 5;
    position: sticky;
    top: var(--sticky-image-top);
    align-self: start;
    width: min(
      100%,
      calc((100dvh - var(--sticky-image-top) - 24px - var(--actions-height, 0px)) * var(--sticky-image-ratio))
    );
  }
}
@media (max-width: 900px) {
  .detail {
    gap: 32px;
  }
}
@media (max-width: 600px) {
  .detail {
    grid-template-columns: 1fr;
    gap: 24px;
  }
  .detail-cover {
    width: 100%;
    max-width: 320px;
    margin-inline: auto;
  }
}
</style>
