<script setup>
import { Sparkles, ArrowUp, X, SquarePen } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import { usePortfolio } from '../../composables/usePortfolio.js';
import { renderReply } from '../../services/chatMarkdown.js';

const opened = ref(false);
const launcher = ref(null);
const input = ref(null);

async function toggle() {
  opened.value = !opened.value;
  if (opened.value) await scrollLog();
  await nextTick();
  (opened.value ? input : launcher).value?.focus({ preventScroll: true });
}

function reset() {
  history.value = [];
  question.value = '';
  error.value = '';
  input.value.focus();
}

function onEnter(event) {
  if (event.shiftKey || event.isComposing) return;
  event.preventDefault();
  send();
}

const { api } = usePortfolio();
const history = ref([]);
const question = ref('');
const pending = ref(false);
const error = ref('');
const log = ref(null);

async function scrollLog() {
  await nextTick();
  if (log.value) log.value.scrollTop = log.value.scrollHeight;
}

async function send() {
  const content = question.value.trim();
  if (!content || pending.value) return;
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
    const { reply } = await api('chat', { messages });
    history.value.push({ role: 'assistant', content: reply, html: renderReply(reply) });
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
          Le tue domande e le ultime risposte vengono inviate al servizio AI aziendale.
        </div>
        <template v-for="(message, index) in history" :key="index">
          <div v-if="message.role === 'user'" class="bubble">{{ message.content }}</div>
          <div v-else class="reply" v-html="message.html"></div>
        </template>
        <span v-if="pending">Sto scrivendo…</span>
      </div>
      <div v-if="error" role="alert">{{ error }}</div>
      <form @submit.prevent="send">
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
}
.launcher {
  width: 58px;
  height: 58px;
  box-shadow: 0 6px 22px #122e2740;
}
aside {
  width: min(410px, 100vw - 2 * var(--edge));
  height: min(610px, 100dvh - 2 * var(--edge) - env(safe-area-inset-bottom));
  display: flex;
  flex-direction: column;
  background: #fffefa;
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
  color: var(--forest);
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
  background: #e1eee7;
  color: #173c32;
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
  color: var(--forest);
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
  background: white;
}
form:focus-within {
  border-color: var(--forest);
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
</style>
