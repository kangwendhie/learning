<div class="breadcrumb"><span><?= e($course['title']) ?></span> <?= icon('chevron-right') ?> <span><?= e($quiz['title']) ?></span></div>
<form method="post" action="<?= e(url('/attempts/' . $attempt['id'] . '/submit')) ?>" data-quiz-form data-confirm="Kirim jawaban sekarang? Pastikan semua soal sudah dijawab.">
  <?= csrf_field() ?>
  <div class="card quiz-timer">
    <div>
      <div class="fw-bold"><?= e($quiz['title']) ?></div>
      <div class="small text-muted"><span data-answered>0</span> dari <?= count($questions) ?> soal terjawab</div>
    </div>
    <?php if ($remaining !== null): ?>
      <div class="time"><?= icon('clock') ?> <span data-timer="<?= (int) $remaining ?>">--:--</span></div>
    <?php endif; ?>
  </div>
  <div class="layout-2col">
    <div>
      <?php foreach ($questions as $i => $q): ?>
      <div class="card question" id="soal-<?= $i + 1 ?>" data-question><div class="card-body">
        <div class="question-head">
          <span class="question-num"><?= $i + 1 ?></span>
          <div class="question-text"><?= e($q['question']) ?></div>
        </div>
        <div class="options">
          <?php foreach ($q['options'] as $j => $o): ?>
          <label class="option">
            <input type="radio" name="answer[<?= $q['id'] ?>]" value="<?= $o['id'] ?>">
            <span class="letter"><?= chr(65 + $j) ?></span>
            <span><?= e($o['option_text']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div></div>
      <?php endforeach; ?>
    </div>
    <aside class="card sticky-side" style="top:calc(var(--topbar-h) + 6rem)"><div class="card-body">
      <h3>Navigasi Soal</h3>
      <div class="q-nav mb-4">
        <?php foreach ($questions as $i => $q): ?><a href="#soal-<?= $i + 1 ?>"><?= $i + 1 ?></a><?php endforeach; ?>
      </div>
      <button class="btn btn-primary btn-block btn-lg" type="submit"><?= icon('send') ?> Kirim Jawaban</button>
      <p class="small text-muted mt-2 mb-0">Jawaban otomatis terkirim saat waktu habis.</p>
    </div></aside>
  </div>
</form>
