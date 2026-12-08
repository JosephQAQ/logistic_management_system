<?php
/**
 * Update these values to match your MySQL (XAMPP default shown).
 */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'logistics_db');
define('DB_USER', 'root');
define('DB_PASS', '');

function db(): mysqli {
    static $conn = null;
    if ($conn instanceof mysqli) {
        return $conn;
    }
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, (int) DB_PORT);
    if ($conn->connect_error) {
        $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, '', (int) DB_PORT);
        if ($conn->connect_error) {
            die('Database connection failed. Start MySQL and run install.php. ' . htmlspecialchars($conn->connect_error));
        }
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
