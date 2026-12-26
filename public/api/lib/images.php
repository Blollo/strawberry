<?php

declare(strict_types=1);

/** How an image fills its frame: CSS object-fit values the editor offers. */
const IMAGE_FITS = ['cover', 'contain', 'scale-down', 'fill'];

const UPLOAD_URL = '~^/uploads/[a-f0-9]{32}\.(jpg|png|webp)$~';

const SITE_IMAGE_DEFAULTS = [
    'heroImage' => '/images/home-hero.webp',
    'aboutPortrait' => '/images/author-portrait.webp'
];

/**
 * Placeholders of the bundled images, made like the client makes them for uploads
 * (`magick image.webp -resize 16x16 -strip -quality 60 webp:-`, base64). Regenerate
 * them when a bundled image changes.
 */
const SITE_IMAGE_PLACEHOLDERS = [
    '/images/home-hero.webp' => 'data:image/webp;base64,UklGRk4AAABXRUJQVlA4IEIAAADQAQCdASoQAAwAAoBCJZwAAtuXBNyEQAD+1yXtLFD54lu9KuOU1ITkYeqTEacS9w6DeOG2wE2Y/uDHZILBoLSgQAA=',
    '/images/author-portrait.webp' => 'data:image/webp;base64,UklGRmwAAABXRUJQVlA4IGAAAAAwAgCdASoMABAAAoBCJbAC7AEQXArI8sT0AAD+r3CB6Cf6XMg+TWDbkX3Byuu+BQh5UW/TKBsfTCk/guVErO87dAOjfE3GsffMFaSe7PY2J6XgKRDmk1dmBH9YTZQYAAA='
];

/** A placeholder is a tiny image (at most this many pixels a side) as a data URL. */
const PLACEHOLDER_MAX_EDGE = 64;

const PLACEHOLDER_MAX_CHARS = 4096;

/**
 * Reads an image field and its placement siblings (`<key>_fit`, `<key>_focus`).
 * Returns [url, fit, focus]; an unknown fit or malformed focus falls back to the defaults.
 */
function image_input(array $in, string $key, string $defaultFit, string $error = 'Immagine non valida.'): array
{
    $url = $in[$key] ?? '';
    if (!is_string($url) || $url !== '' && !preg_match(UPLOAD_URL, $url)) {
        fail($error);
    }
    $fit = $in[$key . '_fit'] ?? $defaultFit;
    if (!in_array($fit, IMAGE_FITS, true)) {
        $fit = $defaultFit;
    }
    $focus = $in[$key . '_focus'] ?? '';
    if (
        !is_string($focus)
        || !preg_match('~^(\d{1,3})% (\d{1,3})%$~', $focus, $m)
        || (int) $m[1] > 100
        || (int) $m[2] > 100
    ) {
        $focus = '50% 50%';
    }
    return [$url, $fit, $focus];
}

/** The sidecar file holding an upload's placeholder, next to the upload itself. */
function placeholder_path(string $url): string
{
    return dirname(__DIR__, 2) . '/uploads/' . pathinfo($url, PATHINFO_FILENAME) . '.placeholder';
}

/**
 * Describes a placeholder data URL as { data, width, height }, or returns null when it is
 * not a small JPEG, PNG or WebP. Only core PHP is used: the host may lack GD.
 */
function placeholder_info($data): ?array
{
    if (!is_string($data) || strlen($data) > PLACEHOLDER_MAX_CHARS) {
        return null;
    }
    if (!preg_match('~^data:(image/(?:jpeg|png|webp));base64,([A-Za-z0-9+/]+={0,2})$~', $data, $m)) {
        return null;
    }
    $bytes = base64_decode($m[2], true);
    $size = $bytes === false ? false : @getimagesizefromstring($bytes);
    if (!$size || ($size['mime'] ?? '') !== $m[1]) {
        return null;
    }
    [$width, $height] = $size;
    if ($width < 1 || $height < 1 || $width > PLACEHOLDER_MAX_EDGE || $height > PLACEHOLDER_MAX_EDGE) {
        return null;
    }
    return ['data' => $data, 'width' => $width, 'height' => $height];
}

/** Stores a valid placeholder for an upload; returns its description, or null if invalid. */
function store_placeholder(string $url, $data): ?array
{
    $info = placeholder_info($data);
    if (!$info || !preg_match(UPLOAD_URL, $url)) {
        return null;
    }
    return @file_put_contents(placeholder_path($url), $info['data']) === false ? null : $info;
}

/** Placeholders of the given image URLs, keyed by URL; images without one are left out. */
function image_placeholders(array $urls): array
{
    $placeholders = [];
    foreach (array_unique(array_filter($urls, 'is_string')) as $url) {
        if (isset(SITE_IMAGE_PLACEHOLDERS[$url])) {
            $data = SITE_IMAGE_PLACEHOLDERS[$url];
        } elseif (preg_match(UPLOAD_URL, $url) && is_file(placeholder_path($url))) {
            $data = file_get_contents(placeholder_path($url));
        } else {
            continue;
        }
        $info = placeholder_info($data);
        if ($info) {
            $placeholders[$url] = $info;
        }
    }
    return $placeholders;
}

function book_covers(array $row): array
{
    return [$row['cover'], ...array_column(json_decode($row['variants'] ?? '[]', true), 'cover')];
}

/** Every upload URL currently referenced by site content. */
function referenced_uploads(PDO $db): array
{
    $used = [];
    foreach ($db->query('SELECT cover, variants FROM books') as $row) {
        array_push($used, ...book_covers($row));
    }
    foreach ($db->query('SELECT cover, photos FROM photo_categories')->fetchAll() as $row) {
        $used[] = $row['cover'];
        foreach (json_decode((string) $row['photos'], true) ?: [] as $photo) {
            $used[] = $photo['image'] ?? '';
        }
    }
    $used = array_merge($used, $db->query('SELECT cover FROM book_categories')->fetchAll(PDO::FETCH_COLUMN));
    $settings = json_decode((string) $db->query('SELECT data FROM settings WHERE id=1')->fetchColumn(), true);
    foreach (SITE_IMAGE_DEFAULTS as $key => $_) {
        $used[] = $settings[$key] ?? '';
    }
    return array_flip(array_filter($used, 'is_string'));
}

/** Removes files among $urls that nothing references any more. */
function delete_unreferenced_uploads(PDO $db, array $urls): void
{
    $urls = array_filter(array_unique($urls), fn($u) => is_string($u) && preg_match(UPLOAD_URL, $u));
    if (!$urls) {
        return;
    }
    $used = referenced_uploads($db);
    $dir = dirname(__DIR__, 2) . '/uploads/';
    foreach ($urls as $url) {
        if (isset($used[$url])) {
            continue;
        }
        @unlink($dir . basename($url));
        @unlink(placeholder_path($url));
    }
}
