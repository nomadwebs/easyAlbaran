<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_repository.php';
require __DIR__ . '/../lib/albaran_pdf_template.php';

requireAuth();

$id = (int) ($_GET['id'] ?? 0);
$albaran = $id > 0 ? fetchAlbaran(getPdo($config), $id) : null;

if ($albaran === null) {
    http_response_code(404);
    echo 'Albarán no encontrado';
    exit;
}

$pdf = renderAlbaranPdf($albaran['header'], $albaran['lines'], companyWithEmbeddedLogo($config['company']));
$disposition = isset($_GET['download']) ? 'attachment' : 'inline';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . albaranPdfFilename($albaran['header']) . '"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
