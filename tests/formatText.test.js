import assert from 'node:assert/strict';
import { test } from 'node:test';
import { formatText, plainText } from '../src/content/formatText.js';

const BREAK = '<span class="scene-break" role="separator"></span>';

test('plain text is escaped and keeps its line breaks', () => {
  assert.equal(
    formatText('Uno <b>"due"</b> & l\'altro\ntre'),
    'Uno &lt;b&gt;&quot;due&quot;&lt;/b&gt; &amp; l&#39;altro\ntre',
  );
  assert.equal(formatText(''), '');
  assert.equal(formatText(null), '');
});

test('bold and italic', () => {
  assert.equal(formatText('un **forte** e *lieve* passo'), 'un <strong>forte</strong> e <em>lieve</em> passo');
  assert.equal(formatText('***entrambi***'), '<em><strong>entrambi</strong></em>');
  assert.equal(formatText('*un **forte** dentro*'), '<em>un <strong>forte</strong> dentro</em>');
});

test('stray asterisks stay as typed', () => {
  assert.equal(formatText('3 * 4 * 5'), '3 * 4 * 5');
  assert.equal(formatText('nota*'), 'nota*');
  assert.equal(formatText('*non\nchiuso*'), '*non\nchiuso*');
  assert.equal(formatText('** niente **'), '** niente **');
  assert.equal(formatText('\\*letterale\\*'), '&#42;letterale&#42;');
});

test('scene breaks', () => {
  assert.equal(formatText('fine.\n***\ninizio'), `fine.\n${BREAK}\ninizio`);
  assert.equal(formatText('  * * *  '), BREAK);
  assert.equal(formatText('**'), '**');
});

test('markup cannot be injected', () => {
  assert.equal(formatText('*<img src=x onerror=alert(1)>*'), '<em>&lt;img src=x onerror=alert(1)&gt;</em>');
});

test('plainText removes the markers', () => {
  assert.equal(plainText('Un **forte** e *lieve* <passo> \\*\n***\nfine'), 'Un forte e lieve <passo> *\n\nfine');
});
