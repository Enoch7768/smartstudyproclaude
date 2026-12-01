<?php $messages = flash_messages(); if ($messages): ?>
<div class="toasts" role="region" aria-label="Notifications">
<?php foreach ($messages as $m): $type = in_array($m['type'], ['success', 'error', 'warning', 'info'], true) ? $m['type'] : 'info'; ?>
  <div class="alert alert-<?= e($type) ?> toast" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
    <?= icon($type === 'success' ? 'check' : ($type === 'error' || $type === 'warning' ? 'alert' : 'info')) ?>
    <div class="grow"><?= e($m['message']) ?></div>
    <button type="button" class="link-btn" data-dismiss aria-label="Dismiss">Dismiss</button>
  </div>
<?php endforeach; ?>
</div>
<?php endif; ?>
