<?php $passed = $attempt['score'] >= $quiz['pass_score']; ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'] . '/quizzes')) ?>">Kuis</a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/quizzes/' . $quiz['id'] . ($course['can_manage'] ? '?tab=results' : ''))) ?>"><?= e($quiz['title']) ?></a> <?= icon('chevron-right') ?>
  <span>Hasil</span>
</div>
<div class="card mb-4"><div class="card-body flex items-center gap-4 flex-wrap" style="padding:1.75rem">
  <div class="progress-ring" style="--p:<?= round($attempt['score']) ?>;width:120px;height:120px"><span class="score-big" style="font-size:2rem"><?= score_fmt($attempt['score']) ?></span></div>
  <div class="flex-1">
    <?php if ($course['can_manage']): ?><div class="flex items-center gap-2 mb-2"><?= avatar($student, 'sm') ?> <strong><?= e($student['name']) ?></strong></div><?php endif; ?>
    <h2 class="mb-1"><?= $passed ? '🎉 Selamat, lulus!' : 'Belum mencapai nilai lulus' ?></h2>
    <p class="text-muted mb-2">Benar <?= (int) $attempt['correct_count'] ?> dari <?= (int) $attempt['total_questions'] ?> soal · Nilai lulus <?= (int) $quiz['pass_score'] ?> · Selesai <?= e(fmt_date($attempt['finished_at'])) ?></p>
    <span class="badge <?= $passed ? 'badge-success' : 'badge-danger' ?>"><?= $passed ? 'LULUS' : 'BELUM LULUS' ?></span>
  </div>
  <a href="<?= e(url('/quizzes/' . $quiz['id'] . ($course['can_manage'] ? '?tab=results' : ''))) ?>" class="btn btn-secondary"><?= icon('arrow-left') ?> Kembali</a>
</div></div>

<?php if ($reveal): ?>
  <h2 class="mb-3">Pembahasan</h2>
  <?php foreach ($questions as $i => $q): $chosen = (int) ($answers[$q['id']] ?? 0); $isRight = false;
    foreach ($q['options'] as $o) { if ((int) $o['id'] === $chosen && $o['is_correct']) $isRight = true; } ?>
  <div class="card question"><div class="card-body">
    <div class="question-head">
      <span class="question-num" style="background:<?= $isRight ? 'var(--success)' : 'var(--danger)' ?>"><?= $i + 1 ?></span>
      <div class="question-text flex-1"><?= e($q['question']) ?></div>
      <span class="badge <?= $isRight ? 'badge-success' : 'badge-danger' ?>"><?= $isRight ? 'Benar' : ($chosen ? 'Salah' : 'Tidak dijawab') ?></span>
    </div>
    <div class="options">
      <?php foreach ($q['options'] as $j => $o):
        $cls = $o['is_correct'] ? ' correct' : ((int) $o['id'] === $chosen ? ' wrong' : ''); ?>
      <div class="option static<?= $cls ?>"><span class="letter"><?= chr(65 + $j) ?></span><span class="flex-1"><?= e($o['option_text']) ?></span>
        <?= (int) $o['id'] === $chosen ? '<span class="small fw-bold">Jawaban ' . ($course['can_manage'] ? 'peserta' : 'Anda') . '</span>' : '' ?></div>
      <?php endforeach; ?>
    </div>
    <?php if ($q['explanation']): ?><div class="alert alert-info mt-3 mb-0"><?= icon('info') ?><div><strong>Pembahasan:</strong> <?= e($q['explanation']) ?></div></div><?php endif; ?>
  </div></div>
  <?php endforeach; ?>
<?php else: ?>
  <div class="alert alert-info"><?= icon('info') ?><div>Kunci jawaban tidak ditampilkan untuk kuis ini.</div></div>
<?php endif; ?>
