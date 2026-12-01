<section class="section ssp-home-features"><div class="container ssp-features-layout">
  <div class="ssp-features-intro reveal">
    <span class="ssp-section-index">02 / BUILT AROUND YOU</span>
    <?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?>
    <?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?>
    <span class="ssp-features-signature" aria-hidden="true">S<span>.</span></span>
  </div>
  <div class="ssp-feature-list">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <article class="ssp-feature-row reveal">
        <span class="ssp-feature-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div><h3><?= e($it['title']) ?></h3><p><?= e($it['text'] ?? '') ?></p></div>
        <span class="ssp-feature-arrow" aria-hidden="true">↗</span>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
