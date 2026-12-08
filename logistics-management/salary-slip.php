<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$id = (int) ($_GET['id'] ?? 0);
$row = fetch_one("SELECT s.*, d.name AS driver_name, d.driver_code, d.phone, d.license_no
  FROM driver_salaries s JOIN drivers d ON d.id = s.driver_id WHERE s.id = ?", 'i', [$id]);
if (!$row) {
    flash('bad', 'Salary slip not found.');
    redirect('salaries.php');
}
$page_title = 'Salary Slip ' . date('M Y', strtotime($row['salary_month']));
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($page_title) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="no-print" style="padding:16px 24px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
  <button class="btn" onclick="window.print()"><?= t('Print / Save PDF') ?></button>
  <a class="btn ghost" href="salaries.php"><?= t('Back') ?></a>
  <span style="margin-left:auto;display:inline-flex;gap:6px">
    <a class="btn ghost sm" href="?id=<?= $id ?>&lang=en">EN</a>
    <a class="btn ghost sm" href="?id=<?= $id ?>&lang=zh">繁體中文</a>
  </span>
</div>
<div class="print-sheet">
  <div class="print-head">
    <div>
      <h2 style="margin:0;font-family:Outfit,sans-serif"><?= h(setting('company_name')) ?></h2>
      <p><?= nl2br(h(setting('company_address'))) ?><br>
      <?= h(setting('company_phone')) ?> · <?= h(setting('company_email')) ?></p>
    </div>
    <div style="text-align:right">
      <h1 style="margin:0;font-size:28px"><?= t('PAY SLIP') ?></h1>
      <strong><?= date('F Y', strtotime($row['salary_month'])) ?></strong><br>
      <?= t('Status') ?>: <?= h(t($row['status'])) ?><?php if ($row['paid_date']): ?><br><?= t('Paid') ?>: <?= h($row['paid_date']) ?> (<?= h($row['payment_mode']) ?>)<?php endif; ?>
    </div>
  </div>
  <p><strong><?= t('Driver:') ?></strong> <?= h($row['driver_name']) ?> (<?= h($row['driver_code']) ?>)<br>
  <?= t('Phone') ?>: <?= h($row['phone'] ?: '-') ?> · <?= t('License no') ?>: <?= h($row['license_no'] ?: '-') ?></p>
  <table class="data">
    <thead><tr><th><?= t('Earnings') ?></th><th style="text-align:right"><?= t('Amount') ?></th></tr></thead>
    <tbody>
      <tr><td><?= t('Basic pay') ?></td><td style="text-align:right"><?= money((float)$row['basic']) ?></td></tr>
      <tr><td><?= t('Trip allowance') ?></td><td style="text-align:right"><?= money((float)$row['trip_allowance']) ?></td></tr>
      <tr><td><?= t('Overtime') ?></td><td style="text-align:right"><?= money((float)$row['overtime']) ?></td></tr>
      <tr><td><?= t('Bonus') ?></td><td style="text-align:right"><?= money((float)$row['bonus']) ?></td></tr>
      <tr><td><?= t('Deductions') ?></td><td style="text-align:right">− <?= money((float)$row['deductions']) ?></td></tr>
    </tbody>
  </table>
  <div class="totals">
    <div class="grand"><span><?= t('Net pay') ?></span><span><?= money((float)$row['net_salary']) ?></span></div>
  </div>
  <?php if ($row['notes']): ?><p style="margin-top:16px"><strong><?= t('Notes') ?>:</strong> <?= h($row['notes']) ?></p><?php endif; ?>
  <p style="font-size:12px;color:#666;margin-top:28px"><?= t('This is a computer-generated pay slip. Use Print and choose “Save as PDF” for a PDF copy.') ?></p>
</div>
</body>
</html>
