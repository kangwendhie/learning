<div class="page-header"><div><h1>Profil Saya</h1><p>Kelola informasi akun dan keamanan.</p></div></div>
<div class="layout-side-left">
  <aside class="card sticky-side"><div class="card-body text-center">
    <div class="mb-3"><?= avatar($me, 'xl') ?></div>
    <h2 class="mb-1"><?= e($me['name']) ?></h2>
    <div class="text-muted small mb-2"><?= e($me['email']) ?></div>
    <span class="badge badge-primary"><?= e(role_label($me['role'])) ?></span>
    <?php if ($me['identity_number']): ?><div class="small text-muted mt-2">NIS/NIM/NIP: <?= e($me['identity_number']) ?></div><?php endif; ?>
    <hr>
    <div class="info-list text-left">
      <?php foreach ($stats as $s): ?><div><span class="k"><?= e($s[0]) ?></span><span class="v"><?= (int) $s[1] ?></span></div><?php endforeach; ?>
      <div><span class="k">Bergabung</span><span class="v"><?= e(fmt_date($me['created_at'], false)) ?></span></div>
    </div>
  </div></aside>

  <div class="grid">
    <form class="card" method="post" enctype="multipart/form-data" action="<?= e(url('/profile')) ?>">
      <?= csrf_field() ?>
      <div class="card-header"><h3>Informasi Pribadi</h3></div>
      <div class="card-body">
        <div class="form-row">
          <div class="form-group"><label class="form-label">Nama lengkap</label><input class="form-control" name="name" value="<?= e($me['name']) ?>" required></div>
          <div class="form-group"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($me['email']) ?>" required></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label class="form-label">No. HP / WhatsApp</label><input class="form-control" name="phone" value="<?= e($me['phone']) ?>"></div>
          <div class="form-group"><label class="form-label">NIS/NIM/NIP</label><input class="form-control" name="identity_number" value="<?= e($me['identity_number']) ?>"<?= $me['role'] === 'student' ? ' disabled title="Hubungi admin untuk mengubah"' : '' ?>></div>
        </div>
        <div class="form-group"><label class="form-label">Bio singkat</label><textarea class="form-control" name="bio" rows="3"><?= e($me['bio']) ?></textarea></div>
        <div class="form-group mb-0">
          <label class="form-label">Foto profil</label>
          <input type="file" class="form-control" name="avatar" accept="image/*">
          <?php if ($me['avatar']): ?><label class="check mt-2"><input type="checkbox" name="remove_avatar" value="1"> Hapus foto</label><?php endif; ?>
        </div>
      </div>
      <div class="card-footer flex justify-end"><button class="btn btn-primary" type="submit"><?= icon('save') ?> Simpan Profil</button></div>
    </form>

    <form class="card" id="password" method="post" action="<?= e(url('/profile/password')) ?>">
      <?= csrf_field() ?>
      <div class="card-header"><h3>Ubah Kata Sandi</h3></div>
      <div class="card-body">
        <div class="form-group"><label class="form-label">Kata sandi saat ini</label><input class="form-control" type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="form-row">
          <div class="form-group mb-0"><label class="form-label">Kata sandi baru</label><input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
          <div class="form-group mb-0"><label class="form-label">Ulangi kata sandi baru</label><input class="form-control" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></div>
        </div>
      </div>
      <div class="card-footer flex justify-end"><button class="btn btn-primary" type="submit"><?= icon('key') ?> Ubah Kata Sandi</button></div>
    </form>
  </div>
</div>
