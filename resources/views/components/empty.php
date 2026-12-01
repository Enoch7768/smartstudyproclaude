<div class="empty">
  <?= icon($icon ?? 'book') ?>
  <h3><?= e($title) ?></h3>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($action_url)): ?><p><a class="btn btn-primary" href="<?= e($action_url) ?>"><?= e($action_label ?? 'Continue') ?></a></p><?php endif; ?>
</div>
