<?php $q = $quiz ?: []; $isEdit = (bool) $quiz; ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'] . '/quizzes')) ?>">Kuis</a> <?= icon('chevron-right') ?>
  <span><?= e($title) ?></span>
</div>
<div class="page-header"><div><h1><?= e($title) ?></h1><p>Atur waktu, kesempatan, dan cara penilaian kuis.</p></div></div>
<form method="post" action="<?= e(url($isEdit ? '/quizzes/' . $q['id'] . '/update' : '/courses/' . $course['id'] . '/quizzes')) ?>">
  <?= csrf_field() ?>
  <div class="layout-2col">
    <div class="card"><div class="card-body">
      <div class="form-group">
        <label class="form-label">Judul kuis <span class="req">*</span></label>
        <input class="form-control" name="title" value="<?= e(old('title', $q['title'] ?? '')) ?>" required maxlength="190" placeholder="Contoh: Kuis Bab 1 — Bilangan Bulat">
      </div>
      <div class="form-group">
        <label class="form-label">Petunjuk pengerjaan</label>
        <textarea class="form-control" name="description" rows="4" placeholder="Baca soal dengan teliti…"><?= e(old('description', $q['description'] ?? '')) ?></textarea>
      </div>
      <div class="form-row-3">
        <div class="form-group">
          <label class="form-label">Durasi (menit)</label>
          <input class="form-control" type="number" min="0" max="600" name="time_limit" value="<?= e(old('time_limit', $q['time_limit'] ?? 30)) ?>">
          <div class="form-help">0 = tanpa batas waktu</div>
        </div>
        <div class="form-group">
          <label class="form-label">Kesempatan</label>
          <input class="form-control" type="number" min="0" max="100" name="max_attempts" value="<?= e(old('max_attempts', $q['max_attempts'] ?? 1)) ?>">
          <div class="form-help">0 = tidak terbatas</div>
        </div>
        <div class="form-group">
          <label class="form-label">KKM / nilai lulus</label>
          <input class="form-control" type="number" min="0" max="100" name="pass_score" value="<?= e(old('pass_score', $q['pass_score'] ?? 70)) ?>">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Dibuka mulai</label>
          <input class="form-control" type="datetime-local" name="open_at" value="<?= e(old('open_at', dt_local($q['open_at'] ?? null))) ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Ditutup pada</label>
          <input class="form-control" type="datetime-local" name="close_at" value="<?= e(old('close_at', dt_local($q['close_at'] ?? null))) ?>">
        </div>
      </div>
    </div></div>
    <div class="grid sticky-side">
      <div class="card"><div class="card-body grid gap-3">
        <label class="switch"><input type="checkbox" name="shuffle_questions" value="1"<?= old('shuffle_questions', $q['shuffle_questions'] ?? 0) ? ' checked' : '' ?>> Acak urutan soal</label>
        <label class="switch"><input type="checkbox" name="show_answers" value="1"<?= old('show_answers', $q['show_answers'] ?? 1) ? ' checked' : '' ?>> Tampilkan kunci jawaban setelah selesai</label>
        <label class="switch"><input type="checkbox" name="is_published" value="1"<?= old('is_published', $q['is_published'] ?? 0) ? ' checked' : '' ?>> Terbitkan kuis</label>
        <div class="form-help mt-0">Tip: terbitkan setelah semua soal selesai dibuat.</div>
      </div>
      <div class="card-footer flex gap-2 justify-end">
        <a href="<?= e(url($isEdit ? '/quizzes/' . $q['id'] : '/courses/' . $course['id'] . '/quizzes')) ?>" class="btn btn-secondary">Batal</a>
        <button class="btn btn-primary" type="submit"><?= icon('save') ?> <?= $isEdit ? 'Simpan' : 'Lanjut: Buat Soal' ?></button>
      </div></div>
    </div>
  </div>
</form>
<?php if ($isEdit): ?>
<form method="post" class="mt-4" action="<?= e(url('/quizzes/' . $q['id'] . '/delete')) ?>" data-confirm="Hapus kuis ini beserta seluruh soal dan hasilnya?">
  <?= csrf_field() ?><button class="btn btn-danger-soft" type="submit"><?= icon('trash') ?> Hapus Kuis</button>
</form>
<?php endif; ?>
