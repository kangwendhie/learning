<?php partial('course_header', ['course' => $course, 'tab' => '']); ?>
<div class="layout-2col">
  <div class="card"><div class="card-body">
    <h2>Tentang kelas ini</h2>
    <div class="prose mb-4"><?= $course['description'] ? plain_text($course['description']) : '<p class="text-muted">Belum ada deskripsi.</p>' ?></div>
    <h3>Garis besar materi</h3>
    <?php if (!$outline): ?><p class="text-muted">Materi belum tersedia.</p><?php endif; ?>
    <div class="list card" style="box-shadow:none">
      <?php foreach ($outline as $i => $m): ?>
      <div class="list-item"><span class="list-icon"><?= $i + 1 ?></span><span class="grow"><span class="title"><?= e($m['title']) ?></span></span><span class="badge"><?= (int) $m['lessons'] ?> materi</span></div>
      <?php endforeach; ?>
    </div>
  </div></div>
  <aside class="card sticky-side"><div class="card-body">
    <div class="info-list mb-4">
      <div><span class="k"><?= icon('users') ?> Peserta</span><span class="v"><?= $stats['students'] ?></span></div>
      <div><span class="k"><?= icon('book') ?> Materi</span><span class="v"><?= $stats['lessons'] ?></span></div>
      <div><span class="k"><?= icon('clipboard') ?> Tugas</span><span class="v"><?= $stats['assignments'] ?></span></div>
      <div><span class="k"><?= icon('quiz') ?> Kuis</span><span class="v"><?= $stats['quizzes'] ?></span></div>
    </div>
    <?php if (is_student()): ?>
      <?php if ($course['enroll_type'] === 'open'): ?>
        <form method="post" action="<?= e(url('/courses/' . $course['id'] . '/enroll')) ?>"><?= csrf_field() ?>
          <button class="btn btn-primary btn-lg btn-block" type="submit"><?= icon('user-plus') ?> Gabung Kelas</button></form>
      <?php else: ?>
        <form method="post" action="<?= e(url('/courses/join')) ?>"><?= csrf_field() ?>
          <label class="form-label">Kelas ini memerlukan kode gabung</label>
          <input class="form-control mb-2" name="code" placeholder="Masukkan kode" maxlength="12" required style="text-transform:uppercase;letter-spacing:.1em;font-weight:700">
          <button class="btn btn-primary btn-block" type="submit"><?= icon('key') ?> Gabung</button></form>
      <?php endif; ?>
    <?php else: ?>
      <div class="alert alert-info mb-0"><?= icon('info') ?><div>Hanya <?= e(strtolower(term('student'))) ?> yang dapat bergabung ke kelas.</div></div>
    <?php endif; ?>
  </div></aside>
</div>
