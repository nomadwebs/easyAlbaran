<?php

declare(strict_types=1);

function formatAlbaranNumber(float $value, int $decimals = 2): string
{
  return number_format($value, $decimals, ',', '.');
}

function formatAlbaranDate(string $date): string
{
  $parsed = DateTime::createFromFormat('!Y-m-d', $date);

  return $parsed ? $parsed->format('d/m/Y') : $date;
}

/**
 * Genera el HTML del albarán. Usa tablas (no flexbox) para que dompdf lo maquete igual que el navegador.
 *
 * @param array<string,mixed> $header
 * @param array<int,array<string,mixed>> $lines
 * @param array<string,mixed> $company
 * @param bool $withToolbar Muestra la barra con el botón Imprimir (solo en la vista de navegador).
 */
function renderAlbaranHtml(array $header, array $lines, array $company, bool $withToolbar = false): string
{
  $totalBultos = 0.0;
  $totalPeso = 0.0;
  $totalImporte = 0.0;

  foreach ($lines as $line) {
    $totalBultos += (float) $line['bultos'];
    $totalPeso += (float) $line['total_peso'];
    $totalImporte += (float) ($line['tarifa'] ?? 0) * (float) $line['total_peso'];
  }

  $isDraft = empty($header['albaran_number']);
  $isCancelled = ($header['status'] ?? 'activo') === 'anulado';
  $number = $isDraft ? 'BORRADOR' : (string) $header['albaran_number'];
  $bultosDecimals = static fn (float $value): int => floor($value) == $value ? 0 : 2;
  $e = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

  ob_start();
?>
  <!DOCTYPE html>
  <html lang="es">

  <head>
    <meta charset="UTF-8" />
    <title>Albarán <?= $e($number) ?></title>
    <style>
      @page {
        margin: 18mm 15mm;
      }

      body {
        font-family: Helvetica, Arial, sans-serif;
        color: #1f2937;
        font-size: 12px;
        margin: 0;
      }

      .sheet {
        max-width: 800px;
        margin: 0 auto;
      }

      .layout {
        width: 100%;
        border-collapse: collapse;
      }

      .layout td {
        vertical-align: top;
        padding: 0;
      }

      .logo {
        max-height: 60px;
        max-width: 220px;
      }

      .doc-type {
        font-size: 10px;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: #6b7280;
      }

      .doc-number {
        font-size: 20px;
        font-weight: bold;
        color: #111827;
      }

      .rule {
        border-bottom: 1px solid #9ca3af;
        margin: 12px 0 16px;
      }

      h1 {
        font-size: 16px;
        margin: 0 0 4px;
      }

      h2 {
        font-size: 13px;
        margin: 0 0 4px;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: #6b7280;
      }

      .box {
        border: 1px solid #d1d5db;
        padding: 10px;
      }

      .lines {
        width: 100%;
        border-collapse: collapse;
        margin-top: 18px;
      }

      .lines th,
      .lines td {
        border: 1px solid #d1d5db;
        padding: 6px 8px;
      }

      .lines th {
        background: #f3f4f6;
        text-align: left;
        font-size: 11px;
      }

      .num {
        text-align: right;
        white-space: nowrap;
      }

      .totals {
        width: 300px;
        margin: 18px 0 0 auto;
        border-collapse: collapse;
      }

      .totals td {
        border: 1px solid #d1d5db;
        padding: 6px 8px;
      }

      .highlight td {
        font-weight: bold;
        background: #ecfdf5;
      }

      .stamp {
        color: #b91c1c;
        border: 3px solid #b91c1c;
        display: inline-block;
        padding: 4px 12px;
        font-size: 18px;
        font-weight: bold;
        letter-spacing: 3px;
        margin-top: 6px;
      }

      .draft {
        background: #fef3c7;
        color: #92400e;
        padding: 6px 10px;
        margin-bottom: 12px;
        font-size: 12px;
      }

      .toolbar {
        background: #f1f5f9;
        padding: 10px;
        text-align: right;
        margin-bottom: 20px;
      }

      .toolbar button {
        background: #16a34a;
        color: #fff;
        border: 0;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 14px;
        cursor: pointer;
      }

      @media screen {
        body {
          margin: 20px;
        }
      }

      @media print {
        .toolbar {
          display: none;
        }
      }
    </style>
  </head>

  <body>
    <?php if ($withToolbar): ?>
      <div class="toolbar"><button type="button" onclick="window.print()">Imprimir / Guardar PDF</button></div>
    <?php endif; ?>

    <div class="sheet">
      <?php if ($isDraft): ?>
        <div class="draft">Vista previa: este albarán todavía no está guardado.</div>
      <?php endif; ?>

      <table class="layout">
        <tr>
          <td>
            <?php if (!empty($company['logo_url'])): ?>
              <img class="logo" src="<?= $e($company['logo_url']) ?>" alt="Logo" />
            <?php endif; ?>
          </td>
          <td style="text-align: right;">
            <div class="doc-type">Albarán de entrega</div>
            <div class="doc-number"><?= $e($number) ?></div>
            <div>Fecha: <?= $e(formatAlbaranDate((string) $header['date'])) ?></div>
            <?php if (!empty($header['lot_number'])): ?>
              <div>Lote: <?= $e($header['lot_number']) ?></div>
            <?php endif; ?>
            <?php if ($isCancelled): ?>
              <div class="stamp">ANULADO</div>
            <?php endif; ?>
          </td>
        </tr>
      </table>

      <div class="rule"></div>

      <table class="layout">
        <tr>
          <td style="width: 48%;">
            <h1><?= $e($company['name']) ?></h1>
            <div>NIF: <?= $e($company['tax_id']) ?></div>
            <div><?= $e($company['address']) ?></div>
            <div>Tel: <?= $e($company['phone']) ?></div>
            <div>Email: <?= $e($company['email']) ?></div>
          </td>
          <td style="width: 4%;"></td>
          <td style="width: 48%;" class="box">
            <h2>Cliente</h2>
            <div><strong><?= $e($header['client_name']) ?></strong></div>
            <?php if (!empty($header['client_tax_id'])): ?>
              <div>NIF/CIF: <?= $e($header['client_tax_id']) ?></div>
            <?php endif; ?>
            <?php if (!empty($header['client_address'])): ?>
              <div><?= $e($header['client_address']) ?></div>
            <?php endif; ?>
            <?php if (!empty($header['client_email'])): ?>
              <div><?= $e($header['client_email']) ?></div>
            <?php endif; ?>
          </td>
        </tr>
      </table>

      <table class="lines">
        <thead>
          <tr>
            <th class="num">Bultos</th>
            <th>Artículo</th>
            <th class="num">Peso bruto (kg)</th>
            <th class="num">Tara (kg)</th>
            <th class="num">Peso neto (kg)</th>
            <th class="num">Tarifa (€/kg)</th>
            <th class="num">Importe (€)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lines as $line): ?>
            <?php $bultos = (float) $line['bultos']; ?>
            <tr>
              <td class="num"><?= formatAlbaranNumber($bultos, $bultosDecimals($bultos)) ?></td>
              <td><?= $e($line['article_name']) ?></td>
              <td class="num"><?= formatAlbaranNumber((float) $line['peso']) ?></td>
              <td class="num"><?= formatAlbaranNumber((float) $line['tara']) ?></td>
              <td class="num"><?= formatAlbaranNumber((float) $line['total_peso']) ?></td>
              <td class="num"><?= $line['tarifa'] !== null ? formatAlbaranNumber((float) $line['tarifa']) : '-' ?></td>
              <td class="num"><?= $line['tarifa'] !== null ? formatAlbaranNumber((float) $line['tarifa'] * (float) $line['total_peso']) : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <table class="totals">
        <tr>
          <td>Total bultos</td>
          <td class="num"><?= formatAlbaranNumber($totalBultos, $bultosDecimals($totalBultos)) ?></td>
        </tr>
        <tr>
          <td>Total peso neto</td>
          <td class="num"><?= formatAlbaranNumber($totalPeso) ?> kg</td>
        </tr>
        <tr class="highlight">
          <td>Total importe</td>
          <td class="num"><?= formatAlbaranNumber($totalImporte) ?> €</td>
        </tr>
      </table>
    </div>
  </body>

  </html>
<?php

  return (string) ob_get_clean();
}

/**
 * @param array<string,mixed> $header
 * @param array<int,array<string,mixed>> $lines
 * @param array<string,mixed> $company
 */
function renderAlbaranPdf(array $header, array $lines, array $company): string
{
  require_once __DIR__ . '/../../vendor/dompdf/autoload.inc.php';

  $options = new \Dompdf\Options();
  $options->set('isRemoteEnabled', false);
  $options->set('defaultFont', 'Helvetica');

  $dompdf = new \Dompdf\Dompdf($options);
  $dompdf->loadHtml(renderAlbaranHtml($header, $lines, $company));
  $dompdf->setPaper('A4', 'portrait');
  $dompdf->render();

  return (string) $dompdf->output();
}

/** Nombre de archivo seguro: 0001-26 → albaran-0001-26.pdf */
function albaranPdfFilename(array $header): string
{
  return 'albaran-' . preg_replace('/[^A-Za-z0-9-]+/', '-', (string) $header['albaran_number']) . '.pdf';
}
