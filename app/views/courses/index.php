<div class="page-header">
  <div>
    <h1><?= e($title) ?></h1>
    <p><?= is_student() ? 'Kelas yang sedang Anda ikuti.' : (is_admin() ? 'Kelola seluruh kelas di platform.' : 'Kelas yang Anda ampu.') ?></p>
  </div>
  <div class="page-actions">
    <?php if (is_student()): ?>
      <button class="btn btn-secondary" data-modal="joinModal"><?= icon('key') ?> Gabung dengan Kode</button>
      <a href="<?= e(url('/catalog')) ?>" class="btn btn-primary"><?= icon('compass') ?> Jelajahi Kelas</a>
    <?php else: ?>
      <a href="<?= e(url('/courses/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Buat Kelas</a>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/_filters.php'; ?>
<?php if (!$courses): ?>
  <div class="card">
  <?php if ($q !== '' || $cat): ?>
    <?php partial('empty', ['icon' => 'search', 'title' => 'Tidak ada hasil', 'text' => 'Coba kata kunci atau kategori lain.']); ?>
  <?php elseif (is_student()): ?>
    <?php partial('empty', ['icon' => 'compass', 'title' => 'Belum mengikuti kelas', 'text' => 'Gabung kelas dengan kode dari pengajar atau jelajahi katalog.', 'action' => '<a class="btn btn-primary" href="' . e(url('/catalog')) . '">' . icon('compass') . ' Jelajahi Kelas</a>']); ?>
  <?php else: ?>
    <?php partial('empty', ['icon' => 'book-open', 'title' => 'Belum ada kelas', 'text' => 'Mulai dengan membuat kelas pertama.', 'action' => '<a class="btn btn-primary" href="' . e(url('/courses/create')) . '">' . icon('plus') . ' Buat Kelas</a>']); ?>
  <?php endif; ?>
  </div>
<?php else: ?>
  <div class="grid grid-courses">
    <?php foreach ($courses as $c): ?>
      <?php if (isset($c['progress'])) { partial('course_card', ['c' => $c, 'progress' => $c['progress']]); } else { partial('course_card', ['c' => $c]); } ?>
    <?php endforeach; ?>
  </div>
  <?= pagination_links($p) ?>
<?php endif; ?>

<?php if (is_student()): ?>
<dialog class="modal" id="joinModal">
  <form method="post" action="<?= e(url('/courses/join')) ?>">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Gabung Kelas</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <label class="form-label">Kode kelas</label>
      <input class="form-control" name="code" placeholder="AB12CD" maxlength="12" style="text-transform:uppercase;letter-spacing:.15em;font-weight:700;font-size:1.2rem;height:52px;text-align:center" required>
      <div class="form-help">Minta kode kelas kepada <?= e(strtolower(term('teacher'))) ?> Anda.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-primary" type="submit">Gabung</button></div>
  </form>
</dialog>
<?php endif; ?>
