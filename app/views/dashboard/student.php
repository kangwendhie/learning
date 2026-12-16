<?php $me = user(); $first = explode(' ', $me['name'])[0]; $h = (int) date('G');
$greet = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam')); ?>
<section class="hero">
  <div class="hero-date"><?= icon('calendar') ?> <?= e(fmt_date_long(null)) ?></div>
  <h1><?= e($greet) ?>, <?= e($first) ?>! 👋</h1>
  <p><?= $stats['pending'] ? 'Kamu punya <strong>' . (int) $stats['pending'] . ' tugas</strong> yang menunggu dikerjakan. Semangat!' : 'Tidak ada tugas yang tertunda. Lanjutkan belajarmu hari ini!' ?></p>
  <div class="hero-art"><?= icon('graduation') ?></div>
</section>

<div class="grid grid-4 stats-grid mb-4">
  <div class="card stat"><div class="stat-icon"><?= icon('book-open') ?></div><div><div class="stat-value"><?= $stats['courses'] ?></div><div class="stat-label">Kelas diikuti</div></div></div>
  <div class="card stat tone-green"><div class="stat-icon"><?= icon('check-circle') ?></div><div><div class="stat-value"><?= $stats['lessons_done'] ?></div><div class="stat-label">Materi selesai</div></div></div>
  <div class="card stat tone-orange"><div class="stat-icon"><?= icon('clipboard') ?></div><div><div class="stat-value"><?= $stats['pending'] ?></div><div class="stat-label">Tugas tertunda</div></div></div>
  <div class="card stat tone-violet"><div class="stat-icon"><?= icon('trophy') ?></div><div><div class="stat-value"><?= $stats['avg'] !== null ? score_fmt($stats['avg']) : '-' ?></div><div class="stat-label">Rata-rata kuis</div></div></div>
</div>

<div class="layout-2col">
  <div>
    <div class="section-title">
      <h2>Lanjutkan Belajar</h2>
      <a href="<?= e(url('/courses')) ?>" class="btn btn-ghost btn-sm">Semua kelas <?= icon('arrow-right') ?></a>
    </div>
    <?php if (!$courses): ?>
      <div class="card">
        <?php partial('empty', ['icon' => 'compass', 'title' => 'Belum mengikuti kelas', 'text' => 'Gabung kelas menggunakan kode dari ' . strtolower(term('teacher')) . ' atau jelajahi katalog kelas.',
          'action' => '<div class="flex gap-2" style="justify-content:center"><button class="btn btn-primary" data-modal="joinModal">' . icon('key') . ' Masukkan Kode</button><a class="btn btn-secondary" href="' . e(url('/catalog')) . '">' . icon('compass') . ' Jelajahi</a></div>']); ?>
      </div>
    <?php else: ?>
      <div class="grid grid-courses">
        <?php foreach (array_slice($courses, 0, 6) as $c): ?>
          <?php partial('course_card', ['c' => $c, 'progress' => $c['progress']]); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($announcements): ?>
    <div class="section-title mt-5"><h2>Pengumuman Terbaru</h2></div>
    <div class="card">
      <?php foreach ($announcements as $a): ?>
      <div class="announcement">
        <div class="flex items-center gap-2 small text-muted mb-1">
          <span class="badge" style="background:color-mix(in srgb, <?= e($a['color']) ?> 14%, var(--surface));color:<?= e($a['color']) ?>;border:0"><?= e($a['course_title']) ?></span>
          <span><?= e(time_ago($a['created_at'])) ?></span>
        </div>
        <a href="<?= e(url('/courses/' . $a['course_id'] . '/announcements')) ?>"><h3 class="mb-1" style="color:var(--text)"><?= e($a['title']) ?></h3></a>
        <div class="text-muted small"><?= e(str_limit($a['body'], 160)) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <aside class="grid">
    <div class="card">
      <div class="card-header"><h3><?= icon('key') ?> Gabung Kelas</h3></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('/courses/join')) ?>">
          <?= csrf_field() ?>
          <p class="small text-muted">Masukkan kode kelas yang diberikan <?= e(strtolower(term('teacher'))) ?>.</p>
          <div class="flex gap-2">
            <input class="form-control" name="code" placeholder="Contoh: AB12CD" maxlength="12" style="text-transform:uppercase;letter-spacing:.1em;font-weight:700" required>
            <button class="btn btn-primary" type="submit">Gabung</button>
          </div>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-header"><h3><?= icon('calendar') ?> Tenggat Terdekat</h3><a href="<?= e(url('/agenda')) ?>" class="small">Lihat semua</a></div>
      <?php include __DIR__ . '/_upcoming.php'; ?>
    </div>
  </aside>
</div>

<dialog class="modal" id="joinModal">
  <form method="post" action="<?= e(url('/courses/join')) ?>">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Gabung Kelas</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <label class="form-label">Kode kelas</label>
      <input class="form-control" name="code" placeholder="AB12CD" maxlength="12" style="text-transform:uppercase;letter-spacing:.15em;font-weight:700;font-size:1.2rem;height:52px;text-align:center" required>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-primary" type="submit">Gabung</button></div>
  </form>
</dialog>
