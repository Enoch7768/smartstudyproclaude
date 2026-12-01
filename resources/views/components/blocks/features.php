<section class="section"><div class="container">
  <div class="section-head reveal"><?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?><?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?></div>
  <div class="grid cols-3">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <div class="feature reveal"><span class="num-badge"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><h3><?= e($it['title']) ?></h3><p class="muted"><?= e($it['text'] ?? '') ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>
