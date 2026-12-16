<?php /* $file */ if (!empty($file)): ?>
<a class="attachment" href="<?= e(url('/files/' . $file['id'])) ?>" target="_blank">
  <span class="a-icon"><?= icon(file_icon($file['original_name'])) ?></span>
  <span class="flex-1"><span class="a-name"><?= e($file['original_name']) ?></span><br><span class="a-size"><?= e(format_bytes($file['size'])) ?></span></span>
  <span class="btn btn-soft btn-sm"><?= icon('download') ?> Unduh</span>
</a>
<?php endif; ?>
