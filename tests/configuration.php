<?php

declare(strict_types=1);

require __DIR__ . '/../public/api/lib/configuration.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rejects(string $path, string $message): void
{
    putenv('APP_CONFIG_FILE=' . $path);
    try {
        load_private_config();
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), $message), 'Unexpected error: ' . $e->getMessage());
        return;
    }
    throw new RuntimeException('Expected config rejection.');
}

$temp = tempnam(sys_get_temp_dir(), 'private-config-');
$previous = getenv('APP_CONFIG_FILE');
$documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
try {
    file_put_contents($temp, '<?php return ["test" => "private"];');
    putenv('APP_CONFIG_FILE=' . $temp);
    check(load_private_config() === ['test' => 'private'], 'Private configuration did not load.');
    rejects('relative/config.php', 'absolute path');
    rejects($temp . '.missing', 'missing');
    rejects(__DIR__ . '/../public/api/index.php', 'outside the web root');
    $_SERVER['DOCUMENT_ROOT'] = dirname(realpath($temp));
    rejects($temp, 'outside the web root');
    unset($_SERVER['DOCUMENT_ROOT']);
    file_put_contents($temp, '<?php return "invalid";');
    rejects($temp, 'return an array');
    echo "Private configuration checks passed.\n";
} finally {
    unlink($temp);
    putenv($previous === false ? 'APP_CONFIG_FILE' : 'APP_CONFIG_FILE=' . $previous);
    if ($documentRoot !== null) {
        $_SERVER['DOCUMENT_ROOT'] = $documentRoot;
    }
}

// Isolated hosting tree: exercise automatic fallback without touching real secrets.
$root = sys_get_temp_dir() . '/shared-config-' . bin2hex(random_bytes(6));
mkdir($root . '/public/api/lib', 0o700, true);
mkdir($root . '/public/config', 0o700, true);
mkdir($root . '/config', 0o700, true);
$loader = file_get_contents(__DIR__ . '/../public/api/lib/configuration.php');
$loader = str_replace(
    'declare(strict_types=1);',
    'declare(strict_types=1); namespace HostingFixture; use RuntimeException;',
    $loader
);
file_put_contents($root . '/public/api/lib/configuration.php', $loader);
require $root . '/public/api/lib/configuration.php';
try {
    putenv('APP_CONFIG_FILE');
    $_SERVER['DOCUMENT_ROOT'] = $root . '/public';
    file_put_contents($root . '/public/config/config.php', '<?php return ["test" => "shared"];');
    foreach ([null, 'Require all granted'] as $rule) {
        if ($rule !== null) {
            file_put_contents($root . '/public/config/.htaccess', $rule);
        }
        $rejected = false;
        try {
            HostingFixture\load_private_config();
        } catch (RuntimeException $e) {
            $rejected = true;
        }
        check($rejected, 'Unprotected shared configuration was accepted.');
    }
    copy(__DIR__ . '/../public/config/.htaccess', $root . '/public/config/.htaccess');
    check(
        HostingFixture\load_private_config() === ['test' => 'shared'],
        'Protected shared configuration did not load.'
    );
    file_put_contents($root . '/config/config.php', '<?php return ["test" => "private"];');
    check(
        HostingFixture\load_private_config() === ['test' => 'private'],
        'Private configuration must take precedence.'
    );
    putenv('APP_CONFIG_FILE=' . $root . '/public/config/config.php');
    check(
        HostingFixture\load_private_config() === ['test' => 'shared'],
        'Explicit protected configuration did not load.'
    );
    $private = $root . '/config/config.php';
    $envFile = $root . '/config/.env';
    copy(__DIR__ . '/../config/config.example.php', $private);
    rejects($private, 'backend .env');
    $template = file_get_contents(__DIR__ . '/../config/.env.example');
    $password = 'a;#b${HOME} c';
    file_put_contents($envFile, str_replace('DB_PASSWORD=""', 'DB_PASSWORD="' . $password . '"', $template));
    $settings = load_private_config();
    check(hash_equals($password, $settings['password']), 'Password changed during parsing.');
    check(str_contains($settings['dsn'], ';charset=utf8mb4'), 'DSN truncated.');
    check($settings['smtp']['port'] === 465, 'Expected integer SMTP port.');
    file_put_contents($envFile, str_replace('465', '65536', $template));
    rejects($private, 'SMTP_PORT');
    file_put_contents($envFile, 'SMTP_PORT=465');
    rejects($private, 'SITE_URL');
    echo "Backend environment checks passed.\n";
    echo "Shared hosting configuration checks passed.\n";
} finally {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getPathname());
        } else {
            unlink($file->getPathname());
        }
    }
    rmdir($root);
    putenv($previous === false ? 'APP_CONFIG_FILE' : 'APP_CONFIG_FILE=' . $previous);
    if ($documentRoot !== null) {
        $_SERVER['DOCUMENT_ROOT'] = $documentRoot;
    } else {
        unset($_SERVER['DOCUMENT_ROOT']);
    }
}
