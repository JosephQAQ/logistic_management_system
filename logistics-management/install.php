<?php
/**
 * One-time installer. Open this file in the browser after MySQL is running.
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (isset($_GET['lang']) && isset(available_langs()[$_GET['lang']])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['host'] ?: '127.0.0.1';
    $port = $_POST['port'] ?: '3306';
    $user = $_POST['user'] ?: 'root';
    $pass = $_POST['pass'] ?? '';
    $name = preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['name'] ?: 'logistics_db');

    $config = file_get_contents(__DIR__ . '/config/database.php');
    $config = preg_replace("/define\('DB_HOST', '.*?'\);/", "define('DB_HOST', '" . addslashes($host) . "');", $config);
    $config = preg_replace("/define\('DB_PORT', '.*?'\);/", "define('DB_PORT', '" . addslashes($port) . "');", $config);
    $config = preg_replace("/define\('DB_NAME', '.*?'\);/", "define('DB_NAME', '" . addslashes($name) . "');", $config);
    $config = preg_replace("/define\('DB_USER', '.*?'\);/", "define('DB_USER', '" . addslashes($user) . "');", $config);
    $config = preg_replace("/define\('DB_PASS', '.*?'\);/", "define('DB_PASS', '" . addslashes($pass) . "');", $config);
    file_put_contents(__DIR__ . '/config/database.php', $config);

    mysqli_report(MYSQLI_REPORT_OFF);
    $mysqli = @new mysqli($host, $user, $pass, '', (int) $port);
    if ($mysqli->connect_error) {
        $error = 'Could not connect: ' . $mysqli->connect_error;
    } else {
        $mysqli->set_charset('utf8mb4');
        if (!$mysqli->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            $error = 'Could not create database: ' . $mysqli->error;
        } else {
            $mysqli->select_db($name);
            $sql = file_get_contents(__DIR__ . '/database/schema.sql');
            $parts = array_filter(array_map('trim', preg_split('/;\s*[\r\n]+/', $sql)));
            foreach ($parts as $stmt) {
                if ($stmt === '' || strpos($stmt, '--') === 0) {
                    continue;
                }
                if (!$mysqli->query($stmt)) {
                    $error = 'SQL error: ' . $mysqli->error . ' in: ' . substr($stmt, 0, 120);
                    break;
                }
            }
            if ($error === '') {
                $hash = password_hash('admin123', PASSWORD_DEFAULT);
                $stmt = $mysqli->prepare('UPDATE users SET password = ? WHERE username = ?');
                $admin = 'admin';
                $stmt->bind_param('ss', $hash, $admin);
                $stmt->execute();
                header('Location: login.php?installed=1');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= t('Install RouteForge LMS') ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-wrap">
  <div class="login-card" style="grid-template-columns:1fr">
    <div class="login-form">
      <h3><?= t('Install Logistics Management System') ?></h3>
      <p><?= t('Start MySQL (XAMPP/WAMP), then create the database and sample data.') ?></p>
      <?php if ($error): ?><div class="alert bad"><?= htmlspecialchars($error) ?></div><?php endif; ?>
      <form method="post" class="stack">
        <label><?= t('MySQL host') ?></label>
        <input name="host" value="127.0.0.1">
        <label><?= t('Port') ?></label>
        <input name="port" value="3306">
        <label><?= t('Username') ?></label>
        <input name="user" value="root">
        <label><?= t('Password') ?></label>
        <input name="pass" type="password" value="">
        <label><?= t('Database name') ?></label>
        <input name="name" value="logistics_db">
        <button class="btn" type="submit"><?= t('Create database & sample data') ?></button>
      </form>
      <div style="display:flex;gap:8px;margin-top:14px">
        <a class="btn ghost sm" href="?lang=en">EN</a>
        <a class="btn ghost sm" href="?lang=zh">繁體中文</a>
      </div>
      <p class="meta"><?= t('Default login after install') ?>: <strong>admin / admin123</strong></p>
      <p style="margin-top:12px"><a class="btn ghost" href="login.php">← <?= t('Return to login') ?></a></p>
    </div>
  </div>
</body>
</html>
