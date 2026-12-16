<?php /* $name, $hint, $accept, $current (file info array|null) */ ?>
<div class="dropzone">
  <?= icon('upload') ?>
  <div><strong>Klik untuk memilih berkas</strong> atau seret ke sini</div>
  <div class="small"><?= e($hint ?? ('Maks. ' . setting('max_upload_mb', 20) . ' MB')) ?></div>
  <div class="file-name"></div>
  <input type="file" name="<?= e($name) ?>"<?= !empty($accept) ? ' accept="' . e($accept) . '"' : '' ?>>
</div>
<?php if (!empty($current)): ?>
  <div class="form-help">Berkas saat ini: <a href="<?= e(url('/files/' . $current['id'])) ?>" target="_blank"><?= e($current['original_name']) ?></a><?php if (!empty($removable)): ?>
    · <label class="check" style="display:inline-flex"><input type="checkbox" name="remove_<?= e($name) ?>" value="1"> Hapus berkas</label><?php endif; ?></div>
<?php endif; ?>
