<?php $v = function ($k, $d = '') use ($s) { return isset($s[$k]) && $s[$k] !== '' ? $s[$k] : $d; }; ?>
<div class="page-header"><div><h1>Pengaturan</h1><p>Identitas situs, tampilan, dan kebijakan platform.</p></div></div>
<form method="post" enctype="multipart/form-data" action="<?= e(url('/admin/settings')) ?>">
  <?= csrf_field() ?>
  <div class="layout-2col">
    <div class="grid">
      <div class="card">
        <div class="card-header"><h3><?= icon('school') ?> Identitas</h3></div>
        <div class="card-body">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Nama aplikasi</label><input class="form-control" name="site_name" value="<?= e($v('site_name', 'EduNusa LMS')) ?>" required></div>
            <div class="form-group"><label class="form-label">Nama institusi</label><input class="form-control" name="institution_name" value="<?= e($v('institution_name')) ?>" placeholder="SMA Negeri 1 … / Universitas …"></div>
          </div>
          <div class="form-group"><label class="form-label">Slogan (halaman login)</label><input class="form-control" name="site_tagline" value="<?= e($v('site_tagline', 'Belajar lebih mudah, kapan saja dan di mana saja.')) ?>"></div>
          <div class="form-group mb-0"><label class="form-label">Teks footer</label><input class="form-control" name="footer_text" value="<?= e($v('footer_text')) ?>" placeholder="© <?= date('Y') ?> Nama Institusi"></div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3><?= icon('users') ?> Istilah & Pendaftaran</h3></div>
        <div class="card-body">
          <div class="form-row">
            <div class="form-group"><label class="form-label">Sebutan peserta</label><input class="form-control" name="label_student" value="<?= e($v('label_student', 'Siswa/Mahasiswa')) ?>"><div class="form-help">Mis. “Siswa” untuk sekolah, “Mahasiswa” untuk kampus.</div></div>
            <div class="form-group"><label class="form-label">Sebutan pengajar</label><input class="form-control" name="label_teacher" value="<?= e($v('label_teacher', 'Guru/Dosen')) ?>"></div>
          </div>
          <label class="switch"><input type="checkbox" name="allow_registration" value="1"<?= $v('allow_registration', '1') === '1' ? ' checked' : '' ?>> Izinkan pendaftaran mandiri peserta</label>
          <div class="form-help">Setiap pendaftaran baru harus disetujui administrator di menu <a href="<?= e(url('/admin/registrations')) ?>">Pendaftaran Baru</a> sebelum akun dapat digunakan.</div>
        </div>
      </div>
      <div class="card">
        <div class="card-header"><h3><?= icon('settings') ?> Sistem</h3></div>
        <div class="card-body">
          <div class="form-row">
            <div class="form-group mb-0"><label class="form-label">Zona waktu</label>
              <select class="form-control" name="timezone"><?php foreach ($timezones as $k => $lbl): ?><option value="<?= $k ?>"<?= $v('timezone', 'Asia/Jakarta') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
            <div class="form-group mb-0"><label class="form-label">Batas unggah (MB)</label><input class="form-control" type="number" min="1" max="1024" name="max_upload_mb" value="<?= e($v('max_upload_mb', '20')) ?>">
              <div class="form-help">Batas server PHP saat ini: upload_max_filesize = <?= e(ini_get('upload_max_filesize')) ?>, post_max_size = <?= e(ini_get('post_max_size')) ?>.</div></div>
          </div>
        </div>
      </div>
    </div>
    <div class="grid sticky-side">
      <div class="card">
        <div class="card-header"><h3><?= icon('image') ?> Tampilan</h3></div>
        <div class="card-body">
          <div class="form-group">
            <label class="form-label">Warna utama</label>
            <div class="flex gap-2 items-center"><input class="form-control" type="color" name="primary_color" value="<?= e($v('primary_color', '#4f46e5')) ?>"><span class="small text-muted">Dipakai untuk tombol, menu aktif & aksen.</span></div>
          </div>
          <div class="form-group mb-0">
            <label class="form-label">Logo</label>
            <?php if ($v('logo')): ?><img src="<?= e(public_upload_url($v('logo'))) ?>" alt="Logo" style="max-height:64px;border-radius:10px;margin-bottom:.5rem;display:block"><?php endif; ?>
            <input class="form-control" type="file" name="logo" accept="image/*">
            <?php if ($v('logo')): ?><label class="check mt-2"><input type="checkbox" name="remove_logo" value="1"> Hapus logo</label><?php endif; ?>
            <div class="form-help">PNG persegi transparan, min. 128×128 px.</div>
          </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary btn-block" type="submit"><?= icon('save') ?> Simpan Pengaturan</button></div>
      </div>
      <div class="card"><div class="card-body small text-muted">
        <strong style="color:var(--text)">Info sistem</strong><br>
        Versi aplikasi: <?= e(APP_VERSION) ?><br>PHP: <?= e(PHP_VERSION) ?><br>Database: <?= e(db()->getAttribute(PDO::ATTR_SERVER_VERSION)) ?>
      </div></div>
    </div>
  </div>
</form>
