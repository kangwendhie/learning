<?php partial('course_header', ['course' => $course, 'tab' => 'kuis']);
$stateBadge = ['open' => ['badge-success', 'Dibuka'], 'upcoming' => ['badge-info', 'Belum dibuka'], 'closed' => ['badge-muted', 'Ditutup']]; ?>
<div class="section-title">
  <h2>Kuis</h2>
  <?php if ($course['can_manage']): ?><a href="<?= e(url('/courses/' . $course['id'] . '/quizzes/create')) ?>" class="btn btn-primary btn-sm"><?= icon('plus') ?> Buat Kuis</a><?php endif; ?>
</div>
<?php if (!$quizzes): ?>
  <div class="card"><?php partial('empty', ['icon' => 'quiz', 'title' => 'Belum ada kuis', 'text' => $course['can_manage'] ? 'Buat kuis pilihan ganda dengan penilaian otomatis.' : 'Kuis dari pengajar akan muncul di sini.']); ?></div>
<?php else: ?>
<div class="grid grid-2">
  <?php foreach ($quizzes as $q): $sb = $stateBadge[$q['state']]; ?>
  <a href="<?= e(url('/quizzes/' . $q['id'])) ?>" class="card card-hover" style="color:var(--text)">
    <div class="card-body">
      <div class="flex justify-between items-center mb-3">
        <span class="list-icon tone-violet"><?= icon('quiz') ?></span>
        <div class="flex gap-1">
          <?php if (!$q['is_published']): ?><span class="badge badge-warning">Draf</span><?php endif; ?>
          <span class="badge <?= $sb[0] ?> badge-dot"><?= $sb[1] ?></span>
        </div>
      </div>
      <h3 class="mb-1"><?= e($q['title']) ?></h3>
      <div class="small text-muted mb-3"><?= e(str_limit($q['description'] ?: 'Kuis pilihan ganda.', 90)) ?></div>
      <div class="flex gap-3 flex-wrap small text-muted">
        <span><?= icon('list') ?> <?= (int) $q['question_count'] ?> soal</span>
        <span><?= icon('clock') ?> <?= $q['time_limit'] ? (int) $q['time_limit'] . ' menit' : 'Tanpa batas' ?></span>
        <?php if ($q['close_at']): ?><span><?= icon('calendar') ?> s.d. <?= e(fmt_date($q['close_at'])) ?></span><?php endif; ?>
      </div>
      <hr style="margin:.9rem 0">
      <?php if ($course['can_manage']): ?>
        <div class="small"><strong><?= (int) $q['takers'] ?></strong> peserta telah mengerjakan</div>
      <?php elseif ($q['my_best'] !== null): ?>
        <div class="flex justify-between items-center"><span class="small text-muted">Nilai terbaik (<?= (int) $q['my_attempts'] ?>x)</span><span class="badge <?= score_class($q['my_best']) ?>"><?= icon('trophy') ?> <?= score_fmt($q['my_best']) ?></span></div>
      <?php else: ?>
        <div class="small text-primary fw-semibold">Belum dikerjakan →</div>
      <?php endif; ?>
    </div>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
