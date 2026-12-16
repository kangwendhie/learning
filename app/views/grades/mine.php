<div class="page-header"><div><h1>Nilai Saya</h1><p>Ringkasan nilai dan progres di setiap kelas.</p></div></div>
<div class="card">
  <?php if (!$rows): ?>
    <?php partial('empty', ['icon' => 'award', 'title' => 'Belum ada nilai', 'text' => 'Ikuti kelas dan kerjakan tugas/kuis untuk melihat nilai Anda.']); ?>
  <?php else: ?>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>Kelas</th><th class="hide-sm">Progres materi</th><th class="text-center">Dinilai</th><th class="text-center">Nilai akhir</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $c = $r['course']; ?>
      <tr>
        <td><div class="table-user"><span class="list-icon" style="--tone:#fff;--soft:<?= e($c['color']) ?>;width:36px;height:36px"><?= icon('book-open') ?></span><div><div class="name"><?= e($c['title']) ?></div><div class="sub"><?= e($c['code'] ?: '') ?></div></div></div></td>
        <td class="hide-sm" style="min-width:160px"><div class="flex items-center gap-2"><div class="progress flex-1"><span style="width:<?= $r['progress']['percent'] ?>%"></span></div><span class="small fw-bold"><?= $r['progress']['percent'] ?>%</span></div></td>
        <td class="text-center"><?= $r['graded'] ?>/<?= $r['items'] ?></td>
        <td class="text-center"><span class="badge <?= score_class($r['final']) ?>"><?= $r['final'] !== null ? score_fmt($r['final']) : '-' ?></span></td>
        <td class="text-right"><a class="btn btn-ghost btn-sm" href="<?= e(url('/courses/' . $c['id'] . '/grades')) ?>">Detail <?= icon('chevron-right') ?></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
