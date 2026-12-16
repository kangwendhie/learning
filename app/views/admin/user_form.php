<?php $isEdit = (bool) $u; $x = $u ?: []; $self = $isEdit && (int) $u['id'] === uid(); ?>
<div class="breadcrumb"><a href="<?= e(url('/admin/users')) ?>">Pengguna</a> <?= icon('chevron-right') ?> <span><?= e($title) ?></span></div>
<div class="page-header"><div><h1><?= e($title) ?></h1></div></div>
<div class="layout-2col">
  <form class="card" method="post" action="<?= e(url($isEdit ? '/admin/users/' . $u['id'] . '/update' : '/admin/users')) ?>">
    <?= csrf_field() ?>
    <div class="card-body">
      <div class="form-row">
        <div class="form-group"><label class="form-label">Nama lengkap <span class="req">*</span></label><input class="form-control" name="name" value="<?= e(old('name', $x['name'] ?? '')) ?>" required></div>
        <div class="form-group"><label class="form-label">Email <span class="req">*</span></label><input class="form-control" type="email" name="email" value="<?= e(old('email', $x['email'] ?? '')) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Peran</label>
          <select class="form-control" name="role"<?= $self ? ' disabled' : '' ?>>
            <?php foreach (['student' => term('student'), 'teacher' => term('teacher'), 'admin' => 'Administrator'] as $k => $lbl): ?>
            <option value="<?= $k ?>"<?= old('role', $x['role'] ?? 'student') === $k ? ' selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label class="form-label">NIS / NIM / NIP</label><input class="form-control" name="identity_number" value="<?= e(old('identity_number', $x['identity_number'] ?? '')) ?>"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="form-label">No. HP</label><input class="form-control" name="phone" value="<?= e(old('phone', $x['phone'] ?? '')) ?>"></div>
        <div class="form-group">
          <label class="form-label">Kata sandi <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
          <input class="form-control" type="text" name="password" minlength="8" autocomplete="new-password" <?= $isEdit ? 'placeholder="Kosongkan jika tidak diubah"' : 'required' ?>>
        </div>
      </div>
      <label class="switch"><input type="checkbox" name="is_active" value="1"<?= old('is_active', $x['is_active'] ?? 1) ? ' checked' : '' ?><?= $self ? ' disabled checked' : '' ?>> Akun aktif</label>
    </div>
    <div class="card-footer flex justify-end gap-2">
      <a class="btn btn-secondary" href="<?= e(url('/admin/users')) ?>">Batal</a>
      <button class="btn btn-primary" type="submit"><?= icon('save') ?> Simpan</button>
    </div>
  </form>
  <?php if ($isEdit): ?>
  <aside class="card"><div class="card-body">
    <div class="flex items-center gap-3 mb-3"><?= avatar($u, 'lg') ?><div><strong><?= e($u['name']) ?></strong><div class="small text-muted">Terdaftar <?= e(fmt_date($u['created_at'], false)) ?></div></div></div>
    <h4><?= $u['role'] === 'student' ? 'Kelas yang diikuti' : 'Kelas yang diampu' ?></h4>
    <?php if (empty($courses)): ?><p class="small text-muted mb-0">Tidak ada.</p><?php endif; ?>
    <?php foreach ($courses ?? [] as $c): ?><a class="badge mb-1" href="<?= e(url('/courses/' . $c['id'])) ?>"><?= e($c['title']) ?></a> <?php endforeach; ?>
  </div></aside>
  <?php endif; ?>
</div>
