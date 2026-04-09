<?php

declare(strict_types=1);

session_start();

$config = require __DIR__ . '/../../config.php';

function jsonResponse(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function requirePostMethod(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
}

function requireAuth(): void
{
    if (empty($_SESSION['authenticated'])) {
        jsonResponse(['success' => false, 'message' => 'No autorizado'], 401);
    }
}

function getPdo(array $config): PDO
{
    $db = $config['db'];
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);

    try {
        return new PDO($dsn, $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $exception) {
        jsonResponse(['success' => false, 'message' => 'Error de conexión a la base de datos', 'error' => $exception->getMessage()], 500);
    }
}
