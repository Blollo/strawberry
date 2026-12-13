<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit();
}
require __DIR__ . '/../public/api/lib/configuration.php';
$config = load_private_config();
$email = $argv[1] ?? '';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/create-user.php email@example.com\n");
    exit(1);
}
fwrite(STDOUT, 'Password (at least 12 characters): ');
$password = rtrim(fgets(STDIN), "\r\n");
if (strlen($password) < 12) {
    fwrite(STDERR, "Password too short.\n");
    exit(1);
}
$db = new PDO($config['dsn'], $config['user'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->prepare('INSERT INTO users(email,password_hash) VALUES (?,?)')->execute([
    $email,
    password_hash($password, PASSWORD_DEFAULT)
]);
echo "Account created.\n";
