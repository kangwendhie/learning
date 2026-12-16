<div class="page-header">
  <div>
    <h1>Dashboard Administrator</h1>
    <p><?= e(fmt_date_long(null)) ?> · Ringkasan aktivitas <?= e(site_name()) ?></p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('/admin/users/create')) ?>" class="btn btn-secondary"><?= icon('user-plus') ?> Tambah Pengguna</a>
    <a href="<?= e(url('/courses/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Buat Kelas</a>
  </div>
</div>
<?php if ($stats['pending'] > 0): ?>
<div class="alert alert-warning items-center"><?= icon('user-check') ?>
  <div style="flex:1"><strong><?= (int) $stats['pending'] ?> pendaftaran <?= e(strtolower(term('student'))) ?> baru</strong> menunggu verifikasi Anda.</div>
  <a href="<?= e(url('/admin/registrations')) ?>" class="btn btn-sm btn-primary">Verifikasi sekarang <?= icon('arrow-right') ?></a>
</div>
<?php endif; ?>

<div class="grid grid-4 stats-grid mb-4">
  <div class="card stat"><div class="stat-icon"><?= icon('users') ?></div><div><div class="stat-value"><?= number_format($stats['users'], 0, ',', '.') ?></div><div class="stat-label">Total pengguna</div></div></div>
  <div class="card stat tone-sky"><div class="stat-icon"><?= icon('graduation') ?></div><div><div class="stat-value"><?= number_format($stats['students'], 0, ',', '.') ?></div><div class="stat-label"><?= e(term('student')) ?></div></div></div>
  <div class="card stat tone-pink"><div class="stat-icon"><?= icon('school') ?></div><div><div class="stat-value"><?= number_format($stats['teachers'], 0, ',', '.') ?></div><div class="stat-label"><?= e(term('teacher')) ?></div></div></div>
  <div class="card stat tone-green"><div class="stat-icon"><?= icon('book-open') ?></div><div><div class="stat-value"><?= number_format($stats['courses'], 0, ',', '.') ?></div><div class="stat-label">Kelas</div></div></div>
</div>

<div class="layout-2col mb-4">
  <div class="card">
    <div class="card-header"><h3>Aktivitas Belajar 7 Hari Terakhir</h3><span class="small text-muted">Materi selesai + tugas + kuis</span></div>
    <div class="card-body">
      <?php $max = max(1, max(array_column($activity, 'value'))); ?>
      <div style="display:flex;align-items:flex-end;gap:12px;height:200px;padding-top:10px">
        <?php foreach ($activity as $d => $a): $hgt = max(4, round($a['value'] / $max * 170)); ?>
          <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:6px" title="<?= e(fmt_date($d, false)) ?>: <?= (int) $a['value'] ?> aktivitas">
            <span class="small fw-bold"><?= (int) $a['value'] ?></span>
            <div style="width:100%;max-width:46px;height:<?= $hgt ?>px;border-radius:10px 10px 4px 4px;background:linear-gradient(180deg,var(--primary),color-mix(in srgb,var(--primary) 45%,#ec4899))"></div>
            <span class="small text-muted"><?= e($a['label']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><h3>Statistik Lainnya</h3></div>
    <div class="list">
      <div class="list-item"><span class="list-icon"><?= icon('book') ?></span><span class="grow"><span class="title">Materi</span></span><strong><?= $stats['lessons'] ?></strong></div>
      <div class="list-item"><span class="list-icon tone-sky"><?= icon('user-plus') ?></span><span class="grow"><span class="title">Pendaftaran kelas</span></span><strong><?= $stats['enrollments'] ?></strong></div>
      <div class="list-item"><span class="list-icon tone-orange"><?= icon('clipboard') ?></span><span class="grow"><span class="title">Tugas dikumpulkan</span></span><strong><?= $stats['submissions'] ?></strong></div>
      <div class="list-item"><span class="list-icon tone-violet"><?= icon('quiz') ?></span><span class="grow"><span class="title">Kuis dikerjakan</span></span><strong><?= $stats['attempts'] ?></strong></div>
    </div>
  </div>
</div>

<div class="grid grid-2">
  <div class="card">
    <div class="card-header"><h3>Pengguna Terbaru</h3><a href="<?= e(url('/admin/users')) ?>" class="small">Kelola</a></div>
    <div class="list">
      <?php foreach ($recentUsers as $u): ?>
      <a class="list-item" href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>">
        <?= avatar($u, 'md') ?>
        <span class="grow"><span class="title"><?= e($u['name']) ?></span><span class="sub"><?= e($u['email']) ?></span></span>
        <span class="badge <?= $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'teacher' ? 'badge-primary' : 'badge-muted') ?>"><?= e(role_label($u['role'])) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><h3>Kelas Terbaru</h3><a href="<?= e(url('/courses')) ?>" class="small">Semua kelas</a></div>
    <?php if (!$recentCourses): ?>
      <?php partial('empty', ['icon' => 'book-open', 'title' => 'Belum ada kelas']); ?>
    <?php endif; ?>
    <div class="list">
      <?php foreach ($recentCourses as $c): ?>
      <a class="list-item" href="<?= e(url('/courses/' . $c['id'])) ?>">
        <span class="list-icon" style="--tone:#fff;--soft:<?= e($c['color']) ?>"><?= icon('book-open') ?></span>
        <span class="grow"><span class="title"><?= e($c['title']) ?></span><span class="sub"><?= e($c['teacher_name'] ?? '-') ?> · <?= (int) $c['students'] ?> peserta</span></span>
        <?= $c['is_published'] ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-warning">Draf</span>' ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
