<?php
$prices = array_filter([$p['standard_minor'], $p['read_minor'], $p['download_minor']], fn ($v) => $v !== null);
$from = $prices ? min($prices) : null;
$out = $p['product_type'] === 'physical' && (int) ($p['stock'] ?? 0) < 1;
?>
<article class="card flat card-hover product-card">
  <div class="card-cover">
    <?= cover_html($p['cover_public_id'] ?? null, $p['id'] + 1000, $p['name']) ?>
    <span class="card-pill"><?= $p['product_type'] === 'digital' ? 'Digital' : 'Physical' ?></span>
  </div>
  <div class="card-body">
    <?php if (!empty($p['category'])): ?><span class="card-category"><?= e((string) $p['category']) ?></span><?php endif; ?>
    <h3 class="card-title"><a href="/products/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h3>
    <p class="card-text"><?= e(\App\Support\Str::excerpt((string) $p['short_description'], 110)) ?></p>
    <div class="card-foot">
      <span class="price"><?= $from === null ? '' : (count($prices) > 1 ? 'From ' : '') . e(money((int) $from, $p['currency'])) ?></span>
      <?php if ($out): ?><span class="card-note card-note-warn">Out of stock</span><?php endif; ?>
    </div>
  </div>
</article>
