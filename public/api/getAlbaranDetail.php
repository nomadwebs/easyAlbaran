<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_repository.php';

requireAuth();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'ID inválido'], 422);
}

$albaran = fetchAlbaran(getPdo($config), $id);

if ($albaran === null) {
    jsonResponse(['success' => false, 'message' => 'Albarán no encontrado'], 404);
}

jsonResponse(['success' => true, 'data' => $albaran]);
