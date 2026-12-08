<?php
require_once __DIR__ . '/auth.php';
require_login();
$page_title = $page_title ?? 'Dashboard';
$user = current_user();
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h(t($page_title)) ?> · RouteForge LMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main">
<?php include __DIR__ . '/navbar.php'; ?>
<div class="content">
<?php if ($m = flash('ok')): ?><div class="alert ok"><?= h($m) ?></div><?php endif; ?>
<?php if ($m = flash('bad')): ?><div class="alert bad"><?= h($m) ?></div><?php endif; ?>
