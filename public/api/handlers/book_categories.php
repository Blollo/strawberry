<?php

declare(strict_types=1);

function handle_book_category_save(PDO $db, array $c, $input): never
{
    $title = trim((string) ($input['title'] ?? ''));
    if (!$title || mb_strlen($title) > 255) {
        fail('Titolo obbligatorio (massimo 255 caratteri).');
    }
    [$cover, $fit, $focus] = image_input($input, 'cover', 'cover', 'Copertina non valida.');
    $values = [
        $title,
        (string) ($input['description'] ?? ''),
        $cover,
        $fit,
        $focus,
        !empty($input['visible']) ? 1 : 0
    ];
    $previous = [];
    if (!empty($input['id'])) {
        $id = (int) $input['id'];
        $q = $db->prepare('SELECT cover FROM book_categories WHERE id=?');
        $q->execute([$id]);
        $old = $q->fetchColumn();
        if ($old === false) {
            fail('Categoria non trovata.', 404);
        }
        $previous[] = $old;
        $values[] = $id;
        $db->prepare(
            'UPDATE book_categories SET title=?,description=?,cover=?,cover_fit=?,cover_focus=?,visible=? WHERE id=?'
        )->execute($values);
    } else {
        $values[] = (int) $db->query('SELECT COALESCE(MAX(sort), 0) + 1 FROM book_categories')->fetchColumn();
        $db->prepare(
            'INSERT INTO book_categories(title,description,cover,cover_fit,cover_focus,visible,sort) VALUES(?,?,?,?,?,?,?)'
        )->execute($values);
        $id = (int) $db->lastInsertId();
    }
    delete_unreferenced_uploads($db, $previous);
    respond(['ok' => true, 'id' => $id]);
}

function handle_book_category_delete(PDO $db, array $c, $input): never
{
    $id = (int) ($input['id'] ?? 0);
    $q = $db->prepare('SELECT cover FROM book_categories WHERE id=?');
    $q->execute([$id]);
    $cover = $q->fetchColumn();
    // The foreign key unassigns books; deleting a category never deletes books.
    $db->prepare('DELETE FROM book_categories WHERE id=?')->execute([$id]);
    delete_unreferenced_uploads($db, [$cover]);
    respond(['ok' => true]);
}

function handle_book_category_order(PDO $db, array $c, $input): never
{
    $ids = $input['ids'] ?? null;
    if (!is_array($ids) || count($ids) > 1000) {
        fail('Ordine non valido.');
    }
    $db->beginTransaction();
    check_category_order($db, $input, 'SELECT id, title FROM book_categories ORDER BY sort, id FOR UPDATE');
    $q = $db->prepare('UPDATE book_categories SET sort=? WHERE id=?');
    foreach (array_values($ids) as $position => $id) {
        $q->execute([$position + 1, (int) $id]);
    }
    $db->commit();
    respond(['ok' => true]);
}
