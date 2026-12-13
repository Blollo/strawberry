<?php

declare(strict_types=1);

/** Prefer private storage; support a web-denied config directory on shared hosting. */
function load_private_config(): array
{
    $webRoot = dirname(__DIR__, 2);
    $privatePath = dirname(__DIR__, 3) . '/config/config.php';
    $sharedPath = $webRoot . '/config/config.php';
    $override = getenv('APP_CONFIG_FILE');
    if ($override !== false && $override !== '') {
        $path = $override;
    } else {
        $path = is_file($privatePath) ? $privatePath : $sharedPath;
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
    $config = require $file;
    if (!is_array($config)) {
        throw new RuntimeException('Private API configuration must return an array.');
    }
    return $config;
}
