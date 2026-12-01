<?php $digital = $p['product_type'] === 'digital'; $stock = (int) ($p['stock'] ?? 0); $soldOut = !$digital && $stock < 1; ?>
<section class="section tight ssp-page-title ssp-course-heading ssp-product-heading"><div class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/products">Products</a></li><li aria-current="page"><?= e($p['name']) ?></li></ol></nav>
  <div class="row" style="margin-bottom:.75rem"><span class="tag"><?= $digital ? 'Digital' : 'Physical' ?></span><?php if ($p['category']): ?><span class="tag"><?= e($p['category']) ?></span><?php endif; ?><?php if ($p['status'] !== 'published'): ?><?= status_badge($p['status']) ?><?php endif; ?></div>
  <h1><?= e($p['name']) ?></h1>
  <p class="lead muted read"><?= e((string) $p['short_description']) ?></p>
</div></section>
<section class="section tight ssp-course-detail ssp-product-detail"><div class="container detail-grid">
  <div>
    <div class="ssp-product-cover" style="border:1.5px solid var(--ink);border-radius:12px;overflow:hidden;margin-bottom:1.5rem"><?= cover_html($p['cover_public_id'], $p['id'] + 1000, $p['name']) ?></div>
    <div class="prose"><h2>About this product</h2><?= markup($p['description']) ?></div>
  </div>
  <aside class="card sticky-card ssp-enrol-card ssp-purchase-card">
    <?php if ($p['status'] !== 'published'): ?>
      <p class="muted">This product is not published, so it cannot be bought.</p>
    <?php elseif ($digital): ?>
      <h3>Choose how you want to use it</h3>
      <?php foreach (['read' => ['Read online', 'Read in your browser from your library. No file download.', $p['read_minor']], 'download' => ['Download', 'Download the file to keep on your device.', $p['download_minor']]] as $key => [$label, $desc, $price]): if ($price === null) continue; ?>
        <div class="option">
          <div class="row between"><b><?= e($label) ?></b><span class="price"><?= (int) $price === 0 ? '<span class="price-free">Free</span>' : e(money((int) $price, $p['currency'])) ?></span></div>
          <p class="small muted" style="margin:.4rem 0 .75rem"><?= e($desc) ?></p>
          <?php if (!empty($owned[$key])): ?>
            <a class="btn btn-block" href="/dashboard/library"><?= icon('check') ?> You have this. Open library</a>
          <?php else: ?>
            <form method="post" action="/cart/add"><?= csrf_field() ?><input type="hidden" name="item_type" value="product"><input type="hidden" name="item_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="access_type" value="<?= e($key) ?>"><input type="hidden" name="back" value="/products/<?= e($p['slug']) ?>"><button class="btn btn-primary btn-block" type="submit">Add to cart</button></form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="price-big"><?= $p['standard_minor'] !== null ? e(money((int) $p['standard_minor'], $p['currency'])) : '' ?></div>
      <p style="margin:.75rem 0"><?= $soldOut ? status_badge('cancelled') . ' Out of stock' : ($stock <= 5 ? '<span class="badge badge-warning">Only ' . $stock . ' left</span>' : '<span class="badge badge-success">In stock</span>') ?></p>
      <?php if ((int) $p['delivery_fee_minor'] > 0): ?><p class="small muted">Delivery: <?= e(money((int) $p['delivery_fee_minor'], $p['currency'])) ?></p><?php else: ?><p class="small muted">Delivery included.</p><?php endif; ?>
      <?php if (!$soldOut): ?>
        <form method="post" action="/cart/add"><?= csrf_field() ?><input type="hidden" name="item_type" value="product"><input type="hidden" name="item_id" value="<?= (int) $p['id'] ?>"><input type="hidden" name="back" value="/products/<?= e($p['slug']) ?>">
          <?= form_field('quantity', 'Quantity', ['type' => 'number', 'value' => 1, 'min' => 1, 'max' => min(20, $stock), 'id' => 'qty']) ?>
          <button class="btn btn-primary btn-block btn-lg" type="submit">Add to cart</button></form>
      <?php endif; ?>
    <?php endif; ?>
  </aside>
</div></section>
