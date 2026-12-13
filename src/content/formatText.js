/**
 * A deliberately small Markdown-like syntax for the site's long texts:
 *
 *   **grassetto**   → <strong>
 *   *corsivo*       → <em>
 *   ***             → scene break (a line holding only three or more asterisks)
 *   \*              → a literal asterisk
 *
 * Markers never span lines and must hug the text (`* not italic *`), so stray
 * asterisks in prose stay as typed. Everything is HTML-escaped before the few
 * tags above are added, which makes the output safe for v-html.
 */

const ESCAPES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
const SCENE_BREAK = /^[ \t]*\*(?:[ \t]*\*){2,}[ \t]*$/;
const BOLD = /\*\*(?=[^\s*])([^\n]*?[^\s*])\*\*/g;
// Italic content may contain a whole <strong>…</strong>, never half of one.
const ITALIC = /\*(?=[^\s*])((?:[^*<\n]|<strong>[^<]*<\/strong>)+?)(?<=[^\s*])\*/g;

function escapeHtml(text) {
  return text.replace(/[&<>"']/g, (char) => ESCAPES[char]);
}

function formatLine(line) {
  if (SCENE_BREAK.test(line)) return '<span class="scene-break" role="separator"></span>';
  return escapeHtml(line).replace(/\\\*/g, '&#42;').replace(BOLD, '<strong>$1</strong>').replace(ITALIC, '<em>$1</em>');
}

/** Returns safe HTML; line breaks are kept as text for `white-space: pre-*`. */
export function formatText(text) {
  return String(text ?? '')
    .split('\n')
    .map(formatLine)
    .join('\n');
}

/** The text without its markers, for short excerpts. */
export function plainText(text) {
  return formatText(text)
    .replace(/<[^>]*>/g, '')
    .replace(
      /&(amp|lt|gt|quot|#39|#42);/g,
      (_, name) => ({ amp: '&', lt: '<', gt: '>', quot: '"', '#39': "'", '#42': '*' })[name],
    );
}
