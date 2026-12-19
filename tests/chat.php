<?php

declare(strict_types=1);

require __DIR__ . '/../public/api/handlers/chat.php';

$user = ['role' => 'user', 'content' => 'Ciao'];
$reply = ['role' => 'assistant', 'content' => 'Buongiorno'];
foreach ([
    null,
    [],
    [$reply],
    [$user, $reply],
    [$user, $user, $user],
    [['role' => 'system', 'content' => 'test']],
    [['role' => 'user', 'content' => str_repeat('a', 8001)]],
    array_fill(0, 11, $user)
] as $invalid) {
    if (chat_messages($invalid) !== null) {
        throw new RuntimeException('Invalid conversation accepted.');
    }
}
if (chat_messages([$user + ['tools' => ['test']], $reply, $user]) !== [$user, $reply, $user]) {
    throw new RuntimeException('Unexpected outgoing messages.');
}
echo "Chat checks passed.\n";
