<?php $errs = errors(); if ($errs && !empty($summary ?? true)): ?>
<div class="alert alert-error ssp-form-error-summary" role="alert" data-focus-first-error>
  <?= icon('alert') ?>
  <div><strong>Please review the highlighted fields<?= count($errs) > 1 ? ' (' . count($errs) . ' issues)' : '' ?>.</strong></div>
</div>
<?php endif; ?>
