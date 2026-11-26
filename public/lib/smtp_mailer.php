<?php

declare(strict_types=1);

/** @param array<string,mixed> $smtp */
function smtpIsConfigured(array $smtp): bool
{
    return trim((string) ($smtp['host'] ?? '')) !== ''
        && trim((string) ($smtp['password'] ?? '')) !== ''
        && !str_contains((string) $smtp['host'], 'example.com');
}

/**
 * Envía un email HTML con adjuntos opcionales.
 *
 * @param array<string,mixed> $smtp
 * @param array<int,array{filename: string, content: string, mime: string}> $attachments
 */
function smtpSend(array $smtp, string $to, string $subject, string $htmlBody, array $attachments = []): void
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('El email de destino no es válido');
    }

    $secure = (string) ($smtp['secure'] ?? '');
    $verifyPeer = (bool) ($smtp['verify_peer'] ?? true);
    $context = stream_context_create(['ssl' => [
        'verify_peer' => $verifyPeer,
        'verify_peer_name' => $verifyPeer,
    ]]);

    $remote = sprintf('%s%s:%d', $secure === 'ssl' ? 'ssl://' : 'tcp://', $smtp['host'], (int) $smtp['port']);
    $socket = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $context);

    if (!$socket) {
        throw new RuntimeException("No se pudo conectar al servidor SMTP: {$errstr} ({$errno})");
    }

    stream_set_timeout($socket, 20);

    $fromEmail = (string) $smtp['from_email'];
    $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);

    smtpExpect($socket, [220]);
    smtpCommand($socket, 'EHLO ' . $domain, [250]);

    if ($secure === 'tls') {
        smtpCommand($socket, 'STARTTLS', [220]);
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('No se pudo establecer canal TLS con SMTP');
        }
        smtpCommand($socket, 'EHLO ' . $domain, [250]);
    }

    smtpCommand($socket, 'AUTH LOGIN', [334]);
    smtpCommand($socket, base64_encode((string) $smtp['username']), [334]);
    smtpCommand($socket, base64_encode((string) $smtp['password']), [235]);

    smtpCommand($socket, 'MAIL FROM:<' . $fromEmail . '>', [250]);
    smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtpCommand($socket, 'DATA', [354]);

    $boundary = 'b' . bin2hex(random_bytes(12));
    $headers = [
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
        'From: ' . mb_encode_mimeheader((string) $smtp['from_name']) . ' <' . $fromEmail . '>',
        'To: <' . $to . '>',
        'Subject: ' . mb_encode_mimeheader($subject),
        ...(filter_var($smtp['reply_to'] ?? '', FILTER_VALIDATE_EMAIL) ? ['Reply-To: <' . $smtp['reply_to'] . '>'] : []),
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="' . $boundary . '"',
    ];

    $parts = [
        "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($htmlBody)),
    ];

    foreach ($attachments as $attachment) {
        $filename = str_replace(['"', "\r", "\n"], '', $attachment['filename']);
        $parts[] = "--{$boundary}\r\n"
            . "Content-Type: {$attachment['mime']}; name=\"{$filename}\"\r\n"
            . "Content-Transfer-Encoding: base64\r\n"
            . "Content-Disposition: attachment; filename=\"{$filename}\"\r\n\r\n"
            . chunk_split(base64_encode($attachment['content']));
    }

    $message = implode("\r\n", $headers) . "\r\n\r\n" . implode('', $parts) . "--{$boundary}--\r\n";
    // Dot-stuffing (RFC 5321): una línea que empieza por "." cerraría el mensaje antes de tiempo.
    $message = preg_replace('/^\./m', '..', $message);

    smtpCommand($socket, $message . '.', [250]);
    smtpCommand($socket, 'QUIT', [221]);
    fclose($socket);
}

/** @param resource $socket */
function smtpCommand($socket, string $command, array $expectedCodes): void
{
    fwrite($socket, $command . "\r\n");
    smtpExpect($socket, $expectedCodes);
}

/** @param resource $socket */
function smtpExpect($socket, array $expectedCodes): void
{
    $response = smtpRead($socket);
    $code = (int) substr($response, 0, 3);

    if (!in_array($code, $expectedCodes, true)) {
        throw new RuntimeException('Respuesta SMTP inesperada: ' . trim($response));
    }
}

/** @param resource $socket */
function smtpRead($socket): string
{
    $result = '';

    while (($line = fgets($socket, 512)) !== false) {
        $result .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }

    return $result;
}
