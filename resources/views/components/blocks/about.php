<?php
$img = !empty($c['image']) ? $media->findByPublicId($c['image']) : null;
$aboutImage = $img && $img['visibility'] === 'public' ? '/media/' . $img['public_id'] : asset('images/smartbase-home-hero.jpg');
$aboutSide = ($c['image_side'] ?? 'right') === 'left' ? 'left' : 'right';
?>
<section class="section ssp-about" id="about"><div class="container ssp-about-grid is-image-<?= e($aboutSide) ?>">
  <div class="ssp-about-copy">
    <?php if (!empty($c['eyebrow'])): ?><p class="ssp-eyebrow" data-cms-editable data-cms-field="eyebrow"><?= e($c['eyebrow']) ?></p><?php endif; ?>
    <h2 data-cms-editable data-cms-field="heading"><?= e($c['heading'] ?? '') ?></h2>
    <?php if (!empty($c['intro'])): ?><p class="ssp-about-intro" data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
    <?php if (!empty($c['items'])): ?>
    <ul class="ssp-about-points">
      <?php foreach ($c['items'] as $i => $it): ?>
        <li>
          <span class="ssp-check" aria-hidden="true"><?= icon('check') ?></span>
          <div><h3 data-cms-editable data-cms-field="title" data-cms-item-index="<?= (int) $i ?>"><?= e($it['title']) ?></h3><?php if (!empty($it['text'])): ?><p data-cms-editable data-cms-field="text" data-cms-item-index="<?= (int) $i ?>"><?= e($it['text']) ?></p><?php endif; ?></div>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if (!empty($c['button_label']) && !empty($c['button_url'])): ?><a class="btn ssp-btn-navy" href="<?= e($c['button_url']) ?>"><span><?= e($c['button_label']) ?></span> <?= icon('arrow') ?></a><?php endif; ?>
  </div>
  <figure class="ssp-about-media">
    <img data-cms-media-field="image" title="Double-click to change image" src="<?= e($aboutImage) ?>" alt="<?= e((string) ($c['image_alt'] ?? '')) ?>" loading="lazy" style="object-position:<?= e($c['image_position'] ?? 'center') ?>">
  </figure>
</div></section>
