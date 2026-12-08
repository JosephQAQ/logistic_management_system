<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$db = db();
if (($_POST['action'] ?? '') === 'save') {
    $esc = fn($v) => "'" . $db->real_escape_string(trim((string) $v)) . "'";
    $did = $_POST['driver_id'] !== '' ? (int) $_POST['driver_id'] : 'NULL';
    $ins = $_POST['insurance_expiry'] !== '' ? $esc($_POST['insurance_expiry']) : 'NULL';
    $fit = $_POST['fitness_expiry'] !== '' ? $esc($_POST['fitness_expiry']) : 'NULL';
    if (!empty($_POST['id'])) {
        $id = (int) $_POST['id'];
        $db->query("UPDATE vehicles SET vehicle_no={$esc($_POST['vehicle_no'])}, type={$esc($_POST['type'])}, model={$esc($_POST['model'])}, capacity={$esc($_POST['capacity'])}, owner_type={$esc($_POST['owner_type'])}, driver_id=$did, insurance_expiry=$ins, fitness_expiry=$fit, status={$esc($_POST['status'])} WHERE id=$id");
        flash('ok', 'Vehicle updated.');
    } else {
        $db->query("INSERT INTO vehicles (vehicle_no, type, model, capacity, owner_type, driver_id, insurance_expiry, fitness_expiry, status) VALUES ({$esc($_POST['vehicle_no'])}, {$esc($_POST['type'])}, {$esc($_POST['model'])}, {$esc($_POST['capacity'])}, {$esc($_POST['owner_type'])}, $did, $ins, $fit, {$esc($_POST['status'])})");
        flash('ok', 'Vehicle added.');
    }
    redirect('vehicles.php');
}
if (isset($_GET['delete'])) {
    db()->query('DELETE FROM vehicles WHERE id=' . (int)$_GET['delete']);
    flash('ok', 'Vehicle deleted.');
    redirect('vehicles.php');
}
$edit = !empty($_GET['edit']) ? fetch_one('SELECT * FROM vehicles WHERE id=?', 'i', [(int)$_GET['edit']]) : null;
$rows = fetch_all('SELECT v.*, d.name AS driver_name FROM vehicles v LEFT JOIN drivers d ON d.id=v.driver_id ORDER BY v.id DESC');
$drivers = fetch_all('SELECT * FROM drivers ORDER BY name');
$page_title = 'Vehicle Master';
include __DIR__ . '/includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3><?= $edit ? t('Edit vehicle') : t('Add vehicle') ?></h3>
    <form method="post" class="form-grid" style="grid-template-columns:1fr 1fr">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
      <div class="field"><label><?= t('Vehicle no') ?></label><input name="vehicle_no" required value="<?= h($edit['vehicle_no'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Type') ?></label>
        <select name="type"><?php foreach (['Truck','Trailer','Container','Mini Truck','Tanker'] as $t): ?>
          <option <?= (($edit['type']??'')===$t)?'selected':'' ?>><?= $t ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label><?= t('Model') ?></label><input name="model" value="<?= h($edit['model'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Capacity') ?></label><input name="capacity" value="<?= h($edit['capacity'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Owner') ?></label>
        <select name="owner_type"><option>Own</option><option <?= (($edit['owner_type']??'')==='Hired')?'selected':'' ?>>Hired</option></select>
      </div>
      <div class="field"><label><?= t('Default driver') ?></label>
        <select name="driver_id"><option value=""><?= t('None') ?></option><?php foreach ($drivers as $d): ?>
          <option value="<?= $d['id'] ?>" <?= (($edit['driver_id']??'')==$d['id'])?'selected':'' ?>><?= h($d['name']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="field"><label><?= t('Insurance expiry') ?></label><input type="date" name="insurance_expiry" value="<?= h($edit['insurance_expiry'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Fitness expiry') ?></label><input type="date" name="fitness_expiry" value="<?= h($edit['fitness_expiry'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Status') ?></label>
        <select name="status"><?php foreach (['Available','On Trip','Maintenance','Inactive'] as $s): ?>
          <option <?= (($edit['status']??'')===$s)?'selected':'' ?>><?= t($s) ?></option><?php endforeach; ?></select>
      </div>
      <div class="span-2"><button class="btn"><?= t('Save vehicle') ?></button></div>
    </form>
  </div>
  <div class="card">
    <div class="toolbar"><input id="tableSearch" placeholder="<?= t('Search vehicles') ?>"><a class="btn ghost" href="export.php?type=vehicles"><?= t('Excel') ?></a></div>
    <div class="table-wrap">
      <table class="data" id="dataTable">
        <thead><tr><th><?= t('Number') ?></th><th><?= t('Type') ?></th><th><?= t('Driver') ?></th><th><?= t('Status') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= h($r['vehicle_no']) ?><br><small><?= h($r['model']) ?> · <?= h($r['capacity']) ?></small></td>
            <td><?= h($r['type']) ?> / <?= h($r['owner_type']) ?></td>
            <td><?= h($r['driver_name'] ?: '-') ?></td>
            <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
            <td><a href="?edit=<?= $r['id'] ?>"><?= t('Edit') ?></a> · <a href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete?') ?>')"><?= t('Delete') ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
