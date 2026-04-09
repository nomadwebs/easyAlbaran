<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();

$body = json_decode((string) file_get_contents('php://input'), true);
$username = trim((string) ($body['username'] ?? ''));
$password = trim((string) ($body['password'] ?? ''));

if ($username === '' || $password === '') {
    jsonResponse(['success' => false, 'message' => 'Usuario y contraseña son obligatorios'], 422);
}

if ($username !== $config['auth']['username'] || $password !== $config['auth']['password']) {
    jsonResponse(['success' => false, 'message' => 'Credenciales inválidas'], 401);
}

$_SESSION['authenticated'] = true;
$_SESSION['username'] = $username;

jsonResponse(['success' => true, 'message' => 'Login correcto']);
