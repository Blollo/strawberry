<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../public/api/lib/configuration.php';
require __DIR__ . '/../public/api/lib/retention.php';

try {
    $config = load_private_config();
    $db = new PDO($config['dsn'], $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    purge_expired_records($db);
    echo "Pulizia completata.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Pulizia non riuscita (' . $e::class . ").\n");
    exit(1);
}
