<section class="section tight page-banner ssp-page-title ssp-page-title-center"><div class="container">
  <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page">Checkout</li></ol></nav>
  <h1>Secure Checkout</h1>
  <p>Confirm your details and review your order before payment</p>
</div></section>
<section class="section ssp-commerce-page ssp-checkout-page"><div class="container ssp-commerce-container">
  <?php if ($totals['has_errors']): ?><div class="alert alert-warning"><?= icon('alert') ?><div>Some items are unavailable. <a href="/cart">Review your cart</a>.</div></div><?php endif; ?>
  <form method="post" action="/checkout" class="detail-grid ssp-checkout-grid" novalidate>
    <?= csrf_field() ?>
    <div class="stack">
      <?php component('form-errors'); ?>
      <div class="card ssp-checkout-panel">
        <h3>Billing contact</h3>
        <div class="form-grid">
          <?= form_field('billing_name', 'Full name', ['required' => true, 'value' => $user['name'], 'autocomplete' => 'name']) ?>
          <?= form_field('billing_email', 'Email', ['type' => 'email', 'required' => true, 'value' => $user['email'], 'autocomplete' => 'email']) ?>
        </div>
      </div>
      <?php if ($totals['has_physical']): $a = $address ?? []; ?>
      <div class="card">
        <h3>Delivery details</h3>
        <p class="small muted">Needed for in-person courses and physical products.</p>
        <div class="form-grid">
          <?= form_field('ship_name', 'Recipient name', ['required' => true, 'value' => $a['recipient_name'] ?? $user['name'], 'autocomplete' => 'name']) ?>
          <?= form_field('ship_phone', 'Phone', ['type' => 'tel', 'required' => true, 'value' => $a['phone'] ?? ($user['phone'] ?? ''), 'autocomplete' => 'tel']) ?>
          <?= form_field('ship_line1', 'Address line 1', ['required' => true, 'value' => $a['address_line_1'] ?? '', 'autocomplete' => 'address-line1']) ?>
          <?= form_field('ship_line2', 'Address line 2', ['value' => $a['address_line_2'] ?? '', 'autocomplete' => 'address-line2']) ?>
          <?= form_field('ship_city', 'Town or city', ['required' => true, 'value' => $a['city'] ?? '', 'autocomplete' => 'address-level2']) ?>
          <?= form_field('ship_region', 'District or region', ['value' => $a['region'] ?? '', 'autocomplete' => 'address-level1']) ?>
          <?= form_field('ship_postal', 'Postal code', ['value' => $a['postal_code'] ?? '', 'autocomplete' => 'postal-code']) ?>
          <?= form_field('ship_country', 'Country', ['required' => true, 'value' => $a['country'] ?? 'Uganda', 'autocomplete' => 'country-name']) ?>
        </div>
        <?= form_field('save_address', 'Save this address for next time', ['type' => 'checkbox']) ?>
      </div>
      <?php endif; ?>
      <?php if ($totals['total_minor'] > 0): ?>
      <div class="card">
        <h3>Payment method</h3>
        <?php if (!$methods): ?>
          <div class="alert alert-warning"><?= icon('alert') ?><div>No payment method is available for <?= e($totals['currency']) ?> right now. Please contact support.</div></div>
        <?php else: ?>
          <fieldset style="border:0;padding:0;margin:0"><legend class="sr-only">Payment method</legend>
          <?php $i = 0; foreach ($methods as $key => $g): ?>
            <label class="choice"><input type="radio" name="provider" value="<?= e($key) ?>"<?= (old('provider', '') === $key || ($i === 0 && old('provider', '') === '')) ? ' checked' : '' ?>><span><strong><?= e($g->label()) ?></strong></span></label>
          <?php $i++; endforeach; ?>
          </fieldset>
          <?php if ($e = field_error('provider')): ?><p class="error" style="color:var(--danger)" role="alert"><?= e($e) ?></p><?php endif; ?>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <aside class="card sticky-card ssp-commerce-summary ssp-checkout-summary">
      <h3>Order summary</h3>
      <ul style="list-style:none;padding:0;margin:0 0 1rem" class="stack">
        <?php foreach ($lines as $l): ?><li class="row between" style="gap:.5rem"><span><?= e($l['name']) ?><?= $l['quantity'] > 1 ? ' × ' . (int) $l['quantity'] : '' ?></span><span class="num"><?= e(money((int) $l['total_minor'], $l['currency'])) ?></span></li><?php endforeach; ?>
      </ul>
      <dl class="kv" style="grid-template-columns:1fr auto">
        <dt>Subtotal</dt><dd class="num"><?= e(money($totals['subtotal_minor'], $totals['currency'])) ?></dd>
        <?php if ($totals['has_physical']): ?><dt>Delivery</dt><dd class="num"><?= $totals['delivery_minor'] ? e(money($totals['delivery_minor'], $totals['currency'])) : 'Included' ?></dd><?php endif; ?>
        <dt><strong>Total</strong></dt><dd class="num price"><?= e(money($totals['total_minor'], $totals['currency'])) ?></dd>
      </dl>
      <button class="btn btn-primary btn-block btn-lg" type="submit" style="margin-top:1rem"<?= $totals['has_errors'] || ($totals['total_minor'] > 0 && !$methods) ? ' disabled' : '' ?>><?= $totals['total_minor'] === 0 ? 'Confirm free enrolment' : 'Place order and pay' ?></button>
      <p class="small muted" style="margin-top:.75rem"><?= icon('lock') ?> You will pay on the provider's secure page. We never see your card details.</p>
    </aside>
  </form>
</div></section>
