<?php if (!empty($c['items'])): ?>
<section class="section alt"><div class="container">
  <?php if (!empty($c['heading'])): ?><div class="section-title"><h2><?= e($c['heading']) ?></h2></div><?php endif; ?>
  <div class="grid cols-3">
    <?php foreach ($c['items'] as $it): ?>
      <figure class="quote"><p><?= e($it['quote']) ?></p><figcaption><strong><?= e($it['name']) ?></strong><?php if (!empty($it['role'])): ?><span><?= e($it['role']) ?></span><?php endif; ?></figcaption></figure>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>
