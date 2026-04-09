<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_pdf_template.php';
require __DIR__ . '/../lib/smtp_mailer.php';

requirePostMethod();
requireAuth();

$body = json_decode((string) file_get_contents('php://input'), true);
$id = (int) ($body['id'] ?? 0);
$to = trim((string) ($body['to'] ?? ''));

if ($id <= 0 || $to === '') {
    jsonResponse(['success' => false, 'message' => 'ID y email destino son obligatorios'], 422);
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

$htmlBody = renderAlbaranHtml($header, $lines, $config['company']);
$subject = 'Albarán ' . $header['albaran_number'];

try {
    smtpSend($config['smtp'], $to, $subject, $htmlBody);
    jsonResponse(['success' => true, 'message' => 'Albarán enviado por email']);
} catch (Throwable $throwable) {
    jsonResponse(['success' => false, 'message' => 'Error al enviar el email', 'error' => $throwable->getMessage()], 500);
}
