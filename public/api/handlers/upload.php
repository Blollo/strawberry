<?php

declare(strict_types=1);

/** The site's own cap on one image; PHP's limits may lower it further (see upload_limit). */
const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

/** Parses a php.ini size such as "2M" into bytes; 0 or empty means unlimited. */
function ini_bytes(string $value): int
{
    if (!preg_match('~^\s*(\d+)\s*([kmg]?)~i', $value, $m)) {
        return 0;
    }
    $number = (int) $m[1];
    return match (strtolower($m[2])) {
        'g' => $number * (1024 ** 3),
        'm' => $number * (1024 ** 2),
        'k' => $number * 1024,
        default => $number
    };
}

/**
 * Largest image this server actually accepts: the site cap, PHP's upload_max_filesize,
 * and post_max_size minus room for the multipart envelope. The client compresses to it.
 */
function upload_limit(): int
{
    $limits = [MAX_IMAGE_BYTES];
    $file = ini_bytes((string) ini_get('upload_max_filesize'));
    if ($file > 0) {
        $limits[] = $file;
    }
    $post = ini_bytes((string) ini_get('post_max_size'));
    if ($post > 0) {
        $limits[] = max(0, $post - (64 * 1024));
    }
    return min($limits);
}

function format_mb(int $bytes): string
{
    return rtrim(rtrim(number_format(($bytes / 1024) / 1024, 1, ',', ''), '0'), ',') . ' MB';
}

function handle_upload(PDO $db, array $c, $input): never
{
    $limit = upload_limit();
    $f = $_FILES['cover'] ?? null;
    // An empty $_FILES on a POST usually means the request exceeded post_max_size.
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        fail('Seleziona un’immagine (massimo ' . format_mb($limit) . ').');
    }
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $f['size'] > $limit) {
        fail('L’immagine supera il limite di ' . format_mb($limit) . '.');
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        fail('Caricamento non riuscito (errore ' . (int) $f['error'] . '). Riprova.', 500);
    }
    $mime = new finfo(FILEINFO_MIME_TYPE)->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !getimagesize($f['tmp_name'])) {
        fail('Formato immagine non valido: usa JPG, PNG o WebP.');
    }
    // Older clients may send unprocessed originals. Reject common metadata
    // segments rather than publishing them or relying on a server image codec.
    $bytes = file_get_contents($f['tmp_name']);
    $pattern = $mime === 'image/jpeg' ? '~\xff[\xe1\xed\xfe]~' : '~EXIF|XMP |eXIf|iTXt|tEXt|zTXt~';
    if ($bytes === false || preg_match($pattern, $bytes) !== 0) {
        fail('Immagine con metadati. Esporta una copia senza metadati e riprova.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], dirname(__DIR__, 2) . '/uploads/' . $name)) {
        fail('Caricamento non riuscito.', 500);
    }
    $url = '/uploads/' . $name;
    // The browser sends a tiny copy to show, blurred, while the image loads. It is optional.
    respond(['url' => $url, 'placeholder' => store_placeholder($url, $_POST['placeholder'] ?? null)]);
}

/** Adds the missing placeholder of an upload made before placeholders existed. */
function handle_placeholder(PDO $db, array $c, $input): never
{
    $url = $input['url'] ?? '';
    if (!is_string($url) || !preg_match(UPLOAD_URL, $url) || !is_file(dirname(__DIR__, 2) . $url)) {
        fail('Immagine non trovata.', 404);
    }
    $placeholder = is_file(placeholder_path($url))
        ? image_placeholders([$url])[$url] ?? null
        : store_placeholder($url, $input['placeholder'] ?? null);
    if (!$placeholder) {
        fail('Anteprima non valida.');
    }
    respond(['placeholder' => $placeholder]);
}
