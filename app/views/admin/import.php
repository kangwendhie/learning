<div class="breadcrumb"><a href="<?= e(url('/admin/users')) ?>">Pengguna</a> <?= icon('chevron-right') ?> <span>Impor CSV</span></div>
<div class="page-header"><div><h1>Impor Pengguna dari CSV</h1><p>Tambahkan banyak akun sekaligus, misalnya satu angkatan <?= e(strtolower(term('student'))) ?>.</p></div></div>
<div class="layout-2col">
  <form class="card" method="post" enctype="multipart/form-data" action="<?= e(url('/admin/users/import')) ?>">
    <?= csrf_field() ?>
    <div class="card-body">
      <div class="form-group">
        <label class="form-label">Berkas CSV</label>
        <div class="dropzone"><?= icon('upload') ?><div><strong>Pilih berkas .csv</strong></div><div class="small">Pemisah titik koma (;) atau koma (,)</div><div class="file-name"></div><input type="file" name="csv" accept=".csv,text/csv" required></div>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Kata sandi bawaan</label>
          <input class="form-control" name="default_password" minlength="8" placeholder="Dipakai jika kolom password kosong">
        </div>
        <div class="form-group">
          <label class="form-label">Langsung daftarkan ke kelas (opsional)</label>
          <select class="form-control" name="course_id">
            <option value="">— Tidak —</option>
            <?php foreach (db_all('SELECT id, title FROM courses ORDER BY title') as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
    <div class="card-footer flex justify-end"><button class="btn btn-primary" type="submit"><?= icon('upload') ?> Impor Sekarang</button></div>
  </form>
  <aside class="card"><div class="card-body">
    <h3>Format kolom</h3>
    <p class="small text-muted">Baris pertama adalah header. Kolom wajib: <code>nama</code>, <code>email</code>. Opsional: <code>peran</code> (student/teacher/admin atau siswa/mahasiswa/guru/dosen), <code>password</code>, <code>nis_nim</code>.</p>
    <pre class="small" style="background:var(--surface-2);border:1px solid var(--border);border-radius:10px;padding:.75rem;overflow-x:auto">nama;email;peran;password;nis_nim
Budi;budi@sekolah.id;siswa;rahasia123;2024001</pre>
    <a class="btn btn-soft btn-block" href="<?= e(url('/admin/users/template')) ?>"><?= icon('download') ?> Unduh Template</a>
  </div></aside>
</div>
