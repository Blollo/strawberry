<?php

declare(strict_types=1);

// Write errors to app-logs/ outside the web root, or else to the web-denied app-logs/ inside it (like config/).
// PHP keeps its default log if neither is writable.
foreach ([dirname(__DIR__, 2) . '/app-logs', dirname(__DIR__) . '/app-logs'] as $logDir) {
    if (!(is_dir($logDir) && is_writable($logDir))) {
        continue;
    }

    ini_set('error_log', $logDir . '/php-error.log');
    break;
}

require __DIR__ . '/lib/http.php';
require __DIR__ . '/lib/configuration.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/images.php';
require __DIR__ . '/handlers/authentication.php';
require __DIR__ . '/handlers/content.php';
require __DIR__ . '/handlers/contact.php';
require __DIR__ . '/handlers/chat.php';
require __DIR__ . '/handlers/upload.php';
require __DIR__ . '/handlers/photos.php';
require __DIR__ . '/handlers/book_categories.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Strict',
    'path' => '/'
]);
$action = $_GET['action'] ?? 'content';
$method = $_SERVER['REQUEST_METHOD'];
// A public read only resumes an existing session. The CSRF request starts one on demand.
if (isset($_COOKIE[session_name()]) || $method === 'GET' && $action === 'session') {
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

$configSource = 'unknown';
try {
    $c = load_private_config($configSource);
} catch (Throwable $e) {
    error_log("API configuration [{$configSource}]: " . config_failure_reason($e));
    fail('Il servizio deve essere configurato.', 503);
}

try {
    $db = new PDO($c['dsn'], $c['user'], $c['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

    if (isset($_SESSION['user']) && (time() - ($_SESSION['last_activity'] ?? 0)) > 3600) {
        unset($_SESSION['user']);
    }
    if (isset($_SESSION['user'])) {
        $_SESSION['last_activity'] = time();
    }
    if ($method === 'GET' && in_array($action, ['status', 'session'], true)) {
        respond([
            'authenticated' => isset($_SESSION['user']),
            'csrf' => $_SESSION['csrf'] ?? null,
            'uploadLimit' => upload_limit()
        ]);
    }
    if (
        $method === 'POST'
        && (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))
    ) {
        fail('Sessione scaduta. Ricarica la pagina.', 403);
    }
    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    $publicActions = [
        'login' => 'handle_login',
        'forgot' => 'handle_forgot',
        'reset' => 'handle_reset',
        'contact' => 'handle_contact'
    ];
    if ($method === 'POST' && isset($publicActions[$action])) {
        $publicActions[$action]($db, $c, $input);
    }
    if ($method === 'GET' && $action === 'content') {
        handle_content($db, $c, $input);
    }

    if (!isset($_SESSION['user'])) {
        fail('Accesso richiesto.', 401);
    }
    if ($method !== 'POST') {
        fail('Metodo non consentito.', 405);
    }

    $privateActions = [
        'logout' => 'handle_logout',
        'chat' => 'handle_chat',
        'upload' => 'handle_upload',
        'placeholder' => 'handle_placeholder',
        'save' => 'handle_save',
        'book-order' => 'handle_book_order',
        'delete' => 'handle_delete',
        'settings' => 'handle_settings',
        'book-category-save' => 'handle_book_category_save',
        'book-category-delete' => 'handle_book_category_delete',
        'book-category-order' => 'handle_book_category_order',
        'category-save' => 'handle_category_save',
        'category-delete' => 'handle_category_delete',
        'category-order' => 'handle_category_order'
    ];
    if (isset($privateActions[$action])) {
        $privateActions[$action]($db, $c, $input);
    }
    fail('Operazione non trovata.', 404);
} catch (Throwable $e) {
    error_log('API failure: ' . $e::class . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    fail('Servizio temporaneamente non disponibile.', 503);
}
