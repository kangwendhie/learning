<?php
/* $action, $question (nullable), $submitLabel */
$opts = $question['options'] ?? [];
$oldOpts = old('options', null);
if (is_array($oldOpts)) {
    $texts = $oldOpts;
    $correctIdx = (int) old('correct', -1);
} else {
    $texts = array_column($opts, 'option_text');
    $correctIdx = -1;
    foreach ($opts as $i => $o) { if ($o['is_correct']) $correctIdx = $i; }
}
while (count($texts) < 4) { $texts[] = ''; }
?>
<form method="post" action="<?= e($action) ?>" data-options-editor>
  <?= csrf_field() ?>
  <div class="form-group">
    <label class="form-label">Pertanyaan <span class="req">*</span></label>
    <textarea class="form-control" name="question" rows="3" required placeholder="Tulis pertanyaan…"><?= e(old('question', $question['question'] ?? '')) ?></textarea>
  </div>
  <label class="form-label">Pilihan jawaban <span class="small text-muted">(tandai satu yang benar)</span></label>
  <div data-options-list>
    <?php foreach ($texts as $i => $t): ?>
    <div class="option-editor">
      <span class="letter badge badge-primary" style="min-width:28px;justify-content:center"><?= chr(65 + $i) ?></span>
      <input type="text" class="form-control" name="options[]" value="<?= e($t) ?>" placeholder="Pilihan jawaban">
      <label class="correct-radio"><input type="radio" name="correct" value="<?= $i ?>"<?= $i === $correctIdx ? ' checked' : '' ?> required> Benar</label>
      <button type="button" class="btn btn-ghost btn-icon btn-sm" data-remove-option title="Hapus pilihan"><?= icon('x') ?></button>
    </div>
    <?php endforeach; ?>
  </div>
  <button type="button" class="btn btn-ghost btn-sm mb-3" data-add-option><?= icon('plus') ?> Tambah pilihan</button>
  <div class="form-row">
    <div class="form-group">
      <label class="form-label">Pembahasan (opsional)</label>
      <input class="form-control" name="explanation" value="<?= e(old('explanation', $question['explanation'] ?? '')) ?>" placeholder="Ditampilkan setelah kuis selesai">
    </div>
    <div class="form-group">
      <label class="form-label">Bobot poin</label>
      <input class="form-control" type="number" min="1" max="100" name="points" value="<?= e(old('points', $question['points'] ?? 1)) ?>">
    </div>
  </div>
  <button class="btn btn-primary" type="submit"><?= icon('save') ?> <?= e($submitLabel) ?></button>
</form>
