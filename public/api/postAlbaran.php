<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';

requirePostMethod();
requireAuth();

$body = json_decode((string) file_get_contents('php://input'), true);

$header = $body['header'] ?? [];
$lines = $body['lines'] ?? [];

if (empty($header['client_name']) || empty($header['date']) || empty($lines) || !is_array($lines)) {
    jsonResponse(['success' => false, 'message' => 'Faltan datos obligatorios del albarán'], 422);
}

$pdo = getPdo($config);

try {
    $pdo->beginTransaction();

    $year = date('y');
    $seqStmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING_INDEX(SUBSTRING(albaran_number, 5), '/', 1) AS UNSIGNED))
         FROM albaran_headers
         WHERE albaran_number LIKE :pattern"
    );
    $seqStmt->execute([':pattern' => 'ALB-%/' . $year]);
    $lastNum = (int) $seqStmt->fetchColumn();
    $albaranNumber = 'ALB-' . str_pad((string) ($lastNum + 1), 4, '0', STR_PAD_LEFT) . '/' . $year;

    $headerStmt = $pdo->prepare(
        'INSERT INTO albaran_headers (albaran_number, date, lot_number, client_name, client_tax_id, client_address, client_email, created_by)
         VALUES (:albaran_number, :date, :lot_number, :client_name, :client_tax_id, :client_address, :client_email, :created_by)'
    );

    $headerStmt->execute([
        ':albaran_number' => $albaranNumber,
        ':date' => $header['date'],
        ':lot_number' => $header['lot_number'] ?? null,
        ':client_name' => $header['client_name'],
        ':client_tax_id' => $header['client_tax_id'] ?? null,
        ':client_address' => $header['client_address'] ?? null,
        ':client_email' => $header['client_email'] ?? null,
        ':created_by' => (string) ($_SESSION['username'] ?? 'system'),
    ]);

    $headerId = (int) $pdo->lastInsertId();

    $lineStmt = $pdo->prepare(
        'INSERT INTO albaran_lines (header_id, bultos, article_name, tara, peso, tarifa, total_peso)
         VALUES (:header_id, :bultos, :article_name, :tara, :peso, :tarifa, :total_peso)'
    );

    foreach ($lines as $line) {
        if (empty($line['article_name'])) {
            throw new RuntimeException('Cada línea debe tener nombre de artículo');
        }

        $lineStmt->execute([
            ':header_id' => $headerId,
            ':bultos' => (float) ($line['bultos'] ?? 0),
            ':article_name' => trim((string) $line['article_name']),
            ':tara' => (float) ($line['tara'] ?? 0),
            ':peso' => (float) ($line['peso'] ?? 0),
            ':tarifa' => $line['tarifa'] !== '' && $line['tarifa'] !== null ? (float) $line['tarifa'] : null,
            ':total_peso' => (float) ($line['total_peso'] ?? 0),
        ]);
    }

    $pdo->commit();

    jsonResponse([
        'success' => true,
        'message' => 'Albarán guardado correctamente',
        'data' => [
            'id' => $headerId,
            'albaran_number' => $albaranNumber,
        ],
    ]);
} catch (Throwable $throwable) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    jsonResponse(['success' => false, 'message' => 'No se pudo guardar el albarán', 'error' => $throwable->getMessage()], 500);
}
