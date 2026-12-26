<script setup>
import { ref } from 'vue';

const url = defineModel({ type: String, default: '' });
const enabled = ref(Boolean(url.value));
const previous = ref(url.value);

function toggle(event) {
  enabled.value = event.target.checked;
  if (!enabled.value) previous.value = url.value;
  url.value = enabled.value ? previous.value : '';
}
</script>

<template>
  <div>
    <label class="checkbox">
      <input type="checkbox" role="switch" :checked="enabled" @change="toggle" />
      Link di acquisto
    </label>
    <label v-if="enabled">
      URL di acquisto
      <input
        v-model.trim="url"
        type="url"
        required
        maxlength="2048"
        pattern="https?://.+"
        placeholder="https://…"
        title="Inserisci un indirizzo che inizi con https:// o http://"
      />
    </label>
  </div>
</template>

<style scoped>
.checkbox input {
  appearance: none;
  width: 38px;
  height: 22px;
  padding: 2px;
  margin: 0;
  border-radius: 12px;
  cursor: pointer;
}
input:checked {
  background: var(--ink);
  border-color: var(--ink);
}
input::before {
  content: '';
  display: block;
  width: 16px;
  height: 16px;
  border-radius: 50%;
  background: var(--muted);
}
input:checked::before {
  background: var(--paper);
  transform: translateX(16px);
}
</style>
