<div class="card" style="max-width:560px;margin:2rem auto">
  <div class="empty">
    <div class="empty-icon"><?= icon($code == 404 ? 'compass' : ($code == 403 ? 'lock' : 'alert')) ?></div>
    <div class="text-muted fw-bold mb-1">Kode <?= (int) $code ?></div>
    <h3><?= e($title) ?></h3>
    <p><?= e($message) ?></p>
    <div class="flex gap-2" style="justify-content:center">
      <a href="javascript:history.back()" class="btn btn-secondary"><?= icon('arrow-left') ?> Kembali</a>
      <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= icon('home') ?> Beranda</a>
    </div>
  </div>
</div>
