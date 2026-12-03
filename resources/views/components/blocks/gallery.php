<?php $galleryItems = []; foreach (($c['items'] ?? []) as $sourceIndex => $item) { $asset = !empty($item['image']) ? $media->findByPublicId($item['image']) : null; if ($asset && $asset['visibility'] === 'public' && $asset['media_category'] === 'images') $galleryItems[] = [$sourceIndex, $item, $asset]; } ?>
<?php if ($galleryItems): ?><section class="section"><div class="container">
  <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
  <?php if (!empty($c['intro'])): ?><p class="muted" data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
  <div class="ssp-cms-gallery-grid"><?php foreach ($galleryItems as [$sourceIndex, $item, $asset]): ?><figure class="ssp-cms-gallery-item"><img src="/media/<?= e($asset['public_id']) ?>" alt="<?= e($item['alt'] ?? '') ?>" loading="lazy"><?php if (!empty($item['caption'])): ?><figcaption data-cms-editable data-cms-field="caption" data-cms-item-index="<?= (int) $sourceIndex ?>"><?= e($item['caption']) ?></figcaption><?php endif; ?></figure><?php endforeach; ?></div>
</div></section><?php endif; ?>
