<?php

declare(strict_types=1);

function chat_messages(mixed $messages): ?array
{
    if (!is_array($messages) || !array_is_list($messages) || count($messages) > 9 || (count($messages) % 2) !== 1) {
        return null;
    }
    $result = [];
    $bytes = 0;
    foreach ($messages as $i => $message) {
        $role = ($i % 2) === 0 ? 'user' : 'assistant';
        $text = $message['content'] ?? null;
        if (!is_string($text) || trim($text) === '' || ($message['role'] ?? null) !== $role) {
            return null;
        }
        $bytes += strlen($text);
        if ($bytes > 24000 || $role === 'user' && strlen($text) > 8000) {
            return null;
        }
        $result[] = ['role' => $role, 'content' => trim($text)];
    }
    return $result;
}

function handle_chat(PDO $db, array $config, array $input): never
{
    $messages = chat_messages($input['messages'] ?? null);
    if ($messages === null) {
        fail('Messaggi non validi o troppo lunghi. Prova con una domanda più breve.');
    }
    $ai = $config['ai'] ?? [];
    if (empty($ai['api_key']) || empty($ai['model']) || !str_starts_with($ai['base_url'] ?? '', 'https://')) {
        fail('Configura la chat nel file .env del backend.', 503);
    }
    rate($db, 'chat', 30);
    session_write_close();
    $request = curl_init(rtrim($ai['base_url'], '/') . '/chat/completions');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $ai['api_key']],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => $ai['model'],
            'messages' => $messages,
            'max_tokens' => 1000,
            'stream' => false
        ], JSON_THROW_ON_ERROR)
    ]);
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    $reply = is_string($body) ? json_decode($body, true)['choices'][0]['message']['content'] ?? null : null;
    if ($status !== 200 || !is_string($reply) || trim($reply) === '') {
        fail('L’assistente non ha risposto. Riprova tra poco.', 502);
    }
    respond(['reply' => trim($reply)]);
}
