<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) {
    redirect('dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (login_user($_POST['username'] ?? '', $_POST['password'] ?? '')) {
        redirect('dashboard.php');
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h(t('Sign in')) ?> · RouteForge LMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-wrap">
  <div class="login-card">
    <div class="login-art">
      <p style="letter-spacing:.2em;text-transform:uppercase;opacity:.7"><?= t('Fleet · Freight · Finance') ?></p>
      <h2><?= t('Move cargo. Control cost. Close invoices.') ?></h2>
      <p><?= t('Admin dashboard, GST billing, driver payroll and date-wise reports in one desk.') ?></p>
    </div>
    <div class="login-form">
      <h3><?= t('Operations login') ?></h3>
      <p class="meta"><?= t('Use admin / admin123 after running install.php') ?></p>
      <?php if (isset($_GET['installed'])): ?><div class="alert ok"><?= t('Database ready. Sign in below.') ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert bad"><?= h(t($error)) ?></div><?php endif; ?>
      <form method="post" class="stack">
        <label><?= t('Username') ?></label>
        <input name="username" value="admin" required>
        <label><?= t('Password') ?></label>
        <input name="password" type="password" value="admin123" required>
        <button class="btn" type="submit"><?= t('Enter dashboard') ?></button>
        <a class="btn ghost" href="install.php"><?= t('Run installer') ?></a>
      </form>
      <div style="display:flex;gap:8px;margin-top:14px">
        <a class="btn ghost sm" style="<?= current_lang() === 'en' ? 'border-color:var(--copper);color:var(--copper)' : '' ?>" href="?lang=en">EN</a>
        <a class="btn ghost sm" style="<?= current_lang() === 'zh' ? 'border-color:var(--copper);color:var(--copper)' : '' ?>" href="?lang=zh">繁體中文</a>
      </div>
    </div>
  </div>
</body>
</html>
