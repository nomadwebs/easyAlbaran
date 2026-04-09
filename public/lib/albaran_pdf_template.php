<?php

declare(strict_types=1);

/**
 * @param array<string,mixed> $header
 * @param array<int,array<string,mixed>> $lines
 * @param array<string,mixed> $company
 */
function renderAlbaranHtml(array $header, array $lines, array $company): string
{
  $totalBultos = 0.0;
  $totalPeso = 0.0;
  $totalImporte = 0.0;

  foreach ($lines as $line) {
    $totalBultos += (float) $line['bultos'];
    $totalPeso += (float) $line['total_peso'];
    $totalImporte += (float) ($line['tarifa'] ?? 0) * (float) $line['total_peso'];
  }

  ob_start();
?>
  <!DOCTYPE html>
  <html lang="es">

  <head>
    <meta charset="UTF-8" />
    <title>Albarán <?= htmlspecialchars((string) $header['albaran_number']) ?></title>
    <style>
      body {
        font-family: Arial, sans-serif;
        color: #1f2937;
        margin: 30px;
      }

      .albaran-header {
        text-align: left;
        margin-bottom: 20px;
        border-bottom: 1px solid #9ca3af;
        padding-bottom: 10px;
      }

      .albaran-header .doc-type {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 2px;
        color: #6b7280;
        margin-bottom: 2px;
      }

      .albaran-header .doc-number {
        font-size: 20px;
        font-weight: bold;
        color: #111827;
      }

      .top {
        display: flex;
        justify-content: space-between;
        margin-bottom: 20px;
      }

      .company,
      .client {
        width: 48%;
        font-size: 14px;
      }

      .logo {
        margin-bottom: 20px;
      }

      h1 {
        font-size: 20px;
        margin: 0;
      }

      table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
      }

      th,
      td {
        border: 1px solid #d1d5db;
        padding: 8px;
        font-size: 13px;
        text-align: left;
      }

      th {
        background: #f3f4f6;
      }

      .meta {
        display: flex;
        justify-content: space-between;
        margin: 10px 0;
      }

      .totals {
        margin-top: 20px;
        width: 320px;
        margin-left: auto;
      }

      .totals td {
        border: 1px solid #d1d5db;
      }

      .highlight {
        font-weight: bold;
        background: #ecfdf5;
      }
    </style>
  </head>

  <body>
    <div class="albaran-header">
      <img class="logo" src="<?= htmlspecialchars((string) $company['logo_url']) ?>" alt="Logo" style="max-height: 60px; display: block; margin-bottom: 20px;" />
      <div class="doc-type">Albarán de entrega</div>
      <div class="doc-number"><?= htmlspecialchars((string) $header['albaran_number']) ?></div>
    </div>

    <div class="top">
      <div class="company">
        <h1><?= htmlspecialchars((string) $company['name']) ?></h1>
        <div>NIF: <?= htmlspecialchars((string) $company['tax_id']) ?></div>
        <div><?= htmlspecialchars((string) $company['address']) ?></div>
        <div>Tel: <?= htmlspecialchars((string) $company['phone']) ?></div>
        <div>Email: <?= htmlspecialchars((string) $company['email']) ?></div>
      </div>

      <div class="client">
        <h2>Cliente</h2>
        <div><strong>Nombre:</strong> <?= htmlspecialchars((string) $header['client_name']) ?></div>
        <div><strong>NIF/CIF:</strong> <?= htmlspecialchars((string) ($header['client_tax_id'] ?? '')) ?></div>
        <div><strong>Dirección:</strong> <?= htmlspecialchars((string) ($header['client_address'] ?? '')) ?></div>
        <div><strong>Email:</strong> <?= htmlspecialchars((string) ($header['client_email'] ?? '')) ?></div>
        <div><strong>Fecha:</strong> <?= htmlspecialchars((string) $header['date']) ?></div>
        <?php if (!empty($header['lot_number'])): ?>
          <div><strong>Lote:</strong> <?= htmlspecialchars((string) $header['lot_number']) ?></div>
        <?php endif; ?>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Bultos</th>
          <th>Artículo</th>
          <th>Tara</th>
          <th>Peso</th>
          <th>Tarifa</th>
          <th>Total peso</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($lines as $line): ?>
          <tr>
            <td><?= number_format((float) $line['bultos'], 2, ',', '.') ?></td>
            <td><?= htmlspecialchars((string) $line['article_name']) ?></td>
            <td><?= number_format((float) $line['tara'], 2, ',', '.') ?></td>
            <td><?= number_format((float) $line['peso'], 2, ',', '.') ?></td>
            <td><?= $line['tarifa'] !== null ? number_format((float) $line['tarifa'], 2, ',', '.') . ' €' : '-' ?></td>
            <td><?= number_format((float) $line['total_peso'], 2, ',', '.') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <table class="totals">
      <tr>
        <td>Total bultos</td>
        <td><?= number_format($totalBultos, 2, ',', '.') ?></td>
      </tr>
      <tr>
        <td>Total peso</td>
        <td><?= number_format($totalPeso, 2, ',', '.') ?></td>
      </tr>
      <tr class="highlight">
        <td>Total importe</td>
        <td><?= number_format($totalImporte, 2, ',', '.') ?> €</td>
      </tr>
    </table>
  </body>

  </html>
<?php

  return (string) ob_get_clean();
}
