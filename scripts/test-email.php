<?php

// Run on the deployed PHP host. Sends one diagnostic message to the supplied address.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require __DIR__ . '/../public/api/lib/mail.php';
if ($argc !== 2) {
    fwrite(STDERR, "Usage: php scripts/test-email.php recipient@your-domain.tld\n");
    exit(1);
}
try {
    require __DIR__ . '/../public/api/lib/configuration.php';
    $config = load_private_config();
    send_email(
        $config,
        $argv[1],
        'Verifica email del sito',
        'Messaggio di verifica della configurazione email di giustiriccardo.it.'
    );
    echo "Message accepted by the mail transport. Check the recipient inbox/spam and provider delivery logs.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
