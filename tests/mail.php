<?php

declare(strict_types=1);

require __DIR__ . '/../public/api/lib/mail.php';
function rejects(callable $run, string $expected): void
{
    try {
        $run();
    } catch (RuntimeException $e) {
        if (str_contains($e->getMessage(), $expected)) {
            return;
        }
        throw $e;
    }
    throw new RuntimeException('Expected rejection: ' . $expected);
}

foreach (["user@domain.test\r\nBcc: other@domain.test", 'you@example.com', ''] as $address) {
    rejects(fn() => mail_address($address), 'invalid or placeholder');
}
$c = ['mail_from' => 'sender@domain.test', 'mail_transport' => 'smtp'];
rejects(fn() => send_email($c, 'recipient@domain.test', 'Test', 'Body'), 'SMTP requires');
$legacy = ['mail_from' => 'sender@domain.test'];
rejects(fn() => send_email($legacy, 'recipient@domain.test', 'Test', 'Body'), 'SMTP requires');
$c['smtp'] = [
    'host' => 'smtp.domain.test',
    'port' => 587,
    'security' => 'none',
    'username' => 'user',
    'password' => 'secret'
];
rejects(fn() => send_email($c, 'recipient@domain.test', 'Test', 'Body'), 'SMTP requires');
$c['smtp']['security'] = 'tls';
$c['smtp']['host'] = 'host/path';
rejects(fn() => send_email($c, 'recipient@domain.test', 'Test', 'Body'), 'SMTP requires');
$c['mail_transport'] = 'unknown';
rejects(fn() => send_email($c, 'recipient@domain.test', 'Test', 'Body'), 'Unknown mail transport');
echo "PASS: placeholder/injection rejection and SMTP configuration validation.\n";
