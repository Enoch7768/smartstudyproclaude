<section class="section tight"><div class="container"><div class="prose">
  <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
  <div data-cms-editable data-cms-richtext data-cms-field="body"><?= markup($c['body'] ?? '') ?></div>
</div></div></section>
