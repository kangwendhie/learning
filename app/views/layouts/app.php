<?php
$me = user();
$siteName = site_name();
$primary = setting('primary_color', '#4f46e5');
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primary)) { $primary = '#4f46e5'; }
$logo = setting('logo');
$unread = unread_notifications_count();
$latestNotifs = db_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 6', [uid()]);
$nav = function ($path, $icon, $label, $active = null, $count = 0) {
    $isActive = $active !== null ? $active : is_path($path);
    return '<a href="' . e(url($path)) . '" class="nav-link' . ($isActive ? ' active' : '') . '">' . icon($icon) . '<span>' . e($label) . '</span>'
        . ($count ? '<span class="count">' . (int) $count . '</span>' : '') . '</a>';
};
$courseNavActive = is_path('/courses') || is_path('/lessons') || is_path('/assignments') || is_path('/quizzes') || is_path('/attempts') || is_path('/discussions') || is_path('/modules') || is_path('/questions');
if (is_path('/courses/create')) { $courseNavActive = true; }
?><!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Dashboard') . ' · ' . $siteName) ?></title>
<meta name="theme-color" content="<?= e($primary) ?>">
<link rel="icon" href="<?= $logo ? e(public_upload_url($logo)) : e(asset('img/favicon.svg')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<style>:root{--primary:<?= e($primary) ?>}</style>
<script>try{var t=localStorage.getItem('theme');if(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches)t='dark';if(t)document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <a href="<?= e(url('/')) ?>" class="sidebar-brand">
      <span class="brand-logo"><?php if ($logo): ?><img src="<?= e(public_upload_url($logo)) ?>" alt=""><?php else: ?><?= icon('graduation') ?><?php endif; ?></span>
      <span>
        <span class="brand-name"><?= e($siteName) ?></span><br>
        <span class="brand-sub"><?= e(setting('institution_name', 'Platform E-Learning')) ?></span>
      </span>
    </a>
    <nav class="sidebar-nav">
      <div class="nav-label">Menu</div>
      <?= $nav('/', 'home', 'Dashboard') ?>
      <?= $nav('/courses', 'book-open', is_admin() ? 'Semua Kelas' : 'Kelas Saya', $courseNavActive) ?>
      <?php if (is_student()): ?>
        <?= $nav('/catalog', 'compass', 'Jelajahi Kelas') ?>
        <?= $nav('/agenda', 'calendar', 'Agenda & Tenggat') ?>
        <?= $nav('/grades', 'award', 'Nilai Saya') ?>
      <?php else: ?>
        <?= $nav('/agenda', 'calendar', 'Agenda') ?>
        <?= $nav('/catalog', 'compass', 'Katalog Kelas') ?>
      <?php endif; ?>
      <?= $nav('/notifications', 'bell', 'Notifikasi', null, $unread) ?>

      <?php if (is_admin()): ?>
        <div class="nav-label">Administrasi</div>
        <?= $nav('/admin/registrations', 'user-check', 'Pendaftaran Baru', null, pending_registrations_count()) ?>
        <?= $nav('/admin/users', 'users', 'Pengguna') ?>
        <?= $nav('/admin/categories', 'tag', 'Kategori') ?>
        <?= $nav('/admin/settings', 'settings', 'Pengaturan') ?>
      <?php endif; ?>

      <div class="nav-label">Akun</div>
      <?= $nav('/profile', 'user', 'Profil Saya') ?>
      <form method="post" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="nav-link w-100" style="border:0;background:none;cursor:pointer;font:inherit"><?= icon('logout') ?><span>Keluar</span></button>
      </form>
    </nav>
    <div class="sidebar-footer">
      <a href="<?= e(url('/profile')) ?>" class="sidebar-user">
        <?= avatar($me, 'md') ?>
        <span class="meta">
          <span class="name"><?= e($me['name']) ?></span><br>
          <span class="role"><?= e(role_label($me['role'])) ?></span>
        </span>
      </a>
    </div>
  </aside>
  <div class="backdrop" data-toggle-sidebar></div>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-toggle" data-toggle-sidebar aria-label="Menu"><?= icon('menu') ?></button>
      <form class="topbar-search" action="<?= e(url('/courses')) ?>" method="get">
        <?= icon('search') ?>
        <input type="search" name="q" class="form-control" placeholder="Cari kelas…" value="<?= e(is_path('/courses') ? ($_GET['q'] ?? '') : '') ?>">
      </form>
      <div class="topbar-actions">
        <button class="icon-btn" data-toggle-theme aria-label="Ganti tema">
          <span data-theme-icon="light"><?= icon('moon') ?></span>
          <span data-theme-icon="dark" hidden><?= icon('sun') ?></span>
        </button>
        <div class="dropdown">
          <button class="icon-btn" data-dropdown aria-label="Notifikasi"><?= icon('bell') ?><?php if ($unread): ?><span class="dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?></button>
          <div class="dropdown-menu notif-menu">
            <div class="head">
              <strong>Notifikasi</strong>
              <?php if ($unread): ?>
              <form method="post" action="<?= e(url('/notifications/read-all')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Tandai dibaca</button></form>
              <?php endif; ?>
            </div>
            <div class="notif-list">
              <?php if (!$latestNotifs): ?>
                <div class="empty" style="padding:2rem 1rem"><p class="mb-0">Belum ada notifikasi.</p></div>
              <?php endif; ?>
              <?php foreach ($latestNotifs as $n): ?>
                <a href="<?= e(url('/notifications/' . $n['id'] . '/open')) ?>" class="notif-item<?= $n['is_read'] ? '' : ' unread' ?>">
                  <span class="n-icon"><?= icon($n['icon'] ?: 'bell') ?></span>
                  <span><?= e($n['title']) ?><br><span class="n-time"><?= e(time_ago($n['created_at'])) ?></span></span>
                </a>
              <?php endforeach; ?>
            </div>
            <a href="<?= e(url('/notifications')) ?>" class="dropdown-item" style="justify-content:center;border-radius:0 0 14px 14px">Lihat semua</a>
          </div>
        </div>
        <div class="dropdown">
          <button class="icon-btn" data-dropdown aria-label="Akun" style="width:auto;padding:0 .25rem"><?= avatar($me, 'sm') ?></button>
          <div class="dropdown-menu">
            <div class="dropdown-header">
              <div class="fw-bold truncate"><?= e($me['name']) ?></div>
              <div class="text-muted small truncate"><?= e($me['email']) ?></div>
            </div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item" href="<?= e(url('/profile')) ?>"><?= icon('user') ?> Profil Saya</a>
            <?php if (is_admin()): ?><a class="dropdown-item" href="<?= e(url('/admin/settings')) ?>"><?= icon('settings') ?> Pengaturan</a><?php endif; ?>
            <div class="dropdown-divider"></div>
            <form method="post" action="<?= e(url('/logout')) ?>"><?= csrf_field() ?><button class="dropdown-item danger" type="submit"><?= icon('logout') ?> Keluar</button></form>
          </div>
        </div>
      </div>
    </header>

    <main class="content">
      <?= $content ?>
    </main>
    <footer class="footer">
      <?= e(setting('footer_text', '© ' . date('Y') . ' ' . $siteName)) ?>
    </footer>
  </div>
</div>

<div class="toasts">
<?php foreach (get_flashes() as $f):
    $ic = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info'][$f['type']] ?? 'info'; ?>
  <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= icon($ic) ?><div class="msg"><?= e($f['message']) ?></div><button type="button" aria-label="Tutup"><?= icon('x') ?></button></div>
<?php endforeach; ?>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
