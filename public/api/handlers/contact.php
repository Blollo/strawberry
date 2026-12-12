<?php
declare(strict_types = 1);

function handle_contact(PDO $db,  array $c,  $input): never {
    rate($db, 'contact', 5);
    
    $email = $input['email'] ?? '';
    $message = trim($input['message'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($message) < 10 || strlen($message) > 10000) {
        fail('Inserisci email e messaggio validi.');
    }

    if (!empty($input['website'])) {
        respond(['ok' => true]);
    }
    
    try {
        send_email($c, $c['contact_to'] ?? '', 'Messaggio dal portfolio', "Da: $email\n\n$message", $email);
    } 
    catch (Throwable $e) {
        error_log('Contact email: ' . $e->getMessage());
        fail('Invio non riuscito. Riprova più tardi.', 502);
    }
    
    respond(['ok' => true]);
}
