<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requireAuth();

$stmt = getPdo($config)->query('SELECT id, name, tarifa, description FROM products ORDER BY name ASC');

jsonResponse(['success' => true, 'data' => $stmt->fetchAll()]);
