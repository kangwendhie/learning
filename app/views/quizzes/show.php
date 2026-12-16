<?php $left = $quiz['max_attempts'] > 0 ? max(0, $quiz['max_attempts'] - $finishedCount) : null;
$best = null; foreach ($myAttempts as $a) { if ($a['finished_at'] && ($best === null || $a['score'] > $best)) $best = $a['score']; } ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'] . '/quizzes')) ?>">Kuis</a> <?= icon('chevron-right') ?>
  <span class="truncate"><?= e($quiz['title']) ?></span>
</div>
<div class="layout-2col">
  <div class="card"><div class="card-body" style="padding:2rem">
    <span class="list-icon tone-violet mb-3" style="width:56px;height:56px;border-radius:16px"><?= icon('quiz') ?></span>
    <h1><?= e($quiz['title']) ?></h1>
    <?php if ($quiz['description']): ?><div class="prose mb-4"><?= plain_text($quiz['description']) ?></div><?php endif; ?>
    <div class="grid grid-3 mb-4">
      <div class="card" style="box-shadow:none;padding:1rem;text-align:center"><div class="stat-value"><?= $questionCount ?></div><div class="stat-label">Soal</div></div>
      <div class="card" style="box-shadow:none;padding:1rem;text-align:center"><div class="stat-value"><?= $quiz['time_limit'] ? (int) $quiz['time_limit'] : '∞' ?></div><div class="stat-label">Menit</div></div>
      <div class="card" style="box-shadow:none;padding:1rem;text-align:center"><div class="stat-value"><?= (int) $quiz['pass_score'] ?></div><div class="stat-label">Nilai lulus</div></div>
    </div>
    <div class="info-list mb-4">
      <?php if ($quiz['open_at']): ?><div><span class="k">Dibuka</span><span class="v"><?= e(fmt_date($quiz['open_at'])) ?></span></div><?php endif; ?>
      <?php if ($quiz['close_at']): ?><div><span class="k">Ditutup</span><span class="v"><?= e(fmt_date($quiz['close_at'])) ?></span></div><?php endif; ?>
      <div><span class="k">Kesempatan</span><span class="v"><?= $quiz['max_attempts'] ? $finishedCount . ' / ' . (int) $quiz['max_attempts'] . ' digunakan' : 'Tidak terbatas' ?></span></div>
    </div>

    <?php if ($unfinished): ?>
      <a href="<?= e(url('/attempts/' . $unfinished['id'])) ?>" class="btn btn-primary btn-lg"><?= icon('play') ?> Lanjutkan Pengerjaan</a>
    <?php elseif ($state === 'upcoming'): ?>
      <div class="alert alert-info mb-0"><?= icon('clock') ?><div>Kuis akan dibuka pada <?= e(fmt_date($quiz['open_at'])) ?>.</div></div>
    <?php elseif ($state === 'closed'): ?>
      <div class="alert alert-warning mb-0"><?= icon('lock') ?><div>Kuis sudah ditutup.</div></div>
    <?php elseif ($left === 0): ?>
      <div class="alert alert-info mb-0"><?= icon('check-circle') ?><div>Anda sudah menggunakan seluruh kesempatan mengerjakan kuis ini.</div></div>
    <?php elseif (!$questionCount): ?>
      <div class="alert alert-warning mb-0"><?= icon('alert') ?><div>Kuis belum memiliki soal.</div></div>
    <?php elseif ($course['is_enrolled']): ?>
      <form method="post" action="<?= e(url('/quizzes/' . $quiz['id'] . '/start')) ?>" data-confirm="Mulai mengerjakan kuis sekarang?<?= $quiz['time_limit'] ? ' Waktu ' . (int) $quiz['time_limit'] . ' menit akan langsung berjalan.' : '' ?>">
        <?= csrf_field() ?>
        <button class="btn btn-primary btn-lg" type="submit"><?= icon('play') ?> <?= $finishedCount ? 'Kerjakan Lagi' : 'Mulai Kerjakan' ?></button>
      </form>
    <?php endif; ?>
  </div></div>

  <aside class="card sticky-side">
    <div class="card-header"><h3>Riwayat Pengerjaan</h3><?php if ($best !== null): ?><span class="badge <?= score_class($best) ?>"><?= icon('trophy') ?> <?= score_fmt($best) ?></span><?php endif; ?></div>
    <?php if (!$myAttempts): ?>
      <div class="card-body text-muted small">Belum ada pengerjaan.</div>
    <?php else: ?>
    <div class="list">
      <?php foreach ($myAttempts as $i => $a): ?>
      <a class="list-item" href="<?= e(url('/attempts/' . $a['id'])) ?>">
        <span class="list-icon"><?= count($myAttempts) - $i ?></span>
        <span class="grow"><span class="title"><?= $a['finished_at'] ? 'Nilai ' . score_fmt($a['score']) : 'Belum selesai' ?></span><span class="sub"><?= e(fmt_date($a['started_at'])) ?></span></span>
        <?php if ($a['finished_at']): ?><span class="badge <?= $a['score'] >= $quiz['pass_score'] ? 'badge-success' : 'badge-danger' ?>"><?= $a['score'] >= $quiz['pass_score'] ? 'Lulus' : 'Belum lulus' ?></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </aside>
</div>
