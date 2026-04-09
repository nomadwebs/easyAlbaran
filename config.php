<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'easy_albaran',
        'user' => 'root',
        'pass' => 'root',
        'charset' => 'utf8mb4',
    ],
    'company' => [
        'name' => 'Frutas La Huerta S.L.',
        'tax_id' => 'B12345678',
        'address' => 'Calle Naranjo 45, 46000 Valencia',
        'phone' => '+34 960 000 000',
        'email' => 'administracion@frutaslahuerta.es',
        'logo_url' => 'https://dummyimage.com/180x60/22c55e/ffffff.png&text=Frutas+La+Huerta',
    ],
    'auth' => [
        'username' => 'admin',
        'password' => 'frutas123',
    ],
    'smtp' => [
        'host' => 'smtp.example.com',
        'port' => 587,
        'username' => 'smtp_user@example.com',
        'password' => 'smtp_password',
        'from_email' => 'no-reply@frutaslahuerta.es',
        'from_name' => 'Frutas La Huerta',
        'secure' => 'tls',
    ],
];
