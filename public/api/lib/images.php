<?php
declare(strict_types = 1);

/** How an image fills its frame: CSS object-fit values the editor offers. */
const IMAGE_FITS = ['cover', 'contain', 'scale-down', 'fill'];
const UPLOAD_URL = '~^/uploads/[a-f0-9]{32}\.(jpg|png|webp)$~';
const SITE_IMAGE_DEFAULTS = [
    'heroImage' => '/images/home-hero.webp',
    'aboutPortrait' => '/images/author-portrait.webp',
];

/**
 * Reads an image field and its placement siblings (`<key>_fit`, `<key>_focus`).
 * Returns [url, fit, focus]; an unknown fit or malformed focus falls back to the defaults.
 */
function image_input(array $in, string $key, string $defaultFit, string $error = 'Immagine non valida.'): array {
    $url = $in[$key] ?? '';
    if (!is_string($url) || ($url !== '' && !preg_match(UPLOAD_URL, $url))) fail($error);
    $fit = $in[$key . '_fit'] ?? $defaultFit;
    if (!in_array($fit, IMAGE_FITS, true)) $fit = $defaultFit;
    $focus = $in[$key . '_focus'] ?? '';
    if (!is_string($focus) || !preg_match('~^(\d{1,3})% (\d{1,3})%$~', $focus, $m) || (int)$m[1] > 100 || (int)$m[2] > 100) {
        $focus = '50% 50%';
    }
    return [$url, $fit, $focus];
}

/** Every upload URL currently referenced by site content. */
function referenced_uploads(PDO $db): array {
    $used = $db->query('SELECT cover FROM books')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($db->query('SELECT cover, photos FROM photo_categories')->fetchAll() as $row) {
        $used[] = $row['cover'];
        foreach (json_decode((string)$row['photos'], true) ?: [] as $photo) $used[] = $photo['image'] ?? '';
    }
    $used = array_merge($used, $db->query('SELECT cover FROM book_categories')->fetchAll(PDO::FETCH_COLUMN));
    $settings = json_decode((string)$db->query('SELECT data FROM settings WHERE id=1')->fetchColumn(), true);
    foreach (SITE_IMAGE_DEFAULTS as $key => $_) $used[] = $settings[$key] ?? '';
    return array_flip(array_filter($used, 'is_string'));
}

/** Removes files among $urls that nothing references any more. */
function delete_unreferenced_uploads(PDO $db, array $urls): void {
    $urls = array_filter(array_unique($urls), fn($u) => is_string($u) && preg_match(UPLOAD_URL, $u));
    if (!$urls) return;
    $used = referenced_uploads($db);
    $dir = dirname(__DIR__, 2) . '/uploads/';
    foreach ($urls as $url) {
        if (!isset($used[$url])) @unlink($dir . basename($url));
    }
}
