<h1>Masuk ke akun Anda</h1>
<p class="lead">Silakan masuk untuk melanjutkan pembelajaran.</p>
<form method="post" action="<?= e(url('/login')) ?>">
  <?= csrf_field() ?>
  <div class="form-group">
    <label class="form-label" for="email">Email atau NIS/NIM</label>
    <div class="input-icon"><?= icon('user') ?><input class="form-control" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="username" placeholder="nama@email.com"></div>
  </div>
  <div class="form-group">
    <label class="form-label" for="password">Kata sandi</label>
    <div class="input-icon"><?= icon('lock') ?><input class="form-control" type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
      <button type="button" class="btn btn-ghost btn-icon btn-sm toggle-pass" data-toggle-pass aria-label="Lihat sandi"><?= icon('eye') ?></button></div>
  </div>
  <button type="submit" class="btn btn-primary btn-lg btn-block mt-2"><?= icon('login') ?> Masuk</button>
</form>
<p class="small text-muted mt-3 text-center">Lupa kata sandi? Hubungi administrator atau <?= e(strtolower(term('teacher'))) ?> Anda.</p>
<?php if (setting('allow_registration', '1')): ?>
<div class="auth-alt">Belum punya akun? <a href="<?= e(url('/register')) ?>" class="fw-bold">Daftar sebagai <?= e(term('student')) ?></a></div>
<?php endif; ?>
