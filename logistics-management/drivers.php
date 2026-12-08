<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$db = db();
if (($_POST['action'] ?? '') === 'save') {
    $esc = fn($v) => "'" . $db->real_escape_string(trim((string) $v)) . "'";
    $exp = $_POST['license_expiry'] !== '' ? $esc($_POST['license_expiry']) : 'NULL';
    if (!empty($_POST['id'])) {
        $id = (int) $_POST['id'];
        $db->query("UPDATE drivers SET name={$esc($_POST['name'])}, phone={$esc($_POST['phone'])}, license_no={$esc($_POST['license_no'])}, license_expiry=$exp, address={$esc($_POST['address'])}, status={$esc($_POST['status'])} WHERE id=$id");
        flash('ok', 'Driver updated.');
    } else {
        $code = next_code('drivers', 'driver_code', 'DRV');
        $db->query("INSERT INTO drivers (driver_code, name, phone, license_no, license_expiry, address, status) VALUES ({$esc($code)}, {$esc($_POST['name'])}, {$esc($_POST['phone'])}, {$esc($_POST['license_no'])}, $exp, {$esc($_POST['address'])}, {$esc($_POST['status'])})");
        flash('ok', 'Driver added.');
    }
    redirect('drivers.php');
}
if (isset($_GET['delete'])) {
    db()->query('DELETE FROM drivers WHERE id=' . (int)$_GET['delete']);
    flash('ok', 'Driver deleted.');
    redirect('drivers.php');
}
$edit = !empty($_GET['edit']) ? fetch_one('SELECT * FROM drivers WHERE id=?', 'i', [(int)$_GET['edit']]) : null;
$rows = fetch_all('SELECT * FROM drivers ORDER BY id DESC');
$page_title = 'Driver Master';
include __DIR__ . '/includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3><?= $edit ? t('Edit driver') : t('Add driver') ?></h3>
    <form method="post" class="form-grid" style="grid-template-columns:1fr 1fr">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
      <div class="field"><label><?= t('Name') ?></label><input name="name" required value="<?= h($edit['name'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Phone') ?></label><input name="phone" value="<?= h($edit['phone'] ?? '') ?>"></div>
      <div class="field"><label><?= t('License no') ?></label><input name="license_no" value="<?= h($edit['license_no'] ?? '') ?>"></div>
      <div class="field"><label><?= t('License expiry') ?></label><input type="date" name="license_expiry" value="<?= h($edit['license_expiry'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Status') ?></label>
        <select name="status"><?php foreach (['Active','On Trip','Inactive'] as $s): ?>
          <option <?= (($edit['status']??'')===$s)?'selected':'' ?>><?= t($s) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label><?= t('Address') ?></label><input name="address" value="<?= h($edit['address'] ?? '') ?>"></div>
      <div class="span-2"><button class="btn"><?= t('Save driver') ?></button></div>
    </form>
  </div>
  <div class="card">
    <div class="toolbar">
      <input id="tableSearch" placeholder="<?= t('Search drivers') ?>" style="margin-bottom:12px;width:100%">
      <a class="btn ghost" href="export.php?type=drivers"><?= t('Excel') ?></a>
    </div>
    <table class="data" id="dataTable">
      <thead><tr><th><?= t('Code') ?></th><th><?= t('Name') ?></th><th><?= t('License') ?></th><th><?= t('Status') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['driver_code']) ?></td>
          <td><?= h($r['name']) ?><br><small><?= h($r['phone']) ?></small></td>
          <td><?= h($r['license_no']) ?><br><small><?= h($r['license_expiry']) ?></small></td>
          <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
          <td><a href="?edit=<?= $r['id'] ?>"><?= t('Edit') ?></a> · <a href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete?') ?>')"><?= t('Delete') ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
