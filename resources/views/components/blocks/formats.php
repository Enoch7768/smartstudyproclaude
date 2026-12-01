<section class="section alt" id="formats"><div class="container">
  <div class="section-head reveal"><?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?><?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?></div>
  <div class="formats reveal">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <div><span class="num-badge"><?= $i + 1 ?></span><h3><?= e($it['title']) ?></h3><p class="muted" style="margin:0"><?= e($it['text'] ?? '') ?></p></div>
    <?php endforeach; ?>
  </div>
</div></section>
