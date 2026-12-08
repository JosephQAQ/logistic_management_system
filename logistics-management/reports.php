<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
$db = db();
$f = $db->real_escape_string($from);
$t = $db->real_escape_string($to);

$bookings = fetch_all("SELECT b.*, c.name AS customer_name FROM bookings b JOIN customers c ON c.id=b.customer_id
  WHERE b.booking_date BETWEEN '$f' AND '$t' ORDER BY b.booking_date");
$invoices = fetch_all("SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON c.id=i.customer_id
  WHERE i.invoice_date BETWEEN '$f' AND '$t'");
$expenses = fetch_all("SELECT * FROM expenses WHERE expense_date BETWEEN '$f' AND '$t'");
$salaries = fetch_all("SELECT s.*, d.name AS driver_name FROM driver_salaries s JOIN drivers d ON d.id=s.driver_id
  WHERE s.salary_month BETWEEN '$f' AND '$t'");

$sumB = array_sum(array_map(fn($r) => (float)$r['total_amount'], $bookings));
$sumI = array_sum(array_map(fn($r) => (float)$r['total'], $invoices));
$sumE = array_sum(array_map(fn($r) => (float)$r['amount'], $expenses));
$sumS = array_sum(array_map(fn($r) => (float)$r['net_salary'], $salaries));
$gst = array_sum(array_map(fn($r) => (float)$r['cgst']+(float)$r['sgst']+(float)$r['igst'], $invoices));

$page_title = 'Date-wise Reports';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <form class="toolbar" method="get">
    <div class="field"><label><?= t('From') ?></label><input type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label><?= t('To') ?></label><input type="date" name="to" value="<?= h($to) ?>"></div>
    <button class="btn"><?= t('Run report') ?></button>
    <a class="btn ghost" href="export.php?type=report&from=<?= h($from) ?>&to=<?= h($to) ?>"><?= t('Download Excel report') ?></a>
  </form>
</div>
<div class="kpis">
  <div class="kpi accent"><div class="label"><?= t('Booking freight') ?></div><div class="value"><?= money($sumB) ?></div><div class="hint"><?= count($bookings) ?> <?= t('journeys') ?></div></div>
  <div class="kpi"><div class="label"><?= t('Invoiced') ?></div><div class="value"><?= money($sumI) ?></div><div class="hint"><?= t('GST') ?> <?= money($gst) ?></div></div>
  <div class="kpi"><div class="label"><?= t('Expenses') ?></div><div class="value"><?= money($sumE) ?></div></div>
  <div class="kpi"><div class="label"><?= t('Driver salary') ?></div><div class="value"><?= money($sumS) ?></div></div>
</div>
<div class="card">
  <h3><?= t('Journeys') ?> <?= h($from) ?> <?= t('To') ?> <?= h($to) ?></h3>
  <input id="tableSearch" placeholder="<?= t('Search this report') ?>" style="margin-bottom:10px;width:min(360px,100%)">
  <div class="table-wrap">
    <table class="data" id="dataTable">
      <thead><tr><th><?= t('Date') ?></th><th><?= t('No') ?></th><th><?= t('Customer') ?></th><th><?= t('Lane') ?></th><th><?= t('Status') ?></th><th><?= t('Total') ?></th></tr></thead>
      <tbody>
      <?php foreach ($bookings as $r): ?>
        <tr>
          <td><?= h($r['booking_date']) ?></td>
          <td><?= h($r['booking_no']) ?></td>
          <td><?= h($r['customer_name']) ?></td>
          <td><?= h($r['origin']) ?> → <?= h($r['destination']) ?></td>
          <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
          <td><?= money((float)$r['total_amount']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="card">
  <h3><?= t('Invoices') ?> <?= h($from) ?> <?= t('To') ?> <?= h($to) ?></h3>
  <div class="table-wrap">
    <table class="data">
      <thead><tr><th><?= t('Date') ?></th><th><?= t('No') ?></th><th><?= t('Customer') ?></th><th><?= t('GST') ?></th><th><?= t('Total') ?></th><th><?= t('Paid') ?></th><th><?= t('Status') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($invoices as $r): ?>
        <tr>
          <td><?= h($r['invoice_date']) ?></td>
          <td><?= h($r['invoice_no']) ?></td>
          <td><?= h($r['customer_name']) ?></td>
          <td><?= money((float)$r['cgst'] + (float)$r['sgst'] + (float)$r['igst']) ?></td>
          <td><?= money((float)$r['total']) ?></td>
          <td><?= money((float)$r['paid_amount']) ?></td>
          <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
          <td><a class="btn ghost sm" href="export.php?type=invoice_one&id=<?= $r['id'] ?>"><?= t('Excel') ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<div class="grid-2">
  <div class="card">
    <h3><?= t('Expenses') ?> <?= h($from) ?> <?= t('To') ?> <?= h($to) ?> · <?= money($sumE) ?></h3>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th><?= t('Date') ?></th><th><?= t('Category') ?></th><th><?= t('Amount') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($expenses as $r): ?>
          <tr>
            <td><?= h($r['expense_date']) ?></td>
            <td><?= h($r['category']) ?></td>
            <td><?= money((float)$r['amount']) ?></td>
            <td><a href="expenses.php"><?= t('View') ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <h3><?= t('Salaries in period') ?> · <?= money($sumS) ?></h3>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th><?= t('Month') ?></th><th><?= t('Driver') ?></th><th><?= t('Net') ?></th><th><?= t('Status') ?></th></tr></thead>
        <tbody>
        <?php foreach ($salaries as $r): ?>
          <tr>
            <td><?= date('M Y', strtotime($r['salary_month'])) ?></td>
            <td><?= h($r['driver_name']) ?></td>
            <td><?= money((float)$r['net_salary']) ?></td>
            <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
