<?php $cur = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar" id="sidebar">
  <div class="brand">
    <div class="brand-mark">RF</div>
    <div>
      <h1>RouteForge</h1>
      <p><?= t('Logistics LMS') ?></p>
    </div>
  </div>
  <nav class="nav">
    <div class="nav-section"><?= t('Overview') ?></div>
    <a class="<?= $cur === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 13h7V4H4v9zm9 7h7v-9h-7v9zM4 20h7v-5H4v5zm9-16v5h7V4h-7z"/></svg>
      <?= t('Dashboard') ?>
    </a>
    <div class="nav-section"><?= t('Operations') ?></div>
    <a class="<?= $cur === 'bookings.php' ? 'active' : '' ?>" href="bookings.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7h13l5 5v7H3V7z"/><path d="M16 7v5h5"/></svg>
      <?= t('Journey Booking') ?>
    </a>
    <a class="<?= $cur === 'invoices.php' || $cur === 'invoice-view.php' ? 'active' : '' ?>" href="invoices.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
      <?= t('Invoices') ?>
    </a>
    <a class="<?= $cur === 'reports.php' ? 'active' : '' ?>" href="reports.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19V5M10 19V9M16 19V7M22 19H2"/></svg>
      <?= t('Reports') ?>
    </a>
    <div class="nav-section"><?= t('Finance') ?></div>
    <a class="<?= $cur === 'salaries.php' ? 'active' : '' ?>" href="salaries.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v10M9 10h4.5a2 2 0 010 4H9"/></svg>
      <?= t('Driver Salary') ?>
    </a>
    <a class="<?= $cur === 'expenses.php' ? 'active' : '' ?>" href="expenses.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h10M4 17h7"/></svg>
      <?= t('Expenses') ?>
    </a>
    <div class="nav-section"><?= t('Masters') ?></div>
    <a class="<?= $cur === 'customers.php' ? 'active' : '' ?>" href="customers.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="3"/><path d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
      <?= t('Customers') ?>
    </a>
    <a class="<?= $cur === 'vehicles.php' ? 'active' : '' ?>" href="vehicles.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="7" width="15" height="10" rx="2"/><path d="M16 9h4l3 4v4h-7V9z"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/></svg>
      <?= t('Vehicles') ?>
    </a>
    <a class="<?= $cur === 'drivers.php' ? 'active' : '' ?>" href="drivers.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="3"/><path d="M5 20a7 7 0 0114 0"/></svg>
      <?= t('Drivers') ?>
    </a>
    <a class="<?= $cur === 'settings.php' ? 'active' : '' ?>" href="settings.php">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 01-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 01-4 0v-.1a1.7 1.7 0 00-1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 01-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 010-4h.1a1.7 1.7 0 001.5-1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 012.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 014 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 012.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9c.3.7 1 1.2 1.8 1.2H21a2 2 0 010 4h-.1a1.7 1.7 0 00-1.5 1z"/></svg>
      <?= t('GST & Bank') ?>
    </a>
  </nav>
  <div style="display:flex;gap:6px;padding:10px 12px 4px">
    <a class="btn ghost sm" style="<?= current_lang() === 'en' ? 'border-color:var(--copper);color:var(--copper)' : '' ?>" href="<?= h(lang_url('en')) ?>">EN</a>
    <a class="btn ghost sm" style="<?= current_lang() === 'zh' ? 'border-color:var(--copper);color:var(--copper)' : '' ?>" href="<?= h(lang_url('zh')) ?>">繁體中文</a>
  </div>
  <div class="sidebar-foot">© <?= date('Y') ?> RouteForge Fleet</div>
</aside>
