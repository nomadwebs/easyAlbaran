<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requireAuth();

$pdo = getPdo($config);
$stmt = $pdo->query('SELECT id, albaran_number, date, client_name, lot_number, created_at FROM albaran_headers ORDER BY id DESC');
$data = $stmt->fetchAll();

jsonResponse(['success' => true, 'data' => $data]);
