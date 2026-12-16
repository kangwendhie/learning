<div class="page-header">
  <div><h1>Katalog Kelas</h1><p>Temukan kelas yang tersedia dan mulai belajar.</p></div>
</div>
<?php include __DIR__ . '/_filters.php'; ?>
<?php if (!$courses): ?>
  <div class="card"><?php partial('empty', ['icon' => 'search', 'title' => 'Kelas tidak ditemukan', 'text' => 'Belum ada kelas yang cocok dengan pencarian Anda.']); ?></div>
<?php else: ?>
<div class="grid grid-courses">
  <?php foreach ($courses as $c): $joined = in_array($c['id'], $enrolled); ?>
  <div class="card card-hover course-card">
    <a href="<?= e(url('/courses/' . $c['id'])) ?>" class="course-cover" style="<?= course_cover_style($c) ?>">
      <span class="code"><?= e($c['code'] ?: ($c['category_name'] ?? 'Kelas')) ?></span>
      <?php if ($joined): ?><span class="status badge badge-success"><?= icon('check') ?> Diikuti</span><?php endif; ?>
      <h3><?= e($c['title']) ?></h3>
    </a>
    <div class="card-body">
      <div class="course-meta"><?= avatar(['name' => $c['teacher_name'] ?? '-', 'avatar' => $c['teacher_avatar']], 'xs') ?> <span class="truncate"><?= e($c['teacher_name'] ?? '-') ?></span></div>
      <p class="course-desc"><?= e(str_limit($c['description'] ?: 'Belum ada deskripsi.', 110)) ?></p>
      <div class="course-stats">
        <span><?= icon('users') ?> <?= (int) $c['students'] ?></span>
        <span><?= icon('book') ?> <?= (int) $c['lessons'] ?> materi</span>
        <span><?= $c['enroll_type'] === 'open' ? icon('compass') . ' Terbuka' : icon('lock') . ' Pakai kode' ?></span>
      </div>
      <a href="<?= e(url('/courses/' . $c['id'])) ?>" class="btn <?= $joined ? 'btn-secondary' : 'btn-soft' ?> btn-block"><?= $joined ? 'Buka Kelas' : 'Lihat Detail' ?></a>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?= pagination_links($p) ?>
<?php endif; ?>
