<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();
requireAuth();

$id = (int) (readJsonBody()['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'ID inválido'], 422);
}

// Los albaranes guardan una copia de los datos del cliente, así que no se pierden (client_id pasa a NULL).
getPdo($config)->prepare('DELETE FROM clients WHERE id = :id')->execute([':id' => $id]);

jsonResponse(['success' => true, 'message' => 'Cliente eliminado']);
