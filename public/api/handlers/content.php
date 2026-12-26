<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/photo_descriptions.php';

function handle_content(PDO $db, array $c, $input): never
{
    $rows = $db->query(
        'SELECT * FROM books'
        . (
            isset($_SESSION['user'])
                ? ''
                : ' WHERE visible=1 AND (category_id IS NULL OR category_id IN (SELECT id FROM book_categories WHERE visible=1))'
        )
        . ' ORDER BY sort, id'
    )->fetchAll();
    foreach ($rows as &$b) {
        $b['chapters'] = json_decode($b['chapters'], true);
        $b['variants'] = json_decode($b['variants'] ?? '[]', true);
        $b['visible'] = (bool) $b['visible'];
    }
    $categories = $db->query(
        'SELECT * FROM photo_categories' . (isset($_SESSION['user']) ? '' : ' WHERE visible=1') . ' ORDER BY sort, id'
    )->fetchAll();
    foreach ($categories as &$category) {
        $category['photos'] = array_map('with_photo_description', json_decode($category['photos'], true) ?: []);
        $category['visible'] = (bool) $category['visible'];
    }
    unset($category);
    $bookCategories = $db->query(
        'SELECT * FROM book_categories' . (isset($_SESSION['user']) ? '' : ' WHERE visible=1') . ' ORDER BY sort, id'
    )->fetchAll();
    foreach ($bookCategories as &$category) {
        $category['visible'] = (bool) $category['visible'];
    }
    unset($category);
    $settings = json_decode($db->query('SELECT data FROM settings WHERE id=1')->fetchColumn(), true);
    // Only images of what this visitor receives, so hidden content stays hidden.
    $images = array_merge(
        array_column($rows, 'cover'),
        array_column($categories, 'cover'),
        array_column($bookCategories, 'cover')
    );
    foreach ($rows as $book) {
        $images = array_merge($images, array_column($book['variants'], 'cover'));
    }
    foreach ($categories as $category) {
        $images = array_merge($images, array_column($category['photos'], 'image'));
    }
    foreach (SITE_IMAGE_DEFAULTS as $key => $default) {
        $images[] = $settings[$key] ?? $default;
    }
    respond([
        'bookCategories' => $bookCategories,
        'books' => $rows,
        'categories' => $categories,
        'settings' => $settings,
        'placeholders' => (object) image_placeholders($images)
    ]);
}

function book_content(array $input): array
{
    if (!is_string($input['title'] ?? null) || !is_string($input['description'] ?? '')) {
        fail('Titolo o descrizione non validi.');
    }
    $title = trim($input['title'] ?? '');
    if ($title === '' || mb_strlen($title) > 255) {
        fail('Titolo obbligatorio (massimo 255 caratteri).');
    }
    $url = $input['purchase_url'] ?? '';
    if (!is_string($url)) {
        fail('Link di acquisto non valido.');
    }
    $url = trim($url);
    if (
        $url !== ''
        && (strlen($url) > 2048 || !preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL))
    ) {
        fail('Inserisci un link di acquisto HTTP o HTTPS valido (massimo 2048 caratteri).');
    }
    [$cover, $coverFit, $coverFocus] = image_input($input, 'cover', 'contain', 'Copertina non valida.');
    $chapters = $input['chapters'] ?? [];
    if (!is_array($chapters) || !array_is_list($chapters) || count($chapters) > 500) {
        fail('Capitoli non validi.');
    }
    foreach ($chapters as $chapter) {
        if (!is_string($chapter['title'] ?? null) || !is_string($chapter['text'] ?? null)) {
            fail('Capitolo non valido.');
        }
    }
    return [
        'title' => $title,
        'description' => $input['description'] ?? '',
        'purchase_url' => $url,
        'cover' => $cover,
        'cover_fit' => $coverFit,
        'cover_focus' => $coverFocus,
        'chapters' => $chapters
    ];
}

function book_language(mixed $code): string
{
    if (!is_string($code) || !preg_match('/^[a-z]{2}$/D', $code)) {
        fail('Lingua del libro non valida.');
    }
    return $code;
}

function handle_save(PDO $db, array $c, $input): never
{
    $book = book_content($input);
    $language = book_language($input['language'] ?? 'it');
    $translations = $input['variants'] ?? [];
    if (!is_array($translations) || !array_is_list($translations)) {
        fail('Varianti non valide.');
    }
    $seen = [$language => true];
    $variants = [];
    foreach ($translations as $translation) {
        $code = book_language($translation['language'] ?? null);
        if (isset($seen[$code])) {
            fail('Lingua duplicata.');
        }
        $seen[$code] = true;
        $variants[] = ['language' => $code] + book_content($translation);
    }
    $categoryId = $input['category_id'] ?? null;
    if ($categoryId !== null) {
        if (filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            fail('Categoria non valida.');
        }
        $q = $db->prepare('SELECT id FROM book_categories WHERE id=?');
        $q->execute([$categoryId]);
        if (!$q->fetchColumn()) {
            fail('Categoria non trovata.');
        }
    }
    $values = [
        $categoryId,
        $book['title'],
        $book['description'],
        $book['purchase_url'],
        $book['cover'],
        $book['cover_fit'],
        $book['cover_focus'],
        !empty($input['visible']) ? 1 : 0,
        json_encode($book['chapters']),
        $language,
        json_encode($variants, JSON_UNESCAPED_UNICODE)
    ];
    $previous = [];
    if (!empty($input['id'])) {
        $id = (int) $input['id'];
        $q = $db->prepare('SELECT cover, language, variants, category_id, sort FROM books WHERE id=?');
        $q->execute([$id]);
        $existing = $q->fetch();
        if (!$existing) {
            fail('Libro non trovato.', 404);
        }
        if (
            (!isset($input['variants']) || !isset($input['language']))
            && ($existing['language'] !== 'it' || !empty(json_decode($existing['variants'] ?? '[]', true)))
        ) {
            fail('Ricarica la pagina per modificare le lingue del libro.', 409);
        }
        $previous = book_covers($existing);
        // Text/image edits keep the position; moving category appends at its end.
        $values[] = (string) $existing['category_id'] === (string) $categoryId
            ? (int) $existing['sort']
            : next_book_sort($db, $categoryId);
        $values[] = $id;
        $db->prepare(
            'UPDATE books SET category_id=?,title=?,description=?,purchase_url=?,cover=?,cover_fit=?,cover_focus=?,visible=?,chapters=?,language=?,variants=?,sort=? WHERE id=?'
        )->execute($values);
    } else {
        $values[] = next_book_sort($db, $categoryId);
        $db->prepare(
            'INSERT INTO books(category_id,title,description,purchase_url,cover,cover_fit,cover_focus,visible,chapters,language,variants,sort) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)'
        )->execute($values);
    }
    delete_unreferenced_uploads($db, $previous);
    respond(['ok' => true]);
}

/** NULL is the unassigned group; MySQL's null-safe equality includes it. */
function next_book_sort(PDO $db, $categoryId): int
{
    $q = $db->prepare('SELECT COALESCE(MAX(sort), 0) + 1 FROM books WHERE category_id <=> ?');
    $q->execute([$categoryId]);
    return (int) $q->fetchColumn();
}

/** Reorder exactly one complete category, including its hidden books. */
function handle_book_order(PDO $db, array $c, $input): never
{
    $categoryId = $input['category_id'] ?? null;
    if ($categoryId !== null && filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => [
        'min_range' => 1
    ]]) === false) {
        fail('Categoria non valida.');
    }
    $ids = $input['ids'] ?? null;
    if (!is_array($ids) || !array_is_list($ids) || !$ids) {
        fail('Ordine non valido.');
    }
    foreach ($ids as $id) {
        if (filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            fail('Ordine non valido.');
        }
    }
    $ids = array_map('intval', $ids);
    if (count(array_unique($ids)) !== count($ids)) {
        fail('Ordine non valido.');
    }
    $db->beginTransaction();
    $q = $db->prepare('SELECT id FROM books WHERE category_id <=> ? ORDER BY sort, id FOR UPDATE');
    $q->execute([$categoryId]);
    $expected = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    $submitted = $ids;
    sort($expected);
    sort($submitted);
    if ($expected !== $submitted) {
        $db->rollBack();
        fail('La categoria è cambiata. Ricarica la pagina e riprova.', 409);
    }
    $q = $db->prepare('UPDATE books SET sort=? WHERE id=? AND category_id <=> ?');
    foreach ($ids as $position => $id) {
        $q->execute([$position + 1, $id, $categoryId]);
    }
    $db->commit();
    respond(['ok' => true]);
}

function handle_delete(PDO $db, array $c, $input): never
{
    $id = (int) ($input['id'] ?? 0);
    $q = $db->prepare('SELECT cover, variants FROM books WHERE id=?');
    $q->execute([$id]);
    $book = $q->fetch();
    $db->prepare('DELETE FROM books WHERE id=?')->execute([$id]);
    delete_unreferenced_uploads($db, $book ? book_covers($book) : []);
    respond(['ok' => true]);
}

// Keep in sync with src/content/siteTexts.js.
const SITE_TEXT_KEYS = [
    'intro',
    'heroNote',
    'homeBooksTitle',
    'homeBooksEmpty',
    'homeAboutTitle',
    'homeAbout',
    'biography',
    'booksTitle',
    'booksEmpty',
    'aboutTitle',
    'bookReadTitle',
    'contactTitle',
    'contactIntro',
    'email',
    'homePhotosTitle',
    'homePhotosEmpty',
    'photosTitle',
    'photosEmpty'
];

/** Partial update: only the known keys present in the request change; the rest are kept. */
function handle_settings(PDO $db, array $c, $input): never
{
    $changes = [];
    foreach (SITE_TEXT_KEYS as $key) {
        if (!array_key_exists($key, $input)) {
            continue;
        }
        if (!is_string($input[$key])) {
            fail('Testo non valido.');
        }
        $changes[$key] = mb_substr($input[$key], 0, 20000);
    }
    if (array_key_exists('heroImage_overlay', $input)) {
        $opacity = $input['heroImage_overlay'];
        if (
            !is_int($opacity) && !is_float($opacity)
            || $opacity < 0
            || $opacity > 1
            || (round($opacity * 20) / 20) !== (float) $opacity
        ) {
            fail('Opacità non valida.');
        }
        $changes['heroImage_overlay'] = $opacity;
    }
    foreach (SITE_IMAGE_DEFAULTS as $key => $default) {
        if (!array_key_exists($key, $input)) {
            continue;
        }
        // The bundled default can also be saved with custom placement.
        $usesDefault = $input[$key] === $default;
        $image = $usesDefault ? array_replace($input, [$key => '']) : $input;
        [$url, $changes[$key . '_fit'], $changes[$key . '_focus']] = image_input($image, $key, 'cover');
        $changes[$key] = $usesDefault ? $default : $url;
    }

    $db->beginTransaction();
    $data = json_decode((string) $db->query('SELECT data FROM settings WHERE id=1 FOR UPDATE')->fetchColumn(), true);
    if (!is_array($data)) {
        $data = [];
    }
    $previous = array_intersect_key($data, $changes, SITE_IMAGE_DEFAULTS);
    $data = array_replace($data, $changes);
    $db->prepare('UPDATE settings SET data=? WHERE id=1')->execute([json_encode((object) $data)]);
    $db->commit();
    delete_unreferenced_uploads($db, $previous);
    respond(['ok' => true, 'settings' => (object) $data]);
}
