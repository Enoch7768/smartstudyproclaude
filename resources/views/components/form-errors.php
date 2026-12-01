<?php $errs = errors(); if ($errs && !empty($summary ?? true)): ?>
<div class="alert alert-error" role="alert" data-focus-first-error>
  <?= icon('alert') ?>
  <div><strong>Please fix the highlighted fields.</strong></div>
</div>
<?php endif; ?>
