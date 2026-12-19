import test from 'node:test';
import assert from 'node:assert/strict';
import { previewAction, applyAction } from '../src/services/chatActions.js';

const books = [
  { id: 1, title: 'Narrativa' },
  { id: 2, title: 'Poesia' },
  { id: 3, title: 'Horror' },
];
const move = { kind: 'move_category', category: 'horror', target: 'Narrativa', section: 'auto', position: 'before' };

test('preview never mutates the original list and confirmation sends the full order and snapshot', async () => {
  const calls = [];
  const preview = previewAction(move, books, []);
  assert.deepEqual(
    books.map((b) => b.id),
    [1, 2, 3],
  );
  await applyAction(preview, (...args) => calls.push(args));
  assert.deepEqual(calls, [['book-category-order', { ids: [3, 1, 2], expected: books }]]);
  const photos = previewAction(
    { ...move, category: 'Narrativa', target: 'Poesia', position: 'after', section: 'photos' },
    books,
    books,
  );
  await applyAction(photos, (...args) => calls.push(args));
  assert.deepEqual(calls[1], ['category-order', { ids: [2, 1, 3], expected: books }]);
});

test('rejects ambiguous, unknown and redundant moves', () => {
  for (const [a, b] of [
    [books, books],
    [[], []],
    [[...books, books[0]], []],
  ]) {
    assert.throws(() => previewAction(move, a, b));
  }
  assert.throws(() => previewAction({ ...move, category: 'Poesia', target: 'Horror' }, books, []));
  assert.throws(() => previewAction({ ...move, kind: 'delete' }, books, []));
});

test('a new book has no supplied ID or remote cover and uploads only the selected file on confirmation', async () => {
  const calls = [];
  const book = previewAction(
    { kind: 'create_book', id: 9, title: 'Prova', description: 'Test', category: 'Poesia', cover: 'other' },
    books,
    [],
  );
  await applyAction(
    book,
    (...args) => calls.push(args),
    async (file) => {
      calls.push(file);
      return '/uploads/test.jpg';
    },
    'local.jpg',
    false,
  );
  assert.deepEqual(calls, [
    'local.jpg',
    [
      'save',
      { title: 'Prova', description: 'Test', category_id: 2, chapters: [], visible: false, cover: '/uploads/test.jpg' },
    ],
  ]);
});
