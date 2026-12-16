<div class="page-header">
  <div><h1>Kategori Kelas</h1><p>Kelompokkan kelas berdasarkan mata pelajaran, jurusan, atau program studi.</p></div>
  <button class="btn btn-primary" data-modal="catModal" data-action="<?= e(url('/admin/categories')) ?>" data-fill-name="" data-fill-color="#4f46e5"><?= icon('plus') ?> Tambah Kategori</button>
</div>
<div class="card">
  <?php if (!$cats): ?>
    <?php partial('empty', ['icon' => 'tag', 'title' => 'Belum ada kategori', 'text' => 'Contoh: Matematika, Bahasa, Teknik Informatika, Manajemen.']); ?>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Nama</th><th>Jumlah kelas</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($cats as $c): ?>
      <tr>
        <td><div class="flex items-center gap-2"><span style="width:14px;height:14px;border-radius:4px;background:<?= e($c['color']) ?>"></span><strong><?= e($c['name']) ?></strong></div></td>
        <td><?= (int) $c['courses'] ?></td>
        <td><div class="actions">
          <button class="btn btn-ghost btn-icon btn-sm" data-modal="catModal" data-action="<?= e(url('/admin/categories/' . $c['id'] . '/update')) ?>" data-fill-name="<?= e($c['name']) ?>" data-fill-color="<?= e($c['color']) ?>" title="Ubah"><?= icon('edit') ?></button>
          <form method="post" action="<?= e(url('/admin/categories/' . $c['id'] . '/delete')) ?>" data-confirm="Hapus kategori ini?"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><?= icon('trash') ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<dialog class="modal" id="catModal">
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Kategori</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Nama kategori</label><input class="form-control" name="name" required maxlength="100"></div>
      <div class="form-group mb-0"><label class="form-label">Warna</label><input class="form-control" type="color" name="color" value="#4f46e5"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
  </form>
</dialog>
