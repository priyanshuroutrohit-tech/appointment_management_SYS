<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/notifications.php';

function smtp_read_response($socket): array
{
    $response = '';
    while (!feof($socket)) {
        $line = fgets($socket, 515);
        if ($line === false) {
            break;
        }
        $response .= $line;
        if (strlen($line) >= 4 && $line[3] !== '-') {
            break;
        }
    }

    preg_match('/^(\d{3})/', $response, $match);

    return [
        'code' => isset($match[1]) ? (int) $match[1] : 0,
        'message' => trim($response),
    ];
}

function smtp_command($socket, string $command, array $expectedCodes): array
{
    if ($command !== '') {
        fwrite($socket, $command . "\r\n");
    }
    $response = smtp_read_response($socket);

    if (!in_array($response['code'], $expectedCodes, true)) {
        return [
            'success' => false,
            'error' => 'SMTP command failed (' . $response['code'] . '): ' . $response['message'],
        ];
    }

    return ['success' => true, 'response' => $response];
}

function send_smtp_email(string $recipient, string $subject, string $message): array
{
    if (SMTP_HOST === '' || SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
        return ['success' => false, 'error' => 'SMTP credentials are not configured.'];
    }

    $host = SMTP_SECURE === 'ssl' ? 'ssl://' . SMTP_HOST : 'tcp://' . SMTP_HOST;
    $socket = @stream_socket_client(
        $host . ':' . SMTP_PORT,
        $errorNumber,
        $errorMessage,
        SMTP_TIMEOUT,
        STREAM_CLIENT_CONNECT
    );

    if (!$socket) {
        return ['success' => false, 'error' => 'SMTP connection failed: ' . $errorMessage];
    }

    stream_set_timeout($socket, SMTP_TIMEOUT);
    $greeting = smtp_read_response($socket);
    if ($greeting['code'] !== 220) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP greeting failed: ' . $greeting['message']];
    }

    $response = smtp_command($socket, 'EHLO medibook.local', [250]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }

    if (SMTP_SECURE === 'tls') {
        $response = smtp_command($socket, 'STARTTLS', [220]);
        if (!$response['success']) {
            fclose($socket);
            return $response;
        }
        if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return ['success' => false, 'error' => 'SMTP TLS negotiation failed.'];
        }
        $response = smtp_command($socket, 'EHLO medibook.local', [250]);
        if (!$response['success']) {
            fclose($socket);
            return $response;
        }
    }

    $response = smtp_command($socket, 'AUTH LOGIN', [334]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }
    $response = smtp_command($socket, base64_encode(SMTP_USERNAME), [334]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }
    $response = smtp_command($socket, base64_encode(SMTP_PASSWORD), [235]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }

    $response = smtp_command($socket, 'MAIL FROM:<' . SMTP_FROM_EMAIL . '>', [250]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }
    $response = smtp_command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }
    $response = smtp_command($socket, 'DATA', [354]);
    if (!$response['success']) {
        fclose($socket);
        return $response;
    }

    $body = str_replace(["\r\n", "\n"], "\r\n", $message);
    $body = preg_replace('/(^|\r\n)\./', '$1..', $body);
    $headers = [
        'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
        'To: ' . $recipient,
        'Subject: ' . $subject,
        'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@medibook.local>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];

    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
    $response = smtp_read_response($socket);
    if ($response['code'] !== 250) {
        fclose($socket);
        return ['success' => false, 'error' => 'SMTP DATA failed (' . $response['code'] . '): ' . $response['message']];
    }

    smtp_command($socket, 'QUIT', [221]);
    fclose($socket);

    return ['success' => true, 'error' => ''];
}

function send_appointment_email(string $recipient, string $subject, string $message): bool
{
    return send_smtp_email($recipient, $subject, $message)['success'];
}
