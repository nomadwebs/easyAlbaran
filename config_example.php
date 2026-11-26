<?php

declare(strict_types=1);

// En local (XAMPP / php -S) se usa la BD de desarrollo; en el hosting, la de producción.
$isLocal = PHP_SAPI === 'cli'
    || in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1', '::1'], true);

return [
    'db' => $isLocal ? [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'easy_albaran',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ] : [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'bd_produccion',
        'user' => 'usuario_produccion',
        'pass' => 'contraseña_produccion',
        'charset' => 'utf8mb4',
    ],
    'company' => [
        'name' => 'Frutas La Huerta S.L.',
        'tax_id' => 'B12345678',
        'address' => 'Calle Naranjo 45, 46000 Valencia',
        'phone' => '+34 960 000 000',
        'email' => 'administracion@frutaslahuerta.es',
        'logo_url' => 'logo.png' // archivo dentro de public/,
    ],
    // Numeración de albaranes: 0001-26 (correlativo por año de la fecha del albarán).
    // Para empezar un año en un número concreto (p. ej. continuar desde un talonario en papel),
    // añade aquí 'año' => primer número. Los años que no aparezcan empiezan en 1.
    'albaran' => [
        'first_numbers' => [
            // 2026 => 348,
        ],
    ],
    'auth' => [
        'username' => 'admin',
        'password' => 'cambia-esta-contraseña',
    ],
    'smtp' => [
        'host' => 'mail.example.com',
        'port' => 465,
        'secure' => 'ssl', // 'ssl' (puerto 465) o 'tls' (STARTTLS, puerto 587)
        'username' => 'usuario@example.com',
        'password' => '', // vacío = envío de emails desactivado
        'from_email' => 'usuario@example.com',
        'from_name' => 'Frutas La Huerta',
        'reply_to' => '', // opcional: dirección a la que llegan las respuestas
        'verify_peer' => true,
    ],
];
