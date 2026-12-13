<script setup>
import { computed } from 'vue';
import Editable from '../admin/Editable.vue';
import { plainText } from '../../content/formatText.js';
import FramedImage from '../images/FramedImage.vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const props = defineProps({
  category: { type: Object, required: true },
  kind: { type: String, default: 'photos' },
  featured: { type: Boolean, default: false },
});

// Same card as BookCard: visitors click anywhere, admins get separate edit targets.
const { auth, booksInCategory } = usePortfolio();
const target = computed(() =>
  props.kind === 'books' ? { bookCategory: props.category.id } : { category: props.category.id },
);
const categoryBooks = computed(() => booksInCategory(props.category.id));

/** The category's own cover, or else its first photo. */
const cover = computed(() => {
  const { cover: src, cover_fit: fit, cover_focus: focus, photos } = props.category;
  if (src) return { src, fit, focus };
  if (props.kind === 'books') {
    const book = categoryBooks.value.find((book) => book.cover);
    return book ? { src: book.cover, fit: book.cover_fit || 'contain', focus: book.cover_focus } : null;
  }
  const first = photos?.[0];
  return first ? { src: first.image, fit: 'cover', focus: first.image_focus } : null;
});
const count = computed(() => {
  if (props.kind === 'books') {
    const total = categoryBooks.value.length;
    return total === 1 ? '1 opera' : `${total} opere`;
  }
  const total = props.category.photos?.length ?? 0;
  return total ? `${total} foto` : 'Nessuna foto';
});
</script>

<template>
  <article class="book" :class="{ 'book--linked': !auth }">
    <Editable kind="image" :target="{ ...target, field: 'cover' }" label="copertina della categoria">
      <FramedImage v-if="cover" v-bind="cover" :alt="'Copertina di ' + category.title" />
      <div v-else class="blank-cover">{{ category.title }}</div>
    </Editable>
    <Editable
      :as="featured ? 'h3' : 'h2'"
      :target="{ ...target, field: 'title' }"
      label="titolo della categoria"
      required
      v-slot="{ value }"
    >
      <RouterLink
        :to="{ name: kind === 'books' ? 'book-category' : 'photo-category', params: { id: category.id } }"
        class="book-link"
        >{{ value }}</RouterLink
      >
    </Editable>
    <p class="card-meta">{{ count }}</p>
    <Editable
      v-if="!featured"
      as="p"
      kind="multiline"
      :rows="6"
      :target="{ ...target, field: 'description' }"
      label="descrizione della categoria"
      v-slot="{ value }"
      >{{ plainText(value).slice(0, 160) }}</Editable
    >
  </article>
</template>

<style scoped src="../card.css"></style>
