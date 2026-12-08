<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_login();
header('Content-Type: application/json');
$stats = dashboard_stats();
$trend = fetch_all("SELECT booking_date AS d, COUNT(*) AS c, COALESCE(SUM(total_amount),0) AS revenue
  FROM bookings WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND status <> 'Cancelled'
  GROUP BY booking_date ORDER BY booking_date");
$status = fetch_all('SELECT status, COUNT(*) AS c FROM bookings GROUP BY status');
echo json_encode(['stats' => $stats, 'trend' => $trend, 'status' => $status]);
