<section class="section"><div class="narrow">
  <div class="alert alert-warning"><?= icon('alert') ?><div><strong>Demo payment page</strong>This simulates a payment provider for development. It is disabled in production.</div></div>
  <div class="card">
    <h1 style="font-size:1.6rem">Pay <?= e(money((int) $payment['amount_minor'], $payment['currency'])) ?></h1>
    <p class="muted">Order <?= e($order['order_number']) ?></p>
    <form method="post" action="/payments/demo/<?= e($reference) ?>" class="row" data-no-loading>
      <?= csrf_field() ?>
      <button class="btn btn-primary" name="outcome" value="successful" type="submit">Approve payment</button>
      <button class="btn" name="outcome" value="failed" type="submit">Decline</button>
      <button class="btn btn-ghost" name="outcome" value="cancelled" type="submit">Cancel</button>
    </form>
  </div>
</div></section>
