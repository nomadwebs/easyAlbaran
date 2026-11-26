<?php

declare(strict_types=1);

/**
 * Valida y normaliza el payload { header, lines } que envía el formulario.
 * El peso neto se recalcula aquí: no nos fiamos del valor calculado en el navegador.
 *
 * @param array<string,mixed> $body
 * @return array{header: array<string,mixed>, lines: array<int,array<string,mixed>>}
 */
function normalizeAlbaranInput(array $body): array
{
    $header = is_array($body['header'] ?? null) ? $body['header'] : [];
    $rawLines = is_array($body['lines'] ?? null) ? $body['lines'] : [];

    $text = static fn ($value): ?string => ($value = trim((string) ($value ?? ''))) === '' ? null : $value;
    $number = static fn ($value): float => max(0.0, round((float) ($value ?? 0), 2));

    $clientName = $text($header['client_name'] ?? null);
    $date = (string) ($header['date'] ?? '');
    $parsedDate = DateTime::createFromFormat('!Y-m-d', $date);

    if ($clientName === null) {
        throw new InvalidArgumentException('El nombre del cliente es obligatorio');
    }
    if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
        throw new InvalidArgumentException('La fecha no es válida');
    }

    $lines = [];
    foreach ($rawLines as $line) {
        if (!is_array($line)) {
            continue;
        }

        $articleName = $text($line['article_name'] ?? null);
        if ($articleName === null) {
            throw new InvalidArgumentException('Cada línea debe tener nombre de artículo');
        }

        $tara = $number($line['tara'] ?? 0);
        $peso = $number($line['peso'] ?? 0);
        $tarifa = $text($line['tarifa'] ?? null);

        $lines[] = [
            'bultos' => $number($line['bultos'] ?? 0),
            'article_name' => $articleName,
            'tara' => $tara,
            'peso' => $peso,
            'tarifa' => $tarifa === null ? null : $number($tarifa),
            'total_peso' => max(0.0, round($peso - $tara, 2)),
        ];
    }

    if ($lines === []) {
        throw new InvalidArgumentException('El albarán debe tener al menos una línea');
    }

    $clientId = (int) ($header['client_id'] ?? 0);

    return [
        'header' => [
            'date' => $date,
            'lot_number' => $text($header['lot_number'] ?? null),
            'client_id' => $clientId > 0 ? $clientId : null,
            'client_name' => $clientName,
            'client_tax_id' => $text($header['client_tax_id'] ?? null),
            'client_address' => $text($header['client_address'] ?? null),
            'client_email' => $text($header['client_email'] ?? null),
        ],
        'lines' => $lines,
    ];
}

/**
 * Siguiente número correlativo del año de la fecha del albarán: 0001-26.
 * El primer número de cada año se puede fijar en config.php (albaran.first_numbers);
 * si ya hay albaranes por encima de ese valor, se continúa desde el último.
 *
 * @param array<int,int> $firstNumbers año (4 dígitos) => primer número
 */
function nextAlbaranNumber(PDO $pdo, string $date, array $firstNumbers = []): string
{
    $fullYear = (int) substr($date, 0, 4);
    $year = substr($date, 2, 2);

    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING_INDEX(albaran_number, '-', 1) AS UNSIGNED))
         FROM albaran_headers
         WHERE albaran_number REGEXP :pattern"
    );
    $stmt->execute([':pattern' => '^[0-9]+-' . $year . '$']);
    $lastNum = (int) $stmt->fetchColumn();

    $firstNum = max(1, (int) ($firstNumbers[$fullYear] ?? 1));
    $nextNum = max($lastNum + 1, $firstNum);

    return str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT) . '-' . $year;
}

/** Descarta un client_id que ya no exista (p. ej. cliente borrado mientras se editaba). */
function existingClientId(PDO $pdo, ?int $clientId): ?int
{
    if ($clientId === null) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT id FROM clients WHERE id = :id');
    $stmt->execute([':id' => $clientId]);

    return $stmt->fetchColumn() !== false ? $clientId : null;
}

/** @param array<int,array<string,mixed>> $lines */
function insertAlbaranLines(PDO $pdo, int $headerId, array $lines): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO albaran_lines (header_id, bultos, article_name, tara, peso, tarifa, total_peso)
         VALUES (:header_id, :bultos, :article_name, :tara, :peso, :tarifa, :total_peso)'
    );

    foreach ($lines as $line) {
        $stmt->execute([
            ':header_id' => $headerId,
            ':bultos' => $line['bultos'],
            ':article_name' => $line['article_name'],
            ':tara' => $line['tara'],
            ':peso' => $line['peso'],
            ':tarifa' => $line['tarifa'],
            ':total_peso' => $line['total_peso'],
        ]);
    }
}

/** @return array{header: array<string,mixed>, lines: array<int,array<string,mixed>>}|null */
function fetchAlbaran(PDO $pdo, int $id): ?array
{
    $headerStmt = $pdo->prepare('SELECT * FROM albaran_headers WHERE id = :id');
    $headerStmt->execute([':id' => $id]);
    $header = $headerStmt->fetch();

    if (!$header) {
        return null;
    }

    $lineStmt = $pdo->prepare('SELECT * FROM albaran_lines WHERE header_id = :id ORDER BY id ASC');
    $lineStmt->execute([':id' => $id]);

    return ['header' => $header, 'lines' => $lineStmt->fetchAll()];
}

/**
 * Sustituye la ruta del logo por un data URI para que se vea al imprimir, en el PDF y en el email.
 *
 * @param array<string,mixed> $company
 * @return array<string,mixed>
 */
function companyWithEmbeddedLogo(array $company): array
{
    $logoPath = __DIR__ . '/../' . basename((string) ($company['logo_url'] ?? ''));

    if (is_file($logoPath)) {
        $mime = mime_content_type($logoPath) ?: 'image/png';
        $company['logo_url'] = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
    }

    return $company;
}
