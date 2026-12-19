<?php

declare(strict_types=1);

/** Prefer the protected site config on shared hosting. Keep the parent directory for local development. */
function load_private_config(?string &$source = null): array
{
    $webRoot = dirname(__DIR__, 2);
    $privatePath = dirname(__DIR__, 3) . '/config/config.php';
    $sharedPath = $webRoot . '/config/config.php';
    $override = getenv('APP_CONFIG_FILE');
    if ($override !== false && $override !== '') {
        $source = 'APP_CONFIG_FILE';
        $path = $override;
    } else {
        $path = is_file($sharedPath) ? $sharedPath : $privatePath;
        $source = $path === $privatePath ? 'private' : 'shared';
    }
    if (!str_starts_with($path, '/')) {
        throw new RuntimeException('APP_CONFIG_FILE must be an absolute path.');
    }
    $file = realpath($path);
    if ($file === false || !is_file($file)) {
        throw new RuntimeException('Private API configuration is missing.');
    }
    // This verifies the deployed rule, not Apache's AllowOverride setting.
    // The operator must verify HTTP 403 for a harmless probe before adding secrets.
    $sharedAllowed =
        $file === $sharedPath
        && is_file($webRoot . '/config/.htaccess')
        && trim((string) file_get_contents($webRoot . '/config/.htaccess')) === 'Require all denied';
    $webRoots = [$webRoot, $_SERVER['DOCUMENT_ROOT'] ?? ''];
    foreach ($webRoots as $webRoot) {
        $resolved = $webRoot !== '' ? realpath($webRoot) : false;
        if ($resolved !== false && str_starts_with($file, rtrim($resolved, '/') . '/') && !$sharedAllowed) {
            throw new RuntimeException('API configuration must be outside the web root.');
        }
    }
    if (!is_readable($file)) {
        throw new RuntimeException('API configuration is not readable.');
    }
    $config = require $file;
    if (!is_array($config)) {
        throw new RuntimeException('Private API configuration must return an array.');
    }
    $config['chat_guide_path'] = dirname($file) . '/chat-guide.md';
    return $config;
}

/** Custom config files may throw exceptions containing credentials. */
function config_failure_reason(Throwable $error): string
{
    $message = $error->getMessage();
    $settingPattern =
        '/\AMissing or invalid backend setting (SITE_URL|DB_(DSN|USER|PASSWORD)|CONTACT_TO|'
        . 'MAIL_(FROM|TRANSPORT)|SMTP_(HOST|PORT|SECURITY|USERNAME|PASSWORD))\.\z/';
    if (preg_match($settingPattern, $message) === 1) {
        return $message;
    }
    $functionPattern = '/\ACall to undefined function (parse_ini_file|parse_ini_string|file_get_contents|filter_var)\(\)\z/';
    if (preg_match($functionPattern, $message, $match) === 1) {
        return "PHP function {$match[1]}() is unavailable.";
    }
    // Never log arbitrary messages, file paths or stack traces from private PHP.
    $location = match (basename($error->getFile())) {
        'config.php' => 'config.php',
        'configuration.php' => 'configuration.php',
        default => 'configuration dependency'
    };
    $kind = match (true) {
        $error instanceof ParseError => 'PHP syntax error',
        $error instanceof TypeError => 'TypeError',
        $error instanceof ValueError => 'ValueError',
        $error instanceof Error => 'PHP error',
        default => 'Exception'
    };
    return match ($message) {
        'APP_CONFIG_FILE must be an absolute path.',
        'Private API configuration is missing.',
        'API configuration is not readable.',
        'Private API configuration must return an array.',
        'Invalid SMTP_PORT.'
            => $message,
        'API configuration must be outside the web root.'
            => 'Unsafe config location. Check config/.htaccess and document root.',
        'Missing or invalid backend .env file.' => 'Cannot read or parse .env next to config.php.',
        default => "{$kind} in {$location} on line " . $error->getLine() . '.'
    };
}
