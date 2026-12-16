<div class="breadcrumb">
  <a href="<?= e(url('/courses/' . $course['id'] . '/quizzes')) ?>">Kuis</a> <?= icon('chevron-right') ?>
  <a href="<?= e(url('/quizzes/' . $quiz['id'])) ?>"><?= e($quiz['title']) ?></a> <?= icon('chevron-right') ?>
  <span>Ubah Soal</span>
</div>
<div class="page-header"><div><h1>Ubah Soal</h1></div></div>
<div class="card" style="max-width:820px"><div class="card-body">
  <?php $action = url('/questions/' . $question['id'] . '/update'); $submitLabel = 'Simpan Perubahan'; include __DIR__ . '/_question_form.php'; ?>
</div></div>
