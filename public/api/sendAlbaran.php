<?php

declare(strict_types=1);

require __DIR__ . '/../lib/bootstrap.php';
require __DIR__ . '/../lib/albaran_repository.php';
require __DIR__ . '/../lib/albaran_pdf_template.php';
require __DIR__ . '/../lib/smtp_mailer.php';

requirePostMethod();
requireAuth();

if (!smtpIsConfigured($config['smtp'])) {
    jsonResponse(['success' => false, 'message' => 'El envío de email no está configurado (revisa la sección smtp de config.php)'], 503);
}

$body = readJsonBody();
$id = (int) ($body['id'] ?? 0);
$to = trim((string) ($body['to'] ?? ''));
$message = trim((string) ($body['message'] ?? ''));

if ($id <= 0 || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Indica un email de destino válido'], 422);
}
if (mb_strlen($message) > 2000) {
    jsonResponse(['success' => false, 'message' => 'El texto adicional es demasiado largo (máximo 2000 caracteres)'], 422);
}

$pdo = getPdo($config);
$albaran = fetchAlbaran($pdo, $id);

if ($albaran === null) {
    jsonResponse(['success' => false, 'message' => 'Albarán no encontrado'], 404);
}

$header = $albaran['header'];
$company = $config['company'];
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

$subject = 'Albarán ' . $header['albaran_number'] . ' - ' . $company['name'];
// Texto por defecto + el texto adicional opcional escrito al enviar.
$htmlBody = '<p>Hola,</p>'
    . '<p>Adjuntamos el albarán <strong>' . $e($header['albaran_number']) . '</strong> con fecha '
    . $e(formatAlbaranDate((string) $header['date'])) . '.</p>'
    . ($message !== '' ? '<p>' . nl2br($e($message)) . '</p>' : '')
    . '<p>Un saludo,<br>' . $e($company['name']) . '<br>' . $e($company['phone']) . '</p>';

try {
    $pdf = renderAlbaranPdf($header, $albaran['lines'], companyWithEmbeddedLogo($company));

    smtpSend($config['smtp'], $to, $subject, $htmlBody, [
        ['filename' => albaranPdfFilename($header), 'content' => $pdf, 'mime' => 'application/pdf'],
    ]);

    $pdo->prepare('UPDATE albaran_headers SET emailed_at = NOW() WHERE id = :id')->execute([':id' => $id]);

    jsonResponse(['success' => true, 'message' => 'Albarán enviado a ' . $to]);
} catch (InvalidArgumentException $exception) {
    jsonResponse(['success' => false, 'message' => $exception->getMessage()], 422);
} catch (Throwable $throwable) {
    // El motivo SMTP (p. ej. autenticación fallida) es útil para quien configura el correo.
    error_log('[easyAlbaran] Error al enviar el email: ' . $throwable->getMessage());
    jsonResponse(['success' => false, 'message' => 'Error al enviar el email: ' . $throwable->getMessage()], 500);
}
