<?php partial('course_header', ['course' => $course, 'tab' => 'nilai']); ?>
<div class="section-title">
  <h2>Buku Nilai</h2>
  <?php if ($students): ?><a href="<?= e(url('/courses/' . $course['id'] . '/grades/export')) ?>" class="btn btn-secondary btn-sm"><?= icon('download') ?> Ekspor CSV (Excel)</a><?php endif; ?>
</div>
<div class="card">
  <?php if (!$students || !$items): ?>
    <?php partial('empty', ['icon' => 'award', 'title' => !$students ? 'Belum ada peserta' : 'Belum ada item penilaian', 'text' => 'Buku nilai terisi otomatis dari tugas dan kuis yang diterbitkan.']); ?>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr>
        <th style="position:sticky;left:0;background:var(--surface-2);z-index:1">Peserta</th>
        <?php foreach ($items as $key => $it): ?>
          <th class="text-center" title="<?= e($it['title']) ?>"><a href="<?= e(url(($it['type'] === 'quiz' ? '/quizzes/' : '/assignments/') . $it['id'])) ?>" style="color:inherit"><?= icon($it['type'] === 'quiz' ? 'quiz' : 'clipboard') ?><br><?= e(mb_strimwidth($it['title'], 0, 18, '…')) ?></a></th>
        <?php endforeach; ?>
        <th class="text-center">Akhir</th>
      </tr></thead>
      <tbody>
      <?php foreach ($students as $s): $f = $finals[$s['id']]; ?>
        <tr>
          <td style="position:sticky;left:0;background:var(--surface)"><div class="table-user"><?= avatar($s, 'sm') ?><div><div class="name"><?= e($s['name']) ?></div><div class="sub"><?= e($s['identity_number'] ?: '') ?></div></div></div></td>
          <?php foreach ($items as $key => $it): $v = $matrix[$s['id']][$key] ?? null; ?>
            <td class="text-center"><?= $v !== null ? score_fmt($v) : '<span class="text-muted">' . ($it['closed'] ? '0' : '—') . '</span>' ?></td>
          <?php endforeach; ?>
          <td class="text-center"><span class="badge <?= score_class($f) ?>"><?= $f !== null ? score_fmt($f) : '-' ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="card-footer small text-muted">Skala 0–100. Nilai tugas dinormalisasi terhadap nilai maksimal; kuis memakai nilai terbaik. Item yang tenggatnya sudah lewat tanpa pengumpulan dihitung 0, “—” berarti belum dikerjakan/dinilai.</div>
  <?php endif; ?>
</div>
