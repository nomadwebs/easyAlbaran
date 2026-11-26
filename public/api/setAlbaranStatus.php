<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();
requireAuth();

$body = readJsonBody();
$id = (int) ($body['id'] ?? 0);
$status = (string) ($body['status'] ?? '');

if ($id <= 0 || !in_array($status, ['activo', 'anulado'], true)) {
    jsonResponse(['success' => false, 'message' => 'Datos inválidos'], 422);
}

$stmt = getPdo($config)->prepare('UPDATE albaran_headers SET status = :status WHERE id = :id');
$stmt->execute([':status' => $status, ':id' => $id]);

if ($stmt->rowCount() === 0) {
    jsonResponse(['success' => false, 'message' => 'Albarán no encontrado o sin cambios'], 404);
}

jsonResponse(['success' => true, 'message' => $status === 'anulado' ? 'Albarán anulado' : 'Albarán reactivado']);
