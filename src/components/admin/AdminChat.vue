<script setup>
import { Sparkles, ArrowUp, X, SquarePen } from '@lucide/vue';
import { nextTick, onUnmounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { usePortfolio } from '../../composables/usePortfolio.js';
import { renderReply } from '../../services/chatMarkdown.js';
import { previewAction, applyAction } from '../../services/chatActions.js';

const opened = ref(false);
const launcher = ref(null);
const input = ref(null);

async function toggle() {
  opened.value = !opened.value;
  if (opened.value) await scrollLog();
  await nextTick();
  (opened.value ? input : launcher).value?.focus({ preventScroll: true });
}

const action = ref(null);
const cover = ref(null);
const preview = ref('');
const visible = ref(false);

function chooseCover(file) {
  if (preview.value) URL.revokeObjectURL(preview.value);
  cover.value = file;
  preview.value = file ? URL.createObjectURL(file) : '';
}

onUnmounted(() => chooseCover(null));

function clearAction() {
  action.value = null;
  visible.value = false;
  chooseCover(null);
}

function reset() {
  clearAction();
  history.value = [];
  question.value = '';
  error.value = '';
  nextTick(() => input.value?.focus());
}

function onEnter(event) {
  if (event.shiftKey || event.isComposing) return;
  event.preventDefault();
  send();
}

const route = useRoute();
const { api, bookCategories, categories, refresh, uploadImage } = usePortfolio();
const history = ref([]);
const question = ref('');
const pending = ref(false);
const error = ref('');
const log = ref(null);

async function scrollLog() {
  await nextTick();
  if (log.value) log.value.scrollTop = log.value.scrollHeight;
}

function addReply(content) {
  history.value.push({ role: 'assistant', content, html: renderReply(content) });
}

function cancelAction() {
  clearAction();
  addReply('Operazione annullata.');
  scrollLog();
}

async function confirmAction() {
  if (pending.value || !action.value) return;
  pending.value = true;
  const book = action.value.kind === 'create_book';
  try {
    await applyAction(action.value, api, uploadImage, cover.value, visible.value);
    addReply(
      book
        ? visible.value
          ? 'Libro salvato come visibile.'
          : 'Libro salvato come bozza.'
        : 'Ordine delle categorie aggiornato.',
    );
    try {
      await refresh();
    } catch {
      error.value = 'Modifica salvata. Ricarica la pagina per vedere il risultato.';
    }
  } catch (e) {
    addReply('Salvataggio non confermato. Controlla il sito prima di riprovare.');
    error.value = e.message;
  } finally {
    clearAction();
    pending.value = false;
    await scrollLog();
  }
}

async function send() {
  const content = question.value.trim();
  if (!content || pending.value || action.value) return;
  error.value = '';
  pending.value = true;
  history.value.push({ role: 'user', content });
  question.value = '';
  const messages = history.value.slice(-9).map(({ role, content }) => ({ role, content }));
  const encoder = new TextEncoder();
  while (messages.length > 1 && encoder.encode(messages.map((m) => m.content).join('')).length > 24000) {
    messages.splice(0, 2);
  }
  await scrollLog();
  try {
    const { reply, proposal } = await api('chat', { messages, page: route.name });
    if (proposal) {
      try {
        action.value = previewAction(proposal, bookCategories.value, categories.value);
      } catch (e) {
        addReply(e.message);
      }
    } else {
      addReply(reply);
    }
  } catch (e) {
    history.value.pop();
    question.value = content;
    error.value = e.message;
  } finally {
    pending.value = false;
    if (log.value) await scrollLog();
  }
}
</script>

<template>
  <div class="assistant" @keydown.esc.stop="opened && toggle()">
    <button
      v-show="!opened"
      ref="launcher"
      class="launcher"
      aria-label="Apri assistente AI"
      aria-controls="assistant-panel"
      :aria-expanded="opened"
      @click="toggle"
    >
      <Sparkles :size="26" aria-hidden="true" />
    </button>
    <aside v-show="opened" id="assistant-panel" aria-label="Assistente AI">
      <div class="bar">
        <Sparkles :size="21" aria-hidden="true" /> Assistente AI
        <button title="Nuova chat" aria-label="Nuova chat" :disabled="pending" @click="reset">
          <SquarePen :size="19" />
        </button>
        <button title="Chiudi" aria-label="Chiudi chat" @click="toggle"><X :size="22" /></button>
      </div>
      <div ref="log" role="log" aria-label="Conversazione" tabindex="0">
        <div v-if="!history.length" class="welcome">
          <Sparkles :size="32" aria-hidden="true" />
          <h2>Come posso aiutarti?</h2>
          Posso spiegarti come usare il sito, ad esempio come aggiungere un libro o cambiare un’immagine. Puoi anche
          chiedermi di aggiungere un libro per te. Ti mostrerò un’anteprima da confermare.
        </div>
        <template v-for="(message, index) in history" :key="index">
          <div v-if="message.role === 'user'" class="bubble">{{ message.content }}</div>
          <div v-else class="reply" v-html="message.html"></div>
        </template>
        <div v-if="action" class="proposal">
          <template v-if="action.kind === 'create_book'">
            <strong>Nuovo libro</strong>
            <div>{{ action.title }}</div>
            <div v-if="action.description" class="description">{{ action.description }}</div>
            <div>Categoria: {{ action.category?.title ?? 'Senza categoria' }}</div>
            <label
              >Copertina facoltativa
              <input
                type="file"
                accept="image/jpeg,image/png,image/webp"
                :disabled="pending"
                @change="chooseCover($event.target.files[0])"
              />
            </label>
            <img v-if="preview" :src="preview" alt="Anteprima copertina" />
            <label class="checkbox"
              ><input type="checkbox" v-model="visible" :disabled="pending" /> Visibile sul sito</label
            >
            <small v-if="!visible">Il libro sarà salvato come bozza.</small>
            <small v-else-if="action.category && !action.category.visible">La categoria è nascosta.</small>
          </template>
          <template v-else>
            <strong>Nuovo ordine · {{ action.section === 'books' ? 'Libri' : 'Foto' }}</strong>
            <ol>
              <li v-for="item in action.ordered" :key="item.id">{{ item.title }}</li>
            </ol>
          </template>
        </div>
        <span v-if="pending">{{ action ? 'Salvataggio…' : 'Sto scrivendo…' }}</span>
      </div>
      <div v-if="error" role="alert">{{ error }}</div>
      <div v-if="action" class="decision">
        <button :disabled="pending" @click="cancelAction">Annulla</button>
        <button :disabled="pending" @click="confirmAction">
          {{ action.kind === 'create_book' ? 'Crea libro' : 'Conferma ordine' }}
        </button>
      </div>
      <form v-else @submit.prevent="send">
        <textarea
          ref="input"
          v-model="question"
          aria-label="La tua domanda"
          placeholder="Scrivi un messaggio…"
          :readonly="pending"
          rows="2"
          maxlength="2000"
          @keydown.enter="onEnter"
        />
        <button aria-label="Invia" :disabled="pending || !question.trim()"><ArrowUp :size="22" /></button>
      </form>
    </aside>
  </div>
</template>

<style scoped>
.assistant {
  --forest: #214d42;
  --edge: clamp(12px, 3vw, 32px);
  position: fixed;
  z-index: 12;
  right: var(--edge);
  max-width: calc(100% - 2 * var(--edge));
  bottom: max(var(--edge), env(safe-area-inset-bottom));
  font: 15px/1.55 var(--ui);
}
button {
  display: grid;
  place-items: center;
  min-height: 0;
  width: 40px;
  height: 40px;
  border: 0;
  border-radius: 50%;
  padding: 0;
  background: var(--forest);
  color: white;
}
button:hover:not(:disabled) {
  background: #14362e;
  color: white;
}
.launcher {
  width: 58px;
  height: 58px;
  box-shadow: 0 6px 22px #122e2740;
}
aside {
  width: 410px;
  max-width: 100%;
  height: min(610px, 100dvh - 2 * var(--edge) - env(safe-area-inset-bottom));
  display: flex;
  flex-direction: column;
  background: var(--field);
  border: 1px solid var(--line);
  border-radius: 22px;
  box-shadow: 0 14px 60px #302e2833;
  overflow: hidden;
}
.bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 12px 12px 20px;
  font:
    21px Georgia,
    serif;
  background: var(--forest);
  color: white;
}
.bar button:first-of-type {
  margin-left: auto;
}
.bar button:focus-visible {
  outline-color: white;
  outline-offset: 0;
}
[role='log'] {
  display: flex;
  flex-direction: column;
  flex: 1;
  overflow: auto;
  overscroll-behavior: contain;
  gap: 18px;
  padding: 20px;
  overflow-wrap: anywhere;
}
[role='log'] > * {
  flex: none;
}
.welcome {
  margin: auto;
  text-align: center;
  max-width: 260px;
  color: var(--muted);
  font-size: 14px;
}
.welcome svg {
  color: var(--success);
}
h2 {
  font:
    26px Georgia,
    serif;
  color: var(--ink);
  margin: 14px 0;
}
.bubble {
  align-self: flex-end;
  background: var(--success-surface);
  color: var(--success);
  max-width: 85%;
  padding: 10px 15px;
  border-radius: 18px 18px 4px;
  white-space: pre-wrap;
}
.reply {
  overflow-x: auto;
}
.reply :deep(:is(h1, h2, h3, h4, h5, h6)) {
  font: bold 1.12em/1.35 var(--ui);
  letter-spacing: normal;
  margin: 1em 0 0.45em;
}
.reply :deep(:is(p, ul, ol, pre, blockquote, table)) {
  margin: 0 0 0.8em;
}
.reply :deep(:is(ul, ol)) {
  padding-left: 1.5em;
}
.reply :deep(li) {
  padding: 2px 0;
}
.reply :deep(a) {
  text-decoration: underline;
  color: var(--success);
}
.reply :deep(blockquote) {
  border-left: 3px solid var(--line);
  padding-left: 12px;
  color: var(--muted);
}
.reply :deep(code) {
  font-size: 0.92em;
  background: var(--surface);
  border-radius: 4px;
  padding: 2px 4px;
}
.reply :deep(pre) {
  background: var(--surface);
  padding: 12px;
  border-radius: 10px;
  overflow: auto;
}
.reply :deep(:is(th, td)) {
  padding: 5px;
  border: 1px solid var(--line);
}
.reply :deep(> :first-child) {
  margin-top: 0;
}
.reply :deep(> :last-child) {
  margin-bottom: 0;
}
[role='alert'] {
  padding: 4px 16px;
  color: var(--error);
}
form {
  display: flex;
  align-items: flex-end;
  gap: 6px;
  margin: 12px;
  border: 1px solid var(--line);
  padding: 8px;
  border-radius: 16px;
  background: var(--paper);
}
form:focus-within {
  border-color: var(--success);
}
textarea {
  border: 0;
  background: transparent;
  outline: 0;
  resize: none;
  padding: 6px;
  line-height: 1.4;
  field-sizing: content;
  min-height: 40px;
  max-height: 120px;
}
form button {
  flex: none;
}
.proposal {
  background: var(--paper);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 14px;
  display: grid;
  gap: 10px;
  grid-template-columns: minmax(0, 1fr);
}
.proposal img {
  max-width: 100%;
  max-height: 140px;
}
.description {
  white-space: pre-wrap;
}
.proposal ol {
  margin: 0;
  padding-left: 22px;
}
.proposal li {
  padding: 2px;
}
.proposal input[type='file'] {
  font-size: 14px;
  padding: 8px;
}
.decision {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding: 12px;
  border-top: 1px solid var(--line);
}
.decision button {
  width: auto;
  height: auto;
  min-height: 44px;
  border-radius: 22px;
  padding: 8px 14px;
}
.decision button:first-child {
  background: var(--surface);
  color: var(--ink);
}
</style>
