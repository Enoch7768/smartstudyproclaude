<?php $featureIcons = ['activity', 'award', 'message', 'bookmark', 'shield', 'chart']; ?>
<section class="section alt ssp-home-features"><div class="container why-us">
  <div class="why-box">
    <?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?>
    <?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?>
  </div>
  <div class="why-list">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <article class="icon-box icon-box-row">
        <span class="icon-box-mark" aria-hidden="true"><?= icon($featureIcons[$i % count($featureIcons)]) ?></span>
        <div><h3><?= e($it['title']) ?></h3><p><?= e($it['text'] ?? '') ?></p></div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
