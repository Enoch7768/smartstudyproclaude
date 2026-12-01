<?php $img = $media->findByPublicId($c['image'] ?? ''); if ($img && $img['visibility'] === 'public'): ?>
<section class="section tight"><div class="container"><figure style="margin:0"><img src="/media/<?= e($img['public_id']) ?>" alt="<?= e($c['alt'] ?? '') ?>" style="border:1.5px solid var(--ink);border-radius:12px;margin-inline:auto"><?php if (!empty($c['caption'])): ?><figcaption class="small muted" style="text-align:center;margin-top:.5rem"><?= e($c['caption']) ?></figcaption><?php endif; ?></figure></div></section>
<?php endif; ?>
