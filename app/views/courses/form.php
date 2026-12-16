<?php $c = $course ?: []; $isEdit = (bool) $course; $color = old('color', $c['color'] ?? course_colors()[array_rand(course_colors())]); ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses')) ?>">Kelas</a> <?= icon('chevron-right') ?>
  <?php if ($isEdit): ?><a href="<?= e(url('/courses/' . $c['id'])) ?>"><?= e($c['title']) ?></a> <?= icon('chevron-right') ?><?php endif; ?>
  <span><?= e($title) ?></span>
</div>
<div class="page-header"><div><h1><?= e($title) ?></h1><p><?= $isEdit ? 'Ubah informasi dan pengaturan kelas.' : 'Isi informasi dasar kelas. Materi dapat ditambahkan setelah kelas dibuat.' ?></p></div></div>

<form method="post" enctype="multipart/form-data" action="<?= e(url($isEdit ? '/courses/' . $c['id'] . '/update' : '/courses')) ?>">
  <?= csrf_field() ?>
  <div class="layout-2col">
    <div class="card"><div class="card-body">
      <div class="form-group">
        <label class="form-label">Nama kelas <span class="req">*</span></label>
        <input class="form-control" name="title" value="<?= e(old('title', $c['title'] ?? '')) ?>" required maxlength="190" placeholder="Contoh: Matematika Kelas X IPA 1 / Algoritma & Pemrograman">
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kode kelas / mata kuliah</label>
          <input class="form-control" name="code" value="<?= e(old('code', $c['code'] ?? '')) ?>" maxlength="30" placeholder="MTK-X1 / IF101">
        </div>
        <div class="form-group">
          <label class="form-label">Periode</label>
          <input class="form-control" name="period" value="<?= e(old('period', $c['period'] ?? '')) ?>" maxlength="60" placeholder="Semester Ganjil 2026/2027">
        </div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kategori</label>
          <select class="form-control" name="category_id">
            <option value="">— Tanpa kategori —</option>
            <?php foreach ($categories as $ct): ?><option value="<?= $ct['id'] ?>"<?= old('category_id', $c['category_id'] ?? '') == $ct['id'] ? ' selected' : '' ?>><?= e($ct['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <?php if (is_admin()): ?>
        <div class="form-group">
          <label class="form-label">Pengajar</label>
          <select class="form-control" name="teacher_id">
            <?php foreach ($teachers as $t): ?><option value="<?= $t['id'] ?>"<?= old('teacher_id', $c['teacher_id'] ?? uid()) == $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label">Deskripsi</label>
        <textarea class="form-control" name="description" rows="5" placeholder="Tujuan pembelajaran, capaian, aturan kelas…"><?= e(old('description', $c['description'] ?? '')) ?></textarea>
      </div>
      <div class="form-group mb-0">
        <label class="form-label">Warna tema kelas</label>
        <div class="color-options">
          <?php foreach (course_colors() as $col): ?>
          <label><input type="radio" name="color" value="<?= $col ?>"<?= $color === $col ? ' checked' : '' ?>><span style="--c:<?= $col ?>"></span></label>
          <?php endforeach; ?>
        </div>
      </div>
    </div></div>

    <div class="grid">
      <div class="card"><div class="card-body">
        <div class="form-group">
          <label class="form-label">Gambar sampul</label>
          <div class="course-cover" id="coverPreview" style="<?= course_cover_style(['color' => $color, 'cover_image' => $c['cover_image'] ?? null]) ?>;border-radius:12px;height:110px;margin-bottom:.75rem"></div>
          <input type="file" class="form-control" name="cover" accept="image/*" data-preview="coverPreview">
          <div class="form-help">Opsional. JPG/PNG/WebP, rasio lebar (mis. 1200×400).</div>
          <?php if (!empty($c['cover_image'])): ?><label class="check mt-2"><input type="checkbox" name="remove_cover" value="1"> Hapus gambar sampul</label><?php endif; ?>
        </div>
        <div class="form-group">
          <label class="form-label">Cara bergabung</label>
          <select class="form-control" name="enroll_type">
            <option value="code"<?= old('enroll_type', $c['enroll_type'] ?? 'code') === 'code' ? ' selected' : '' ?>>Dengan kode gabung</option>
            <option value="open"<?= old('enroll_type', $c['enroll_type'] ?? '') === 'open' ? ' selected' : '' ?>>Terbuka (siapa saja bisa bergabung)</option>
          </select>
        </div>
        <label class="switch"><input type="checkbox" name="is_published" value="1"<?= old('is_published', $c['is_published'] ?? 1) ? ' checked' : '' ?>> Tampilkan kelas (aktif)</label>
        <div class="form-help">Kelas draf tidak terlihat oleh <?= e(strtolower(term('student'))) ?>.</div>
      </div>
      <div class="card-footer flex gap-2 justify-end">
        <a href="<?= e(url($isEdit ? '/courses/' . $c['id'] : '/courses')) ?>" class="btn btn-secondary">Batal</a>
        <button class="btn btn-primary" type="submit"><?= icon('save') ?> <?= $isEdit ? 'Simpan' : 'Buat Kelas' ?></button>
      </div></div>
    </div>
  </div>
</form>
<?php if ($isEdit): ?>
<div class="card mt-4" style="border-color:color-mix(in srgb,var(--danger) 35%,var(--border))"><div class="card-body flex items-center justify-between gap-4 flex-wrap">
  <div>
    <h3 class="text-danger mb-1">Zona berbahaya</h3>
    <p class="small text-muted mb-0">Menghapus kelas akan menghapus seluruh materi, tugas, kuis, nilai dan diskusi di dalamnya secara permanen.</p>
  </div>
  <form method="post" action="<?= e(url('/courses/' . $c['id'] . '/delete')) ?>" data-confirm="Hapus kelas ini beserta seluruh isinya? Tindakan ini tidak dapat dibatalkan.">
    <?= csrf_field() ?><button class="btn btn-danger" type="submit"><?= icon('trash') ?> Hapus Kelas</button>
  </form>
</div></div>
<?php endif; ?>
