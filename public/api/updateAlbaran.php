<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_repository.php';

requirePostMethod();
requireAuth();

$body = readJsonBody();
$id = (int) ($body['id'] ?? 0);

if ($id <= 0) {
    jsonResponse(['success' => false, 'message' => 'ID inválido'], 422);
}

try {
    ['header' => $header, 'lines' => $lines] = normalizeAlbaranInput($body);
} catch (InvalidArgumentException $exception) {
    jsonResponse(['success' => false, 'message' => $exception->getMessage()], 422);
}

$pdo = getPdo($config);

$current = fetchAlbaran($pdo, $id);
if ($current === null) {
    jsonResponse(['success' => false, 'message' => 'Albarán no encontrado'], 404);
}
if ($current['header']['status'] === 'anulado') {
    jsonResponse(['success' => false, 'message' => 'Un albarán anulado no se puede editar. Reactívalo primero.'], 409);
}

try {
    $pdo->beginTransaction();

    // El número se conserva al editar, aunque cambie la fecha.
    $headerStmt = $pdo->prepare(
        'UPDATE albaran_headers
         SET date = :date, lot_number = :lot_number, client_id = :client_id, client_name = :client_name,
             client_tax_id = :client_tax_id, client_address = :client_address, client_email = :client_email
         WHERE id = :id'
    );

    $headerStmt->execute([
        ':id' => $id,
        ':date' => $header['date'],
        ':lot_number' => $header['lot_number'],
        ':client_id' => existingClientId($pdo, $header['client_id']),
        ':client_name' => $header['client_name'],
        ':client_tax_id' => $header['client_tax_id'],
        ':client_address' => $header['client_address'],
        ':client_email' => $header['client_email'],
    ]);

    $pdo->prepare('DELETE FROM albaran_lines WHERE header_id = :id')->execute([':id' => $id]);
    insertAlbaranLines($pdo, $id, $lines);

    $pdo->commit();

    jsonResponse([
        'success' => true,
        'message' => 'Albarán ' . $current['header']['albaran_number'] . ' actualizado',
        'data' => [
            'id' => $id,
            'albaran_number' => $current['header']['albaran_number'],
        ],
    ]);
} catch (Throwable $throwable) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    serverError('No se pudo actualizar el albarán', $throwable);
}
