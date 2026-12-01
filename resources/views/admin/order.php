<div class="page-head"><div><a class="small" href="/admin/orders"><?= icon('back') ?> Orders</a><h1>Order <?= e($order['order_number']) ?></h1></div><div class="actions"><?= status_badge($order['status']) ?><?php if ($order['status'] === 'awaiting_payment'): ?><form method="post" action="/admin/orders/<?= e($order['public_id']) ?>/cancel" data-confirm="Cancel this unpaid order and release held stock?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Cancel order</button></form><?php endif; ?></div></div>
<?php component('form-errors'); ?>
<div class="detail-grid">
<div class="stack">
  <div class="card"><h3>Items</h3><div class="table-wrap" style="border:0"><table class="table"><thead><tr><th>Item</th><th class="right">Qty</th><th class="right">Total</th><th>Reimbursement</th></tr></thead><tbody>
  <?php foreach ($items as $i): $e = $i['eligibility']; ?>
    <tr><td><?= e($i['item_name_snapshot']) ?><br><span class="small muted"><?= e($i['item_kind_snapshot']) ?></span><?php if ($i['fulfillment_status'] !== 'not_applicable'): ?> <?= status_badge($i['fulfillment_status']) ?><?php endif; ?></td><td class="num"><?= (int) $i['quantity'] ?></td><td class="num"><?= e(money((int) $i['total_price_minor'], $i['currency'])) ?></td>
    <td><?php if ($e['eligible']): ?>
      <form method="post" action="/admin/orders/<?= e($order['public_id']) ?>/reimbursements" class="stack" style="min-width:220px"><?= csrf_field() ?><input type="hidden" name="order_item_id" value="<?= (int) $i['id'] ?>">
        <label class="sr-only" for="ra<?= (int) $i['id'] ?>">Amount</label><input class="input" id="ra<?= (int) $i['id'] ?>" name="amount" type="number" step="any" min="0" value="<?= e(\App\Support\Money::toDecimal((int) $e['remaining'], $i['currency'])) ?>">
        <label class="sr-only" for="rr<?= (int) $i['id'] ?>">Reason</label><input class="input" id="rr<?= (int) $i['id'] ?>" name="reason" placeholder="Reason" required minlength="5">
        <button class="btn btn-sm" type="submit" data-no-loading>Request reimbursement</button></form>
    <?php else: ?><span class="small muted"><?= e($e['reason'] ?? '') ?></span><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
  <?php if ($shipment): ?><div class="card"><h3>Shipment</h3>
    <form method="post" action="/admin/orders/<?= e($order['public_id']) ?>/shipment" novalidate><?= csrf_field() ?>
      <div class="form-grid"><?= form_field('status', 'Status', ['type' => 'select', 'options' => ['pending' => 'Pending', 'processing' => 'Preparing', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'], 'value' => $shipment['status']]) ?>
      <?= form_field('tracking_number', 'Tracking or reference', ['value' => $shipment['tracking_number'] ?? '']) ?><?= form_field('carrier', 'Carrier', ['value' => $shipment['carrier'] ?? '']) ?></div>
      <button class="btn btn-primary" type="submit">Update shipment</button></form>
    <?php if ($shipping): ?><p class="small muted" style="margin-top:1rem"><strong>Deliver to:</strong> <?= e($shipping['recipient_name']) ?>, <?= e($shipping['phone']) ?>, <?= e($shipping['address_line_1']) ?><?= $shipping['address_line_2'] ? ', ' . e($shipping['address_line_2']) : '' ?>, <?= e($shipping['city']) ?>, <?= e($shipping['country']) ?></p><?php endif; ?></div><?php endif; ?>
  <div class="card"><h3>Payments</h3><?php if ($payments): ?><div class="table-wrap" style="border:0"><table class="table"><tbody><?php foreach ($payments as $p): ?><tr><td><?= e(strtoupper($p['provider'])) ?></td><td><?= status_badge($p['status']) ?></td><td class="num"><?= e(money((int) $p['amount_minor'], $p['currency'])) ?></td><td class="small muted"><?= e($p['transaction_reference'] ?? $p['failure_reason'] ?? '') ?></td><td class="small"><?= e(local_time($p['created_at'], 'j M, H:i')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted">No payment attempts.</p><?php endif; ?></div>
  <?php if ($reimbursements): ?><div class="card"><h3>Reimbursements</h3><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($reimbursements as $rb): ?><li class="row between"><span><?= e(money((int) $rb['amount_minor'], $rb['currency'])) ?> · <span class="small muted"><?= e((string) $rb['reason']) ?></span></span><?= status_badge($rb['status']) ?></li><?php endforeach; ?></ul><p class="small"><a href="/admin/reimbursements">Manage reimbursements</a></p></div><?php endif; ?>
</div>
<aside class="card sticky-card"><h3>Customer</h3><p><strong><?= e($order['user_name']) ?></strong><br><span class="muted small"><?= e($order['email']) ?></span><br><a class="small" href="/admin/users/<?= e($order['user_public_id']) ?>">View student</a></p>
  <dl class="kv" style="grid-template-columns:1fr auto"><dt>Subtotal</dt><dd class="num"><?= e(money((int) $order['subtotal_minor'], $order['currency'])) ?></dd><dt>Delivery</dt><dd class="num"><?= e(money((int) $order['delivery_minor'], $order['currency'])) ?></dd><dt><strong>Total</strong></dt><dd class="num price"><?= e(money((int) $order['total_minor'], $order['currency'])) ?></dd></dl>
  <p class="small muted">Placed <?= e(local_time($order['created_at'], 'j M Y, H:i')) ?></p></aside>
</div>
