<?php $featureIcons = ['activity', 'award', 'message', 'bookmark', 'shield', 'chart']; ?>
<section class="section alt ssp-home-features"><div class="container why-us">
  <div class="why-box">
    <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
    <?php if (!empty($c['intro'])): ?><p data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
  </div>
  <div class="why-list">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <article class="icon-box icon-box-row">
        <span class="icon-box-mark" aria-hidden="true"><?= icon($featureIcons[$i % count($featureIcons)]) ?></span>
        <div><h3 data-cms-editable data-cms-field="title" data-cms-item-index="<?= (int) $i ?>"><?= e($it['title']) ?></h3><p data-cms-editable data-cms-field="text" data-cms-item-index="<?= (int) $i ?>"><?= e($it['text'] ?? '') ?></p></div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
