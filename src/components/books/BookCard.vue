<script setup>
import Editable from '../admin/Editable.vue';
import { plainText } from '../../content/formatText.js';
import FramedImage from '../images/FramedImage.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

defineProps({
  book: { type: Object, required: true },
  featured: { type: Boolean, default: false },
});

// Visitors can click anywhere on the card (the title link stretches over it); admins
// get separate hover targets for cover, title and description instead.
const { auth } = usePortfolio();
</script>

<template>
  <article class="book" :class="{ 'book--linked': !auth }">
    <Editable kind="image" :target="{ book: book.id, field: 'cover' }" label="copertina">
      <FramedImage
        v-if="book.cover"
        :src="book.cover"
        :fit="book.cover_fit || 'contain'"
        :focus="book.cover_focus"
        :alt="featured ? 'Copertina di ' + book.title : book.title"
      />
      <div v-else class="blank-cover">{{ book.title }}</div>
    </Editable>
    <Editable
      :as="featured ? 'h3' : 'h2'"
      :target="{ book: book.id, field: 'title' }"
      label="titolo del libro"
      required
      v-slot="{ value }"
    >
      <RouterLink :to="{ name: 'book', params: { id: book.id } }" class="book-link">{{ value }}</RouterLink>
    </Editable>
    <Editable
      v-if="!featured"
      as="p"
      kind="multiline"
      :rows="10"
      :target="{ book: book.id, field: 'description' }"
      label="descrizione del libro"
      v-slot="{ value }"
      >{{ plainText(value).slice(0, 160) }}</Editable
    >
  </article>
</template>

<style scoped src="../card.css"></style>
