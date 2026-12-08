<?php
require_once dirname(__DIR__) . '/config/database.php';

function h(?string $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function flash(string $key, ?string $message = null) {
    if (!isset($_SESSION)) {
        session_start();
    }
    if ($message === null) {
        $msg = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    $_SESSION['flash'][$key] = $message;
}

function setting(string $key, string $default = ''): string {
    $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->bind_param('s', $key);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    return $row['setting_value'] ?? $default;
}

function save_setting(string $key, string $value): void {
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    $stmt->bind_param('ss', $key, $value);
    $stmt->execute();
}

function money(float $n): string {
    return '₹' . number_format($n, 2);
}

function next_code(string $table, string $column, string $prefix): string {
    $sql = "SELECT $column FROM $table WHERE $column LIKE CONCAT(?, '%') ORDER BY id DESC LIMIT 1";
    $stmt = db()->prepare($sql);
    $stmt->bind_param('s', $prefix);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if (!$row) {
        return $prefix . '0001';
    }
    $num = (int) preg_replace('/\D/', '', substr($row[$column], strlen($prefix)));
    return $prefix . str_pad((string) ($num + 1), 4, '0', STR_PAD_LEFT);
}

function gst_split(float $subtotal, float $percent, string $type): array {
    $gst = round($subtotal * $percent / 100, 2);
    if ($type === 'CGST_SGST') {
        $half = round($gst / 2, 2);
        return ['gst' => $gst, 'cgst' => $half, 'sgst' => $gst - $half, 'igst' => 0.0, 'total' => $subtotal + $gst];
    }
    return ['gst' => $gst, 'cgst' => 0.0, 'sgst' => 0.0, 'igst' => $gst, 'total' => $subtotal + $gst];
}

function fetch_all(string $sql, string $types = '', array $params = []): array {
    $stmt = db()->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function fetch_one(string $sql, string $types = '', array $params = []): ?array {
    $rows = fetch_all($sql, $types, $params);
    return $rows[0] ?? null;
}

function status_class(string $status): string {
    $map = [
        'Active' => 'ok', 'Available' => 'ok', 'Paid' => 'ok', 'Delivered' => 'ok',
        'Booked' => 'info', 'Assigned' => 'info', 'Unpaid' => 'warn', 'Pending' => 'warn',
        'Partial' => 'warn', 'In Transit' => 'info', 'On Trip' => 'info',
        'Cancelled' => 'bad', 'Inactive' => 'muted', 'Maintenance' => 'warn',
    ];
    return $map[$status] ?? 'muted';
}

function excel_table(string $filename, array $headers, array $rows): void {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head><meta charset="UTF-8"></head><body><table border="1">';
    echo '<tr>';
    foreach ($headers as $h) {
        echo '<th>' . h((string) $h) . '</th>';
    }
    echo '</tr>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . h((string) $cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</table></body></html>';
    exit;
}

function dashboard_stats(): array {
    $db = db();
    $today = date('Y-m-d');
    $monthStart = date('Y-m-01');
    $count = fn(string $sql) => (int) $db->query($sql)->fetch_row()[0];
    $sum = fn(string $sql) => (float) ($db->query($sql)->fetch_row()[0] ?? 0);

    return [
        'bookings_today' => $count("SELECT COUNT(*) FROM bookings WHERE booking_date = '$today' AND status <> 'Cancelled'"),
        'bookings_month' => $count("SELECT COUNT(*) FROM bookings WHERE booking_date >= '$monthStart' AND status <> 'Cancelled'"),
        'in_transit' => $count("SELECT COUNT(*) FROM bookings WHERE status = 'In Transit'"),
        'revenue_month' => $sum("SELECT COALESCE(SUM(total),0) FROM invoices WHERE invoice_date >= '$monthStart'"),
        'unpaid' => $sum("SELECT COALESCE(SUM(total - paid_amount),0) FROM invoices WHERE status <> 'Paid'"),
        'customers' => $count("SELECT COUNT(*) FROM customers WHERE status = 'Active'"),
        'vehicles' => $count("SELECT COUNT(*) FROM vehicles WHERE status <> 'Inactive'"),
        'drivers' => $count("SELECT COUNT(*) FROM drivers WHERE status <> 'Inactive'"),
        'expenses_month' => $sum("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date >= '$monthStart'"),
        'salary_pending' => $sum("SELECT COALESCE(SUM(net_salary),0) FROM driver_salaries WHERE status = 'Pending'"),
    ];
}
