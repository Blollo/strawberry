<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/chat_tools.php';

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

function chat_context(mixed $page): array
{
    $section = match ($page) {
        'home' => 'Home',
        'books' => 'Libri',
        'book-category' => 'Categoria di libri',
        'book' => 'Scheda di un libro',
        'read' => 'Lettura di un capitolo',
        'photos' => 'Foto',
        'photo-category' => 'Categoria di foto',
        'about' => 'Chi sono',
        'contact' => 'Contatti',
        'admin' => 'Area riservata',
        default => 'Non specificata'
    };
    $guide = @file_get_contents(dirname(__DIR__, 3) . '/config/chat-guide.md');
    if ($guide === false || trim($guide) === '') {
        throw new RuntimeException('Chat guide unavailable.');
    }
    return ['role' => 'system', 'content' => trim($guide) . "\n\nPagina attuale: " . $section];
}

/** Ignore Markdown, punctuation and case while preserving short UI labels. */
function chat_copies_context(string $reply, string $context): bool
{
    $window = 16;
    $words = static function (string $text): array {
        $text = strtr($text, ['À' => 'à', 'È' => 'è', 'É' => 'é', 'Ì' => 'ì', 'Ò' => 'ò', 'Ù' => 'ù']);
        return preg_split('/[^\p{L}\p{N}]+/u', strtolower($text), -1, PREG_SPLIT_NO_EMPTY);
    };
    $answer = $words($reply);
    if (count($answer) < $window) {
        return false;
    }
    $source = ' ' . implode(' ', $words($context)) . ' ';
    $last = count($answer) - $window;
    for ($i = 0; $i <= $last; $i++) {
        $phrase = implode(' ', array_slice($answer, $i, $window));
        if (str_contains($source, ' ' . $phrase . ' ')) {
            return true;
        }
    }
    return false;
}

function chat_completion(array $ai, array $messages): ?array
{
    $request = curl_init(rtrim($ai['base_url'], '/') . '/chat/completions');
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $ai['api_key']],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => $ai['model'],
            'messages' => $messages,
            'tools' => chat_tools(),
            'tool_choice' => 'auto',
            'max_tokens' => 1000,
            'stream' => false
        ], JSON_THROW_ON_ERROR)
    ]);
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    return $status === 200 && is_string($body) ? json_decode($body, true)['choices'][0] ?? null : null;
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
    $context = chat_context($input['page'] ?? null);
    array_unshift($messages, $context);
    $choice = chat_completion($ai, $messages);
    $message = $choice['message'] ?? null;
    if (!empty($message['tool_calls'])) {
        $proposal = ($choice['finish_reason'] ?? null) === 'tool_calls'
            ? chat_proposal($message['tool_calls'], $context['content'])
            : null;
        if ($proposal === null) {
            respond([
                'reply' => 'Non posso preparare questa modifica. Prova a indicare una sola operazione e i nomi esatti.'
            ]);
        }
        respond(['proposal' => $proposal]);
    }
    $reply = $message['content'] ?? null;
    if (!is_string($reply) || trim($reply) === '') {
        fail('L’assistente non ha risposto. Riprova tra poco.', 502);
    }
    if (chat_copies_context($reply, $context['content'])) {
        respond(['reply' => 'Posso guidarti passo per passo. Quale operazione vuoi fare sul sito?']);
    }
    respond(['reply' => trim($reply)]);
}
