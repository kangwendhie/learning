<?php partial('course_header', ['course' => $course, 'tab' => 'peserta']); ?>
<div class="section-title">
  <h2><?= count($members) ?> Peserta</h2>
  <?php if ($course['can_manage']): ?>
  <div class="flex gap-2">
    <button class="btn btn-secondary btn-sm" data-copy="<?= e($course['enroll_code']) ?>"><?= icon('copy') ?> Salin kode: <?= e($course['enroll_code']) ?></button>
    <button class="btn btn-primary btn-sm" data-modal="addMembersModal"><?= icon('user-plus') ?> Tambah Peserta</button>
  </div>
  <?php endif; ?>
</div>
<div class="card">
  <?php if (!$members): ?>
    <?php partial('empty', ['icon' => 'users', 'title' => 'Belum ada peserta', 'text' => 'Bagikan kode gabung ' . $course['enroll_code'] . ' atau tambahkan peserta secara manual.']); ?>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Nama</th><?php if ($course['can_manage']): ?><th>NIS/NIM</th><th>Progres</th><th class="hide-sm">Bergabung</th><th class="hide-sm">Terakhir aktif</th><th></th><?php endif; ?></tr></thead>
      <tbody>
      <?php foreach ($members as $m): ?>
        <tr>
          <td><div class="table-user"><?= avatar($m, 'sm') ?><div><div class="name"><?= e($m['name']) ?></div><?php if ($course['can_manage']): ?><div class="sub"><?= e($m['email']) ?></div><?php endif; ?></div></div></td>
          <?php if ($course['can_manage']): ?>
          <td><?= e($m['identity_number'] ?: '-') ?></td>
          <td style="min-width:140px"><div class="flex items-center gap-2"><div class="progress flex-1"><span style="width:<?= $m['progress']['percent'] ?>%"></span></div><span class="small fw-bold"><?= $m['progress']['percent'] ?>%</span></div></td>
          <td class="hide-sm small text-muted"><?= e(fmt_date($m['enrolled_at'], false)) ?></td>
          <td class="hide-sm small text-muted"><?= $m['last_login_at'] ? e(time_ago($m['last_login_at'])) : '-' ?></td>
          <td><div class="actions">
            <form method="post" action="<?= e(url('/courses/' . $course['id'] . '/members/' . $m['id'] . '/remove')) ?>" data-confirm="Keluarkan <?= e($m['name']) ?> dari kelas?"><?= csrf_field() ?>
              <button class="btn btn-ghost btn-icon btn-sm text-danger" title="Keluarkan"><?= icon('x') ?></button></form>
          </div></td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php if ($course['can_manage']): ?>
<dialog class="modal" id="addMembersModal">
  <form method="post" action="<?= e(url('/courses/' . $course['id'] . '/members/add')) ?>">
    <?= csrf_field() ?>
    <div class="modal-header"><h3>Tambah Peserta</h3><button type="button" class="icon-btn" data-close><?= icon('x') ?></button></div>
    <div class="modal-body">
      <label class="form-label">Email atau NIS/NIM <?= e(strtolower(term('student'))) ?></label>
      <textarea class="form-control" name="identifiers" rows="6" required placeholder="siswa1@email.com&#10;2023001&#10;siswa3@email.com"></textarea>
      <div class="form-help">Pisahkan dengan baris baru, koma, atau spasi. Akun harus sudah terdaftar.</div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-close>Batal</button><button class="btn btn-primary" type="submit">Tambahkan</button></div>
  </form>
</dialog>
<?php endif; ?>
