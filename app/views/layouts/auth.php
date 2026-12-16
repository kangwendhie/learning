<?php
$siteName = site_name();
$primary = setting('primary_color', '#4f46e5');
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primary)) { $primary = '#4f46e5'; }
$logo = setting('logo');
?><!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Masuk') . ' · ' . $siteName) ?></title>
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
<?php if (!empty($split)): ?>
<div class="auth">
  <section class="auth-aside">
    <div class="brand">
      <span class="brand-logo"><?php if ($logo): ?><img src="<?= e(public_upload_url($logo)) ?>" alt=""><?php else: ?><?= icon('graduation') ?><?php endif; ?></span>
      <?= e($siteName) ?>
    </div>
    <div>
      <h2><?= e(setting('site_tagline', 'Belajar lebih mudah, kapan saja dan di mana saja.')) ?></h2>
      <p><?= e(setting('institution_name', 'Platform pembelajaran daring')) ?> — ruang belajar digital untuk <?= e(strtolower(term('student'))) ?> dan <?= e(strtolower(term('teacher'))) ?>.</p>
      <div class="auth-features">
        <div class="auth-feature"><?= icon('book-open') ?> Materi teks, video &amp; dokumen terstruktur</div>
        <div class="auth-feature"><?= icon('clipboard') ?> Pengumpulan tugas dan penilaian online</div>
        <div class="auth-feature"><?= icon('quiz') ?> Kuis interaktif dengan nilai otomatis</div>
      </div>
    </div>
    <small style="opacity:.75"><?= e(setting('footer_text', '© ' . date('Y') . ' ' . $siteName)) ?></small>
    <span class="auth-deco"></span>
  </section>
  <main class="auth-main"><div class="auth-box"><?= $content ?></div></main>
</div>
<?php else: ?>
<main class="auth-simple"><div style="width:100%;max-width:560px"><?= $content ?></div></main>
<?php endif; ?>
<div class="toasts">
<?php foreach (get_flashes() as $f):
    $ic = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info'][$f['type']] ?? 'info'; ?>
  <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= icon($ic) ?><div class="msg"><?= e($f['message']) ?></div><button type="button" aria-label="Tutup"><?= icon('x') ?></button></div>
<?php endforeach; ?>
</div>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
