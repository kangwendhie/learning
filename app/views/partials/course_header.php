<?php
/* $course, $tab */
$tabs = [
    'materi' => ['/courses/' . $course['id'], 'book-open', 'Materi'],
    'tugas' => ['/courses/' . $course['id'] . '/assignments', 'clipboard', 'Tugas'],
    'kuis' => ['/courses/' . $course['id'] . '/quizzes', 'quiz', 'Kuis'],
    'pengumuman' => ['/courses/' . $course['id'] . '/announcements', 'megaphone', 'Pengumuman'],
    'diskusi' => ['/courses/' . $course['id'] . '/discussions', 'message', 'Diskusi'],
    'peserta' => ['/courses/' . $course['id'] . '/members', 'users', 'Peserta'],
    'nilai' => ['/courses/' . $course['id'] . '/grades', 'award', $course['can_manage'] ? 'Buku Nilai' : 'Nilai Saya'],
];
$canAccess = $course['can_manage'] || $course['is_enrolled'];
$hdrProgress = (!$course['can_manage'] && $course['is_enrolled']) ? course_progress($course['id'], uid()) : null;
?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses')) ?>"><?= is_admin() ? 'Semua Kelas' : 'Kelas Saya' ?></a> <?= icon('chevron-right') ?>
  <span class="truncate"><?= e($course['title']) ?></span>
</div>
<div class="course-hero" style="<?= course_cover_style($course) ?>">
  <?php if ($course['can_manage']): ?>
  <div class="hero-actions">
    <a href="<?= e(url('/courses/' . $course['id'] . '/edit')) ?>" class="btn btn-glass btn-sm"><?= icon('settings') ?> <span class="hide-sm">Pengaturan Kelas</span></a>
  </div>
  <?php endif; ?>
  <div class="flex gap-2 flex-wrap">
    <?php if ($course['code']): ?><span class="chip"><?= e($course['code']) ?></span><?php endif; ?>
    <?php if ($course['category_name']): ?><span class="chip"><?= icon('tag') ?> <?= e($course['category_name']) ?></span><?php endif; ?>
    <?php if (!$course['is_published']): ?><span class="chip"><?= icon('eye-off') ?> Draf</span><?php endif; ?>
  </div>
  <h1><?= e($course['title']) ?></h1>
  <div class="meta">
    <span><?= avatar(['name' => $course['teacher_name'] ?? '-', 'avatar' => $course['teacher_avatar']], 'xs') ?> <?= e($course['teacher_name'] ?? 'Belum ada pengajar') ?></span>
    <?php if ($course['period']): ?><span><?= icon('calendar') ?> <?= e($course['period']) ?></span><?php endif; ?>
    <?php if ($course['can_manage']): ?><span><?= icon('key') ?> Kode gabung: <strong><?= e($course['enroll_code']) ?></strong></span><?php endif; ?>
  </div>
  <?php if ($hdrProgress && $hdrProgress['total']): ?>
  <div class="hero-progress">
    <div class="flex justify-between small mb-1"><span>Progres belajar: <?= $hdrProgress['done'] ?>/<?= $hdrProgress['total'] ?> materi</span><strong><?= $hdrProgress['percent'] ?>%</strong></div>
    <div class="progress"><span style="width:<?= $hdrProgress['percent'] ?>%"></span></div>
  </div>
  <?php endif; ?>
</div>
<?php if ($canAccess): ?>
<nav class="tabs">
  <?php foreach ($tabs as $key => $t): ?>
    <a href="<?= e(url($t[0])) ?>" class="tab<?= $tab === $key ? ' active' : '' ?>"><?= icon($t[1]) ?> <?= e($t[2]) ?></a>
  <?php endforeach; ?>
</nav>
<?php else: ?>
<div class="mb-4"></div>
<?php endif; ?>
