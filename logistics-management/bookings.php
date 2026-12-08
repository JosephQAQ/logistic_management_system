<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
function insert_booking(array $p): string {
    $db = db();
    $code = next_code('bookings', 'booking_no', setting('booking_prefix', 'BK'));
    $freight = (float) ($p['freight_amount'] ?? 0);
    $percent = (float) (($p['gst_percent'] ?? '') !== '' ? $p['gst_percent'] : setting('gst_percent', '18'));
    $type = $p['gst_type'] ?: setting('gst_type', 'IGST');
    $g = gst_split($freight, $percent, $type);
    $vid = ($p['vehicle_id'] ?? '') !== '' ? (int) $p['vehicle_id'] : 'NULL';
    $did = ($p['driver_id'] ?? '') !== '' ? (int) $p['driver_id'] : 'NULL';
    $esc = fn($v) => "'" . $db->real_escape_string((string) $v) . "'";
    $norm = fn($d) => str_replace('T', ' ', $d);
    $pickup = ($p['pickup_date'] ?? '') !== '' ? $esc($norm($p['pickup_date'])) : 'NULL';
    $delivery = ($p['delivery_date'] ?? '') !== '' ? $esc($norm($p['delivery_date'])) : 'NULL';
    $sql = "INSERT INTO bookings (booking_no, customer_id, vehicle_id, driver_id, origin, destination, booking_date, pickup_date, delivery_date, cargo_type, weight, distance, freight_amount, gst_percent, gst_amount, total_amount, gst_type, status, notes) VALUES (
      {$esc($code)}, " . (int) $p['customer_id'] . ", $vid, $did, {$esc($p['origin'])}, {$esc($p['destination'])}, {$esc($p['booking_date'])}, $pickup, $delivery, {$esc($p['cargo_type'] ?? '')},
      " . (float) ($p['weight'] ?? 0) . ", " . (float) ($p['distance'] ?? 0) . ", $freight, $percent, {$g['gst']}, {$g['total']}, {$esc($type)}, {$esc($p['status'] ?? 'Booked')}, {$esc($p['notes'] ?? '')}
    )";
    $db->query($sql);
    return $code;
}

if (($_POST['action'] ?? '') === 'create') {
    $code = insert_booking($_POST);
    flash('ok', "Journey $code booked.");
    redirect('bookings.php');
}

if (($_POST['action'] ?? '') === 'bulk') {
    $count = count($_POST['customer_id'] ?? []);
    $made = 0;
    for ($i = 0; $i < $count; $i++) {
        if (empty($_POST['customer_id'][$i]) || empty($_POST['origin'][$i])) {
            continue;
        }
        insert_booking([
            'customer_id' => $_POST['customer_id'][$i],
            'vehicle_id' => $_POST['vehicle_id'][$i] ?? '',
            'driver_id' => $_POST['driver_id'][$i] ?? '',
            'origin' => $_POST['origin'][$i],
            'destination' => $_POST['destination'][$i],
            'booking_date' => $_POST['booking_date'][$i] ?: date('Y-m-d'),
            'pickup_date' => '',
            'delivery_date' => '',
            'cargo_type' => $_POST['cargo_type'][$i] ?? '',
            'weight' => $_POST['weight'][$i] ?? 0,
            'distance' => $_POST['distance'][$i] ?? 0,
            'freight_amount' => $_POST['freight_amount'][$i] ?? 0,
            'gst_percent' => $_POST['gst_percent'][$i] ?? setting('gst_percent', '18'),
            'gst_type' => $_POST['gst_type'][$i] ?? 'IGST',
            'status' => 'Booked',
            'notes' => 'Bulk booking',
        ]);
        $made++;
    }
    flash('ok', "$made journeys created from bulk entry.");
    redirect('bookings.php');
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    db()->query("DELETE FROM bookings WHERE id = $id");
    flash('ok', 'Booking removed.');
    redirect('bookings.php');
}

if (isset($_GET['status'], $_GET['id'])) {
    $st = db()->real_escape_string($_GET['status']);
    $id = (int) $_GET['id'];
    db()->query("UPDATE bookings SET status = '$st' WHERE id = $id");
    if ($st === 'In Transit') {
        $vid = fetch_one('SELECT vehicle_id FROM bookings WHERE id = ?', 'i', [$id])['vehicle_id'] ?? null;
        if ($vid) db()->query('UPDATE vehicles SET status = \'On Trip\' WHERE id = ' . (int) $vid);
    }
    if ($st === 'Delivered') {
        $vid = fetch_one('SELECT vehicle_id FROM bookings WHERE id = ?', 'i', [$id])['vehicle_id'] ?? null;
        if ($vid) db()->query('UPDATE vehicles SET status = \'Available\' WHERE id = ' . (int) $vid);
    }
    flash('ok', 'Status updated.');
    redirect('bookings.php');
}

if (isset($_GET['assign'], $_GET['vehicle_id']) || isset($_GET['assign_vehicle'])) {
    $id = (int) ($_GET['assign'] ?? $_GET['assign_vehicle'] ?? 0);
    $vid = (int) ($_GET['vehicle_id'] ?? 0);
    $b = $id ? fetch_one('SELECT * FROM bookings WHERE id = ?', 'i', [$id]) : null;
    if ($b && $vid) {
        $veh = fetch_one('SELECT driver_id FROM vehicles WHERE id = ?', 'i', [$vid]);
        $did = $veh['driver_id'] ? (int) $veh['driver_id'] : 'NULL';
        db()->query("UPDATE bookings SET vehicle_id = $vid, driver_id = $did, status = 'Assigned' WHERE id = $id");
        flash('ok', 'Vehicle & driver assigned (driver follows vehicle default).');
    } else {
        flash('bad', 'Pick a vehicle to assign.');
    }
    redirect('bookings.php');
}

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$status = $_GET['status_filter'] ?? '';
$q = $_GET['q'] ?? '';
$sql = "SELECT b.*, c.name AS customer_name, v.vehicle_no, d.name AS driver_name
  FROM bookings b JOIN customers c ON c.id = b.customer_id
  LEFT JOIN vehicles v ON v.id = b.vehicle_id
  LEFT JOIN drivers d ON d.id = b.driver_id WHERE 1=1";
if ($from) $sql .= " AND b.booking_date >= '" . db()->real_escape_string($from) . "'";
if ($to) $sql .= " AND b.booking_date <= '" . db()->real_escape_string($to) . "'";
if ($status) $sql .= " AND b.status = '" . db()->real_escape_string($status) . "'";
if ($q) {
    $qq = db()->real_escape_string($q);
    $sql .= " AND (b.booking_no LIKE '%$qq%' OR b.origin LIKE '%$qq%' OR b.destination LIKE '%$qq%' OR c.name LIKE '%$qq%')";
}
$sql .= ' ORDER BY b.id DESC';
$rows = fetch_all($sql);
$customers = fetch_all("SELECT * FROM customers WHERE status='Active' ORDER BY name");
$vehicles = fetch_all('SELECT * FROM vehicles ORDER BY vehicle_no');
$drivers = fetch_all('SELECT * FROM drivers ORDER BY name');
$view = $_GET['view'] ?? 'list';
$page_title = 'Journey Booking';
include __DIR__ . '/includes/header.php';
?>
<div class="toolbar">
  <a class="btn" href="bookings.php?view=single"><?= t('Single booking') ?></a>
  <a class="btn secondary" href="bookings.php?view=bulk"><?= t('Bulk booking') ?></a>
  <a class="btn ghost" href="export.php?type=bookings&from=<?= h($from) ?>&to=<?= h($to) ?>"><?= t('Excel export') ?></a>
</div>

<?php if ($view === 'single'): ?>
<div class="card">
  <h3><?= t('New journey') ?></h3>
  <form method="post" class="form-grid">
    <input type="hidden" name="action" value="create">
    <div class="field"><label><?= t('Customer') ?></label>
      <select name="customer_id" required><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?> · <?= h($c['company']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Origin') ?></label><input name="origin" required></div>
    <div class="field"><label><?= t('Destination') ?></label><input name="destination" required></div>
    <div class="field"><label><?= t('Booking date') ?></label><input type="date" name="booking_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label><?= t('Pickup') ?></label><input type="datetime-local" name="pickup_date"></div>
    <div class="field"><label><?= t('Delivery') ?></label><input type="datetime-local" name="delivery_date"></div>
    <div class="field"><label><?= t('Vehicle') ?></label>
      <select name="vehicle_id"><option value=""><?= t('Unassigned') ?></option><?php foreach ($vehicles as $v): ?><option value="<?= $v['id'] ?>"><?= h($v['vehicle_no']) ?> (<?= h($v['type']) ?>)</option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Driver') ?></label>
      <select name="driver_id"><option value=""><?= t('Unassigned') ?></option><?php foreach ($drivers as $d): ?><option value="<?= $d['id'] ?>"><?= h($d['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field"><label><?= t('Cargo') ?></label><input name="cargo_type"></div>
    <div class="field"><label><?= t('Weight (ton)') ?></label><input name="weight" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('Distance (km)') ?></label><input name="distance" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('Freight ₹') ?></label><input id="freight_amount" name="freight_amount" type="number" step="0.01" value="0"></div>
    <div class="field"><label><?= t('GST %') ?></label><input id="gst_percent" name="gst_percent" type="number" step="0.01" value="<?= h(setting('gst_percent','18')) ?>"></div>
    <div class="field"><label><?= t('GST type') ?></label>
      <select id="gst_type" name="gst_type"><option value="IGST"><?= t('IGST (inter-state)') ?></option><option value="CGST_SGST"><?= t('CGST + SGST') ?></option></select>
    </div>
    <div class="field"><label><?= t('Status') ?></label>
      <select name="status"><?php foreach (['Booked','Assigned','In Transit','Delivered'] as $st): ?><option value="<?= $st ?>"><?= t($st) ?></option><?php endforeach; ?></select>
    </div>
    <div class="field span-3"><label><?= t('Notes') ?></label><textarea name="notes"></textarea></div>
    <input type="hidden" id="subtotal">
    <p class="span-3" id="gstPreview"></p>
    <div class="span-3"><button class="btn" type="submit"><?= t('Save journey') ?></button></div>
  </form>
</div>
<?php elseif ($view === 'bulk'): ?>
<div class="card">
  <h3><?= t('Bulk journey booking') ?></h3>
  <form method="post">
    <input type="hidden" name="action" value="bulk">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th><?= t('Customer') ?></th><th><?= t('Origin') ?></th><th><?= t('Destination') ?></th><th><?= t('Date') ?></th><th><?= t('Vehicle') ?></th><th><?= t('Cargo') ?></th><th><?= t('Freight ₹') ?></th><th></th></tr></thead>
        <tbody id="bulkBody">
        <?php for ($i = 0; $i < 3; $i++): ?>
          <tr>
            <td><select name="customer_id[]"><option value=""><?= t('Select') ?></option><?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></td>
            <td><input name="origin[]"></td>
            <td><input name="destination[]"></td>
            <td><input type="date" name="booking_date[]" value="<?= date('Y-m-d') ?>"></td>
            <td><select name="vehicle_id[]"><option value="">-</option><?php foreach ($vehicles as $v): ?><option value="<?= $v['id'] ?>"><?= h($v['vehicle_no']) ?></option><?php endforeach; ?></select></td>
            <td><input name="cargo_type[]"></td>
            <td><input name="freight_amount[]" type="number" step="0.01"></td>
            <td><button type="button" class="btn ghost sm" onclick="removeRow(this)">✕</button></td>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
    </div>
    <p>
      <button type="button" class="btn ghost" onclick="addBookingRow()"><?= t('Add row') ?></button>
      <button class="btn" type="submit"><?= t('Save all journeys') ?></button>
    </p>
  </form>
</div>
<?php else: ?>
<div class="card">
  <form class="toolbar" method="get">
    <div class="field"><label><?= t('Search') ?></label><input id="tableSearch" name="q" value="<?= h($q) ?>" placeholder="<?= t('Booking, lane, customer') ?>"></div>
    <div class="field"><label><?= t('From') ?></label><input type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label><?= t('To') ?></label><input type="date" name="to" value="<?= h($to) ?>"></div>
    <div class="field"><label><?= t('Status') ?></label>
      <select name="status_filter"><option value=""><?= t('All') ?></option><?php foreach (['Booked','Assigned','In Transit','Delivered','Cancelled'] as $st): ?>
        <option <?= $status===$st?'selected':'' ?>><?= t($st) ?></option><?php endforeach; ?></select>
    </div>
    <button class="btn" type="submit"><?= t('Filter') ?></button>
  </form>
  <div class="table-wrap">
    <table class="data" id="dataTable">
      <thead><tr><th><?= t('No') ?></th><th><?= t('Date') ?></th><th><?= t('Customer') ?></th><th><?= t('Lane') ?></th><th><?= t('Vehicle / Driver') ?></th><th><?= t('GST') ?></th><th><?= t('Total') ?></th><th><?= t('Status') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['booking_no']) ?></td>
          <td><?= h($r['booking_date']) ?></td>
          <td><?= h($r['customer_name']) ?></td>
          <td><?= h($r['origin']) ?> → <?= h($r['destination']) ?></td>
          <td><?= h($r['vehicle_no'] ?: '-') ?><br><small><?= h($r['driver_name'] ?: '') ?></small></td>
          <td><?= h($r['gst_type']) ?> <?= h($r['gst_percent']) ?>%</td>
          <td><?= money((float)$r['total_amount']) ?></td>
          <td>
            <span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span><br>
            <a href="?id=<?= $r['id'] ?>&status=Assigned"><?= t('Assign') ?></a> ·
            <a href="?id=<?= $r['id'] ?>&status=In Transit"><?= t('Transit') ?></a> ·
            <a href="?id=<?= $r['id'] ?>&status=Delivered"><?= t('Delivered') ?></a> ·
            <a href="?id=<?= $r['id'] ?>&status=Cancelled" onclick="return confirm('<?= t('Cancel this booking?') ?>')"><?= t('Cancel') ?></a>
          </td>
          <td>
            <form method="get" style="display:flex;gap:4px;margin-bottom:4px">
              <input type="hidden" name="assign" value="<?= $r['id'] ?>">
              <select name="vehicle_id" style="padding:7px 10px;min-width:0"><?php foreach ($vehicles as $v): ?>
                <option value="<?= $v['id'] ?>" <?= $r['vehicle_id']==$v['id']?'selected':'' ?>><?= h($v['vehicle_no']) ?></option><?php endforeach; ?></select>
              <button class="btn ghost sm" type="submit" title="<?= t('Assign vehicle + its default driver') ?>"><?= t('Assign') ?></button>
            </form>
            <a class="btn sm" href="invoices.php?from_booking=<?= $r['id'] ?>"><?= t('Invoice') ?></a>
            <a class="btn ghost sm" href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete booking?') ?>')"><?= t('Delete') ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
