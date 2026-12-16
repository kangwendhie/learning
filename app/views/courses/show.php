<?php partial('course_header', ['course' => $course, 'tab' => 'materi']);
$typeIcon = ['text' => 'file-text', 'video' => 'play', 'file' => 'download', 'link' => 'link'];
$typeLabel = ['text' => 'Bacaan', 'video' => 'Video', 'file' => 'Dokumen', 'link' => 'Tautan']; ?>
<div class="layout-2col">
  <div>
    <?php if ($nextLesson): ?>
    <a href="<?= e(url('/lessons/' . $nextLesson['id'])) ?>" class="card card-hover mb-4" style="display:flex;align-items:center;gap:1rem;padding:1rem 1.25rem;color:var(--text)">
      <span class="list-icon"><?= icon('play') ?></span>
      <span class="flex-1"><span class="small text-muted">Lanjutkan belajar</span><br><strong><?= e($nextLesson['title']) ?></strong></span>
      <span class="btn btn-primary btn-sm">Mulai <?= icon('arrow-right') ?></span>
    </a>
    <?php endif; ?>

    <div class="section-title">
      <h2>Materi Pembelajaran</h2>
      <?php if ($course['can_manage']): ?>
        <button class="btn btn-primary btn-sm" data-modal="moduleModal" data-action="<?= e(url('/courses/' . $course['id'] . '/modules')) ?>" data-fill-title=""><?= icon('plus') ?> Tambah Bagian</button>
      <?php endif; ?>
    </div>

    <?php if (!$modules): ?>
      <div class="card"><?php partial('empty', ['icon' => 'layers', 'title' => 'Belum ada materi', 'text' => $course['can_manage'] ? 'Buat bagian (pertemuan/bab) lalu tambahkan materi di dalamnya.' : 'Pengajar belum menambahkan materi.']); ?></div>
    <?php endif; ?>

    <?php foreach ($modules as $i => $m): $ls = $byModule[$m['id']] ?? []; if (!$course['can_manage'] && !$ls) continue;
      $mDone = 0; foreach ($ls as $l) { if (isset($done[$l['id']])) $mDone++; } ?>
    <div class="card module">
      <div class="module-head" data-collapse>
        <span class="num"><?= $i + 1 ?></span>
        <div class="flex-1" style="min-width:0">
          <h3 class="truncate"><?= e($m['title']) ?></h3>
          <div class="small text-muted"><?= count($ls) ?> materi<?= !$course['can_manage'] && $ls ? ' · ' . $mDone . ' selesai' : '' ?></div>
        </div>
        <?php if ($course['can_manage']): ?>
        <div class="tools">
          <a href="<?= e(url('/modules/' . $m['id'] . '/lessons/create')) ?>" class="btn btn-soft btn-sm"><?= icon('plus') ?> <span class="hide-sm">Materi</span></a>
          <div class="dropdown">
            <button class="btn btn-ghost btn-icon btn-sm" data-dropdown aria-label="Opsi"><?= icon('more') ?></button>
            <div class="dropdown-menu">
              <button class="dropdown-item" data-modal="moduleModal" data-action="<?= e(url('/modules/' . $m['id'] . '/update')) ?>" data-fill-title="<?= e($m['title']) ?>"><?= icon('edit') ?> Ubah judul</button>
              <form method="post" action="<?= e(url('/modules/' . $m['id'] . '/move')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="dropdown-item" type="submit"><?= icon('chevron-up') ?> Pindah ke atas</button></form>
              <form method="post" action="<?= e(url('/modules/' . $m['id'] . '/move')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="dropdown-item" type="submit"><?= icon('chevron-down') ?> Pindah ke bawah</button></form>
              <div class="dropdown-divider"></div>
              <form method="post" action="<?= e(url('/modules/' . $m['id'] . '/delete')) ?>" data-confirm="Hapus bagian ini beserta seluruh materinya?"><?= csrf_field() ?><button class="dropdown-item danger" type="submit"><?= icon('trash') ?> Hapus bagian</button></form>
            </div>
          </div>
        </div>
        <?php endif; ?>
        <span class="chev"><?= icon('chevron-down') ?></span>
      </div>
      <div class="module-body">
        <?php if (!$ls): ?><div class="lesson-row text-muted small">Belum ada materi di bagian ini.</div><?php endif; ?>
        <?php foreach ($ls as $l): $isDone = isset($done[$l['id']]); ?>
        <div class="lesson-row<?= $isDone ? ' done' : '' ?><?= $l['is_published'] ? '' : ' draft' ?>">
          <span class="l-icon"><?= icon($isDone ? 'check' : $typeIcon[$l['type']]) ?></span>
          <a href="<?= e(url('/lessons/' . $l['id'])) ?>" class="l-title" style="color:inherit">
            <?= e($l['title']) ?><br>
            <span class="l-sub"><?= e($typeLabel[$l['type']]) ?><?= $l['duration_min'] ? ' · ' . (int) $l['duration_min'] . ' menit' : '' ?><?= $l['is_published'] ? '' : ' · <span class="text-warning">Draf</span>' ?></span>
          </a>
          <?php if ($course['can_manage']): ?>
          <div class="tools">
            <form method="post" action="<?= e(url('/lessons/' . $l['id'] . '/move')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="btn btn-ghost btn-icon btn-sm" title="Naik"><?= icon('chevron-up') ?></button></form>
            <form method="post" action="<?= e(url('/lessons/' . $l['id'] . '/move')) ?>"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="btn btn-ghost btn-icon btn-sm" title="Turun"><?= icon('chevron-down') ?></button></form>
            <a href="<?= e(url('/lessons/' . $l['id'] . '/edit')) ?>" class="btn btn-ghost btn-icon btn-sm" title="Ubah"><?= icon('edit') ?></a>
          </div>
          <?php elseif ($isDone): ?>
            <span class="badge badge-success">Selesai</span>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <aside class="grid sticky-side">
    <?php if ($course['can_manage']): ?>
    <div class="card"><div class="card-body text-center">
      <div class="small text-muted mb-2">Kode gabung kelas</div>
      <div class="kbd-code mb-3"><?= e($course['enroll_code']) ?></div>
      <div class="flex gap-2" style="justify-content:center">
        <button class="btn btn-soft btn-sm" data-copy="<?= e($course['enroll_code']) ?>"><?= icon('copy') ?> Salin</button>
        <form method="post" action="<?= e(url('/courses/' . $course['id'] . '/regenerate-code')) ?>" data-confirm="Buat kode baru? Kode lama tidak berlaku lagi."><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh') ?> Ganti</button></form>
      </div>
    </div></div>
    <?php endif; ?>
    <div class="card"><div class="card-body">
      <h3>Ringkasan</h3>
      <div class="info-list">
        <div><span class="k">Peserta</span><span class="v"><?= $stats['students'] ?></span></div>
        <div><span class="k">Materi</span><span class="v"><?= $stats['lessons'] ?></span></div>
        <div><span class="k">Tugas</span><span class="v"><?= $stats['assignments'] ?></span></div>
        <div><span class="k">Kuis</span><span class="v"><?= $stats['quizzes'] ?></span></div>
      </div>
      <?php if ($course['description']): ?><hr><div class="small text-muted"><?= plain_text(str_limit($course['description'], 300)) ?></div><?php endif; ?>
    </div></div>
    <?php if ($announcement): ?>
    <a href="<?= e(url('/courses/' . $course['id'] . '/announcements')) ?>" class="card card-hover" style="color:var(--text)"><div class="card-body">
      <div class="flex items-center gap-2 small text-muted mb-2"><?= icon('megaphone') ?> Pengumuman terbaru · <?= e(time_ago($announcement['created_at'])) ?></div>
      <strong><?= e($announcement['title']) ?></strong>
      <div class="small text-muted mt-1"><?= e(str_limit($announcement['body'], 120)) ?></div>
    </div></a>
    <?php endif; ?>
    <?php if ($course['is_enrolled']): ?>
    <form method="post" action="<?= e(url('/courses/' . $course['id'] . '/leave')) ?>" data-confirm="Keluar dari kelas ini? Progres Anda tetap tersimpan jika bergabung kembali."><?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm btn-block text-danger" type="submit"><?= icon('logout') ?> Keluar dari kelas</button></form>
    <?php endif; ?>
  </aside>
</div>

<?php if ($course['can_manage']): ?>
<dialog class="modal" id="moduleModal">
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Bagian Materi</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <label class="form-label">Judul bagian</label>
      <input class="form-control" name="title" required maxlength="190" placeholder="Contoh: Pertemuan 2 — Persamaan Linear">
      <div class="form-help">Gunakan bagian untuk mengelompokkan materi per pertemuan, minggu, atau bab.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
  </form>
</dialog>
<?php endif; ?>
