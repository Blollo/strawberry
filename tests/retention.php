<?php

declare(strict_types=1);

require __DIR__ . '/../public/api/lib/retention.php';

$db = new class('sqlite::memory:') extends PDO {
    public function exec(string $statement): int|false
    {
        return parent::exec(str_replace(
            ['DATE_SUB(NOW(), INTERVAL 15 MINUTE)', 'NOW()'],
            ["'2026-01-01 11:45:00'", "'2026-01-01 12:00:00'"],
            $statement
        ));
    }
};
$db->exec('CREATE TABLE attempts (created_at TEXT); CREATE TABLE password_resets (expires_at TEXT)');
$db->exec("INSERT INTO attempts VALUES ('2026-01-01 11:44:00'), ('2026-01-01 11:45:00'), ('2026-01-01 11:45:01')");
$db->exec(
    "INSERT INTO password_resets VALUES ('2026-01-01 11:59:59'), ('2026-01-01 12:00:00'), ('2026-01-01 12:00:01')"
);
purge_expired_records($db);
purge_expired_records($db);
if (
    $db->query('SELECT created_at FROM attempts')->fetchAll(PDO::FETCH_COLUMN) !== ['2026-01-01 11:45:01']
    || $db->query('SELECT expires_at FROM password_resets')->fetchAll(PDO::FETCH_COLUMN) !== ['2026-01-01 12:00:01']
) {
    throw new RuntimeException('Unexpected retention boundary.');
}
echo "PASS: retention cutoffs and idempotence.\n";
