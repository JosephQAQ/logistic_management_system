<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$db = db();
if (($_POST['action'] ?? '') === 'save') {
    $esc = fn($v) => "'" . $db->real_escape_string((string) $v) . "'";
    $vid = $_POST['vehicle_id'] !== '' ? (int) $_POST['vehicle_id'] : 'NULL';
    $did = $_POST['driver_id'] !== '' ? (int) $_POST['driver_id'] : 'NULL';
    $db->query("INSERT INTO expenses (category, vehicle_id, driver_id, amount, expense_date, payment_mode, receipt_no, description) VALUES ({$esc($_POST['category'])}, $vid, $did, " . (float)$_POST['amount'] . ", {$esc($_POST['expense_date'])}, {$esc($_POST['payment_mode'])}, {$esc($_POST['receipt_no'])}, {$esc($_POST['description'])})");
    flash('ok', 'Expense saved in the expenses table.');
    redirect('expenses.php');
}
if (isset($_GET['delete'])) {
    db()->query('DELETE FROM expenses WHERE id=' . (int)$_GET['delete']);
    flash('ok', 'Expense deleted.');
    redirect('expenses.php');
}
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$cat = $_GET['category'] ?? '';
$sql = "SELECT e.*, v.vehicle_no, d.name AS driver_name FROM expenses e
  LEFT JOIN vehicles v ON v.id=e.vehicle_id LEFT JOIN drivers d ON d.id=e.driver_id WHERE 1=1";
if ($from) $sql .= " AND e.expense_date >= '" . $db->real_escape_string($from) . "'";
if ($to) $sql .= " AND e.expense_date <= '" . $db->real_escape_string($to) . "'";
if ($cat) $sql .= " AND e.category = '" . $db->real_escape_string($cat) . "'";
$sql .= ' ORDER BY e.id DESC';
$rows = fetch_all($sql);
$vehicles = fetch_all('SELECT * FROM vehicles ORDER BY vehicle_no');
$drivers = fetch_all('SELECT * FROM drivers ORDER BY name');
$page_title = 'Expenses';
include __DIR__ . '/includes/header.php';
$cats = ['Fuel','Toll','Maintenance','Parking','Tyre','Salary Advance','Other'];
?>
<div class="card">
  <h3><?= t('Add expense (separate from salary)') ?></h3>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save">
    <div class="field"><label><?= t('Category') ?></label>
      <select name="category"><?php foreach ($cats as $c): ?><option><?= t($c) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Amount') ?></label><input name="amount" type="number" step="0.01" required></div>
    <div class="field"><label><?= t('Date') ?></label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label><?= t('Vehicle') ?></label>
      <select name="vehicle_id"><option value="">-</option><?php foreach ($vehicles as $v): ?><option value="<?= $v['id'] ?>"><?= h($v['vehicle_no']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Driver') ?></label>
      <select name="driver_id"><option value="">-</option><?php foreach ($drivers as $d): ?><option value="<?= $d['id'] ?>"><?= h($d['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Payment mode') ?></label><select name="payment_mode"><option>UPI</option><option>Card</option><option>Cash</option><option>Fastag</option><option>Bank Transfer</option></select></div>
    <div class="field"><label><?= t('Receipt no') ?></label><input name="receipt_no"></div>
    <div class="field span-2"><label><?= t('Description') ?></label><input name="description"></div>
    <div class="span-3"><button class="btn"><?= t('Save expense') ?></button></div>
  </form>
</div>
<div class="card">
  <form class="toolbar" method="get">
    <input id="tableSearch" name="q" placeholder="<?= t('Search table') ?>">
    <div class="field"><label><?= t('From') ?></label><input type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label><?= t('To') ?></label><input type="date" name="to" value="<?= h($to) ?>"></div>
    <div class="field"><label><?= t('Category') ?></label>
      <select name="category"><option value=""><?= t('All') ?></option><?php foreach ($cats as $c): ?>
        <option <?= $cat===$c?'selected':'' ?>><?= t($c) ?></option><?php endforeach; ?></select>
    </div>
    <button class="btn"><?= t('Filter') ?></button>
    <a class="btn ghost" href="export.php?type=expenses&from=<?= h($from) ?>&to=<?= h($to) ?>"><?= t('Excel') ?></a>
  </form>
  <div class="table-wrap">
    <table class="data" id="dataTable">
      <thead><tr><th><?= t('Date') ?></th><th><?= t('Category') ?></th><th><?= t('Vehicle') ?></th><th><?= t('Driver') ?></th><th><?= t('Amount') ?></th><th><?= t('Mode') ?></th><th><?= t('Description') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['expense_date']) ?></td>
          <td><?= h(t($r['category'])) ?></td>
          <td><?= h($r['vehicle_no'] ?: '-') ?></td>
          <td><?= h($r['driver_name'] ?: '-') ?></td>
          <td><?= money((float)$r['amount']) ?></td>
          <td><?= h($r['payment_mode']) ?> <?= h($r['receipt_no']) ?></td>
          <td><?= h($r['description']) ?></td>
          <td><a href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete?') ?>')"><?= t('Delete') ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
