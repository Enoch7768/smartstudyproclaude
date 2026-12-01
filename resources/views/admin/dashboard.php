<?php $sumMoney = fn (array $rows) => $rows ? implode(' · ', array_map(fn ($x) => money((int) $x['total'], $x['currency']), $rows)) : 'None yet'; ?>
<div class="ssp-admin-dashboard">
<div class="page-head ssp-admin-page-head"><h1>Dashboard</h1><span class="muted small">Live figures from your database</span></div>
<?php if ($m['errors_24h'] > 0 && auth()->isDeveloper()): ?><div class="alert alert-warning"><?= icon('alert') ?><div><strong><?= (int) $m['errors_24h'] ?> error(s) in the last 24 hours.</strong> <a href="/admin/diagnostics?level=error">Open diagnostics</a></div></div><?php endif; ?>
<?php if ($m['pending_payments'] || $m['pending_reimbursements'] || $m['awaiting_fulfilment']): ?>
<div class="alert alert-info"><?= icon('info') ?><div><strong>Needs attention</strong>
  <?php if ($m['pending_payments']): ?><a href="/admin/payments?status=pending"><?= (int) $m['pending_payments'] ?> pending payment(s)</a>. <?php endif; ?>
  <?php if ($m['awaiting_fulfilment']): ?><a href="/admin/orders?status=processing"><?= (int) $m['awaiting_fulfilment'] ?> shipment(s) to prepare</a>. <?php endif; ?>
  <?php if ($m['pending_reimbursements']): ?><a href="/admin/reimbursements?status=pending"><?= (int) $m['pending_reimbursements'] ?> reimbursement request(s)</a>.<?php endif; ?></div></div>
<?php endif; ?>
<div class="stat-grid ssp-admin-stats">
  <div class="stat"><span class="label">Students</span><span class="value"><?= number_format($m['users']) ?></span><div class="sub"><?= number_format($m['active_students']) ?> active in 30 days</div></div>
  <div class="stat"><span class="label">Enrolments</span><span class="value"><?= number_format($m['enrollments']) ?></span><div class="sub">+<?= number_format($m['enrollments_30d']) ?> in 30 days</div></div>
  <div class="stat"><span class="label">Revenue, 30 days</span><span class="value" style="font-size:1.35rem"><?= e($sumMoney($m['revenue_30d'])) ?></span><div class="sub"><?= number_format($m['orders_30d']) ?> paid order(s)</div></div>
  <div class="stat"><span class="label">Courses</span><span class="value"><?= (int) $m['courses_published'] ?></span><div class="sub"><?= (int) $m['courses_total'] ?> in total · <?= (int) $m['products_published'] ?> products live</div></div>
</div>
<div class="grid cols-2 ssp-admin-panels">
  <section class="card"><h3>Recent orders</h3>
    <?php if ($m['recent_orders']): ?><div class="table-wrap" style="border:0"><table class="table"><tbody><?php foreach ($m['recent_orders'] as $o): ?><tr><td><a href="/admin/orders/<?= e($o['public_id']) ?>"><?= e($o['order_number']) ?></a><br><span class="small muted"><?= e($o['name']) ?></span></td><td><?= status_badge($o['status']) ?></td><td class="num"><?= e(money((int) $o['total_minor'], $o['currency'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><p class="muted">No orders yet.</p><?php endif; ?></section>
  <section class="card"><h3>Upcoming sessions</h3>
    <?php if ($m['upcoming_sessions']): ?><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($m['upcoming_sessions'] as $s): ?><li><a href="/admin/sessions/<?= (int) $s['id'] ?>"><strong><?= e($s['title']) ?></strong></a><br><span class="small muted"><?= e($s['course_title']) ?> · <?= e(local_time($s['starts_at'], 'D j M, H:i')) ?></span></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Nothing scheduled.</p><?php endif; ?></section>
  <section class="card"><h3>Low stock</h3>
    <?php if ($m['low_stock']): ?><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($m['low_stock'] as $s): ?><li class="row between"><span><?= e($s['name']) ?></span><span class="badge badge-warning"><?= (int) $s['free'] ?> left</span></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">No products are below their threshold.</p><?php endif; ?></section>
  <section class="card"><h3>Recent admin activity</h3>
    <?php if ($m['recent_audit']): ?><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($m['recent_audit'] as $a): ?><li><span class="code"><?= e($a['action']) ?></span> <span class="small muted">by <?= e($a['name']) ?> · <?= e(local_time($a['created_at'], 'j M, H:i')) ?></span></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">No activity logged yet.</p><?php endif; ?></section>
</div>

</div>
