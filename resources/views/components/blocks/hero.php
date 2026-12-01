<?php $img = !empty($c['image']) ? $media->findByPublicId($c['image']) : null; $heroImage = $img && $img['visibility'] === 'public' ? '/media/' . $img['public_id'] : asset('images/smartbase-home-hero.jpg'); ?>
<section class="ssp-home-hero" style="--ssp-hero-image:url('<?= e($heroImage) ?>')">
  <div class="container ssp-home-hero-inner">
    <div class="ssp-home-hero-copy">
      <?php if (!empty($c['eyebrow'])): ?><span class="ssp-home-eyebrow"><?= e($c['eyebrow']) ?></span><?php endif; ?>
      <h1><?= e($c['heading']) ?></h1>
      <?php if (!empty($c['subheading'])): ?><p class="ssp-home-lead"><?= e($c['subheading']) ?></p><?php endif; ?>
      <div class="ssp-home-actions">
        <?php if (!empty($c['primary_label']) && !empty($c['primary_url'])): ?><a class="btn btn-primary btn-lg ssp-home-primary" href="<?= e($c['primary_url']) ?>"><?= e($c['primary_label']) ?> <?= icon('arrow') ?></a><?php endif; ?>
        <?php if (!empty($c['secondary_label']) && !empty($c['secondary_url'])): ?><a class="ssp-home-secondary" href="<?= e($c['secondary_url']) ?>"><?= e($c['secondary_label']) ?> <span aria-hidden="true">↗</span></a><?php endif; ?>
      </div>
      <div class="ssp-home-signoff"><span class="ssp-home-signoff-line"></span><span>Knowledge changes everything.</span></div>
    </div>
    <figure class="ssp-home-art" aria-label="A glimpse of learning at SmartStudyPro">
      <img src="<?= e($heroImage) ?>" alt="" fetchpriority="high">
      <span class="ssp-home-art-index">SSP / 01</span>
      <figcaption><span>MAKE YOUR NEXT MOVE</span><span class="ssp-home-art-arrow" aria-hidden="true">↗</span></figcaption>
    </figure>
  </div>
  <a class="ssp-home-scroll" href="#ssp-home-intro"><span></span> Scroll to explore</a>
  <span class="ssp-home-coordinate" aria-hidden="true">LEARN&nbsp; / &nbsp;BUILD&nbsp; / &nbsp;BECOME</span>
</section>
