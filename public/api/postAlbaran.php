<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_repository.php';

requirePostMethod();
requireAuth();

try {
    ['header' => $header, 'lines' => $lines] = normalizeAlbaranInput(readJsonBody());
} catch (InvalidArgumentException $exception) {
    jsonResponse(['success' => false, 'message' => $exception->getMessage()], 422);
}

$pdo = getPdo($config);

try {
    $pdo->beginTransaction();

    $albaranNumber = nextAlbaranNumber($pdo, $header['date'], $config['albaran']['first_numbers'] ?? []);

    $headerStmt = $pdo->prepare(
        'INSERT INTO albaran_headers (albaran_number, date, lot_number, client_id, client_name, client_tax_id, client_address, client_email, created_by)
         VALUES (:albaran_number, :date, :lot_number, :client_id, :client_name, :client_tax_id, :client_address, :client_email, :created_by)'
    );

    $headerStmt->execute([
        ':albaran_number' => $albaranNumber,
        ':date' => $header['date'],
        ':lot_number' => $header['lot_number'],
        ':client_id' => existingClientId($pdo, $header['client_id']),
        ':client_name' => $header['client_name'],
        ':client_tax_id' => $header['client_tax_id'],
        ':client_address' => $header['client_address'],
        ':client_email' => $header['client_email'],
        ':created_by' => (string) ($_SESSION['username'] ?? 'system'),
    ]);

    $headerId = (int) $pdo->lastInsertId();
    insertAlbaranLines($pdo, $headerId, $lines);

    $pdo->commit();

    jsonResponse([
        'success' => true,
        'message' => 'Albarán ' . $albaranNumber . ' guardado correctamente',
        'data' => [
            'id' => $headerId,
            'albaran_number' => $albaranNumber,
        ],
    ]);
} catch (Throwable $throwable) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    serverError('No se pudo guardar el albarán', $throwable);
}
