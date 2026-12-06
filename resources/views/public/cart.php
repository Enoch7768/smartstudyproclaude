<section class="section tight page-banner ssp-page-title ssp-page-title-center"><div class="container">
  <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page">Cart</li></ol></nav>
  <h1>Shopping Cart</h1>
  <p>Review your selected learning packages and complete your enrollment</p>
</div></section>
<section class="section ssp-commerce-page ssp-cart-page"><div class="container ssp-commerce-container">
  <?php if (!$lines): ?>
    <?php component('empty', ['title' => 'Your cart is empty', 'text' => 'Find a course or a study resource and add it here.', 'icon' => 'cart', 'action_url' => '/courses', 'action_label' => 'Browse courses']); ?>
  <?php else: ?>
  <div class="detail-grid ssp-cart-grid">
    <div class="stack">
      <?php foreach ($lines as $l): ?>
        <div class="card ssp-cart-item">
          <div class="row between" style="align-items:flex-start">
            <div class="grow">
              <h3 style="margin:0"><a href="/<?= $l['item_type'] === 'course' ? 'courses' : 'products' ?>/<?= e($l['slug']) ?>"><?= e($l['name']) ?></a></h3>
              <p class="small muted" style="margin:.25rem 0"><?= e($l['detail'] ?? '') ?></p>
              <?php if (!empty($l['error'])): ?><p class="small" style="color:var(--danger);font-weight:600;margin:.25rem 0"><?= icon('alert') ?> <?= e($l['error']) ?> Remove it to continue.</p><?php endif; ?>
            </div>
            <div class="price"><?= e(money((int) $l['total_minor'], $l['currency'])) ?></div>
          </div>
          <div class="row" style="margin-top:.75rem">
            <?php if ($l['kind'] === 'product:physical'): ?>
              <form method="post" action="/cart/update" class="row" style="gap:.5rem"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $l['id'] ?>"><label class="sr-only" for="q<?= (int) $l['id'] ?>">Quantity</label><input class="input" style="width:84px" id="q<?= (int) $l['id'] ?>" type="number" name="quantity" min="1" max="20" value="<?= (int) $l['quantity'] ?>"><button class="btn btn-sm" type="submit" data-no-loading>Update</button></form>
            <?php endif; ?>
            <form method="post" action="/cart/remove"><?= csrf_field() ?><input type="hidden" name="item_id" value="<?= (int) $l['id'] ?>"><button class="btn btn-ghost btn-sm" type="submit" data-no-loading>Remove</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <aside class="card sticky-card ssp-commerce-summary">
      <h3>Summary</h3>
      <dl class="kv" style="grid-template-columns:1fr auto">
        <dt>Subtotal</dt><dd class="num"><?= e(money($totals['subtotal_minor'], $totals['currency'])) ?></dd>
        <?php if ($totals['has_physical']): ?><dt>Delivery</dt><dd class="num"><?= $totals['delivery_minor'] ? e(money($totals['delivery_minor'], $totals['currency'])) : 'Included' ?></dd><?php endif; ?>
        <dt><strong>Total</strong></dt><dd class="num price"><?= e(money($totals['total_minor'], $totals['currency'])) ?></dd>
      </dl>
      <?php if ($totals['has_errors']): ?><div class="alert alert-warning" style="margin-top:1rem"><?= icon('alert') ?><div>Remove the unavailable items before checking out.</div></div>
      <?php else: ?><a class="btn btn-primary btn-block btn-lg" style="margin-top:1rem" href="/checkout"><?= $totals['total_minor'] === 0 ? 'Continue' : 'Checkout' ?></a><?php endif; ?>
      <p class="small muted" style="margin-top:.75rem"><?= icon('lock') ?> Prices are confirmed on our server at checkout.</p>
    </aside>
  </div>
  <?php endif; ?>
</div></section>
