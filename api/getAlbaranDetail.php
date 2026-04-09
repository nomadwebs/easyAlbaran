<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requireAuth();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'ID inválido'], 422);
}

$pdo = getPdo($config);

$headerStmt = $pdo->prepare('SELECT * FROM albaran_headers WHERE id = :id');
$headerStmt->execute([':id' => $id]);
$header = $headerStmt->fetch();

if (!$header) {
    jsonResponse(['success' => false, 'message' => 'Albarán no encontrado'], 404);
}

$lineStmt = $pdo->prepare('SELECT * FROM albaran_lines WHERE header_id = :id ORDER BY id ASC');
$lineStmt->execute([':id' => $id]);
$lines = $lineStmt->fetchAll();

jsonResponse(['success' => true, 'data' => ['header' => $header, 'lines' => $lines]]);
