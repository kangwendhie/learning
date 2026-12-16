<?php $stateLabel = ['open' => ['badge-success', 'Dibuka'], 'upcoming' => ['badge-info', 'Belum dibuka'], 'closed' => ['badge-muted', 'Ditutup']][$state];
$totalPoints = array_sum(array_column($questions, 'points')); ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'] . '/quizzes')) ?>">Kuis</a> <?= icon('chevron-right') ?>
  <span class="truncate"><?= e($quiz['title']) ?></span>
</div>
<div class="page-header">
  <div>
    <div class="flex gap-2 mb-2">
      <?= $quiz['is_published'] ? '<span class="badge badge-success">Terbit</span>' : '<span class="badge badge-warning">Draf</span>' ?>
      <span class="badge <?= $stateLabel[0] ?> badge-dot"><?= $stateLabel[1] ?></span>
    </div>
    <h1><?= e($quiz['title']) ?></h1>
    <p><?= count($questions) ?> soal · <?= $totalPoints ?> poin · <?= $quiz['time_limit'] ? (int) $quiz['time_limit'] . ' menit' : 'tanpa batas waktu' ?> · <?= $quiz['max_attempts'] ? (int) $quiz['max_attempts'] . 'x kesempatan' : 'kesempatan tak terbatas' ?> · KKM <?= (int) $quiz['pass_score'] ?></p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('/quizzes/' . $quiz['id'] . '/edit')) ?>" class="btn btn-secondary"><?= icon('settings') ?> Pengaturan</a>
  </div>
</div>

<div class="pills mb-4">
  <a href="?tab=questions" class="pill<?= $tab !== 'results' ? ' active' : '' ?>"><?= icon('list') ?> Soal (<?= count($questions) ?>)</a>
  <a href="?tab=results" class="pill<?= $tab === 'results' ? ' active' : '' ?>"><?= icon('chart') ?> Hasil (<?= $summary['count'] ?>)</a>
</div>

<?php if ($tab === 'results'): ?>
  <div class="grid grid-4 stats-grid mb-4">
    <div class="card stat"><div class="stat-icon"><?= icon('users') ?></div><div><div class="stat-value"><?= $summary['count'] ?></div><div class="stat-label">Pengerjaan</div></div></div>
    <div class="card stat tone-sky"><div class="stat-icon"><?= icon('chart') ?></div><div><div class="stat-value"><?= $summary['avg'] !== null ? score_fmt($summary['avg']) : '-' ?></div><div class="stat-label">Rata-rata</div></div></div>
    <div class="card stat tone-green"><div class="stat-icon"><?= icon('trophy') ?></div><div><div class="stat-value"><?= $summary['max'] !== null ? score_fmt($summary['max']) : '-' ?></div><div class="stat-label">Tertinggi</div></div></div>
    <div class="card stat tone-violet"><div class="stat-icon"><?= icon('check-circle') ?></div><div><div class="stat-value"><?= $summary['passed'] ?></div><div class="stat-label">Lulus KKM</div></div></div>
  </div>
  <div class="card">
    <?php if (!$attempts): ?>
      <?php partial('empty', ['icon' => 'chart', 'title' => 'Belum ada hasil', 'text' => 'Hasil pengerjaan peserta akan muncul di sini.']); ?>
    <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>Peserta</th><th>Nilai</th><th class="hide-sm">Benar</th><th class="hide-sm">Mulai</th><th class="hide-sm">Durasi</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($attempts as $t): ?>
        <tr>
          <td><div class="table-user"><?= avatar($t, 'sm') ?><div><div class="name"><?= e($t['name']) ?></div><div class="sub"><?= e($t['identity_number'] ?: '') ?></div></div></div></td>
          <td><?= $t['finished_at'] ? '<span class="badge ' . score_class($t['score']) . '">' . score_fmt($t['score']) . '</span>' : '<span class="badge badge-info">Sedang mengerjakan</span>' ?></td>
          <td class="hide-sm"><?= $t['finished_at'] ? (int) $t['correct_count'] . '/' . (int) $t['total_questions'] : '-' ?></td>
          <td class="hide-sm small text-muted"><?= e(fmt_date($t['started_at'])) ?></td>
          <td class="hide-sm small text-muted"><?= $t['finished_at'] ? max(1, round((strtotime($t['finished_at']) - strtotime($t['started_at'])) / 60)) . ' mnt' : '-' ?></td>
          <td><div class="actions">
            <?php if ($t['finished_at']): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/attempts/' . $t['id'])) ?>"><?= icon('eye') ?> Detail</a><?php endif; ?>
            <form method="post" action="<?= e(url('/attempts/' . $t['id'] . '/delete')) ?>" data-confirm="Hapus percobaan ini? Peserta akan dapat mengerjakan ulang."><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm text-danger" title="Reset"><?= icon('refresh') ?></button></form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>
<?php else: ?>
  <div class="layout-2col">
    <div>
      <?php if (!$questions): ?>
        <div class="card mb-4"><?php partial('empty', ['icon' => 'list', 'title' => 'Belum ada soal', 'text' => 'Tambahkan soal satu per satu menggunakan formulir di bawah, atau impor sekaligus dengan format Aiken.']); ?></div>
      <?php endif; ?>
      <?php foreach ($questions as $i => $q): ?>
      <div class="card question" id="q-<?= $q['id'] ?>"><div class="card-body">
        <div class="question-head">
          <span class="question-num"><?= $i + 1 ?></span>
          <div class="question-text flex-1"><?= e($q['question']) ?></div>
          <div class="tools">
            <span class="badge"><?= (int) $q['points'] ?> poin</span>
            <a href="<?= e(url('/questions/' . $q['id'] . '/edit')) ?>" class="btn btn-ghost btn-icon btn-sm" title="Ubah"><?= icon('edit') ?></a>
            <form method="post" action="<?= e(url('/questions/' . $q['id'] . '/delete')) ?>" data-confirm="Hapus soal ini?"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><?= icon('trash') ?></button></form>
          </div>
        </div>
        <div class="options">
          <?php foreach ($q['options'] as $j => $o): ?>
          <div class="option static<?= $o['is_correct'] ? ' correct' : '' ?>"><span class="letter"><?= chr(65 + $j) ?></span><span class="flex-1"><?= e($o['option_text']) ?></span><?= $o['is_correct'] ? icon('check-circle', 'text-success') : '' ?></div>
          <?php endforeach; ?>
        </div>
        <?php if ($q['explanation']): ?><div class="small text-muted mt-3"><?= icon('info') ?> <?= e($q['explanation']) ?></div><?php endif; ?>
      </div></div>
      <?php endforeach; ?>

      <div class="card" id="add-question">
        <div class="card-header"><h3><?= icon('plus') ?> Tambah Soal Pilihan Ganda</h3></div>
        <div class="card-body"><?php $action = url('/quizzes/' . $quiz['id'] . '/questions'); $question = null; $submitLabel = 'Tambah Soal'; include __DIR__ . '/_question_form.php'; ?></div>
      </div>
    </div>
    <aside class="grid sticky-side">
      <div class="card"><div class="card-body">
        <h3>Impor Soal (Format Aiken)</h3>
        <p class="small text-muted">Tempel banyak soal sekaligus. Pisahkan setiap soal dengan baris kosong.</p>
        <form method="post" action="<?= e(url('/quizzes/' . $quiz['id'] . '/import')) ?>">
          <?= csrf_field() ?>
          <textarea class="form-control mb-2" name="aiken" rows="10" style="font-family:ui-monospace,monospace;font-size:.8rem" placeholder="Ibukota Indonesia adalah…&#10;A. Bandung&#10;B. Jakarta&#10;C. Surabaya&#10;D. Medan&#10;ANSWER: B&#10;&#10;2 + 3 = …&#10;A. 4&#10;B. 6&#10;C. 5&#10;ANSWER: C" required></textarea>
          <button class="btn btn-soft btn-block" type="submit"><?= icon('upload') ?> Impor Soal</button>
        </form>
      </div></div>
      <?php if (!$quiz['is_published'] && $questions): ?>
      <div class="alert alert-warning mb-0"><?= icon('eye-off') ?><div>Kuis masih <strong>draf</strong>. Buka <a href="<?= e(url('/quizzes/' . $quiz['id'] . '/edit')) ?>">Pengaturan</a> untuk menerbitkannya.</div></div>
      <?php endif; ?>
    </aside>
  </div>
<?php endif; ?>
