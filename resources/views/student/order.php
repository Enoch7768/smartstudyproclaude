<div class="page-head ssp-student-page-head"><div><a class="small" href="/dashboard/orders"><?= icon('back') ?> Orders</a><h1>Order <?= e($order['order_number']) ?></h1></div><?= status_badge($order['status']) ?></div>
<?php if ($order['status'] === 'awaiting_payment'): ?>
  <div class="alert alert-warning"><?= icon('alert') ?><div><strong>Payment needed</strong><?= $pendingPayment ? 'A payment is being confirmed. If you have already paid, this page will update shortly.' : 'This order is not paid yet. Stock for physical items is held for about an hour.' ?></div></div>
<?php endif; ?>
<div class="detail-grid ssp-order-detail">
  <div class="stack">
    <div class="card ssp-order-panel"><h3>Items</h3><div class="table-wrap" style="border:0"><table class="table"><thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Price</th></tr></thead><tbody>
      <?php foreach ($items as $i): ?><tr><td><?= e($i['item_name_snapshot']) ?><br><span class="small muted"><?= e($i['item_kind_snapshot'] === 'support:service' ? 'Academic support' : str_replace(['course:', 'product:'], ['Course · ', 'Product · '], $i['item_kind_snapshot'])) ?><?= $i['access_type'] ? ' · ' . e($i['access_type']) : '' ?></span><?php if ($i['fulfillment_status'] !== 'not_applicable'): ?><br><?= status_badge($i['fulfillment_status']) ?><?php endif; ?></td><td class="num"><?= (int) $i['quantity'] ?></td><td class="num"><?= e(money((int) $i['total_price_minor'], $i['currency'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
    <?php if ($shipment || $shipping): ?><div class="card"><h3>Delivery</h3>
      <?php if ($shipment): ?><p><?= status_badge($shipment['status']) ?> <?php if ($shipment['tracking_number']): ?>Tracking <strong class="code"><?= e($shipment['tracking_number']) ?></strong><?= $shipment['carrier'] ? ' (' . e($shipment['carrier']) . ')' : '' ?><?php endif; ?></p><?php endif; ?>
      <?php if ($shipping): ?><p class="small muted" style="margin:0"><?= e($shipping['recipient_name']) ?>, <?= e($shipping['address_line_1']) ?>, <?= e($shipping['city']) ?>, <?= e($shipping['country']) ?></p><?php endif; ?></div><?php endif; ?>
    <?php if ($payments): ?><div class="card"><h3>Payments</h3><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($payments as $p): ?><li class="row between"><span><?= e(ucfirst($p['provider'])) ?> · <?= e(local_time($p['created_at'], 'j M, H:i')) ?></span><span><?= status_badge($p['status']) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?php if ($reimbursements): ?><div class="card"><h3>Reimbursements</h3><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($reimbursements as $rb): ?><li class="row between"><span><?= e(money((int) $rb['amount_minor'], $rb['currency'])) ?></span><?= status_badge($rb['status']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  </div>
  <aside class="card sticky-card ssp-order-summary">
    <h3>Summary</h3>
    <dl class="kv" style="grid-template-columns:1fr auto"><dt>Subtotal</dt><dd class="num"><?= e(money((int) $order['subtotal_minor'], $order['currency'])) ?></dd><?php if ($order['delivery_minor']): ?><dt>Delivery</dt><dd class="num"><?= e(money((int) $order['delivery_minor'], $order['currency'])) ?></dd><?php endif; ?><dt><strong>Total</strong></dt><dd class="num price"><?= e(money((int) $order['total_minor'], $order['currency'])) ?></dd></dl>
    <p class="small muted">Placed <?= e(local_time($order['created_at'], 'j M Y, H:i')) ?></p>
    <?php if ($order['status'] === 'awaiting_payment'): ?>
      <?php if ($pendingPayment): ?>
        <p class="small">We are checking the payment with DPO. Please do not start another payment or cancel this order while confirmation is pending.</p>
      <?php elseif ($methods): ?>
      <form method="post" action="/orders/<?= e($order['public_id']) ?>/pay"><?= csrf_field() ?>
        <?php $first = true; foreach ($methods as $k => $g): ?><label class="choice"><input type="radio" name="provider" value="<?= e($k) ?>"<?= $first ? ' checked' : '' ?>><span><?= e($g->label()) ?></span></label><?php $first = false; endforeach; ?>
        <button class="btn btn-primary btn-block" type="submit">Pay now</button></form>
      <?php else: ?><p class="small">No payment method is available for this currency right now.</p><?php endif; ?>
      <?php if (!$pendingPayment): ?><form method="post" action="/orders/<?= e($order['public_id']) ?>/cancel" data-confirm="Cancel this order? Held stock will be released." style="margin-top:.75rem"><?= csrf_field() ?><button class="btn btn-block btn-sm" type="submit" data-no-loading>Cancel order</button></form><?php endif; ?>
    <?php elseif (in_array($order['status'], ['paid', 'processing', 'fulfilled'], true)): ?>
      <a class="btn btn-block" href="/dashboard">Go to my learning</a>
    <?php endif; ?>
  </aside>
</div>
