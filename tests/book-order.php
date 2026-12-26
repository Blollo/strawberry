<?php

// Exercise the real handlers against SQLite, adapting only MySQL syntax.
// This does not verify MySQL locking or concurrent requests.
declare(strict_types=1);

require __DIR__ . '/../public/api/lib/images.php';
require __DIR__ . '/../public/api/handlers/content.php';
class Response extends RuntimeException
{
}

function respond(array $data): never
{
    throw new Response('ok');
}

function fail(string $message, int $status = 400): never
{
    throw new Response($message, $status);
}

class TestDatabase extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(str_replace(['<=>', ' FOR UPDATE'], ['IS', ''], $query), $options);
    }
}

$db = new TestDatabase('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
]);
$db->exec(
    'CREATE TABLE book_categories (id INTEGER PRIMARY KEY); INSERT INTO book_categories VALUES (1), (2);
CREATE TABLE books (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER, title TEXT, description TEXT, purchase_url TEXT, language TEXT, variants TEXT, cover TEXT, cover_fit TEXT, cover_focus TEXT, visible INTEGER, chapters TEXT, sort INTEGER NOT NULL DEFAULT 0);'
);
function call_handler(string $handler, array $input, int $expected = 0): void
{
    global $db;
    try {
        $handler($db, [], $input);
    } catch (Response $r) {
        if ($r->getCode() !== $expected) {
            throw new RuntimeException($r->getMessage());
        }
        return;
    }
}

function check(bool $value, string $message): void
{
    if (!$value) {
        throw new RuntimeException($message);
    }
}

function ids(?int $category): array
{
    global $db;
    $q = $db->prepare('SELECT id FROM books WHERE category_id <=> ? ORDER BY sort, id');
    $q->execute([$category]);
    return array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
}

function save(string $title, ?int $category, ?int $id = null): void
{
    call_handler('handle_save', ['title' => $title, 'category_id' => $category, 'id' => $id, 'chapters' => []]);
}

save('First', 1);
save('Second', 1);
save('Other category', 2);
save('Unassigned', null);
check(ids(1) === [1, 2], 'New books must append');
call_handler('handle_book_order', ['category_id' => 1, 'ids' => [2, 1]]);
check(ids(1) === [2, 1] && ids(2) === [3], 'Category order must stay isolated');
save('Third', 1);
check(ids(1) === [2, 1, 5], 'New book must follow manually ordered books');
save('Edited first', 1, 1);
check(ids(1) === [2, 1, 5], 'Editing must preserve position');
save('Moved first', 2, 1);
check(ids(2) === [3, 1], 'Moving category must append');
call_handler('handle_book_order', ['category_id' => 1, 'ids' => [2, 2]], 400);
call_handler('handle_book_order', ['category_id' => 1, 'ids' => [2, 3]], 409);
call_handler('handle_book_order', ['category_id' => 1, 'ids' => [2]], 409);
check(ids(1) === [2, 5] && ids(2) === [3, 1], 'Invalid orders must not change books');
save('Another unassigned', null);
call_handler('handle_book_order', ['category_id' => null, 'ids' => [6, 4]]);
save('Last unassigned', null);
check(ids(null) === [6, 4, 7], 'Unassigned books must also support ordering and append');
echo "PASS: append, reorder, edit, category moves, unassigned books, invalid/stale order rejection.\n";

$english = [
    'language' => 'en',
    'title' => 'Journey',
    'chapters' => [['title' => 'Departure', 'text' => 'Night']],
    'purchase_url' => 'https://example.org/book'
];
$book = ['id' => 2, 'category_id' => 1, 'title' => 'Viaggio', 'language' => 'it'];
call_handler('handle_save', $book + ['variants' => [$english]]);
check(ids(1) === [2, 5], 'Translations must not add rows or affect ordering');
call_handler('handle_save', $book + ['variants' => [$english, $english]], 400);
call_handler('handle_save', $book + ['variants' => [['language' => 'it', 'title' => 'Altro']]], 400);
call_handler('handle_save', $book + ['variants' => [['purchase_url' => 'invalid'] + $english]], 400);
call_handler('handle_save', $book + ['variants' => [['chapters' => [[]]] + $english]], 400);
call_handler('handle_save', $book, 409);
$stored = json_decode($db->query('SELECT variants FROM books WHERE id=2')->fetchColumn(), true);
check($stored[0]['chapters'] === $english['chapters'], 'Invalid updates must preserve translations');
call_handler('handle_save', $book + ['variants' => []]);
check($db->query('SELECT variants FROM books WHERE id=2')->fetchColumn() === '[]', 'Translations can be removed');
echo "PASS: book languages, validation and removal.\n";
