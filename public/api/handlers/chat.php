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

function chat_context(mixed $page, string $guidePath): array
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
    $guide = @file_get_contents($guidePath);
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
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $ai['api_key'],
            'X-Proxy-Key: ' . $ai['proxy_key']
        ],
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
    if ($body === false) {
        $code = curl_errno($request);
        $phase = match (true) {
            $code === 6 => 'DNS',
            curl_getinfo($request, CURLINFO_CONNECT_TIME) <= 0 => 'connect',
            curl_getinfo($request, CURLINFO_APPCONNECT_TIME) <= 0 => 'TLS',
            default => 'response'
        };
        $ms = (int) round(curl_getinfo($request, CURLINFO_TOTAL_TIME) * 1000);
        $port = parse_url($ai['base_url'], PHP_URL_PORT) ?? 443;
        error_log("Chat AI: cURL {$code} (" . curl_strerror($code) . "), phase={$phase} port={$port} elapsed={$ms}ms");
        return null;
    }
    return chat_response($status, $body);
}

/** Only log known labels. Provider messages can contain prompts or credentials. */
function chat_response(int $status, string $body): ?array
{
    $data = json_decode($body, true);
    if ($status !== 200 || isset($data['error'])) {
        $param = $data['error']['param'] ?? null;
        $fields = ['model', 'messages', 'tools', 'tool_choice', 'max_tokens', 'stream'];
        $detail = in_array($param, $fields, true) ? " param={$param}" : '';
        error_log("Chat AI: provider error HTTP {$status}{$detail}");
        return null;
    }
    $choice = $data['choices'][0] ?? null;
    if (!is_array($choice) || !is_array($choice['message'] ?? null)) {
        error_log(
            json_last_error() === JSON_ERROR_NONE ? 'Chat AI: missing choice or message' : 'Chat AI: invalid JSON'
        );
        return null;
    }
    $message = $choice['message'];
    $text = $message['content'] ?? null;
    if (empty($message['tool_calls']) && (!is_string($text) || trim($text) === '')) {
        $reason = $choice['finish_reason'] ?? null;
        $known = ['stop', 'length', 'content_filter', 'tool_calls', 'function_call'];
        $finish = in_array($reason, $known, true) ? $reason : 'unknown';
        error_log("Chat AI: empty reply finish_reason={$finish}");
        return null;
    }
    return $choice;
}

function handle_chat(PDO $db, array $config, array $input): never
{
    $messages = chat_messages($input['messages'] ?? null);
    if ($messages === null) {
        fail('Messaggi non validi o troppo lunghi. Prova con una domanda più breve.');
    }
    $ai = $config['ai'] ?? [];
    if (
        empty($ai['api_key'])
        || empty($ai['proxy_key'])
        || empty($ai['model'])
        || !str_starts_with($ai['base_url'] ?? '', 'https://')
    ) {
        fail('Configura la chat nel file .env del backend.', 503);
    }
    rate($db, 'chat', 30);
    session_write_close();
    $context = chat_context($input['page'] ?? null, $config['chat_guide_path']);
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
