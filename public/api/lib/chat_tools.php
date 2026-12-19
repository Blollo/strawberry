<?php

declare(strict_types=1);

function chat_tools(): array
{
    $text = ['type' => 'string', 'maxLength' => 255];
    $definitions = [
        'create_book' => [
            'Proponi un nuovo libro solo su richiesta esplicita. Copia titolo e descrizione senza inventare. Usa stringhe vuote per descrizione e categoria assenti. La copertina si sceglie in anteprima.',
            ['title' => $text, 'description' => ['type' => 'string', 'maxLength' => 4000], 'category' => $text]
        ],
        'move_category' => [
            'Sposta una categoria prima o dopo un’altra nella stessa sezione. Usa i nomi indicati. Se la sezione è incerta usa auto.',
            [
                'section' => ['type' => 'string', 'enum' => ['books', 'photos', 'auto']],
                'category' => $text,
                'position' => ['type' => 'string', 'enum' => ['before', 'after']],
                'target' => $text
            ]
        ]
    ];
    $tools = [];
    foreach ($definitions as $name => [$description, $properties]) {
        $tools[] = [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'parameters' => [
                    'type' => 'object',
                    'properties' => $properties,
                    'required' => array_keys($properties),
                    'additionalProperties' => false
                ]
            ]
        ];
    }
    return $tools;
}

/** Only proposals cross the boundary. The model cannot select an API endpoint or supply record IDs. */
function chat_proposal(mixed $calls, string $context): ?array
{
    if (!is_array($calls) || count($calls) !== 1 || ($calls[0]['type'] ?? null) !== 'function') {
        return null;
    }
    $call = $calls[0]['function'] ?? null;
    if (!is_string($call['arguments'] ?? null)) {
        return null;
    }
    $args = json_decode($call['arguments'], true, 8);
    if (!is_array($args)) {
        return null;
    }
    foreach (chat_tools() as $tool) {
        $definition = $tool['function'];
        if ($definition['name'] !== ($call['name'] ?? null)) {
            continue;
        }
        $fields = $definition['parameters']['properties'];
        if (count($args) !== count($fields)) {
            return null;
        }
        $proposal = ['kind' => $definition['name']];
        foreach ($fields as $key => $rule) {
            if (!is_string($args[$key] ?? null)) {
                return null;
            }
            $value = trim($args[$key]);
            $optional = $proposal['kind'] === 'create_book' && in_array($key, ['description', 'category'], true);
            if (
                !$optional && $value === ''
                || mb_strlen($value) > ($rule['maxLength'] ?? 255)
                || isset($rule['enum']) && !in_array($value, $rule['enum'], true)
                || chat_copies_context($value, $context)
            ) {
                return null;
            }
            $proposal[$key] = $value;
        }
        return $proposal;
    }
    return null;
}
