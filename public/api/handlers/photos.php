<?php

declare(strict_types=1);

/** Image URLs a stored category uses (its cover and every photo). */
function category_uploads(PDO $db, int $id): array
{
    $q = $db->prepare('SELECT cover, photos FROM photo_categories WHERE id=?');
    $q->execute([$id]);
    $row = $q->fetch();
    if (!$row) {
        return [];
    }
    $urls = [$row['cover']];
    foreach (json_decode((string) $row['photos'], true) ?: [] as $photo) {
        $urls[] = $photo['image'] ?? '';
    }
    return $urls;
}

/** Upsert of a category with its ordered photos, like handle_save for books. */
function handle_category_save(PDO $db, array $c, $input): never
{
    $title = trim((string) ($input['title'] ?? ''));
    if (!$title || mb_strlen($title) > 255) {
        fail('Titolo obbligatorio (massimo 255 caratteri).');
    }
    [$cover, $coverFit, $coverFocus] = image_input($input, 'cover', 'cover', 'Copertina non valida.');
    $photos = $input['photos'] ?? [];
    if (!is_array($photos) || !array_is_list($photos) || count($photos) > 1000) {
        fail('Foto non valide.');
    }
    $clean = [];
    foreach ($photos as $photo) {
        if (!is_array($photo)) {
            fail('Foto non valida.');
        }
        [$image, $fit, $focus] = image_input($photo, 'image', 'cover', 'Foto non valida.');
        if ($image === '') {
            fail('Foto non valida.');
        }
        $alt = $photo['alt'] ?? '';
        if (!is_string($alt)) {
            fail('Testo alternativo non valido.');
        }
        $caption = $photo['caption'] ?? '';
        if (!is_string($caption)) {
            fail('Didascalia non valida.');
        }
        $clean[] = [
            'image' => $image,
            'image_fit' => $fit,
            'image_focus' => $focus,
            'alt' => mb_substr(trim($alt), 0, 500),
            'caption' => mb_substr(trim($caption), 0, 500)
        ];
    }
    $values = [
        $title,
        (string) ($input['description'] ?? ''),
        $cover,
        $coverFit,
        $coverFocus,
        !empty($input['visible']) ? 1 : 0,
        json_encode($clean, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
    ];
    $previous = [];
    if (!empty($input['id'])) {
        $id = (int) $input['id'];
        $previous = category_uploads($db, $id);
        $values[] = $id;
        $db->prepare(
            'UPDATE photo_categories SET title=?,description=?,cover=?,cover_fit=?,cover_focus=?,visible=?,photos=? WHERE id=?'
        )->execute($values);
    } else {
        // New categories go to the end of the list.
        $values[] = (int) $db->query('SELECT COALESCE(MAX(sort), 0) + 1 FROM photo_categories')->fetchColumn();
        $db->prepare(
            'INSERT INTO photo_categories(title,description,cover,cover_fit,cover_focus,visible,photos,sort) VALUES(?,?,?,?,?,?,?,?)'
        )->execute($values);
        $id = (int) $db->lastInsertId();
    }
    delete_unreferenced_uploads($db, $previous);
    respond(['ok' => true, 'id' => $id]);
}

function handle_category_delete(PDO $db, array $c, $input): never
{
    $id = (int) ($input['id'] ?? 0);
    $urls = category_uploads($db, $id);
    $db->prepare('DELETE FROM photo_categories WHERE id=?')->execute([$id]);
    delete_unreferenced_uploads($db, $urls);
    respond(['ok' => true]);
}

/** Sets the display order from a list of category ids. */
function handle_category_order(PDO $db, array $c, $input): never
{
    $ids = $input['ids'] ?? null;
    if (!is_array($ids) || count($ids) > 1000) {
        fail('Ordine non valido.');
    }
    $db->beginTransaction();
    check_category_order($db, $input, 'SELECT id, title FROM photo_categories ORDER BY sort, id FOR UPDATE');
    $q = $db->prepare('UPDATE photo_categories SET sort=? WHERE id=?');
    foreach (array_values($ids) as $position => $id) {
        $q->execute([$position + 1, (int) $id]);
    }
    $db->commit();
    respond(['ok' => true]);
}
