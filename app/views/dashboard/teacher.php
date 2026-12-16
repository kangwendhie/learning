<?php $me = user(); $first = explode(' ', $me['name'])[0]; ?>
<section class="hero">
  <div class="hero-date"><?= icon('calendar') ?> <?= e(fmt_date_long(null)) ?></div>
  <h1>Halo, <?= e($first) ?>! 👋</h1>
  <p><?= $stats['to_grade'] ? 'Ada <strong>' . $stats['to_grade'] . ' pengumpulan tugas</strong> yang menunggu dinilai.' : 'Semua tugas sudah dinilai. Kerja bagus!' ?></p>
  <div class="hero-art"><?= icon('school') ?></div>
</section>

<div class="grid grid-4 stats-grid mb-4">
  <div class="card stat"><div class="stat-icon"><?= icon('book-open') ?></div><div><div class="stat-value"><?= $stats['courses'] ?></div><div class="stat-label">Kelas diampu</div></div></div>
  <div class="card stat tone-sky"><div class="stat-icon"><?= icon('users') ?></div><div><div class="stat-value"><?= $stats['students'] ?></div><div class="stat-label">Total <?= e(term('student')) ?></div></div></div>
  <div class="card stat tone-orange"><div class="stat-icon"><?= icon('clipboard') ?></div><div><div class="stat-value"><?= $stats['to_grade'] ?></div><div class="stat-label">Perlu dinilai</div></div></div>
  <div class="card stat tone-violet"><div class="stat-icon"><?= icon('quiz') ?></div><div><div class="stat-value"><?= $stats['quizzes'] ?></div><div class="stat-label">Kuis dibuat</div></div></div>
</div>

<div class="layout-2col">
  <div>
    <div class="section-title">
      <h2>Kelas Saya</h2>
      <div class="flex gap-2">
        <a href="<?= e(url('/courses')) ?>" class="btn btn-ghost btn-sm">Semua</a>
        <a href="<?= e(url('/courses/create')) ?>" class="btn btn-primary btn-sm"><?= icon('plus') ?> Buat Kelas</a>
      </div>
    </div>
    <?php if (!$courses): ?>
      <div class="card"><?php partial('empty', ['icon' => 'book-open', 'title' => 'Belum ada kelas', 'text' => 'Buat kelas pertama Anda, lalu bagikan kode gabung kepada ' . strtolower(term('student')) . '.',
        'action' => '<a class="btn btn-primary" href="' . e(url('/courses/create')) . '">' . icon('plus') . ' Buat Kelas</a>']); ?></div>
    <?php else: ?>
      <div class="grid grid-courses">
        <?php foreach ($courses as $c): partial('course_card', ['c' => $c]); endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="section-title mt-5"><h2>Perlu Dinilai</h2></div>
    <div class="card">
      <?php if (!$toGrade): ?>
        <?php partial('empty', ['icon' => 'check-circle', 'title' => 'Semua sudah dinilai', 'text' => 'Pengumpulan tugas baru akan muncul di sini.']); ?>
      <?php else: ?>
      <div class="list">
        <?php foreach ($toGrade as $s): ?>
        <a class="list-item" href="<?= e(url('/assignments/' . $s['assignment_id'] . '?sub=' . $s['id'] . '#sub-' . $s['id'])) ?>">
          <?= avatar($s, 'md') ?>
          <span class="grow"><span class="title"><?= e($s['name']) ?> — <?= e($s['assignment_title']) ?></span><span class="sub"><?= e($s['course_title']) ?> · dikumpulkan <?= e(time_ago($s['submitted_at'])) ?></span></span>
          <span class="btn btn-soft btn-sm">Nilai</span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <aside class="grid">
    <div class="card">
      <div class="card-header"><h3><?= icon('calendar') ?> Tenggat Mendatang</h3><a href="<?= e(url('/agenda')) ?>" class="small">Agenda</a></div>
      <?php include __DIR__ . '/_upcoming.php'; ?>
    </div>
    <div class="card">
      <div class="card-header"><h3><?= icon('message') ?> Diskusi Terbaru</h3></div>
      <?php if (!$discussions): ?>
        <div class="card-body text-muted small">Belum ada diskusi.</div>
      <?php else: ?>
      <div class="list">
        <?php foreach ($discussions as $d): ?>
        <a class="list-item" href="<?= e(url('/discussions/' . $d['id'])) ?>">
          <?= avatar($d, 'sm') ?>
          <span class="grow"><span class="title"><?= e($d['title']) ?></span><span class="sub"><?= e($d['course_title']) ?> · <?= (int) $d['replies'] ?> balasan</span></span>
        </a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </aside>
</div>
