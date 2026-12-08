<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$type = $_GET['type'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$db = db();
$dateSql = function (string $col) use ($from, $to, $db) {
    $sql = '';
    if ($from) $sql .= " AND $col >= '" . $db->real_escape_string($from) . "'";
    if ($to) $sql .= " AND $col <= '" . $db->real_escape_string($to) . "'";
    return $sql;
};

if ($type === 'bookings') {
    $rows = fetch_all("SELECT b.booking_no, b.booking_date, c.name, b.origin, b.destination, b.cargo_type, b.freight_amount, b.gst_percent, b.gst_amount, b.total_amount, b.status
      FROM bookings b JOIN customers c ON c.id=b.customer_id WHERE 1=1" . $dateSql('b.booking_date'));
    excel_table('bookings.xls', ['Booking','Date','Customer','Origin','Destination','Cargo','Freight','GST%','GST','Total','Status'], $rows);
}
if ($type === 'invoices') {
    $st = $_GET['status'] ?? '';
    $sql = "SELECT i.invoice_no, i.invoice_date, c.name, i.subtotal, i.gst_percent, i.cgst, i.sgst, i.igst, i.total, i.paid_amount, i.status
      FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE 1=1" . $dateSql('i.invoice_date');
    if ($st) $sql .= " AND i.status = '" . $db->real_escape_string($st) . "'";
    $rows = fetch_all($sql);
    excel_table('invoices.xls', ['Invoice','Date','Customer','Subtotal','GST%','CGST','SGST','IGST','Total','Paid','Status'], $rows);
}
if ($type === 'customers') {
    excel_table('customers.xls', ['Code','Name','Company','Phone','GSTIN','City','State','Status'],
        fetch_all('SELECT customer_code, name, company, phone, gstin, city, state, status FROM customers'));
}
if ($type === 'vehicles') {
    excel_table('vehicles.xls', ['Vehicle','Type','Model','Capacity','Owner','Status','Insurance'],
        fetch_all('SELECT vehicle_no, type, model, capacity, owner_type, status, insurance_expiry FROM vehicles'));
}
if ($type === 'drivers') {
    excel_table('drivers.xls', ['Code','Name','Phone','License','License Expiry','Status'],
        fetch_all('SELECT driver_code, name, phone, license_no, license_expiry, status FROM drivers'));
}
if ($type === 'salaries') {
    $rows = fetch_all("SELECT d.name, s.salary_month, s.basic, s.trip_allowance, s.overtime, s.bonus, s.deductions, s.net_salary, s.status
      FROM driver_salaries s JOIN drivers d ON d.id=s.driver_id WHERE 1=1" . $dateSql('s.salary_month'));
    excel_table('driver-salary.xls', ['Driver','Month','Basic','Trip','OT','Bonus','Deductions','Net','Status'], $rows);
}
if ($type === 'expenses') {
    $rows = fetch_all("SELECT e.expense_date, e.category, v.vehicle_no, d.name, e.amount, e.payment_mode, e.description
      FROM expenses e LEFT JOIN vehicles v ON v.id=e.vehicle_id LEFT JOIN drivers d ON d.id=e.driver_id WHERE 1=1" . $dateSql('e.expense_date'));
    excel_table('expenses.xls', ['Date','Category','Vehicle','Driver','Amount','Mode','Description'], $rows);
}
if ($type === 'invoice_one') {
    $id = (int) ($_GET['id'] ?? 0);
    $inv = fetch_one("SELECT i.*, c.name FROM invoices i JOIN customers c ON c.id=i.customer_id WHERE i.id=?", 'i', [$id]);
    $items = fetch_all('SELECT description, hsn, qty, rate, amount FROM invoice_items WHERE invoice_id=?', 'i', [$id]);
    $rows = $items ?: [['', '', '', '', '']];
    excel_table(($inv['invoice_no'] ?? 'invoice') . '.xls', ['Description','HSN','Qty','Rate','Amount'], $rows);
}
if ($type === 'report') {
    $rows = fetch_all("SELECT b.booking_date, b.booking_no, c.name, b.origin, b.destination, b.total_amount, b.status
      FROM bookings b JOIN customers c ON c.id=b.customer_id WHERE 1=1" . $dateSql('b.booking_date'));
    excel_table('date-wise-report.xls', ['Date','Booking','Customer','Origin','Destination','Total','Status'], $rows);
}

flash('bad', 'Unknown export type.');
redirect('dashboard.php');
