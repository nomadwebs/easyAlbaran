<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_pdf_template.php';

requireAuth();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(422);
    echo 'ID inválido';
    exit;
}

$pdo = getPdo($config);
$headerStmt = $pdo->prepare('SELECT * FROM albaran_headers WHERE id = :id');
$headerStmt->execute([':id' => $id]);
$header = $headerStmt->fetch();

if (!$header) {
    http_response_code(404);
    echo 'No encontrado';
    exit;
}

$lineStmt = $pdo->prepare('SELECT * FROM albaran_lines WHERE header_id = :id ORDER BY id ASC');
$lineStmt->execute([':id' => $id]);
$lines = $lineStmt->fetchAll();

// Embed logo as base64 to avoid URL resolution issues when printing
$logoPath = __DIR__ . '/../public/' . basename((string) $config['company']['logo_url']);
if (file_exists($logoPath)) {
    $mime = mime_content_type($logoPath) ?: 'image/png';
    $config['company']['logo_url'] = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
}

header('Content-Type: text/html; charset=utf-8');
echo renderAlbaranHtml($header, $lines, $config['company']);
