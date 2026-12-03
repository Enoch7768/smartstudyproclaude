<section class="section ssp-cms-stats"><div class="container">
  <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
  <?php if (!empty($c['intro'])): ?><p class="muted" data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
  <?php if (!empty($c['items'])): ?><div class="ssp-cms-stats-grid"><?php foreach ($c['items'] as $i => $item): ?><div class="ssp-cms-stat"><strong data-cms-editable data-cms-field="value" data-cms-item-index="<?= (int) $i ?>"><?= e($item['value'] ?? '') ?></strong><span data-cms-editable data-cms-field="label" data-cms-item-index="<?= (int) $i ?>"><?= e($item['label'] ?? '') ?></span><?php if (!empty($item['detail'])): ?><small data-cms-editable data-cms-field="detail" data-cms-item-index="<?= (int) $i ?>"><?= e($item['detail']) ?></small><?php endif; ?></div><?php endforeach; ?></div><?php endif; ?>
</div></section>
