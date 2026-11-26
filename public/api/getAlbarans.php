<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requireAuth();

$pdo = getPdo($config);
$stmt = $pdo->query(
    'SELECT h.id, h.albaran_number, h.date, h.client_name, h.client_email, h.lot_number, h.status, h.emailed_at, h.created_at,
            COALESCE(SUM(l.total_peso), 0) AS total_peso,
            COALESCE(SUM(l.total_peso * COALESCE(l.tarifa, 0)), 0) AS total_importe
     FROM albaran_headers h
     LEFT JOIN albaran_lines l ON l.header_id = h.id
     GROUP BY h.id
     ORDER BY h.date DESC, h.id DESC'
);

jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
