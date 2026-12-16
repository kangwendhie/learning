<div class="text-center">
  <div class="done-badge"><?= icon('clock') ?></div>
  <h1>Pendaftaran terkirim!</h1>
  <p class="lead">Terima kasih, <strong><?= e($reg['name']) ?></strong>. Data Anda sedang menunggu verifikasi administrator.</p>
</div>
<ol class="steps-list">
  <li class="done"><span><?= icon('check') ?></span><div><strong>Formulir dikirim</strong><small>Akun dibuat dengan email <?= e($reg['email']) ?></small></div></li>
  <li class="current"><span><?= icon('user-check') ?></span><div><strong>Verifikasi administrator</strong><small>Admin mencocokkan nama, NIS/NIM, dan kelas Anda</small></div></li>
  <li><span><?= icon('login') ?></span><div><strong>Mulai belajar</strong><small>Setelah disetujui, masuk dengan email/NIS/NIM dan kata sandi Anda</small></div></li>
</ol>
<a href="<?= e(url('/login')) ?>" class="btn btn-primary btn-lg btn-block mt-4"><?= icon('arrow-left') ?> Kembali ke halaman masuk</a>
<div class="auth-alt">Belum disetujui setelah beberapa hari? Hubungi <?= e(strtolower(term('teacher'))) ?> atau administrator <?= e(setting('institution_name', 'institusi Anda')) ?>.</div>
