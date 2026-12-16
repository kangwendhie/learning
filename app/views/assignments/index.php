<?php partial('course_header', ['course' => $course, 'tab' => 'tugas']); ?>
<div class="section-title">
  <h2>Tugas</h2>
  <?php if ($course['can_manage']): ?><a href="<?= e(url('/courses/' . $course['id'] . '/assignments/create')) ?>" class="btn btn-primary btn-sm"><?= icon('plus') ?> Buat Tugas</a><?php endif; ?>
</div>
<div class="card">
<?php if (!$assignments): ?>
  <?php partial('empty', ['icon' => 'clipboard', 'title' => 'Belum ada tugas', 'text' => $course['can_manage'] ? 'Buat tugas dan tentukan tenggat pengumpulannya.' : 'Tugas dari pengajar akan muncul di sini.']); ?>
<?php else: ?>
  <div class="list">
  <?php foreach ($assignments as $a): $st = due_status($a['due_at']); ?>
    <a class="list-item" href="<?= e(url('/assignments/' . $a['id'])) ?>">
      <span class="list-icon tone-orange"><?= icon('clipboard') ?></span>
      <span class="grow">
        <span class="title"><?= e($a['title']) ?><?= $a['is_published'] ? '' : ' <span class="badge badge-warning">Draf</span>' ?></span>
        <span class="sub"><?= $a['due_at'] ? 'Tenggat ' . e(fmt_date($a['due_at'])) : 'Tanpa tenggat' ?> · Nilai maks. <?= (int) $a['max_score'] ?></span>
      </span>
      <?php if ($course['can_manage']): ?>
        <span class="badge"><?= (int) $a['submitted_count'] ?>/<?= $studentCount ?> terkumpul</span>
        <?php if ($a['ungraded_count']): ?><span class="badge badge-warning hide-sm"><?= (int) $a['ungraded_count'] ?> belum dinilai</span><?php endif; ?>
      <?php else: ?>
        <?php if ($a['my_score'] !== null): ?>
          <span class="badge <?= score_class($a['my_score'] / $a['max_score'] * 100) ?>"><?= icon('award') ?> <?= score_fmt($a['my_score']) ?>/<?= (int) $a['max_score'] ?></span>
        <?php elseif ($a['my_submission']): ?>
          <span class="badge badge-success"><?= icon('check') ?> Terkumpul</span>
        <?php else: ?>
          <span class="badge <?= $st['class'] ?>"><?= e($st['label']) ?></span>
        <?php endif; ?>
      <?php endif; ?>
    </a>
  <?php endforeach; ?>
  </div>
<?php endif; ?>
</div>
