<?php partial('course_header', ['course' => $course, 'tab' => 'diskusi']); ?>
<div class="section-title">
  <form method="get" class="input-icon" style="max-width:320px;flex:1"><?= icon('search') ?><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari diskusi…"></form>
  <button class="btn btn-primary btn-sm" data-modal="newThread"><?= icon('plus') ?> Topik Baru</button>
</div>
<div class="card">
  <?php if (!$threads): ?>
    <?php partial('empty', ['icon' => 'message', 'title' => $q !== '' ? 'Tidak ditemukan' : 'Belum ada diskusi', 'text' => 'Ajukan pertanyaan atau mulai diskusi dengan teman sekelas.']); ?>
  <?php endif; ?>
  <?php foreach ($threads as $t): ?>
  <a href="<?= e(url('/discussions/' . $t['id'])) ?>" class="thread" style="color:inherit">
    <?= avatar($t, 'md') ?>
    <div class="body">
      <div class="flex items-center gap-2">
        <?php if ($t['is_pinned']): ?><span class="badge badge-primary"><?= icon('pin') ?> Disematkan</span><?php endif; ?>
        <strong class="truncate" style="color:var(--text)"><?= e($t['title']) ?></strong>
      </div>
      <div class="small text-muted mt-1"><?= e(str_limit($t['body'], 140)) ?></div>
      <div class="head mt-2">
        <span><?= e($t['name'] ?? 'Pengguna') ?></span>
        <?php if (($t['role'] ?? '') !== 'student'): ?><span class="badge badge-primary">Pengajar</span><?php endif; ?>
        <span>· aktif <?= e(time_ago($t['updated_at'])) ?></span>
      </div>
    </div>
    <span class="badge" style="align-self:center"><?= icon('message') ?> <?= (int) $t['replies'] ?></span>
  </a>
  <?php endforeach; ?>
</div>

<dialog class="modal" id="newThread">
  <form method="post" action="<?= e(url('/courses/' . $course['id'] . '/discussions')) ?>">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Topik Diskusi Baru</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Judul</label><input class="form-control" name="title" required maxlength="190" placeholder="Apa yang ingin didiskusikan?"></div>
      <div class="form-group mb-0"><label class="form-label">Isi</label><textarea class="form-control" name="body" rows="6" required placeholder="Jelaskan pertanyaan atau pendapat Anda…"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-primary" type="submit"><?= icon('send') ?> Kirim</button></div>
  </form>
</dialog>
