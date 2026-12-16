<div class="page-header">
  <div><h1>Agenda & Tenggat</h1><p>Tugas dan kuis dalam 60 hari ke depan.</p></div>
</div>
<?php if (!$groups): ?>
  <div class="card"><?php partial('empty', ['icon' => 'calendar', 'title' => 'Agenda kosong', 'text' => 'Tidak ada tugas atau kuis dengan tenggat dalam waktu dekat.']); ?></div>
<?php else: ?>
  <?php foreach ($groups as $date => $items): ?>
  <div class="agenda-day">
    <div class="agenda-date"><?= icon('calendar') ?> <?= e(fmt_date_long($date)) ?><?php if ($date === date('Y-m-d')): ?><span class="today">Hari ini</span><?php endif; ?></div>
    <div class="card">
      <div class="list">
        <?php foreach ($items as $it): $st = due_status($it['date']); ?>
        <a class="list-item" href="<?= e(url($it['url'])) ?>">
          <span class="list-icon <?= $it['type'] === 'quiz' ? 'tone-violet' : 'tone-orange' ?>"><?= icon($it['type'] === 'quiz' ? 'quiz' : 'clipboard') ?></span>
          <span class="grow">
            <span class="title"><?= e($it['title']) ?></span>
            <span class="sub"><?= $it['type'] === 'quiz' ? 'Kuis' : 'Tugas' ?> · <?= e($it['course']) ?> · pukul <?= e(date('H:i', strtotime($it['date']))) ?><?= (!is_student() && $it['type'] === 'assignment') ? ' · ' . (int) $it['submitted'] . ' terkumpul' : '' ?></span>
          </span>
          <span class="badge <?= $st['class'] ?>"><?= e($st['label']) ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
<?php endif; ?>
