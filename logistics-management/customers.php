<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$db = db();

if (($_POST['action'] ?? '') === 'save') {
    $esc = fn($v) => "'" . $db->real_escape_string(trim((string) $v)) . "'";
    if (!empty($_POST['id'])) {
        $id = (int) $_POST['id'];
        $db->query("UPDATE customers SET name={$esc($_POST['name'])}, company={$esc($_POST['company'])}, phone={$esc($_POST['phone'])}, email={$esc($_POST['email'])}, gstin={$esc($_POST['gstin'])}, address={$esc($_POST['address'])}, city={$esc($_POST['city'])}, state={$esc($_POST['state'])}, pincode={$esc($_POST['pincode'])}, status={$esc($_POST['status'])} WHERE id=$id");
        flash('ok', 'Customer updated.');
    } else {
        $code = next_code('customers', 'customer_code', 'CUS');
        $db->query("INSERT INTO customers (customer_code, name, company, phone, email, gstin, address, city, state, pincode, status) VALUES ({$esc($code)}, {$esc($_POST['name'])}, {$esc($_POST['company'])}, {$esc($_POST['phone'])}, {$esc($_POST['email'])}, {$esc($_POST['gstin'])}, {$esc($_POST['address'])}, {$esc($_POST['city'])}, {$esc($_POST['state'])}, {$esc($_POST['pincode'])}, {$esc($_POST['status'])})");
        flash('ok', 'Customer added.');
    }
    redirect('customers.php');
}
if (isset($_GET['delete'])) {
    db()->query('DELETE FROM customers WHERE id = ' . (int) $_GET['delete']);
    flash('ok', 'Customer deleted.');
    redirect('customers.php');
}
$edit = !empty($_GET['edit']) ? fetch_one('SELECT * FROM customers WHERE id=?', 'i', [(int)$_GET['edit']]) : null;
$rows = fetch_all('SELECT * FROM customers ORDER BY id DESC');
$page_title = 'Customer Master';
include __DIR__ . '/includes/header.php';
?>
<div class="grid-2">
  <div class="card">
    <h3><?= $edit ? t('Edit customer') : t('Add customer') ?></h3>
    <form method="post" class="form-grid" style="grid-template-columns:1fr 1fr">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= h($edit['id'] ?? '') ?>">
      <div class="field"><label><?= t('Name') ?></label><input name="name" required value="<?= h($edit['name'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Company') ?></label><input name="company" value="<?= h($edit['company'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Phone') ?></label><input name="phone" value="<?= h($edit['phone'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Email') ?></label><input name="email" value="<?= h($edit['email'] ?? '') ?>"></div>
      <div class="field"><label><?= t('GSTIN') ?></label><input name="gstin" value="<?= h($edit['gstin'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Status') ?></label>
        <select name="status"><option <?= (($edit['status']??'')==='Active')?'selected':'' ?>><?= t('Active') ?></option><option <?= (($edit['status']??'')==='Inactive')?'selected':'' ?>><?= t('Inactive') ?></option></select>
      </div>
      <div class="field span-2"><label><?= t('Address') ?></label><input name="address" value="<?= h($edit['address'] ?? '') ?>"></div>
      <div class="field"><label><?= t('City') ?></label><input name="city" value="<?= h($edit['city'] ?? '') ?>"></div>
      <div class="field"><label><?= t('State') ?></label><input name="state" value="<?= h($edit['state'] ?? '') ?>"></div>
      <div class="field"><label><?= t('Pincode') ?></label><input name="pincode" value="<?= h($edit['pincode'] ?? '') ?>"></div>
      <div class="span-2"><button class="btn" type="submit"><?= t('Save') ?></button></div>
    </form>
  </div>
  <div class="card">
    <div class="toolbar">
      <input id="tableSearch" placeholder="<?= t('Search customers') ?>">
      <a class="btn ghost" href="export.php?type=customers"><?= t('Excel') ?></a>
    </div>
    <div class="table-wrap">
      <table class="data" id="dataTable">
        <thead><tr><th><?= t('Code') ?></th><th><?= t('Name') ?></th><th><?= t('GSTIN') ?></th><th><?= t('City') ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= h($r['customer_code']) ?></td>
            <td><?= h($r['name']) ?><br><small><?= h($r['company']) ?> · <?= h($r['phone']) ?></small></td>
            <td><?= h($r['gstin']) ?></td>
            <td><?= h($r['city']) ?>, <?= h($r['state']) ?></td>
            <td><a href="?edit=<?= $r['id'] ?>"><?= t('Edit') ?></a> · <a href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete?') ?>')"><?= t('Delete') ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
