<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$db = db();
if (($_POST['action'] ?? '') === 'save') {
    $basic = (float) $_POST['basic'];
    $allow = (float) $_POST['trip_allowance'];
    $ot = (float) $_POST['overtime'];
    $bonus = (float) $_POST['bonus'];
    $ded = (float) $_POST['deductions'];
    $net = $basic + $allow + $ot + $bonus - $ded;
    $month = date('Y-m-01', strtotime($_POST['salary_month'] . '-01'));
    $esc = fn($v) => "'" . $db->real_escape_string((string) $v) . "'";
    $paid = $_POST['paid_date'] !== '' ? $esc($_POST['paid_date']) : 'NULL';
    $db->query("INSERT INTO driver_salaries (driver_id, salary_month, basic, trip_allowance, overtime, bonus, deductions, net_salary, paid_date, payment_mode, status, notes) VALUES (" .
        (int)$_POST['driver_id'] . ", {$esc($month)}, $basic, $allow, $ot, $bonus, $ded, $net, $paid, {$esc($_POST['payment_mode'])}, {$esc($_POST['status'])}, {$esc($_POST['notes'])})");
    flash('ok', 'Salary entry saved in driver payroll table.');
    redirect('salaries.php');
}
if (isset($_GET['delete'])) {
    db()->query('DELETE FROM driver_salaries WHERE id=' . (int)$_GET['delete']);
    flash('ok', 'Salary row deleted.');
    redirect('salaries.php');
}
if (isset($_GET['mark_paid'])) {
    $pid = (int) $_GET['mark_paid'];
    db()->query("UPDATE driver_salaries SET status = 'Paid', paid_date = CURDATE() WHERE id = $pid");
    flash('ok', 'Salary marked paid.');
    redirect('salaries.php');
}
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$sql = "SELECT s.*, d.name AS driver_name FROM driver_salaries s JOIN drivers d ON d.id=s.driver_id WHERE 1=1";
if ($from) $sql .= " AND s.salary_month >= '" . $db->real_escape_string($from) . "'";
if ($to) $sql .= " AND s.salary_month <= '" . $db->real_escape_string($to) . "'";
$sql .= ' ORDER BY s.id DESC';
$rows = fetch_all($sql);
$drivers = fetch_all('SELECT * FROM drivers ORDER BY name');
$page_title = 'Driver Salary';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
  <h3><?= t('Add salary (separate payroll table)') ?></h3>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="save">
    <div class="field"><label><?= t('Driver') ?></label>
      <select name="driver_id"><?php foreach ($drivers as $d): ?><option value="<?= $d['id'] ?>"><?= h($d['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Month') ?></label><input type="month" name="salary_month" value="<?= date('Y-m') ?>" required></div>
    <div class="field"><label><?= t('Basic') ?></label><input name="basic" type="number" step="0.01" required></div>
    <div class="field"><label><?= t('Trip allowance') ?></label><input name="trip_allowance" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('Overtime') ?></label><input name="overtime" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('Bonus') ?></label><input name="bonus" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('Deductions') ?></label><input name="deductions" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('Paid date') ?></label><input type="date" name="paid_date"></div>
    <div class="field"><label><?= t('Mode') ?></label><select name="payment_mode"><option><?= t('Bank Transfer') ?></option><option>UPI</option><option><?= t('Cash') ?></option></select></div>
    <div class="field"><label><?= t('Status') ?></label><select name="status"><option><?= t('Pending') ?></option><option><?= t('Paid') ?></option></select></div>
    <div class="field span-3"><label><?= t('Notes') ?></label><input name="notes"></div>
    <div class="span-3"><button class="btn"><?= t('Save salary') ?></button></div>
  </form>
</div>
<div class="card">
  <form class="toolbar" method="get">
    <div class="field"><label><?= t('From month') ?></label><input type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label><?= t('To') ?></label><input type="date" name="to" value="<?= h($to) ?>"></div>
    <button class="btn"><?= t('Filter') ?></button>
    <a class="btn ghost" href="export.php?type=salaries&from=<?= h($from) ?>&to=<?= h($to) ?>"><?= t('Excel') ?></a>
  </form>
  <div class="table-wrap">
    <table class="data" id="dataTable">
      <thead><tr><th><?= t('Driver') ?></th><th><?= t('Month') ?></th><th><?= t('Basic') ?></th><th><?= t('Allowances') ?></th><th><?= t('Deductions') ?></th><th><?= t('Net') ?></th><th><?= t('Status') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['driver_name']) ?></td>
          <td><?= date('M Y', strtotime($r['salary_month'])) ?></td>
          <td><?= money((float)$r['basic']) ?></td>
          <td><?= money((float)$r['trip_allowance'] + (float)$r['overtime'] + (float)$r['bonus']) ?></td>
          <td><?= money((float)$r['deductions']) ?></td>
          <td><?= money((float)$r['net_salary']) ?></td>
          <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
          <td>
            <?php if ($r['status'] !== 'Paid'): ?><a href="?mark_paid=<?= $r['id'] ?>"><?= t('Mark paid') ?></a> ·<?php endif; ?>
            <a href="salary-slip.php?id=<?= $r['id'] ?>"><?= t('Slip') ?></a> ·
            <a href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete?') ?>')"><?= t('Delete') ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
