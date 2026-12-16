<div class="empty">
  <div class="empty-icon"><?= icon($icon ?? 'sparkles') ?></div>
  <h3><?= e($title ?? 'Belum ada data') ?></h3>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?= $action ?? '' ?>
</div>
