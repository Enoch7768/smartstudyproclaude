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
    <div class="ssp-home-proof" aria-hidden="true">
      <span class="ssp-proof-mark">S</span>
      <span class="ssp-proof-line"></span>
      <span class="ssp-proof-caption">Learn today.<br>Lead tomorrow.</span>
    </div>
  </div>
  <div class="ssp-home-scroll" aria-hidden="true"><span></span> Scroll to explore</div>
</section>
<section class="section ssp-home-about">
  <div class="container ssp-home-about-grid">
    <div class="ssp-home-about-image"><img src="<?= e(asset('images/smartbase-home-hero.jpg')) ?>" alt="Learning environment at SmartStudyPro" loading="lazy"><span class="ssp-image-stamp">SMART STUDY<br>SMART FUTURE</span></div>
    <div class="ssp-home-about-copy">
      <span class="eyebrow">About SmartStudyPro</span>
      <h2>Empowering education through smart and flexible learning.</h2>
      <p>SmartStudyPro brings courses, learning resources and guided experiences together in one place. Learn in the app, join live online classes or take part in in-person learning across Uganda.</p>
      <ul class="ssp-about-points">
        <li><span>✓</span><div><strong>Learning that fits your life</strong><small>Choose self-paced, live online, in-person or hybrid courses.</small></div></li>
        <li><span>✓</span><div><strong>Everything in one place</strong><small>Keep your lessons, progress and study resources connected.</small></div></li>
        <li><span>✓</span><div><strong>Built for real progress</strong><small>Learn with clear goals, assessments and certificates.</small></div></li>
      </ul>
      <a class="btn btn-primary ssp-about-link" href="/about">Discover SmartStudyPro <?= icon('arrow') ?></a>
    </div>
  </div>
</section>
