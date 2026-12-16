<form class="card mb-4" method="get" style="padding:.75rem">
  <div class="flex gap-2 flex-wrap">
    <div class="input-icon flex-1" style="min-width:200px"><?= icon('search') ?><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau kode kelas…"></div>
    <select class="form-control" name="category" style="max-width:220px" data-autosubmit>
      <option value="">Semua kategori</option>
      <?php foreach ($categories as $ct): ?><option value="<?= $ct['id'] ?>"<?= $cat == $ct['id'] ? ' selected' : '' ?>><?= e($ct['name']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-secondary" type="submit"><?= icon('filter') ?> Terapkan</button>
  </div>
</form>
