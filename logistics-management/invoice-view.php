<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$id = (int) ($_GET['id'] ?? 0);
$inv = fetch_one("SELECT i.*, c.name, c.company, c.address, c.city, c.state, c.pincode, c.gstin, c.phone, b.booking_no, b.origin, b.destination
  FROM invoices i JOIN customers c ON c.id = i.customer_id
  LEFT JOIN bookings b ON b.id = i.booking_id WHERE i.id = ?", 'i', [$id]);
if (!$inv) {
    flash('bad', 'Invoice not found.');
    redirect('invoices.php');
}
$items = fetch_all('SELECT * FROM invoice_items WHERE invoice_id = ?', 'i', [$id]);
$isReceipt = isset($_GET['receipt']);
$page_title = $isReceipt ? 'Payment Receipt' : 'Tax Invoice';
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($inv['invoice_no']) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="no-print" style="padding:16px 24px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <button class="btn" onclick="window.print()"><?= t('Print / Save PDF') ?></button>
  <a class="btn ghost" href="export.php?type=invoice_one&id=<?= $id ?>"><?= t('Excel') ?></a>
  <a class="btn ghost" href="invoices.php"><?= t('Back') ?></a>
  <span style="margin-left:auto;display:inline-flex;gap:6px">
    <a class="btn ghost sm" href="?id=<?= $id ?><?= $isReceipt ? '&receipt=1' : '' ?>&lang=en">EN</a>
    <a class="btn ghost sm" href="?id=<?= $id ?><?= $isReceipt ? '&receipt=1' : '' ?>&lang=zh">繁體中文</a>
  </span>
</div>
<div class="print-sheet">
  <div class="print-head">
    <div>
      <h2 style="margin:0;font-family:Outfit,sans-serif"><?= h(setting('company_name')) ?></h2>
      <p><?= nl2br(h(setting('company_address'))) ?><br>
      GSTIN: <?= h(setting('gstin')) ?> · <?= h(setting('company_phone')) ?><br>
      <?= h(setting('company_email')) ?></p>
    </div>
    <div style="text-align:right">
      <h1 style="margin:0;font-size:28px"><?= $isReceipt ? t('RECEIPT') : t('TAX INVOICE') ?></h1>
      <strong><?= h($inv['invoice_no']) ?></strong><br>
      <?= t('Date') ?>: <?= h($inv['invoice_date']) ?><br>
      <?php if (!$isReceipt): ?><?= t('Due') ?>: <?= h($inv['due_date']) ?><?php endif; ?>
    </div>
  </div>
  <p><strong><?= t('Bill to') ?></strong><br>
    <?= h($inv['name']) ?> <?= $inv['company'] ? ' / ' . h($inv['company']) : '' ?><br>
    <?= h($inv['address']) ?>, <?= h($inv['city']) ?> <?= h($inv['state']) ?> <?= h($inv['pincode']) ?><br>
    GSTIN: <?= h($inv['gstin'] ?: '-') ?> · <?= h($inv['phone']) ?>
  </p>
  <?php if ($inv['booking_no']): ?>
    <p><?= t('Journey ') ?><?= h($inv['booking_no']) ?> · <?= h($inv['origin']) ?> → <?= h($inv['destination']) ?></p>
  <?php endif; ?>

  <?php if ($isReceipt): ?>
    <table class="data">
      <tr><th><?= t('Invoice total') ?></th><td><?= money((float)$inv['total']) ?></td></tr>
      <tr><th><?= t('Amount received') ?></th><td><?= money((float)$inv['paid_amount']) ?></td></tr>
      <tr><th><?= t('Balance') ?></th><td><?= money((float)$inv['total'] - (float)$inv['paid_amount']) ?></td></tr>
      <tr><th><?= t('Status') ?></th><td><?= h(t($inv['status'])) ?></td></tr>
    </table>
  <?php else: ?>
    <table class="data">
      <thead><tr><th>#</th><th><?= t('Description') ?></th><th><?= t('HSN') ?></th><th><?= t('Qty') ?></th><th><?= t('Rate') ?></th><th><?= t('Amount') ?></th></tr></thead>
      <tbody>
      <?php foreach ($items as $i => $it): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= h($it['description']) ?></td>
          <td><?= h($it['hsn']) ?></td>
          <td><?= h($it['qty']) ?></td>
          <td><?= money((float)$it['rate']) ?></td>
          <td><?= money((float)$it['amount']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="totals">
      <div><span><?= t('Subtotal') ?></span><span><?= money((float)$inv['subtotal']) ?></span></div>
      <?php if ($inv['gst_type'] === 'CGST_SGST'): ?>
        <div><span>CGST <?= h((string) ((float) $inv['gst_percent'] / 2)) ?>%</span><span><?= money((float)$inv['cgst']) ?></span></div>
        <div><span>SGST <?= h((string) ((float) $inv['gst_percent'] / 2)) ?>%</span><span><?= money((float)$inv['sgst']) ?></span></div>
      <?php else: ?>
        <div><span>IGST <?= h($inv['gst_percent']) ?>%</span><span><?= money((float)$inv['igst']) ?></span></div>
      <?php endif; ?>
      <div class="grand"><span><?= t('Grand total') ?></span><span><?= money((float)$inv['total']) ?></span></div>
      <div><span><?= t('Received') ?></span><span><?= money((float)$inv['paid_amount']) ?></span></div>
    </div>
  <?php endif; ?>

  <p style="margin-top:28px"><strong><?= t('Bank details') ?></strong><br>
    <?= h(setting('bank_name')) ?> · <?= h(setting('bank_branch')) ?><br>
    <?= h(setting('account_name')) ?><br>
    A/C <?= h(setting('account_no')) ?> · IFSC <?= h(setting('ifsc')) ?><br>
    UPI <?= h(setting('upi')) ?>
  </p>
  <p style="font-size:12px;color:#666"><?= t('This is a computer-generated') ?> <?= $isReceipt ? t('receipt') : t('invoice') ?>. <?= t('Use Print and choose “Save as PDF” for a PDF copy.') ?></p>
</div>
</body>
</html>
