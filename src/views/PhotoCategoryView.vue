<script setup>
import { ArrowLeft } from '@lucide/vue';
import CreateActions from '../components/admin/CreateActions.vue';
import { computed } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import NotFoundView from './NotFoundView.vue';
import SkeletonText from '../components/loading/SkeletonText.vue';
import Editable from '../components/admin/Editable.vue';
import FramedImage from '../components/images/FramedImage.vue';
import Lightbox from '../components/photos/Lightbox.vue';
import { usePortfolio } from '../composables/usePortfolio.js';

const { selectedCategory: category, auth, editCategory, loaded } = usePortfolio();
const route = useRoute();
const router = useRouter();

// The open photo lives in the URL (?foto=1 is the first) so Back closes the viewer
// and a link opens straight on that photo.
const open = computed(() => {
  const number = Number(route.query.foto);
  const total = category.value?.photos.length ?? 0;
  return Number.isInteger(number) && number >= 1 && number <= total ? number - 1 : null;
});

let opened = false;
function show(index) {
  opened = true;
  router.push({ query: { foto: index + 1 } });
}
function go(index) {
  router.replace({ query: { foto: index + 1 } });
}
function close() {
  if (opened) {
    opened = false;
    router.back();
  } else {
    router.replace({ query: {} });
  }
}
</script>

<template>
  <section v-if="category">
    <RouterLink :to="{ name: 'photos' }"><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Foto</RouterLink>
    <div class="section-heading category-heading">
      <Editable as="h1" :target="{ category: category.id, field: 'title' }" label="titolo della categoria" required />
      <div v-if="auth" class="section-heading-actions">
        <button type="button" class="secondary" @click="editCategory(category)">Gestisci foto</button>
        <CreateActions kind="photos" :category="category" />
      </div>
    </div>
    <Editable v-if="category.description || auth" as="p" class="pre-line category-intro" kind="multiline" :rows="6" :target="{ category: category.id, field: 'description' }" label="descrizione della categoria" />
    <ul v-if="category.photos.length" class="photo-grid">
      <li v-for="(photo, i) in category.photos" :key="photo.image">
        <Editable kind="image" ratio="1 / 1" required :target="{ category: category.id, photo: i, field: 'image' }" :label="'foto ' + (i + 1)">
          <button type="button" class="photo-tile" :aria-label="'Apri ' + (photo.caption || 'foto ' + (i + 1))" @click="show(i)">
            <FramedImage :src="photo.image" :fit="photo.image_fit" :focus="photo.image_focus" ratio="1 / 1" :alt="photo.caption" />
          </button>
        </Editable>
      </li>
    </ul>
    <p v-else class="empty">Nessuna foto in questa categoria.</p>
    <Lightbox :photos="category.photos" :index="open" :title="category.title" @close="close" @go="go" />
  </section>
  <section v-else-if="!loaded" aria-hidden="true">
    <RouterLink :to="{ name: 'photos' }"><ArrowLeft class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" /> Foto</RouterLink>
    <h1><SkeletonText /></h1>
    <ul class="photo-grid">
      <li v-for="n in 6" :key="n"><span class="skeleton skeleton-image" style="--ratio: 1 / 1" /></li>
    </ul>
  </section>
  <NotFoundView v-else />
</template>
