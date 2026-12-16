<?php $a = $assignment ?: []; $isEdit = (bool) $assignment; ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'] . '/assignments')) ?>">Tugas</a> <?= icon('chevron-right') ?>
  <span><?= e($title) ?></span>
</div>
<div class="page-header"><div><h1><?= e($title) ?></h1></div></div>
<form method="post" enctype="multipart/form-data" action="<?= e(url($isEdit ? '/assignments/' . $a['id'] . '/update' : '/courses/' . $course['id'] . '/assignments')) ?>">
  <?= csrf_field() ?>
  <div class="layout-2col">
    <div class="card"><div class="card-body">
      <div class="form-group">
        <label class="form-label">Judul tugas <span class="req">*</span></label>
        <input class="form-control" name="title" value="<?= e(old('title', $a['title'] ?? '')) ?>" required maxlength="190" placeholder="Contoh: Laporan Praktikum 1">
      </div>
      <div class="form-group">
        <label class="form-label">Instruksi</label>
        <?php partial('editor', ['name' => 'description', 'value' => old('description', $a['description'] ?? ''), 'placeholder' => 'Jelaskan instruksi, kriteria penilaian, format pengumpulan…']); ?>
      </div>
      <div class="form-group mb-0">
        <label class="form-label">Lampiran soal (opsional)</label>
        <?php partial('dropzone', ['name' => 'file', 'current' => $file ?? null, 'removable' => true]); ?>
      </div>
    </div></div>
    <div class="grid sticky-side">
      <div class="card"><div class="card-body">
        <div class="form-group">
          <label class="form-label">Tenggat pengumpulan</label>
          <input class="form-control" type="datetime-local" name="due_at" value="<?= e(old('due_at', dt_local($a['due_at'] ?? null))) ?>">
          <div class="form-help">Kosongkan jika tanpa tenggat.</div>
        </div>
        <div class="form-group">
          <label class="form-label">Nilai maksimal</label>
          <input class="form-control" type="number" min="1" max="1000" name="max_score" value="<?= e(old('max_score', $a['max_score'] ?? 100)) ?>">
        </div>
        <div class="grid gap-3">
          <label class="switch"><input type="checkbox" name="allow_late" value="1"<?= old('allow_late', $a['allow_late'] ?? 1) ? ' checked' : '' ?>> Izinkan pengumpulan terlambat</label>
          <label class="switch"><input type="checkbox" name="is_published" value="1"<?= old('is_published', $a['is_published'] ?? 1) ? ' checked' : '' ?>> Terbitkan tugas</label>
        </div>
      </div>
      <div class="card-footer flex gap-2 justify-end">
        <a href="<?= e(url($isEdit ? '/assignments/' . $a['id'] : '/courses/' . $course['id'] . '/assignments')) ?>" class="btn btn-secondary">Batal</a>
        <button class="btn btn-primary" type="submit"><?= icon('save') ?> Simpan</button>
      </div></div>
    </div>
  </div>
</form>
<?php if ($isEdit): ?>
<form method="post" class="mt-4" action="<?= e(url('/assignments/' . $a['id'] . '/delete')) ?>" data-confirm="Hapus tugas ini beserta seluruh pengumpulan & nilainya?">
  <?= csrf_field() ?><button class="btn btn-danger-soft" type="submit"><?= icon('trash') ?> Hapus Tugas</button>
</form>
<?php endif; ?>
