<section class="section ssp-home-features"><div class="container">
  <div class="section-head reveal"><?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?><?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?></div>
  <div class="grid cols-3 ssp-feature-grid">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <article class="ssp-feature-card reveal">
        <span class="ssp-feature-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <h3><?= e($it['title']) ?></h3>
        <p><?= e($it['text'] ?? '') ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
