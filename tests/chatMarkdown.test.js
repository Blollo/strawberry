import test from 'node:test';
import assert from 'node:assert/strict';
import { renderReply } from '../src/services/chatMarkdown.js';

test('chat formats Markdown and leaves HTML, unsafe links and remote images inert', () => {
  const html = renderReply(
    '## Idee\n\n- **Titolo**\n- `codice`\n\n<script>alert(1)</script> [link](javascript:alert(1)) ![foto](https://example.org/a)',
  );
  assert.match(html, /<h2>Idee<\/h2>/);
  assert.match(html, /<li><strong>Titolo<\/strong>/);
  assert.match(html, /<code>codice<\/code>/);
  assert.doesNotMatch(html, /<script|<img|href=/);
});
