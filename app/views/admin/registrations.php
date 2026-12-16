<?php $isPending = $status === 'pending'; ?>
<div class="page-header">
  <div><h1>Verifikasi Pendaftaran</h1><p>Periksa data <?= e(strtolower(term('student'))) ?> yang mendaftar sendiri sebelum akunnya dapat digunakan.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('/admin/settings')) ?>" class="btn btn-secondary"><?= icon('settings') ?> Pengaturan pendaftaran</a>
  </div>
</div>

<?php if (!setting('allow_registration', '1')): ?>
<div class="alert alert-warning"><?= icon('alert') ?><div>Pendaftaran mandiri sedang <strong>ditutup</strong>. Buka kembali di Pengaturan bila ingin menerima pendaftaran baru.</div></div>
<?php endif; ?>

<div class="flex justify-between items-center gap-3 flex-wrap mb-3">
  <div class="pills">
    <a class="pill<?= $isPending ? ' active' : '' ?>" href="?status=pending">Menunggu (<?= (int) $counts['pending'] ?>)</a>
    <a class="pill<?= !$isPending ? ' active' : '' ?>" href="?status=rejected">Ditolak (<?= (int) $counts['rejected'] ?>)</a>
  </div>
  <form method="get" class="input-icon" style="min-width:260px"><input type="hidden" name="status" value="<?= e($status) ?>"><?= icon('search') ?><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, NIS/NIM, kelas…"></form>
</div>

<div class="card">
  <?php if (!$rows): ?>
    <?php partial('empty', $isPending
      ? ['icon' => 'user-check', 'title' => 'Tidak ada pendaftaran yang menunggu', 'text' => 'Pendaftaran baru dari halaman daftar akan muncul di sini untuk diverifikasi.']
      : ['icon' => 'x-circle', 'title' => 'Tidak ada pendaftaran yang ditolak']); ?>
  <?php else: ?>
  <form method="post" action="<?= e(url('/admin/registrations/bulk')) ?>" id="bulkForm" class="bulk-bar" data-bulk>
    <?= csrf_field() ?>
    <span class="count" data-bulk-count>Pilih pendaftaran untuk aksi massal</span>
    <button class="btn btn-sm btn-primary" name="do" value="approve" disabled data-bulk-btn data-confirm-bulk="Setujui semua pendaftaran terpilih?"><?= icon('check') ?> Setujui terpilih</button>
    <?php if ($isPending): ?>
    <button type="button" class="btn btn-sm btn-secondary" disabled data-bulk-btn data-modal="bulkRejectModal"><?= icon('x') ?> Tolak terpilih</button>
    <?php else: ?>
    <button class="btn btn-sm btn-secondary text-danger" name="do" value="delete" disabled data-bulk-btn data-confirm-bulk="Hapus permanen data pendaftaran terpilih?"><?= icon('trash') ?> Hapus terpilih</button>
    <?php endif; ?>
    <dialog class="modal" id="bulkRejectModal">
      <div class="modal-header"><h3>Tolak pendaftaran terpilih</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
      <div class="modal-body">
        <div class="form-group mb-0"><label class="form-label">Alasan penolakan</label>
          <textarea class="form-control" name="reason" rows="3" maxlength="255" placeholder="Mis. NIS tidak terdaftar di data sekolah"></textarea>
          <div class="form-help">Ditampilkan kepada pendaftar saat mencoba masuk.</div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-danger" name="do" value="reject"><?= icon('x') ?> Tolak</button></div>
    </dialog>
  </form>
  <div class="table-wrap"><table class="table">
    <thead><tr>
      <th style="width:44px"><label class="check"><input type="checkbox" data-check-all="ids[]" aria-label="Pilih semua"></label></th>
      <th>Pendaftar</th><th>NIS/NIM</th><th>Kelas / Prodi</th>
      <th class="hide-sm"><?= $isPending ? 'Mendaftar' : 'Ditolak' ?></th>
      <th class="text-right">Aksi</th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $u): ?>
      <tr>
        <td><label class="check"><input type="checkbox" name="ids[]" value="<?= (int) $u['id'] ?>" form="bulkForm" aria-label="Pilih <?= e($u['name']) ?>"></label></td>
        <td><div class="table-user"><?= avatar($u, 'sm') ?><div>
          <div class="name"><?= e($u['name']) ?></div>
          <div class="sub"><?= e($u['email']) ?><?= $u['phone'] ? ' · ' . e($u['phone']) : '' ?></div>
          <?php if (!$isPending && $u['reject_reason']): ?><div class="sub text-danger">Alasan: <?= e($u['reject_reason']) ?></div><?php endif; ?>
        </div></div></td>
        <td class="fw-bold"><?= e($u['identity_number'] ?: '-') ?></td>
        <td><?= $u['registration_note'] ? '<span class="reg-note">' . e($u['registration_note']) . '</span>' : '<span class="text-muted">-</span>' ?></td>
        <td class="hide-sm small text-muted">
          <?php if ($isPending): ?>
            <span title="<?= e(fmt_date($u['created_at'])) ?>"><?= e(time_ago($u['created_at'])) ?></span>
          <?php else: ?>
            <?= e(time_ago($u['reviewed_at'] ?: $u['created_at'])) ?><?= $u['reviewer_name'] ? '<br>oleh ' . e($u['reviewer_name']) : '' ?>
          <?php endif; ?>
        </td>
        <td><div class="actions">
          <form method="post" action="<?= e(url('/admin/registrations/' . $u['id'] . '/approve')) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-primary" title="Setujui"><?= icon('check') ?> Setujui</button></form>
          <?php if ($isPending): ?>
            <button class="btn btn-sm btn-secondary" data-modal="rejectModal" data-action="<?= e(url('/admin/registrations/' . $u['id'] . '/reject')) ?>" data-fill-reason="" data-fill-who="<?= e($u['name'] . ' (' . $u['identity_number'] . ')') ?>" title="Tolak"><?= icon('x') ?> Tolak</button>
          <?php else: ?>
            <form method="post" action="<?= e(url('/admin/registrations/' . $u['id'] . '/delete')) ?>" data-confirm="Hapus permanen data pendaftaran <?= e($u['name']) ?>?"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><?= icon('trash') ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
<?= pagination_links($p) ?>

<dialog class="modal" id="rejectModal">
  <form method="post" action="">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Tolak pendaftaran</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">Pendaftar</label><input class="form-control" name="who" readonly tabindex="-1"></div>
      <div class="form-group mb-0"><label class="form-label">Alasan penolakan</label>
        <textarea class="form-control" name="reason" rows="3" maxlength="255" placeholder="Mis. Data tidak sesuai dengan data sekolah"></textarea>
        <div class="form-help">Opsional. Ditampilkan kepada pendaftar saat mencoba masuk.</div></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-danger" type="submit"><?= icon('x') ?> Tolak Pendaftaran</button></div>
  </form>
</dialog>
