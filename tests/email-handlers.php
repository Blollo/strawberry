<?php

declare(strict_types=1);

require __DIR__ . '/../public/api/handlers/authentication.php';
require __DIR__ . '/../public/api/handlers/contact.php';
class EmailResponse extends RuntimeException
{
}

function respond(array $data): never
{
    throw new EmailResponse(json_encode($data));
}

function fail(string $message, int $status = 400): never
{
    throw new EmailResponse($message, $status);
}

function rate(PDO $db, string $kind, int $limit): void
{
}

$sent = [];
$reject = false;
function send_email(array $config, string $to, string $subject, string $body, ?string $replyTo = null): void
{
    global $sent, $reject;
    if ($reject) {
        throw new RuntimeException('Simulated transport rejection');
    }
    $sent[] = compact('to', 'subject', 'body', 'replyTo');
}

class EmailDatabase extends PDO
{
    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        return parent::prepare(
            str_replace('DATE_ADD(NOW(), INTERVAL 30 MINUTE)', "datetime('now', '+30 minutes')", $query),
            $options
        );
    }
}

$db = new EmailDatabase('sqlite::memory:');
$db->exec(
    'CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT); CREATE TABLE password_resets (user_id INTEGER, token_hash TEXT, expires_at TEXT);'
);
$db->exec("INSERT INTO users VALUES (1, 'reader@domain.test')");
$config = ['contact_to' => 'owner@domain.test', 'site_url' => 'https://domain.test'];
function invoke(string $handler, array $input): EmailResponse
{
    global $db, $config;
    try {
        $handler($db, $config, $input);
    } catch (EmailResponse $r) {
        return $r;
    }
}

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

check(
    invoke('handle_contact', ['email' => 'reader@domain.test', 'message' => 'A contact message.'])->getCode() === 0,
    'Contact succeeds'
);
check($sent[0]['to'] === $config['contact_to'] && $sent[0]['replyTo'] === 'reader@domain.test', 'Contact routing');
$known = invoke('handle_forgot', ['email' => 'reader@domain.test']);
check(str_contains($sent[1]['body'], 'https://domain.test/#/reset/'), 'Recovery link');
check((int) $db->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === 1, 'Successful reset token persists');
$reject = true;
check(
    invoke('handle_contact', ['email' => 'reader@domain.test', 'message' => 'A contact message.'])->getCode() === 502,
    'Contact failures surface'
);
$failed = invoke('handle_forgot', ['email' => 'reader@domain.test']);
$unknown = invoke('handle_forgot', ['email' => 'unknown@domain.test']);
check(
    $known->getMessage() === $failed->getMessage() && $failed->getMessage() === $unknown->getMessage(),
    'Do not disclose registered accounts'
);
check((int) $db->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === 1, 'Remove only failed token');
echo "PASS: contact routing/errors, reset links, token cleanup and account privacy.\n";
