<?php $img = !empty($c['image']) ? $media->findByPublicId($c['image']) : null; ?>
<section class="hero">
  <div class="container hero-grid">
    <div>
      <?php if (!empty($c['eyebrow'])): ?><span class="eyebrow"><?= e($c['eyebrow']) ?></span><?php endif; ?>
      <h1><?= e($c['heading']) ?></h1>
      <?php if (!empty($c['subheading'])): ?><p class="lead"><?= e($c['subheading']) ?></p><?php endif; ?>
      <div class="row">
        <?php if (!empty($c['primary_label']) && !empty($c['primary_url'])): ?><a class="btn btn-primary btn-lg" href="<?= e($c['primary_url']) ?>"><?= e($c['primary_label']) ?> <?= icon('arrow') ?></a><?php endif; ?>
        <?php if (!empty($c['secondary_label']) && !empty($c['secondary_url'])): ?><a class="btn btn-lg" href="<?= e($c['secondary_url']) ?>"><?= e($c['secondary_label']) ?></a><?php endif; ?>
      </div>
    </div>
    <div class="hero-art">
      <?php if ($img && $img['visibility'] === 'public'): ?>
        <img src="/media/<?= e($img['public_id']) ?>" alt="<?= e($c['image_alt'] ?? '') ?>">
      <?php else: ?>
        <div class="hero-notebook" aria-hidden="true"><small>Today's note</small><p>Small steps, every day, become real skill.</p><small>Lesson 1 of many</small></div>
      <?php endif; ?>
    </div>
  </div>
</section>
