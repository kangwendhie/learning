<?php $l = $lesson ?: []; $isEdit = (bool) $lesson; $type = old('type', $l['type'] ?? 'text');
$moduleId = old('module_id', $l['module_id'] ?? ($module['id'] ?? '')); ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <?php if ($isEdit): ?><a href="<?= e(url('/lessons/' . $l['id'])) ?>"><?= e($l['title']) ?></a> <?= icon('chevron-right') ?><?php endif; ?>
  <span><?= e($title) ?></span>
</div>
<div class="page-header"><div><h1><?= e($title) ?></h1><p>Materi dapat berupa bacaan, video, dokumen, atau tautan eksternal.</p></div></div>

<form method="post" enctype="multipart/form-data" action="<?= e(url($isEdit ? '/lessons/' . $l['id'] . '/update' : '/modules/' . $module['id'] . '/lessons')) ?>">
  <?= csrf_field() ?>
  <div class="layout-2col">
    <div class="card"><div class="card-body">
      <div class="form-group">
        <label class="form-label">Judul materi <span class="req">*</span></label>
        <input class="form-control" name="title" value="<?= e(old('title', $l['title'] ?? '')) ?>" required maxlength="190" placeholder="Contoh: Pengenalan Variabel dan Tipe Data">
      </div>
      <div class="form-group">
        <label class="form-label">Jenis materi</label>
        <div class="pills" data-lesson-type>
          <?php foreach (['text' => ['file-text', 'Bacaan'], 'video' => ['play', 'Video'], 'file' => ['download', 'Dokumen'], 'link' => ['link', 'Tautan']] as $k => $v): ?>
          <label class="pill" style="cursor:pointer"><input type="radio" name="type" value="<?= $k ?>"<?= $type === $k ? ' checked' : '' ?> style="display:none" onchange="this.closest('.pills').querySelectorAll('.pill').forEach(p=>p.classList.remove('active'));this.parentNode.classList.add('active')"><?= icon($v[0]) ?> <?= $v[1] ?></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="form-group" data-show-for="video">
        <label class="form-label">URL video <span class="req">*</span></label>
        <input class="form-control" name="video_url" value="<?= e(old('video_url', $l['video_url'] ?? '')) ?>" placeholder="https://www.youtube.com/watch?v=…">
        <div class="form-help">Mendukung YouTube, Vimeo, Google Drive, atau tautan langsung berkas .mp4.</div>
      </div>
      <div class="form-group" data-show-for="link">
        <label class="form-label">URL tautan <span class="req">*</span></label>
        <input class="form-control" name="external_url" value="<?= e(old('external_url', $l['external_url'] ?? '')) ?>" placeholder="https://…">
      </div>
      <div class="form-group" data-show-for="file,text,video,link">
        <label class="form-label"><span data-show-for="file">Berkas materi <span class="req">*</span></span><span data-show-for="text,video,link">Lampiran (opsional)</span></label>
        <?php partial('dropzone', ['name' => 'file', 'hint' => 'PDF, Word, PowerPoint, Excel, gambar, audio, video, ZIP · maks. ' . setting('max_upload_mb', 20) . ' MB', 'current' => $file ?? null, 'removable' => true]); ?>
      </div>
      <div class="form-group mb-0">
        <label class="form-label">Isi / penjelasan materi</label>
        <?php partial('editor', ['name' => 'content', 'value' => old('content', $l['content'] ?? ''), 'placeholder' => 'Tulis penjelasan materi, rangkuman, atau instruksi…']); ?>
      </div>
    </div></div>

    <div class="grid sticky-side">
      <div class="card"><div class="card-body">
        <div class="form-group">
          <label class="form-label">Bagian</label>
          <select class="form-control" name="module_id">
            <?php foreach ($modules as $i => $mm): ?><option value="<?= $mm['id'] ?>"<?= $moduleId == $mm['id'] ? ' selected' : '' ?>><?= ($i + 1) . '. ' . e($mm['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Estimasi durasi (menit)</label>
          <input class="form-control" type="number" min="0" max="999" name="duration_min" value="<?= e(old('duration_min', $l['duration_min'] ?? '')) ?>" placeholder="15">
        </div>
        <label class="switch"><input type="checkbox" name="is_published" value="1"<?= old('is_published', $l['is_published'] ?? 1) ? ' checked' : '' ?>> Terbitkan materi</label>
        <div class="form-help">Materi draf hanya terlihat oleh pengajar.</div>
      </div>
      <div class="card-footer grid gap-2">
        <button class="btn btn-primary btn-block" type="submit"><?= icon('save') ?> Simpan Materi</button>
        <?php if (!$isEdit): ?><button class="btn btn-secondary btn-block" type="submit" name="after" value="new" data-no-lock><?= icon('plus') ?> Simpan & Tambah Lagi</button><?php endif; ?>
        <a href="<?= e(url($isEdit ? '/lessons/' . $l['id'] : '/courses/' . $course['id'])) ?>" class="btn btn-ghost btn-block">Batal</a>
      </div></div>
    </div>
  </div>
</form>
<?php if ($isEdit): ?>
<form method="post" class="mt-4" action="<?= e(url('/lessons/' . $l['id'] . '/delete')) ?>" data-confirm="Hapus materi ini?">
  <?= csrf_field() ?><button class="btn btn-danger-soft" type="submit"><?= icon('trash') ?> Hapus Materi</button>
</form>
<?php endif; ?>
<script>document.querySelectorAll('.pills input:checked').forEach(function(i){i.parentNode.classList.add('active')});</script>
