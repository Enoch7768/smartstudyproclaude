<?php $digital = $p['product_type'] === 'digital'; $stock = (int) ($p['stock'] ?? 0); $soldOut = !$digital && $stock < 1; ?>
<section class="section tight page-banner ssp-page-title ssp-page-title-center ssp-product-heading"><div class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/products">Products</a></li><li aria-current="page"><?= e($p['name']) ?></li></ol></nav>
  <div class="ssp-product-detail-kicker"><span><?= $digital ? 'DIGITAL EDITION' : 'PHYSICAL ITEM' ?></span><?php if ($p['category']): ?><span><?= e($p['category']) ?></span><?php endif; ?><?php if ($p['status'] !== 'published'): ?><?= status_badge($p['status']) ?><?php endif; ?></div>
  <h1><?= e($p['name']) ?></h1>
  <p class="lead muted read"><?= e((string) $p['short_description']) ?></p>
  <div class="ssp-product-promise"><?= $digital ? 'Instant access options · Read in your library or download' : 'A physical resource · Delivery calculated at checkout' ?></div>
</div></section>
<section class="section tight ssp-product-detail"><div class="container ssp-product-layout">
  <?php $visibleProductSections = array_values(array_filter($productLayout, fn ($section) => $section['visible'])); ?>
  <?php foreach ($visibleProductSections as $index => $section): $row = $index + 1; ?>
    <?php if ($section['id'] === 'gallery'): ?>
      <div class="ssp-product-cover" data-storefront-section="gallery" style="grid-column:1;grid-row:<?= $row ?>"><?= cover_html($p['cover_public_id'], $p['id'] + 1000, $p['name']) ?></div>
    <?php elseif ($section['id'] === 'description'): ?>
      <div class="ssp-product-description" data-storefront-section="description" style="grid-column:1;grid-row:<?= $row ?>"><h2 data-storefront-copy="product_description_heading"><?= e($storefrontCopy['product_description_heading']) ?></h2><div class="prose"><?= markup($p['description']) ?></div></div>
    <?php elseif ($section['id'] === 'related'): ?>
      <?php if (!empty($relatedProducts)): ?><section class="ssp-product-related" data-storefront-section="related" style="grid-column:1/-1;grid-row:<?= $row ?>"><div class="section-heading"><div><span class="eyebrow">KEEP EXPLORING</span><h2 data-storefront-copy="product_related_heading"><?= e($storefrontCopy['product_related_heading']) ?></h2></div><a href="/products">View all resources →</a></div><div class="grid cols-3"><?php foreach ($relatedProducts as $relatedProduct) component('product-card', ['p' => $relatedProduct]); ?></div></section><?php endif; ?>
    <?php elseif ($section['id'] === 'purchase'): ?>
      <aside class="ssp-purchase-card" data-storefront-section="purchase" style="grid-column:2;grid-row:<?= $row ?> / span 2">
        <?php if ($p['status'] !== 'published'): ?>
          <p class="muted">This resource is not published, so it cannot be bought.</p>
        <?php elseif ($digital): ?>
          <?php foreach (['read' => ['Read online', 'Read in your browser from your library. No file download.', $p['read_minor']], 'download' => ['Download', 'Download the file to keep on your device.', $p['download_minor']]] as $key => [$label, $desc, $price]): if ($price === null) continue; ?>
            <div class="ssp-access-option">
              <div class="ssp-access-heading"><h2><?= e($label) ?></h2><strong><?= (int) $price === 0 ? '<span class="price-free">Free</span>' : e(money((int) $price, $p['currency'])) ?></strong></div>
              <p><?= e($desc) ?></p>
              <?php if (!empty($owned[$key])): ?><a class="btn btn-block" href="/dashboard/library"><?= icon('check') ?> You have this. Open library</a>
              <?php else: ?><form method="post" action="/cart/add"><?= csrf_field() ?><input type="hidden" name="item_type" value="product"><input type="hidden" name="item_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="access_type" value="<?= e($key) ?>"><input type="hidden" name="back" value="/products/<?= e($p['slug']) ?>"><button class="btn btn-primary btn-block" type="submit">Add <?= e(strtolower($label)) ?> to cart <?= icon('arrow') ?></button></form><?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="ssp-physical-price"><?= $p['standard_minor'] !== null ? e(money((int) $p['standard_minor'], $p['currency'])) : '' ?></div>
          <p class="ssp-stock-line"><?= $soldOut ? status_badge('cancelled') . ' Out of stock' : ($stock <= 5 ? '<span class="badge badge-warning">Only ' . $stock . ' left</span>' : '<span class="badge badge-success">In stock</span>') ?></p>
          <p class="ssp-delivery-line"><?php if ((int) $p['delivery_fee_minor'] > 0): ?>Delivery: <?= e(money((int) $p['delivery_fee_minor'], $p['currency'])) ?><?php else: ?>Delivery included.<?php endif; ?></p>
          <?php if (!$soldOut): ?><form method="post" action="/cart/add"><?= csrf_field() ?><input type="hidden" name="item_type" value="product"><input type="hidden" name="item_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="back" value="/products/<?= e($p['slug']) ?>"><?= form_field('quantity', 'Quantity', ['type' => 'number', 'value' => 1, 'min' => 1, 'max' => min(20, $stock), 'id' => 'qty']) ?><button class="btn btn-primary btn-block btn-lg" type="submit">Add to cart <?= icon('arrow') ?></button></form><?php endif; ?>
        <?php endif; ?>
        <div class="ssp-purchase-note"><?= $digital ? 'Your purchased access is available in your library.' : 'Final delivery cost and address are confirmed at checkout.' ?></div>
      </aside>
    <?php endif; ?>
  <?php endforeach; ?>
</div></section>