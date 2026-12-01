<section class="section alt ssp-home-formats" id="formats"><div class="container">
  <div class="section-head reveal"><?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?><?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?></div>
  <div class="ssp-format-grid">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <article class="ssp-format-card reveal">
        <span class="ssp-format-number"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <h3><?= e($it['title']) ?></h3>
        <p><?= e($it['text'] ?? '') ?></p>
        <span class="ssp-format-rule" aria-hidden="true"></span>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
