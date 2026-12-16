<?php if (!empty($errors)): ?>
<div class="alert alert-error"><?= icon('alert') ?><div><?php foreach ((array) $errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div>
<?php endif; ?>
