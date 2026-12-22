<?php

declare(strict_types=1);

if (function_exists('parse_ini_file')) {
    $env = @parse_ini_file(__DIR__ . '/.env', false, INI_SCANNER_RAW);
} else {
    // Some shared hosts disable parse_ini_file but allow parsing local text.
    $contents = @file_get_contents(__DIR__ . '/.env');
    $env = $contents === false ? false : @parse_ini_string($contents, false, INI_SCANNER_RAW);
    unset($contents);
}

if ($env === false) {
    throw new RuntimeException('Missing or invalid backend .env file.');
}

$read = static function (string $key) use ($env): string {
    $value = $env[$key] ?? null;
    if (!is_string($value)) {
        throw new RuntimeException("Missing or invalid backend setting {$key}.");
    }
    return $value;
};

$port = filter_var($read('SMTP_PORT'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535]
]);
if ($port === false) {
    throw new RuntimeException('Invalid SMTP_PORT.');
}

return [
    'ai' => [
        'base_url' => $env['GENESYS_BASE_URL'] ?? '',
        'model' => $env['GENESYS_MODEL'] ?? '',
        'api_key' => $env['GENESYS_API_KEY'] ?? '',
        'proxy_key' => $env['GENESYS_PROXY_KEY'] ?? ''
    ],
    'site_url' => $read('SITE_URL'),
    'dsn' => $read('DB_DSN'),
    'user' => $read('DB_USER'),
    'password' => $read('DB_PASSWORD'),
    'contact_to' => $read('CONTACT_TO'),
    'mail_from' => $read('MAIL_FROM'),
    'mail_transport' => $read('MAIL_TRANSPORT'),
    'smtp' => [
        'host' => $read('SMTP_HOST'),
        'port' => $port,
        'security' => $read('SMTP_SECURITY'),
        'username' => $read('SMTP_USERNAME'),
        'password' => $read('SMTP_PASSWORD')
    ]
];
