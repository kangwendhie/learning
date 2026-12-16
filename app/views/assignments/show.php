<?php $st = due_status($assignment['due_at']); $late = $assignment['due_at'] && strtotime($assignment['due_at']) < time(); ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'] . '/assignments')) ?>">Tugas</a> <?= icon('chevron-right') ?>
  <span class="truncate"><?= e($assignment['title']) ?></span>
</div>
<div class="page-header">
  <div>
    <div class="flex gap-2 mb-2">
      <span class="badge <?= $st['class'] ?>"><?= icon('clock') ?> <?= e($st['label']) ?></span>
      <?php if (!$assignment['is_published']): ?><span class="badge badge-warning">Draf</span><?php endif; ?>
    </div>
    <h1><?= e($assignment['title']) ?></h1>
    <p><?= $assignment['due_at'] ? 'Tenggat: ' . e(fmt_date_long($assignment['due_at'])) . ', pukul ' . date('H:i', strtotime($assignment['due_at'])) : 'Tanpa tenggat' ?> · Nilai maksimal <?= (int) $assignment['max_score'] ?></p>
  </div>
  <?php if ($course['can_manage']): ?>
  <div class="page-actions"><a href="<?= e(url('/assignments/' . $assignment['id'] . '/edit')) ?>" class="btn btn-secondary"><?= icon('edit') ?> Ubah Tugas</a></div>
  <?php endif; ?>
</div>

<?php if ($course['can_manage']): ?>
  <div class="card mb-4"><div class="card-body">
    <?php if (trim(strip_tags($assignment['description'] ?? '', '<img><iframe>')) !== ''): ?><div class="prose"><?= $assignment['description'] ?></div><?php else: ?><p class="text-muted mb-0">Tidak ada instruksi tambahan.</p><?php endif; ?>
    <?php if ($file): ?><div class="mt-3"><?php partial('attachment', ['file' => $file]); ?></div><?php endif; ?>
  </div></div>

  <div class="section-title">
    <h2>Pengumpulan</h2>
    <div class="pills">
      <?php foreach (['all' => 'Semua', 'submitted' => 'Terkumpul', 'ungraded' => 'Belum dinilai', 'missing' => 'Belum kumpul'] as $k => $lbl): ?>
        <a href="?filter=<?= $k ?>" class="pill<?= $filter === $k ? ' active' : '' ?>"><?= $lbl ?> (<?= $counts[$k] ?>)</a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <?php if (!$rows): ?>
      <?php partial('empty', ['icon' => 'users', 'title' => 'Tidak ada data', 'text' => 'Tidak ada peserta pada filter ini.']); ?>
    <?php endif; ?>
    <?php foreach ($rows as $r): ?>
    <div class="thread" id="sub-<?= (int) $r['sub_id'] ?>">
      <?= avatar($r, 'md') ?>
      <div class="body">
        <div class="head">
          <strong><?= e($r['name']) ?></strong>
          <?php if ($r['identity_number']): ?><span>· <?= e($r['identity_number']) ?></span><?php endif; ?>
          <?php if (!$r['sub_id']): ?>
            <span class="badge badge-danger">Belum mengumpulkan</span>
          <?php else: ?>
            <span>· <?= e(fmt_date($r['submitted_at'])) ?></span>
            <?php if ($assignment['due_at'] && $r['submitted_at'] > $assignment['due_at']): ?><span class="badge badge-warning">Terlambat</span><?php endif; ?>
            <?php if ($r['score'] !== null): ?><span class="badge badge-success"><?= icon('check') ?> Dinilai</span><?php endif; ?>
          <?php endif; ?>
        </div>
        <?php if ($r['sub_id']): ?>
          <?php if ($r['content']): ?><div class="text mt-2" style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:.75rem 1rem"><?= plain_text($r['content']) ?></div><?php endif; ?>
          <?php if ($r['file_id'] && !empty($subFiles[$r['file_id']])): ?><div class="mt-2" style="max-width:480px"><?php partial('attachment', ['file' => $subFiles[$r['file_id']]]); ?></div><?php endif; ?>
          <form method="post" action="<?= e(url('/submissions/' . $r['sub_id'] . '/grade')) ?>" class="mt-3 flex gap-2 flex-wrap items-center">
            <?= csrf_field() ?><input type="hidden" name="filter" value="<?= e($filter) ?>">
            <div class="flex items-center gap-1"><input class="form-control" style="width:90px" name="score" inputmode="decimal" value="<?= e($r['score'] !== null ? score_fmt($r['score']) : '') ?>" placeholder="Nilai" required><span class="text-muted small">/ <?= (int) $assignment['max_score'] ?></span></div>
            <input class="form-control flex-1" style="min-width:200px" name="feedback" value="<?= e($r['feedback'] ?? '') ?>" placeholder="Umpan balik (opsional)">
            <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $r['score'] !== null ? 'Perbarui' : 'Simpan Nilai' ?></button>
          </form>
        <?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

<?php else: ?>
  <div class="layout-2col">
    <div class="card"><div class="card-body">
      <h3>Instruksi</h3>
      <?php if (trim(strip_tags($assignment['description'] ?? '', '<img><iframe>')) !== ''): ?><div class="prose"><?= $assignment['description'] ?></div><?php else: ?><p class="text-muted">Tidak ada instruksi tambahan.</p><?php endif; ?>
      <?php if ($file): ?><div class="mt-3"><?php partial('attachment', ['file' => $file]); ?></div><?php endif; ?>
    </div></div>

    <aside class="grid sticky-side">
      <div class="card">
        <div class="card-header"><h3>Pekerjaan Anda</h3>
          <?php if ($submission): ?><span class="badge <?= $submission['score'] !== null ? 'badge-success' : 'badge-info' ?>"><?= $submission['score'] !== null ? 'Dinilai' : 'Terkumpul' ?></span>
          <?php else: ?><span class="badge badge-muted">Belum dikumpulkan</span><?php endif; ?>
        </div>
        <div class="card-body">
          <?php if ($submission && $submission['score'] !== null): $pct = $submission['score'] / $assignment['max_score'] * 100; ?>
            <div class="text-center mb-3">
              <div class="progress-ring" style="--p:<?= round($pct) ?>;width:96px;height:96px;margin:0 auto .5rem"><span style="font-size:1.25rem"><?= score_fmt($submission['score']) ?></span></div>
              <div class="small text-muted">dari <?= (int) $assignment['max_score'] ?> poin</div>
            </div>
            <?php if ($submission['feedback']): ?><div class="alert alert-info"><?= icon('message') ?><div><strong>Umpan balik:</strong><br><?= plain_text($submission['feedback']) ?></div></div><?php endif; ?>
          <?php endif; ?>

          <?php if ($submission): ?>
            <div class="small text-muted mb-2">Dikumpulkan <?= e(fmt_date($submission['submitted_at'])) ?><?= ($assignment['due_at'] && $submission['submitted_at'] > $assignment['due_at']) ? ' <span class="badge badge-warning">Terlambat</span>' : '' ?></div>
            <?php if ($submission['content']): ?><div class="small mb-2" style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:.6rem .8rem"><?= plain_text($submission['content']) ?></div><?php endif; ?>
            <?php if ($subFile): ?><?php partial('attachment', ['file' => $subFile]); ?><?php endif; ?>
          <?php endif; ?>

          <?php $canSubmit = (!$submission || $submission['score'] === null) && (!$late || $assignment['allow_late']); ?>
          <?php if ($canSubmit): ?>
            <form method="post" enctype="multipart/form-data" action="<?= e(url('/assignments/' . $assignment['id'] . '/submit')) ?>" class="<?= $submission ? 'mt-3' : '' ?>">
              <?= csrf_field() ?>
              <?php if ($submission): ?><div class="divider-text">Perbarui pengumpulan</div><?php endif; ?>
              <?php if ($late): ?><div class="alert alert-warning"><?= icon('alert') ?><div>Tenggat sudah lewat. Pengumpulan akan ditandai terlambat.</div></div><?php endif; ?>
              <div class="form-group">
                <label class="form-label">Jawaban / catatan</label>
                <textarea class="form-control" name="content" rows="4" placeholder="Tulis jawaban atau tautan (Google Drive, dll)…"><?= e(old('content', $submission['content'] ?? '')) ?></textarea>
              </div>
              <div class="form-group">
                <label class="form-label">Unggah berkas</label>
                <?php partial('dropzone', ['name' => 'file']); ?>
              </div>
              <button class="btn btn-primary btn-block" type="submit"><?= icon('send') ?> <?= $submission ? 'Kirim Ulang' : 'Kumpulkan Tugas' ?></button>
            </form>
          <?php elseif (!$submission): ?>
            <div class="alert alert-error mb-0"><?= icon('lock') ?><div>Pengumpulan sudah ditutup.</div></div>
          <?php endif; ?>
        </div>
      </div>
    </aside>
  </div>
<?php endif; ?>
