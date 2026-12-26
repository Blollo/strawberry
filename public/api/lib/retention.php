<?php

declare(strict_types=1);

// Use the same database clock and cutoffs as rate() and handle_reset().
function purge_expired_records(PDO $db): void
{
    $db->exec('DELETE FROM attempts WHERE created_at <= DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
    $db->exec('DELETE FROM password_resets WHERE expires_at <= NOW()');
}
