<?php /* $c (course row with teacher_name, students, lessons), $progress (optional) */ ?>
<a href="<?= e(url('/courses/' . $c['id'])) ?>" class="card card-hover course-card">
  <div class="course-cover" style="<?= course_cover_style($c) ?>">
    <span class="code"><?= e($c['code'] ?: ($c['category_name'] ?? 'Kelas')) ?></span>
    <?php if (empty($c['is_published'])): ?><span class="status badge badge-warning">Draf</span><?php endif; ?>
    <h3><?= e($c['title']) ?></h3>
  </div>
  <div class="card-body">
    <div class="course-meta">
      <?= avatar(['name' => $c['teacher_name'] ?? '-', 'avatar' => $c['teacher_avatar'] ?? null], 'xs') ?>
      <span class="truncate"><?= e($c['teacher_name'] ?? 'Belum ada pengajar') ?></span>
    </div>
    <?php if (isset($progress)): ?>
      <div>
        <div class="flex justify-between small mb-1"><span class="text-muted">Progres</span><strong><?= (int) $progress['percent'] ?>%</strong></div>
        <div class="progress<?= $progress['percent'] >= 100 ? ' success' : '' ?>"><span style="width:<?= (int) $progress['percent'] ?>%"></span></div>
      </div>
    <?php elseif (!empty($c['description'])): ?>
      <p class="course-desc"><?= e(str_limit($c['description'], 110)) ?></p>
    <?php endif; ?>
    <div class="course-stats">
      <span><?= icon('users') ?> <?= (int) ($c['students'] ?? 0) ?> peserta</span>
      <span><?= icon('book') ?> <?= (int) ($c['lessons'] ?? 0) ?> materi</span>
      <?php if (!empty($c['period'])): ?><span class="hide-sm"><?= icon('calendar') ?> <?= e($c['period']) ?></span><?php endif; ?>
    </div>
  </div>
</a>
