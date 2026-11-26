<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();
requireAuth();

$body = readJsonBody();
$id = (int) ($body['id'] ?? 0);
$name = trim((string) ($body['name'] ?? ''));
$tarifa = trim((string) ($body['tarifa'] ?? ''));
$description = trim((string) ($body['description'] ?? ''));

if ($name === '') {
    jsonResponse(['success' => false, 'message' => 'El nombre del producto es obligatorio'], 422);
}

$params = [
    ':name' => $name,
    ':tarifa' => $tarifa === '' ? null : max(0.0, round((float) $tarifa, 2)),
    ':description' => $description === '' ? null : $description,
];

$pdo = getPdo($config);

if ($id > 0) {
    $stmt = $pdo->prepare('UPDATE products SET name = :name, tarifa = :tarifa, description = :description WHERE id = :id');
    $stmt->execute($params + [':id' => $id]);
} else {
    $stmt = $pdo->prepare('INSERT INTO products (name, tarifa, description) VALUES (:name, :tarifa, :description)');
    $stmt->execute($params);
    $id = (int) $pdo->lastInsertId();
}

jsonResponse(['success' => true, 'message' => 'Producto guardado', 'data' => ['id' => $id]]);
