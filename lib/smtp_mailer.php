<?php

declare(strict_types=1);

/**
 * @param array<string,mixed> $smtp
 */
function smtpSend(array $smtp, string $to, string $subject, string $htmlBody): void
{
    $remote = sprintf('%s:%d', $smtp['host'], (int) $smtp['port']);
    $socket = stream_socket_client($remote, $errno, $errstr, 20);

    if (!$socket) {
        throw new RuntimeException("No se pudo conectar al servidor SMTP: {$errstr} ({$errno})");
    }

    stream_set_timeout($socket, 20);

    smtpRead($socket);
    smtpCommand($socket, 'EHLO localhost', [250]);

    if (($smtp['secure'] ?? '') === 'tls') {
        smtpCommand($socket, 'STARTTLS', [220]);
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('No se pudo establecer canal TLS con SMTP');
        }
        smtpCommand($socket, 'EHLO localhost', [250]);
    }

    smtpCommand($socket, 'AUTH LOGIN', [334]);
    smtpCommand($socket, base64_encode((string) $smtp['username']), [334]);
    smtpCommand($socket, base64_encode((string) $smtp['password']), [235]);

    smtpCommand($socket, 'MAIL FROM:<' . $smtp['from_email'] . '>', [250]);
    smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251]);
    smtpCommand($socket, 'DATA', [354]);

    $headers = [
        'From: ' . mb_encode_mimeheader((string) $smtp['from_name']) . ' <' . $smtp['from_email'] . '>',
        'To: <' . $to . '>',
        'Subject: ' . mb_encode_mimeheader($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
    ];

    $data = implode("\r\n", $headers) . "\r\n\r\n" . $htmlBody . "\r\n.";
    smtpCommand($socket, $data, [250]);

    smtpCommand($socket, 'QUIT', [221]);
    fclose($socket);
}

/** @param resource $socket */
function smtpCommand($socket, string $command, array $expectedCodes): void
{
    fwrite($socket, $command . "\r\n");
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
