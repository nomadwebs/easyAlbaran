<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();
requireAuth();

$body = readJsonBody();
$text = static fn ($value): ?string => ($value = trim((string) ($value ?? ''))) === '' ? null : $value;

$id = (int) ($body['id'] ?? 0);
$params = [
    ':name' => $text($body['name'] ?? null),
    ':tax_id' => $text($body['tax_id'] ?? null),
    ':address' => $text($body['address'] ?? null),
    ':email' => $text($body['email'] ?? null),
    ':phone' => $text($body['phone'] ?? null),
];

if ($params[':name'] === null) {
    jsonResponse(['success' => false, 'message' => 'El nombre del cliente es obligatorio'], 422);
}
if ($params[':email'] !== null && !filter_var($params[':email'], FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'El email del cliente no es válido'], 422);
}

$pdo = getPdo($config);

if ($id > 0) {
    $stmt = $pdo->prepare(
        'UPDATE clients SET name = :name, tax_id = :tax_id, address = :address, email = :email, phone = :phone WHERE id = :id'
    );
    $stmt->execute($params + [':id' => $id]);
} else {
    $stmt = $pdo->prepare(
        'INSERT INTO clients (name, tax_id, address, email, phone) VALUES (:name, :tax_id, :address, :email, :phone)'
    );
    $stmt->execute($params);
    $id = (int) $pdo->lastInsertId();
}

jsonResponse(['success' => true, 'message' => 'Cliente guardado', 'data' => ['id' => $id]]);
