<script setup>
import { ArrowLeft } from '@lucide/vue';
import { computed } from 'vue';
import NotFoundView from './NotFoundView.vue';
import SkeletonText from '../components/loading/SkeletonText.vue';
import Editable from '../components/admin/Editable.vue';
import FramedImage from '../components/images/FramedImage.vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { selected, auth, publicBookCategories, loaded } = usePortfolio();
const category = computed(() => publicBookCategories.value.find(category => String(category.id) === String(selected.value?.category_id)));
</script>

<template>
  <section v-if="selected" class="detail">
    <Editable v-if="selected.cover || auth" kind="image" class="detail-cover" :target="{ book: selected.id, field: 'cover' }" label="copertina">
      <FramedImage v-if="selected.cover" :src="selected.cover" :fit="selected.cover_fit || 'contain'" :focus="selected.cover_focus" :alt="selected.title" eager />
      <div v-else class="blank-cover">{{ selected.title }}</div>
    </Editable>
    <div>
      <RouterLink v-if="category" :to="{ name: 'book-category', params: { id: category.id } }"><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> {{ category.title }}</RouterLink>
      <RouterLink v-else :to="{ name: 'books' }"><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Libri</RouterLink>
      <Editable as="h1" :target="{ book: selected.id, field: 'title' }" label="titolo del libro" required />
      <Editable as="p" class="prose" kind="multiline" :rows="12" :target="{ book: selected.id, field: 'description' }" label="descrizione del libro" />
      <Editable v-if="selected.chapters.length" as="h2" :target="{ setting: 'bookReadTitle' }" label="titolo elenco capitoli" required />
      <ol>
        <li v-for="(chapter,i) in selected.chapters" :key="i">
          <RouterLink :to="{ name: 'read', params: { id: selected.id, chapter: i } }">{{chapter.title}}</RouterLink>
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
