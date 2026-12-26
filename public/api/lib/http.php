<?php

declare(strict_types=1);

require_once __DIR__ . '/retention.php';

function respond($data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data);
    exit();
}

function fail(string $message, int $status = 400): never
{
    respond(['error' => $message], $status);
}

function rate(PDO $db, string $kind, int $limit): void
{
    purge_expired_records($db);
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $q = $db->prepare(
        'SELECT COUNT(*) FROM attempts WHERE ip=? AND kind=? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
    );
    $q->execute([$ip, $kind]);
    if ($q->fetchColumn() >= $limit) {
        fail('Troppi tentativi. Riprova più tardi.', 429);
    }
    $db->prepare('INSERT INTO attempts(ip,kind) VALUES (?,?)')->execute([$ip, $kind]);
}

/** Check an optional category preview under the same lock used for the reorder. */
function check_category_order(PDO $db, array $input, string $query): void
{
    if (!array_key_exists('expected', $input)) {
        return;
    }
    $rows = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);
    $ids = $input['ids'];
    $current = array_column($rows, 'id');
    sort($ids);
    sort($current);
    if ($rows !== $input['expected'] || $ids !== $current) {
        $db->rollBack();
        fail('Le categorie sono cambiate. Aggiorna la pagina e riprova.', 409);
    }
}
