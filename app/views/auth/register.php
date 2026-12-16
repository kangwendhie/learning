<h1>Buat akun baru</h1>
<p class="lead">Daftar sebagai <?= e(term('student')) ?> dan mulai belajar.</p>
<div class="alert alert-info"><?= icon('info') ?><div>Akun baru akan <strong>diverifikasi administrator</strong> terlebih dahulu. Pastikan nama, NIS/NIM, dan kelas sesuai data resmi agar cepat disetujui.</div></div>
<form method="post" action="<?= e(url('/register')) ?>">
  <?= csrf_field() ?>
  <div class="form-group">
    <label class="form-label" for="name">Nama lengkap <span class="req">*</span></label>
    <input class="form-control" id="name" name="name" value="<?= e(old('name')) ?>" required autofocus autocomplete="name" placeholder="Sesuai data sekolah/kampus">
  </div>
  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="identity_number">NIS / NIM <span class="req">*</span></label>
      <input class="form-control" id="identity_number" name="identity_number" value="<?= e(old('identity_number')) ?>" required maxlength="50">
    </div>
    <div class="form-group">
      <label class="form-label" for="registration_note">Kelas / Program studi <span class="req">*</span></label>
      <input class="form-control" id="registration_note" name="registration_note" value="<?= e(old('registration_note')) ?>" required maxlength="255" placeholder="Mis. X IPA 1 / S1 Informatika">
    </div>
  </div>
  <div class="form-row">
    <div class="form-group">
      <label class="form-label" for="email">Email <span class="req">*</span></label>
      <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email">
    </div>
    <div class="form-group">
      <label class="form-label" for="phone">No. HP / WhatsApp</label>
      <input class="form-control" type="tel" id="phone" name="phone" value="<?= e(old('phone')) ?>" maxlength="30" placeholder="Opsional" autocomplete="tel">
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
  <button type="submit" class="btn btn-primary btn-lg btn-block mt-2"><?= icon('send') ?> Kirim Pendaftaran</button>
</form>
<div class="auth-alt">Sudah punya akun? <a href="<?= e(url('/login')) ?>" class="fw-bold">Masuk</a></div>
