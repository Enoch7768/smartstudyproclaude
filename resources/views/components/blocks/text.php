<section class="section tight"><div class="container"><div class="prose">
  <?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?>
  <?= markup($c['body'] ?? '') ?>
</div></div></section>
