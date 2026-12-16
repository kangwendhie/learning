<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'])) ?>"><?= e($course['title']) ?></a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/courses/' . $course['id'] . '/discussions')) ?>">Diskusi</a> <?= icon('chevron-right') ?>
  <span class="truncate"><?= e($d['title']) ?></span>
</div>
<div style="max-width:860px">
  <div class="card mb-4">
    <div class="thread" style="padding:1.5rem">
      <?= avatar($d, 'lg') ?>
      <div class="body">
        <div class="flex justify-between gap-2 flex-wrap">
          <div class="head">
            <strong><?= e($d['name'] ?? 'Pengguna') ?></strong>
            <?php if (($d['role'] ?? '') !== 'student'): ?><span class="badge badge-primary">Pengajar</span><?php endif; ?>
            <span>· <?= e(fmt_date($d['created_at'])) ?></span>
          </div>
          <div class="tools">
            <?php if ($course['can_manage']): ?>
            <form method="post" action="<?= e(url('/discussions/' . $d['id'] . '/pin')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm"><?= icon('pin') ?> <?= $d['is_pinned'] ? 'Lepas sematan' : 'Sematkan' ?></button></form>
            <?php endif; ?>
            <?php if ($course['can_manage'] || (int) $d['user_id'] === uid()): ?>
            <form method="post" action="<?= e(url('/discussions/' . $d['id'] . '/delete')) ?>" data-confirm="Hapus diskusi ini beserta semua balasannya?"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm text-danger" title="Hapus"><?= icon('trash') ?></button></form>
            <?php endif; ?>
          </div>
        </div>
        <h2 class="mt-2 mb-2"><?= e($d['title']) ?></h2>
        <div class="prose"><?= plain_text($d['body']) ?></div>
      </div>
    </div>
  </div>

  <div class="section-title"><h2><?= count($replies) ?> Balasan</h2></div>
  <div class="card mb-4">
    <?php if (!$replies): ?><div class="card-body text-muted">Belum ada balasan. Jadilah yang pertama!</div><?php endif; ?>
    <?php foreach ($replies as $r): ?>
    <div class="thread" id="r-<?= $r['id'] ?>">
      <?= avatar($r, 'md') ?>
      <div class="body">
        <div class="flex justify-between gap-2">
          <div class="head">
            <strong><?= e($r['name'] ?? 'Pengguna') ?></strong>
            <?php if (($r['role'] ?? '') !== 'student'): ?><span class="badge badge-primary">Pengajar</span><?php endif; ?>
            <span>· <?= e(time_ago($r['created_at'])) ?></span>
          </div>
          <?php if ($course['can_manage'] || (int) $r['user_id'] === uid()): ?>
          <form method="post" action="<?= e(url('/replies/' . $r['id'] . '/delete')) ?>" data-confirm="Hapus balasan ini?"><?= csrf_field() ?><button class="btn btn-ghost btn-icon btn-sm" title="Hapus"><?= icon('trash') ?></button></form>
          <?php endif; ?>
        </div>
        <div class="text"><?= plain_text($r['body']) ?></div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="card"><div class="card-body">
    <form method="post" action="<?= e(url('/discussions/' . $d['id'] . '/reply')) ?>" class="reply-box">
      <?= csrf_field() ?>
      <?= avatar(user(), 'md') ?>
      <div class="flex-1">
        <textarea class="form-control mb-2" name="body" rows="3" required placeholder="Tulis balasan…"></textarea>
        <button class="btn btn-primary" type="submit"><?= icon('send') ?> Kirim Balasan</button>
      </div>
    </form>
  </div></div>
</div>
