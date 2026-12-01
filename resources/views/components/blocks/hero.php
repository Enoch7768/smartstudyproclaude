<?php $img = !empty($c['image']) ? $media->findByPublicId($c['image']) : null; $heroImage = $img && $img['visibility'] === 'public' ? '/media/' . $img['public_id'] : asset('images/smartbase-home-hero.jpg'); ?>
<section class="ssp-home-hero" style="--ssp-hero-image:url('<?= e($heroImage) ?>')">
  <div class="container ssp-home-hero-inner">
    <div class="ssp-home-hero-copy">
      <?php if (!empty($c['eyebrow'])): ?><span class="ssp-home-eyebrow"><?= e($c['eyebrow']) ?></span><?php endif; ?>
      <h1><?= e($c['heading']) ?></h1>
      <?php if (!empty($c['subheading'])): ?><p class="ssp-home-lead"><?= e($c['subheading']) ?></p><?php endif; ?>
      <div class="ssp-home-actions">
        <?php if (!empty($c['primary_label']) && !empty($c['primary_url'])): ?><a class="btn btn-primary btn-lg ssp-home-primary" href="<?= e($c['primary_url']) ?>"><?= e($c['primary_label']) ?> <?= icon('arrow') ?></a><?php endif; ?>
        <?php if (!empty($c['secondary_label']) && !empty($c['secondary_url'])): ?><a class="btn btn-lg ssp-home-secondary" href="<?= e($c['secondary_url']) ?>"><?= e($c['secondary_label']) ?></a><?php endif; ?>
      </div>
    </div>
    <div class="ssp-hero-signature" aria-hidden="true">
      <span class="ssp-hero-signature-mark">S</span>
      <span class="ssp-hero-signature-rule"></span>
      <span class="ssp-hero-signature-words"><b>Discover.</b><b>Learn.</b><b>Become.</b></span>
      <span class="ssp-hero-signature-caption">Your next chapter starts here</span>
    </div>
  </div>
  <a class="ssp-home-scroll" href="#ssp-home-intro"><span></span> Discover SmartStudyPro</a>
</section>
