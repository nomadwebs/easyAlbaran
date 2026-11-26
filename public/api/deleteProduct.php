<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();
requireAuth();

$id = (int) (readJsonBody()['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'ID inválido'], 422);
}

getPdo($config)->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);

jsonResponse(['success' => true, 'message' => 'Producto eliminado']);
