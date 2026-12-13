<?php

declare(strict_types=1);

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
