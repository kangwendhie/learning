<?php $typeIcon = ['text' => 'file-text', 'video' => 'play', 'file' => 'download', 'link' => 'link']; ?>
<div class="breadcrumb">
  <a href="<?= e(url('/courses')) ?>">Kelas</a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <span class="truncate"><?= e($module['title']) ?></span>
</div>
<div class="layout-2col" style="grid-template-columns:minmax(0,1fr) 300px">
  <article>
    <div class="flex items-center justify-between gap-3 mb-3 flex-wrap">
      <div>
        <div class="flex gap-2 mb-2">
          <span class="badge badge-primary"><?= icon($typeIcon[$lesson['type']]) ?> <?= ['text' => 'Bacaan', 'video' => 'Video', 'file' => 'Dokumen', 'link' => 'Tautan'][$lesson['type']] ?></span>
          <?php if ($lesson['duration_min']): ?><span class="badge"><?= icon('clock') ?> <?= (int) $lesson['duration_min'] ?> menit</span><?php endif; ?>
          <?php if (!$lesson['is_published']): ?><span class="badge badge-warning">Draf</span><?php endif; ?>
          <?php if ($isDone): ?><span class="badge badge-success"><?= icon('check') ?> Selesai</span><?php endif; ?>
        </div>
        <h1 class="mb-0"><?= e($lesson['title']) ?></h1>
      </div>
      <?php if ($course['can_manage']): ?>
        <a href="<?= e(url('/lessons/' . $lesson['id'] . '/edit')) ?>" class="btn btn-secondary btn-sm"><?= icon('edit') ?> Ubah</a>
      <?php endif; ?>
    </div>

    <div class="card"><div class="card-body">
      <?php if ($lesson['type'] === 'video' && $lesson['video_url']): $embed = video_embed_url($lesson['video_url']); ?>
        <div class="video-frame">
          <?php if ($embed): ?>
            <iframe src="<?= e($embed) ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
          <?php else: ?>
            <video src="<?= e($lesson['video_url']) ?>" controls preload="metadata"></video>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($lesson['type'] === 'link' && $lesson['external_url']): ?>
        <a class="attachment mb-4" href="<?= e($lesson['external_url']) ?>" target="_blank" rel="noopener">
          <span class="a-icon"><?= icon('external') ?></span>
          <span class="flex-1"><span class="a-name">Buka tautan materi</span><br><span class="a-size"><?= e($lesson['external_url']) ?></span></span>
          <span class="btn btn-soft btn-sm">Buka <?= icon('arrow-right') ?></span>
        </a>
      <?php endif; ?>

      <?php if ($file && $lesson['type'] === 'file' && strtolower(pathinfo($file['original_name'], PATHINFO_EXTENSION)) === 'pdf'): ?>
        <div style="height:75vh;border-radius:12px;overflow:hidden;border:1px solid var(--border);margin-bottom:1rem">
          <iframe src="<?= e(url('/files/' . $file['id'])) ?>" style="width:100%;height:100%;border:0" title="Pratinjau PDF"></iframe>
        </div>
      <?php elseif ($file && file_icon($file['original_name']) === 'image'): ?>
        <img src="<?= e(url('/files/' . $file['id'])) ?>" alt="" style="border-radius:12px;margin-bottom:1rem">
      <?php endif; ?>

      <?php if (trim(strip_tags($lesson['content'] ?? '', '<img><iframe>')) !== ''): ?>
        <div class="prose"><?= $lesson['content'] ?></div>
      <?php elseif (!$file && $lesson['type'] === 'text'): ?>
        <p class="text-muted mb-0">Materi ini belum memiliki isi.</p>
      <?php endif; ?>

      <?php if ($file): ?><div class="mt-4"><?php partial('attachment', ['file' => $file]); ?></div><?php endif; ?>
    </div></div>

    <div class="lesson-footer mt-4">
      <div>
        <?php if ($prev): ?><a href="<?= e(url('/lessons/' . $prev['id'])) ?>" class="btn btn-secondary"><?= icon('chevron-left') ?> <span class="hide-sm">Sebelumnya</span></a><?php endif; ?>
      </div>
      <div class="flex gap-2">
        <?php if ($course['is_enrolled']): ?>
          <form method="post" action="<?= e(url('/lessons/' . $lesson['id'] . '/complete')) ?>">
            <?= csrf_field() ?>
            <?php if ($isDone): ?>
              <button class="btn btn-ghost" type="submit"><?= icon('refresh') ?> Batalkan selesai</button>
            <?php else: ?>
              <?php if ($next): ?><input type="hidden" name="next" value="<?= $next['id'] ?>"><?php endif; ?>
              <button class="btn btn-success" type="submit"><?= icon('check') ?> Tandai Selesai<?= $next ? ' & Lanjut' : '' ?></button>
            <?php endif; ?>
          </form>
        <?php endif; ?>
        <?php if ($next && (!$course['is_enrolled'] || $isDone)): ?><a href="<?= e(url('/lessons/' . $next['id'])) ?>" class="btn btn-primary"><span class="hide-sm">Berikutnya</span> <?= icon('chevron-right') ?></a><?php endif; ?>
      </div>
    </div>
  </article>

  <aside class="card lesson-nav p-0">
    <div class="card-header"><h3>Daftar Materi</h3><a href="<?= e(url('/courses/' . $course['id'])) ?>" class="small">Kelas</a></div>
    <div style="padding-bottom:.5rem">
    <?php $curMod = null; foreach ($all as $row): if ($row['module_id'] !== $curMod): $curMod = $row['module_id']; ?>
      <div class="mod-title"><?= e($row['module_title']) ?></div>
    <?php endif; $d = isset($done[$row['id']]); ?>
      <a href="<?= e(url('/lessons/' . $row['id'])) ?>" class="<?= (int) $row['id'] === (int) $lesson['id'] ? 'active' : '' ?><?= $d ? ' done' : '' ?>">
        <?= icon($d ? 'check-circle' : $typeIcon[$row['type']]) ?><span class="truncate"><?= e($row['title']) ?></span>
      </a>
    <?php endforeach; ?>
    </div>
  </aside>
</div>
