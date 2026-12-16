<?php /* $upcoming */ ?>
<?php if (!$upcoming): ?>
  <?php partial('empty', ['icon' => 'calendar', 'title' => 'Tidak ada tenggat dekat', 'text' => 'Semua tugas dan kuis sudah beres. Mantap!']); ?>
<?php else: ?>
<div class="list">
  <?php foreach ($upcoming as $it): $st = due_status($it['date']); ?>
  <a class="list-item" href="<?= e(url($it['url'])) ?>">
    <span class="list-icon <?= $it['type'] === 'quiz' ? 'tone-violet' : 'tone-orange' ?>"><?= icon($it['type'] === 'quiz' ? 'quiz' : 'clipboard') ?></span>
    <span class="grow">
      <span class="title"><?= e($it['title']) ?></span>
      <span class="sub"><?= e($it['course']) ?> · <?= $it['type'] === 'quiz' ? 'Kuis ditutup' : 'Tenggat' ?> <?= e(fmt_date($it['date'])) ?></span>
    </span>
    <span class="badge <?= $st['class'] ?>"><?= e($st['label']) ?></span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>
