<?php $img = !empty($c['image']) ? $media->findByPublicId($c['image']) : null; $heroImage = $img && $img['visibility'] === 'public' ? '/media/' . $img['public_id'] : asset('images/smartbase-home-hero.jpg'); ?>
<?php
$heroPick = static fn (string $key, array $allowed, string $default): string => in_array($c[$key] ?? $default, $allowed, true) ? (string) ($c[$key] ?? $default) : $default;
$heroAlignment = $heroPick('content_alignment', ['left', 'center', 'right'], 'left');
$heroWidth = $heroPick('content_width', ['compact', 'standard', 'wide'], 'standard');
$heroHeight = $heroPick('hero_height', ['compact', 'standard', 'tall'], 'standard');
$heroOverlay = $heroPick('overlay_strength', ['strong', 'balanced', 'soft'], 'strong');
?>
<section class="hero-m is-align-<?= e($heroAlignment) ?> is-width-<?= e($heroWidth) ?> is-height-<?= e($heroHeight) ?> is-overlay-<?= e($heroOverlay) ?>">
  <img class="hero-m-bg" data-cms-media-field="image" title="Double-click to change image" src="<?= e($heroImage) ?>" alt="<?= e((string) ($c['image_alt'] ?? '')) ?>" style="object-position:<?= e($c['image_position'] ?? 'center') ?>;object-fit:<?= e($c['image_fit'] ?? 'cover') ?>;transform:scale(<?= e(number_format((int) ($c['image_zoom'] ?? 100) / 100, 2, '.', '')) ?>);transform-origin:<?= e($c['image_position'] ?? 'center') ?>" fetchpriority="high">
  <div class="container hero-m-inner">
    <div class="hero-m-copy">
      <span class="ssp-pixels" aria-hidden="true"><i></i><i></i><i></i></span>
      <?php if (!empty($c['eyebrow'])): ?><span class="hero-m-badge" data-cms-editable data-cms-field="eyebrow"><?= e($c['eyebrow']) ?></span><?php endif; ?>
      <h1 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h1>
      <?php if (!empty($c['subheading'])): ?><p class="hero-m-lead" data-cms-editable data-cms-field="subheading"><?= e($c['subheading']) ?></p><?php endif; ?>
      <div class="hero-m-actions">
        <?php if (!empty($c['primary_label']) && !empty($c['primary_url'])): ?><a class="btn btn-primary btn-lg" href="<?= e($c['primary_url']) ?>"><span ><?= e($c['primary_label']) ?></span> <?= icon('arrow') ?></a><?php endif; ?>
        <?php if (!empty($c['secondary_label']) && !empty($c['secondary_url'])): ?><a class="btn btn-lg btn-on-dark" href="<?= e($c['secondary_url']) ?>"><span data-cms-editable data-cms-field="secondary_label"><?= e($c['secondary_label']) ?></span></a><?php endif; ?>
      </div>
    </div>
  </div>
</section>
