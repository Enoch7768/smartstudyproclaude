<?php if (!empty($c['items'])): ?>
<section class="section alt"><div class="container">
  <?php if (!empty($c['heading'])): ?><div class="section-head"><h2><?= e($c['heading']) ?></h2></div><?php endif; ?>
  <div class="grid cols-3">
    <?php foreach ($c['items'] as $it): ?>
      <figure class="quote reveal" style="margin:0"><p>“<?= e($it['quote']) ?>”</p><figcaption class="small"><strong><?= e($it['name']) ?></strong><?= !empty($it['role']) ? ' · ' . e($it['role']) : '' ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>
