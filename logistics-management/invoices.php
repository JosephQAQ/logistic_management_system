<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$db = db();

function invoice_status(float $total, float $paid): string {
    if ($paid <= 0) return 'Unpaid';
    if ($paid + 0.009 >= $total) return 'Paid';
    return 'Partial';
}

if (($_POST['action'] ?? '') === 'create') {
    $code = next_code('invoices', 'invoice_no', setting('invoice_prefix', 'INV'));
    $subtotal = (float) $_POST['subtotal'];
    $percent = (float) $_POST['gst_percent'];
    $type = $_POST['gst_type'];
    $g = gst_split($subtotal, $percent, $type);
    $paid = (float) $_POST['paid_amount'];
    $st = invoice_status($g['total'], $paid);
    $bid = $_POST['booking_id'] !== '' ? (int) $_POST['booking_id'] : 'NULL';
    $esc = fn($v) => "'" . $db->real_escape_string((string) $v) . "'";
    $due = $_POST['due_date'] !== '' ? $esc($_POST['due_date']) : 'NULL';
    $db->query("INSERT INTO invoices (invoice_no, booking_id, customer_id, invoice_date, due_date, subtotal, gst_percent, gst_type, cgst, sgst, igst, total, paid_amount, status, notes) VALUES (
      {$esc($code)}, $bid, " . (int) $_POST['customer_id'] . ", {$esc($_POST['invoice_date'])}, $due, $subtotal, $percent, {$esc($type)}, {$g['cgst']}, {$g['sgst']}, {$g['igst']}, {$g['total']}, $paid, {$esc($st)}, {$esc($_POST['notes'] ?? '')}
    )");
    $iid = $db->insert_id;
    $descs = $_POST['item_desc'] ?? [];
    foreach ($descs as $i => $desc) {
        if (trim($desc) === '') continue;
        $qty = (float) ($_POST['item_qty'][$i] ?? 1);
        $rate = (float) ($_POST['item_rate'][$i] ?? 0);
        $amt = $qty * $rate;
        $hsn = $db->real_escape_string($_POST['item_hsn'][$i] ?? '');
        $d = $db->real_escape_string($desc);
        $db->query("INSERT INTO invoice_items (invoice_id, description, hsn, qty, rate, amount) VALUES ($iid, '$d', '$hsn', $qty, $rate, $amt)");
    }
    flash('ok', "Invoice $code generated.");
    redirect('invoice-view.php?id=' . $iid);
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    db()->query('DELETE FROM invoice_items WHERE invoice_id = ' . $id);
    db()->query('DELETE FROM invoices WHERE id = ' . $id);
    flash('ok', 'Invoice removed.');
    redirect('invoices.php');
}

if (($_POST['action'] ?? '') === 'record_payment') {
    $iid = (int) ($_POST['invoice_id'] ?? 0);
    $add = (float) ($_POST['add_payment'] ?? 0);
    $inv = $iid ? fetch_one('SELECT total, paid_amount FROM invoices WHERE id = ?', 'i', [$iid]) : null;
    if ($inv && $add > 0) {
        $newPaid = (float) $inv['paid_amount'] + $add;
        $st = invoice_status((float) $inv['total'], $newPaid);
        $stmt = $db->prepare('UPDATE invoices SET paid_amount = ?, status = ? WHERE id = ?');
        $stmt->bind_param('dsi', $newPaid, $st, $iid);
        $stmt->execute();
        flash('ok', 'Payment recorded.');
    } else {
        flash('bad', 'Invalid payment amount.');
    }
    redirect('invoices.php');
}

$fromBooking = null;
if (!empty($_GET['from_booking'])) {
    $fromBooking = fetch_one('SELECT * FROM bookings WHERE id = ?', 'i', [(int) $_GET['from_booking']]);
}

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$q = $_GET['q'] ?? '';
$status = $_GET['status_filter'] ?? '';
$sql = "SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE 1=1";
if ($from) $sql .= " AND i.invoice_date >= '" . $db->real_escape_string($from) . "'";
if ($to) $sql .= " AND i.invoice_date <= '" . $db->real_escape_string($to) . "'";
if ($status) $sql .= " AND i.status = '" . $db->real_escape_string($status) . "'";
if ($q) {
    $qq = $db->real_escape_string($q);
    $sql .= " AND (i.invoice_no LIKE '%$qq%' OR c.name LIKE '%$qq%')";
}
$sql .= ' ORDER BY i.id DESC';
$rows = fetch_all($sql);
$customers = fetch_all("SELECT * FROM customers WHERE status='Active' ORDER BY name");
$bookings = fetch_all('SELECT id, booking_no, origin, destination, freight_amount FROM bookings ORDER BY id DESC LIMIT 50');
$view = isset($_GET['new']) || $fromBooking ? 'form' : 'list';
$page_title = 'Invoices';
include __DIR__ . '/includes/header.php';
$defaultGst = setting('gst_percent', '18');
?>
<div class="toolbar">
  <a class="btn" href="invoices.php?new=1"><?= t('New invoice') ?></a>
  <a class="btn ghost" href="export.php?type=invoices&from=<?= h($from) ?>&to=<?= h($to) ?>"><?= t('Excel export') ?></a>
</div>
<?php if ($view === 'form'): ?>
<div class="card">
  <h3><?= t('Generate invoice') ?></h3>
  <form method="post" class="form-grid" id="invForm">
    <input type="hidden" name="action" value="create">
    <div class="field"><label><?= t('Customer') ?></label>
      <select name="customer_id" required>
        <?php foreach ($customers as $c): ?>
          <option value="<?= $c['id'] ?>" <?= ($fromBooking && $fromBooking['customer_id']==$c['id'])?'selected':'' ?>><?= h($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label><?= t('Linked booking') ?></label>
      <select name="booking_id">
        <option value="">None</option>
        <?php foreach ($bookings as $b): ?>
          <option value="<?= $b['id'] ?>" <?= ($fromBooking && $fromBooking['id']==$b['id'])?'selected':'' ?>><?= h($b['booking_no']) ?> · <?= h($b['origin']) ?>→<?= h($b['destination']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label><?= t('Invoice date') ?></label><input type="date" name="invoice_date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label><?= t('Due date') ?></label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+15 days')) ?>"></div>
    <div class="field"><label><?= t('Subtotal ₹') ?></label><input id="subtotal" name="subtotal" type="number" step="0.01" value="<?= h($fromBooking['freight_amount'] ?? 0) ?>"></div>
    <div class="field"><label><?= t('GST %') ?></label><input id="gst_percent" name="gst_percent" type="number" step="0.01" value="<?= h($fromBooking['gst_percent'] ?? $defaultGst) ?>"></div>
    <div class="field"><label><?= t('GST type') ?></label>
      <select id="gst_type" name="gst_type">
        <option value="IGST" <?= (($fromBooking['gst_type'] ?? '')==='IGST')?'selected':'' ?>>IGST</option>
        <option value="CGST_SGST" <?= (($fromBooking['gst_type'] ?? '')==='CGST_SGST')?'selected':'' ?>>CGST + SGST</option>
      </select>
    </div>
    <div class="field"><label><?= t('CGST') ?></label><input id="cgst" name="cgst" readonly></div>
    <div class="field"><label><?= t('SGST') ?></label><input id="sgst" name="sgst" readonly></div>
    <div class="field"><label><?= t('IGST') ?></label><input id="igst" name="igst" readonly></div>
    <div class="field"><label><?= t('Total') ?></label><input id="total_amount" name="total" readonly></div>
    <div class="field"><label><?= t('Amount received') ?></label><input name="paid_amount" type="number" step="0.01" value="0"></div>
    <div class="field span-3"><label><?= t('Notes') ?></label><textarea name="notes"></textarea></div>
    <div class="span-3">
      <label><?= t('Line items') ?></label>
      <table class="data">
        <thead><tr><th><?= t('Description') ?></th><th><?= t('HSN') ?></th><th><?= t('Qty') ?></th><th><?= t('Rate') ?></th></tr></thead>
        <tbody>
          <tr>
            <td><input name="item_desc[]" value="<?= $fromBooking ? h($fromBooking['origin'].' to '.$fromBooking['destination'].' freight') : '' ?>"></td>
            <td><input name="item_hsn[]" value="996511"></td>
            <td><input name="item_qty[]" type="number" step="0.01" value="1"></td>
            <td><input name="item_rate[]" type="number" step="0.01" value="<?= h($fromBooking['freight_amount'] ?? 0) ?>"></td>
          </tr>
          <tr>
            <td><input name="item_desc[]"></td>
            <td><input name="item_hsn[]"></td>
            <td><input name="item_qty[]" type="number" step="0.01" value="1"></td>
            <td><input name="item_rate[]" type="number" step="0.01"></td>
          </tr>
        </tbody>
      </table>
      <p id="gstPreview"></p>
      <button class="btn" type="submit"><?= t('Generate invoice') ?></button>
    </div>
  </form>
</div>
<?php else: ?>
<div class="card">
  <form class="toolbar" method="get">
    <div class="field"><label><?= t('Search') ?></label><input id="tableSearch" name="q" value="<?= h($q) ?>"></div>
    <div class="field"><label><?= t('From') ?></label><input type="date" name="from" value="<?= h($from) ?>"></div>
    <div class="field"><label><?= t('To') ?></label><input type="date" name="to" value="<?= h($to) ?>"></div>
    <div class="field"><label><?= t('Status') ?></label>
      <select name="status_filter"><option value=""><?= t('All') ?></option><?php foreach (['Unpaid','Partial','Paid'] as $st): ?>
        <option <?= $status===$st?'selected':'' ?>><?= t($st) ?></option><?php endforeach; ?></select>
    </div>
    <button class="btn"><?= t('Filter') ?></button>
    <a class="btn ghost" href="export.php?type=invoices&from=<?= h($from) ?>&to=<?= h($to) ?>&status=<?= h($status) ?>"><?= t('Excel export') ?></a>
  </form>
  <div class="table-wrap">
    <table class="data" id="dataTable">
      <thead><tr><th><?= t('Invoice') ?></th><th><?= t('Date') ?></th><th><?= t('Customer') ?></th><th><?= t('GST') ?></th><th><?= t('Total') ?></th><th><?= t('Paid') ?></th><th><?= t('Status') ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['invoice_no']) ?></td>
          <td><?= h($r['invoice_date']) ?></td>
          <td><?= h($r['customer_name']) ?></td>
          <td><?= h($r['gst_type']) ?> <?= h($r['gst_percent']) ?>%</td>
          <td><?= money((float)$r['total']) ?></td>
          <td><?= money((float)$r['paid_amount']) ?></td>
          <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
          <td>
            <a class="btn sm" href="invoice-view.php?id=<?= $r['id'] ?>"><?= t('View / PDF') ?></a>
            <a class="btn ghost sm" href="invoice-view.php?id=<?= $r['id'] ?>&receipt=1"><?= t('Receipt') ?></a>
            <?php if ($r['status'] !== 'Paid'): ?>
            <form method="post" style="display:inline-flex;gap:4px;margin-top:4px" onsubmit="return confirm('<?= t('Record this payment?') ?>')">
              <input type="hidden" name="action" value="record_payment">
              <input type="hidden" name="invoice_id" value="<?= $r['id'] ?>">
              <input name="add_payment" type="number" step="0.01" min="0.01" max="<?= (float)$r['total'] - (float)$r['paid_amount'] ?>" placeholder="₹ pay" required style="width:90px;padding:7px 10px">
              <button class="btn ok sm" type="submit"><?= t('Pay') ?></button>
            </form>
            <?php endif; ?>
            <a class="btn ghost sm" href="?delete=<?= $r['id'] ?>" onclick="return confirm('<?= t('Delete invoice and its line items?') ?>')"><?= t('Delete') ?></a>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
