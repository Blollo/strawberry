<script setup>
import { computed, ref } from 'vue';
import LanguageSegment from './LanguageSegment.vue';
import { edition } from '../../content/bookLanguages.js';
import Editable from '../admin/Editable.vue';
import { plainText } from '../../content/formatText.js';
import FramedImage from '../images/FramedImage.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const props = defineProps({
  book: { type: Object, required: true },
  featured: { type: Boolean, default: false },
});

// Visitors can click anywhere on the card (the title link stretches over it); admins
// get separate hover targets for cover, title and description instead.
const language = ref('');
const current = computed(() => edition(props.book, language.value));
const { auth } = usePortfolio();
</script>

<template>
  <article class="book" :class="{ 'book--linked': !auth }">
    <Editable kind="image" :target="{ book: book.id, language: current.language, field: 'cover' }" label="copertina">
      <FramedImage
        v-if="current.cover"
        :src="current.cover"
        :fit="current.cover_fit || 'contain'"
        :focus="current.cover_focus"
        :alt="featured ? 'Copertina di ' + current.title : current.title"
      />
      <div v-else class="blank-cover">{{ current.title }}</div>
    </Editable>
    <Editable
      :as="featured ? 'h3' : 'h2'"
      :target="{ book: book.id, language: current.language, field: 'title' }"
      label="titolo del libro"
      required
      v-slot="{ value }"
    >
      <RouterLink
        :to="{ name: 'book', query: current === book ? {} : { lang: current.language }, params: { id: book.id } }"
        class="book-link"
        >{{ value }}</RouterLink
      >
    </Editable>
    <Editable
      v-if="!featured"
      as="p"
      kind="multiline"
      :rows="10"
      :target="{ book: book.id, language: current.language, field: 'description' }"
      label="descrizione del libro"
      v-slot="{ value }"
      >{{ plainText(value).slice(0, 160) }}</Editable
    >
    <LanguageSegment
      v-if="book.variants?.length"
      :book="book"
      :model-value="current.language"
      @update:model-value="language = $event"
    />
  </article>
</template>

<style scoped src="../card.css"></style>
