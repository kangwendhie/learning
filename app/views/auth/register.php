<h1>Buat akun baru</h1>
<p class="lead">Daftar sebagai <?= e(term('student')) ?> dan mulai belajar.</p>
<form method="post" action="<?= e(url('/register')) ?>">
  <?= csrf_field() ?>
  <div class="form-group">
    <label class="form-label" for="name">Nama lengkap <span class="req">*</span></label>
    <input class="form-control" id="name" name="name" value="<?= e(old('name')) ?>" required autofocus>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="email">Email <span class="req">*</span></label>
      <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
    </div>
    <div class="form-group">
      <label class="form-label" for="identity_number">NIS / NIM</label>
      <input class="form-control" id="identity_number" name="identity_number" value="<?= e(old('identity_number')) ?>" placeholder="Opsional">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="password">Kata sandi <span class="req">*</span></label>
      <input class="form-control" type="password" id="password" name="password" minlength="8" required autocomplete="new-password">
      <div class="form-help">Minimal 8 karakter.</div>
    </div>
    <div class="form-group">
      <label class="form-label" for="password_confirmation">Ulangi sandi <span class="req">*</span></label>
      <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="8" required autocomplete="new-password">
    </div>
  </div>
  <button type="submit" class="btn btn-primary btn-lg btn-block mt-2"><?= icon('user-plus') ?> Daftar Sekarang</button>
</form>
<div class="auth-alt">Sudah punya akun? <a href="<?= e(url('/login')) ?>" class="fw-bold">Masuk</a></div>
