<?php

declare(strict_types=1);

function mail_address(string $address): string
{
    if (
        !filter_var($address, FILTER_VALIDATE_EMAIL)
        || preg_match('/[\r\n]/', $address)
        || preg_match('/@(?:example\.(?:com|net|org)|localhost)$/i', $address)
    ) {
        throw new RuntimeException('Mail configuration contains an invalid or placeholder address.');
    }
    return $address;
}

// A successful return means accepted by the transport, not inbox delivery.
function send_email(array $config, string $to, string $subject, string $body, ?string $replyTo = null): void
{
    $from = mail_address($config['mail_from'] ?? '');
    $to = mail_address($to);
    if ($replyTo !== null) {
        mail_address($replyTo);
    }
    $headers = [
        'From' => $from,
        'Date' => date(DATE_RFC2822),
        'Message-ID' => '<' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@'), 1) . '>',
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'base64'
    ];
    if ($replyTo !== null) {
        $headers['Reply-To'] = $replyTo;
    }
    $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $body = chunk_split(base64_encode($body), 76, "\r\n");
    // Older configs must explicitly opt in to local mail; never silently use it.
    $transport = $config['mail_transport'] ?? 'smtp';
    if ($transport === 'mail') {
        // Restrict the envelope sender to characters safe in sendmail's -f argument.
        if (!preg_match('/\A[a-zA-Z0-9._+\-]+@[a-zA-Z0-9.\-]+\z/', $from)) {
            throw new RuntimeException('Unsupported envelope sender for PHP mail. Use SMTP.');
        }
        if (!mail($to, $subject, $body, $headers, '-f' . $from)) {
            throw new RuntimeException('PHP mail rejected the message. Configure authenticated SMTP.');
        }
        return;
    }
    if ($transport !== 'smtp') {
        throw new RuntimeException('Unknown mail transport.');
    }
    if (!extension_loaded('curl')) {
        throw new RuntimeException('SMTP requires the PHP curl extension.');
    }
    $smtp = $config['smtp'] ?? [];
    $host = $smtp['host'] ?? '';
    $port = (int) ($smtp['port'] ?? 465);
    $security = $smtp['security'] ?? 'ssl';
    if (
        !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9.\-]*\z/', $host)
        || $port < 1
        || $port > 65535
        || !in_array($security, ['ssl', 'tls'], true)
        || empty($smtp['username'])
        || empty($smtp['password'])
    ) {
        throw new RuntimeException('SMTP requires host, port, ssl/tls security, username and password.');
    }
    $scheme = $security === 'ssl' ? 'smtps' : 'smtp';
    if (!in_array($scheme, curl_version()['protocols'], true)) {
        throw new RuntimeException('PHP curl lacks SMTP support.');
    }
    $headers = ['To' => $to, 'Subject' => $subject] + $headers;
    $message = '';
    foreach ($headers as $name => $value) {
        $message .= "{$name}: {$value}\r\n";
    }
    $message .= "\r\n" . $body;
    $stream = fopen('php://temp', 'w+');
    if ($stream === false) {
        throw new RuntimeException('Cannot prepare email.');
    }
    fwrite($stream, $message);
    rewind($stream);
    $curl = curl_init("{$scheme}://{$host}:{$port}");
    try {
        curl_setopt_array($curl, [
            CURLOPT_USERNAME => $smtp['username'],
            CURLOPT_PASSWORD => $smtp['password'],
            CURLOPT_USE_SSL => CURLUSESSL_ALL,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAIL_FROM => '<' . $from . '>',
            CURLOPT_MAIL_RCPT => ['<' . $to . '>'],
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $stream,
            CURLOPT_INFILESIZE => strlen($message),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_RETURNTRANSFER => true
        ]);
        if (curl_exec($curl) === false) {
            // Do not log the SMTP conversation: it contains credentials and reset links.
            throw new RuntimeException(
                'SMTP delivery failed (curl '
                . curl_errno($curl)
                . ', SMTP '
                . curl_getinfo($curl, CURLINFO_RESPONSE_CODE)
                . ').'
            );
        }
    } finally {
        fclose($stream);
    }
}
