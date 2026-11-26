<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_repository.php';
require __DIR__ . '/../lib/albaran_pdf_template.php';

requireAuth();

$showError = static function (int $status, string $message): never {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    echo '<p style="font-family: sans-serif">' . htmlspecialchars($message) . '</p>';
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    // Vista previa de un borrador sin guardar: el formulario llega como JSON en el campo "payload".
    $payload = json_decode((string) ($_POST['payload'] ?? ''), true);

    try {
        $albaran = normalizeAlbaranInput(is_array($payload) ? $payload : []);
    } catch (InvalidArgumentException $exception) {
        $showError(422, $exception->getMessage());
    }

    $existingNumber = trim((string) ($payload['albaran_number'] ?? ''));
    $albaran['header']['albaran_number'] = $existingNumber !== '' ? $existingNumber : null;
} else {
    $id = (int) ($_GET['id'] ?? 0);
    $albaran = $id > 0 ? fetchAlbaran(getPdo($config), $id) : null;

    if ($albaran === null) {
        $showError(404, 'Albarán no encontrado');
    }
}

header('Content-Type: text/html; charset=utf-8');
echo renderAlbaranHtml($albaran['header'], $albaran['lines'], companyWithEmbeddedLogo($config['company']), true);
