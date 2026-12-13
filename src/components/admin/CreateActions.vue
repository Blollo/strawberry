<script setup>
import { Plus } from '@lucide/vue';
import { ref } from 'vue';
import { usePortfolio } from '../../composables/usePortfolio.js';

const props = defineProps({
  kind: { type: String, required: true, validator: (value) => ['books', 'photos'].includes(value) },
  category: { type: Object, default: null },
});
const { auth, busy, newBook, newBookCategory, newCategory, editCategory, uploadPhotos } = usePortfolio();
const photoInput = ref(null);

async function addPhotos(event) {
  const files = [...event.target.files];
  event.target.value = '';
  if (!auth.value || busy.value || !files.length || !props.category) return;
  editCategory(props.category);
  await uploadPhotos(files);
}
</script>

<template>
  <div
    v-if="auth"
    class="create-actions"
    role="group"
    :aria-label="kind === 'books' ? 'Aggiungi contenuti ai libri' : 'Aggiungi contenuti alle foto'"
  >
    <template v-if="kind === 'books'">
      <button v-if="!category" type="button" class="secondary" :disabled="busy" @click="newBookCategory">
        Aggiungi categoria <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
      </button>
      <button type="button" :disabled="busy" @click="newBook(category?.id ?? null)">
        Aggiungi libro <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
      </button>
    </template>
    <template v-else>
      <button v-if="!category" type="button" :disabled="busy" @click="newCategory">
        Aggiungi categoria <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
      </button>
      <template v-else>
        <button type="button" :disabled="busy" @click="photoInput.click()">
          Aggiungi foto <Plus class="ui-icon" :size="18" :stroke-width="1.8" aria-hidden="true" />
        </button>
        <input
          ref="photoInput"
          type="file"
          hidden
          multiple
          accept="image/jpeg,image/png,image/webp"
          @change="addPhotos"
        />
      </template>
    </template>
  </div>
</template>

<style scoped>
/* Creation controls share the existing page headings and wrap on narrow screens. */
.create-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 12px;
}
.create-actions button {
  min-height: 44px;
}
</style>
