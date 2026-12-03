<?php if (!empty($c['items'])): ?>
<section class="section alt"><div class="container">
  <?php if (!empty($c['heading'])): ?><div class="section-title"><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2></div><?php endif; ?>
  <div class="grid cols-3">
    <?php foreach ($c['items'] as $i => $it): ?>
      <figure class="quote"><p data-cms-editable data-cms-field="quote" data-cms-item-index="<?= (int) $i ?>"><?= e($it['quote']) ?></p><figcaption><strong data-cms-editable data-cms-field="name" data-cms-item-index="<?= (int) $i ?>"><?= e($it['name']) ?></strong><?php if (!empty($it['role'])): ?><span data-cms-editable data-cms-field="role" data-cms-item-index="<?= (int) $i ?>"><?= e($it['role']) ?></span><?php endif; ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>
