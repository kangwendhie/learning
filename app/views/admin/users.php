<div class="page-header">
  <div><h1>Pengguna</h1><p>Kelola akun administrator, <?= e(strtolower(term('teacher'))) ?>, dan <?= e(strtolower(term('student'))) ?>.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('/admin/users/import')) ?>" class="btn btn-secondary"><?= icon('upload') ?> Impor CSV</a>
    <a href="<?= e(url('/admin/users/create')) ?>" class="btn btn-primary"><?= icon('user-plus') ?> Tambah Pengguna</a>
  </div>
</div>
<div class="flex justify-between items-center gap-3 flex-wrap mb-3">
  <div class="pills">
    <?php $tabs = ['' => 'Semua (' . $total . ')', 'student' => term('student') . ' (' . ($counts['student'] ?? 0) . ')', 'teacher' => term('teacher') . ' (' . ($counts['teacher'] ?? 0) . ')', 'admin' => 'Admin (' . ($counts['admin'] ?? 0) . ')'];
    foreach ($tabs as $k => $lbl): ?>
      <a class="pill<?= $role === $k ? ' active' : '' ?>" href="?<?= e(http_build_query(['role' => $k, 'q' => $q])) ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" class="input-icon" style="min-width:260px"><input type="hidden" name="role" value="<?= e($role) ?>"><?= icon('search') ?><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, NIS/NIM…"></form>
</div>
<div class="card">
  <?php if (!$users): ?>
    <?php partial('empty', ['icon' => 'users', 'title' => 'Pengguna tidak ditemukan']); ?>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Pengguna</th><th>Peran</th><th class="hide-sm">NIS/NIM/NIP</th><th class="hide-sm">Login terakhir</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><div class="table-user"><?= avatar($u, 'sm') ?><div><div class="name"><?= e($u['name']) ?></div><div class="sub"><?= e($u['email']) ?></div></div></div></td>
        <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-danger' : ($u['role'] === 'teacher' ? 'badge-primary' : 'badge-muted') ?>"><?= e(role_label($u['role'])) ?></span></td>
        <td class="hide-sm"><?= e($u['identity_number'] ?: '-') ?></td>
        <td class="hide-sm small text-muted"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'Belum pernah' ?></td>
        <td><?= $u['is_active'] ? '<span class="badge badge-success badge-dot">Aktif</span>' : '<span class="badge badge-muted badge-dot">Nonaktif</span>' ?></td>
        <td><div class="actions">
          <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>" title="Ubah"><?= icon('edit') ?></a>
          <?php if ((int) $u['id'] !== uid()): ?>
          <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm" title="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>"><?= icon($u['is_active'] ? 'eye-off' : 'eye') ?></button></form>
          <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/delete')) ?>" data-confirm="Hapus <?= e($u['name']) ?>? Semua data pengumpulan & nilai miliknya ikut terhapus."><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><?= icon('trash') ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?= pagination_links($p) ?>
