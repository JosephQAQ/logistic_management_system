<header class="navbar">
  <div style="display:flex;gap:12px;align-items:center">
    <button class="menu-btn" type="button" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
    <div>
      <h2><?= h(t($page_title)) ?></h2>
      <div class="meta"><span class="live-dot"></span><?= t('Live operations') ?> · <?= date('d M Y, h:i A') ?></div>
    </div>
  </div>
  <div class="user-chip">
    <div class="avatar"><?= strtoupper(substr($user['full_name'], 0, 1)) ?></div>
    <div>
      <strong><?= h($user['full_name']) ?></strong>
      <div class="meta"><?= h($user['role']) ?></div>
    </div>
    <a class="btn ghost sm" href="logout.php"><?= t('Logout') ?></a>
  </div>
</header>
