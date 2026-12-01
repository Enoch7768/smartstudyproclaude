<div class="empty ssp-empty-state">
  <span class="ssp-empty-state-icon" aria-hidden="true"><?= icon($icon ?? 'book') ?></span>
  <h3><?= e($title) ?></h3>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?php if (!empty($action_url)): ?><a class="btn btn-primary" href="<?= e($action_url) ?>"><?= e($action_label ?? 'Continue') ?></a><?php endif; ?>
</div>
