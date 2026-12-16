<?php partial('course_header', ['course' => $course, 'tab' => 'nilai']); ?>
<div class="layout-2col">
  <div class="card">
    <?php if (!$items): ?>
      <?php partial('empty', ['icon' => 'award', 'title' => 'Belum ada penilaian', 'text' => 'Nilai tugas dan kuis akan tampil di sini.']); ?>
    <?php else: ?>
    <div class="list">
      <?php foreach ($items as $key => $it): $v = $scores[$key] ?? null; ?>
      <a class="list-item" href="<?= e(url(($it['type'] === 'quiz' ? '/quizzes/' : '/assignments/') . $it['id'])) ?>">
        <span class="list-icon <?= $it['type'] === 'quiz' ? 'tone-violet' : 'tone-orange' ?>"><?= icon($it['type'] === 'quiz' ? 'quiz' : 'clipboard') ?></span>
        <span class="grow">
          <span class="title"><?= e($it['title']) ?></span>
          <span class="sub"><?= $it['type'] === 'quiz' ? 'Kuis · nilai terbaik' : 'Tugas' ?><?php if (!empty($feedback[$key]['feedback'])): ?> · 💬 <?= e(str_limit($feedback[$key]['feedback'], 60)) ?><?php endif; ?></span>
        </span>
        <?php if ($v !== null): ?><span class="badge <?= score_class($v) ?>"><?= score_fmt($v) ?></span>
        <?php elseif (isset($feedback[$key])): ?><span class="badge badge-info">Menunggu nilai</span>
        <?php else: ?><span class="badge <?= $it['closed'] ? 'badge-danger' : 'badge-muted' ?>"><?= $it['closed'] ? 'Tidak dikerjakan' : 'Belum dikerjakan' ?></span><?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
  <aside class="card sticky-side"><div class="card-body text-center">
    <div class="small text-muted mb-2">Nilai akhir sementara</div>
    <div class="progress-ring" style="--p:<?= (int) round($final ?? 0) ?>;width:130px;height:130px;margin:0 auto 1rem"><span class="score-big" style="font-size:2.1rem"><?= $final !== null ? score_fmt($final) : '-' ?></span></div>
    <p class="small text-muted mb-0">Rata-rata seluruh tugas & kuis (skala 0–100).</p>
  </div></aside>
</div>
