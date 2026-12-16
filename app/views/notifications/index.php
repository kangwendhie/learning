<div class="page-header">
  <div><h1>Notifikasi</h1><p>Kabar terbaru dari kelas-kelas Anda.</p></div>
  <?php if ($items): ?>
  <form method="post" action="<?= e(url('/notifications/read-all')) ?>"><?= csrf_field() ?><button class="btn btn-secondary" type="submit"><?= icon('check') ?> Tandai semua dibaca</button></form>
  <?php endif; ?>
</div>
<div class="card">
  <?php if (!$items): ?>
    <?php partial('empty', ['icon' => 'bell', 'title' => 'Tidak ada notifikasi', 'text' => 'Notifikasi tentang materi, tugas, kuis, dan nilai akan muncul di sini.']); ?>
  <?php endif; ?>
  <div class="list">
  <?php foreach ($items as $n): ?>
    <a href="<?= e(url('/notifications/' . $n['id'] . '/open')) ?>" class="list-item"<?= $n['is_read'] ? '' : ' style="background:var(--primary-soft)"' ?>>
      <span class="list-icon"><?= icon($n['icon'] ?: 'bell') ?></span>
      <span class="grow"><span class="title" style="white-space:normal"><?= e($n['title']) ?></span><span class="sub"><?= e(time_ago($n['created_at'])) ?></span></span>
      <?php if (!$n['is_read']): ?><span class="badge badge-primary badge-dot">Baru</span><?php endif; ?>
    </a>
  <?php endforeach; ?>
  </div>
</div>
<?= pagination_links($p) ?>
