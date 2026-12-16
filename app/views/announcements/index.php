<?php partial('course_header', ['course' => $course, 'tab' => 'pengumuman']); ?>
<div class="<?= $course['can_manage'] ? 'layout-2col' : '' ?>">
  <div>
    <div class="card">
      <?php if (!$items): ?>
        <?php partial('empty', ['icon' => 'megaphone', 'title' => 'Belum ada pengumuman', 'text' => 'Informasi penting dari pengajar akan tampil di sini.']); ?>
      <?php endif; ?>
      <?php foreach ($items as $a): ?>
      <div class="announcement">
        <div class="flex items-center gap-3 mb-2">
          <?= avatar($a, 'md') ?>
          <div class="flex-1"><strong><?= e($a['name'] ?? 'Pengajar') ?></strong><div class="small text-muted"><?= e(fmt_date($a['created_at'])) ?> · <?= e(time_ago($a['created_at'])) ?></div></div>
          <?php if ($course['can_manage']): ?>
          <form method="post" action="<?= e(url('/announcements/' . $a['id'] . '/delete')) ?>" data-confirm="Hapus pengumuman ini?"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm" title="Hapus"><?= icon('trash') ?></button></form>
          <?php endif; ?>
        </div>
        <h3><?= e($a['title']) ?></h3>
        <div class="prose"><?= plain_text($a['body']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if ($course['can_manage']): ?>
  <aside class="card sticky-side">
    <div class="card-header"><h3><?= icon('megaphone') ?> Buat Pengumuman</h3></div>
    <form class="card-body" method="post" action="<?= e(url('/courses/' . $course['id'] . '/announcements')) ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label class="form-label">Judul</label><input class="form-control" name="title" value="<?= e(old('title')) ?>" required maxlength="190"></div>
      <div class="form-group"><label class="form-label">Isi pengumuman</label><textarea class="form-control" name="body" rows="6" required><?= e(old('body')) ?></textarea></div>
      <button class="btn btn-primary btn-block" type="submit"><?= icon('send') ?> Publikasikan</button>
      <div class="form-help text-center">Semua peserta akan menerima notifikasi.</div>
    </form>
  </aside>
  <?php endif; ?>
</div>
