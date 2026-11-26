<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/smtp_mailer.php';

// Permite al frontend saber si ya hay sesión al recargar la página.
jsonResponse([
    'success' => true,
    'data' => [
        'authenticated' => !empty($_SESSION['authenticated']),
        'username' => $_SESSION['username'] ?? null,
        'company' => [
            'name' => $config['company']['name'],
            'logo_url' => $config['company']['logo_url'],
            'phone' => $config['company']['phone'],
        ],
        'email_enabled' => smtpIsConfigured($config['smtp']),
        'email_reply_to' => $config['smtp']['reply_to'] ?? null,
    ],
]);
