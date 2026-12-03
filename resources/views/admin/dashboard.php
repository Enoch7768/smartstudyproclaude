<?php $sumMoney = fn (array $rows) => $rows ? implode(' · ', array_map(fn ($x) => money((int) $x['total'], $x['currency']), $rows)) : 'None yet'; ?>
<div class="ssp-admin-dashboard">
<header class="ssp-admin-command-head">
  <div><span class="ssp-admin-kicker">SMARTSTUDYPRO / OPERATIONS</span><h1>Good work starts here.</h1><p>One clear view of the learning business, from enrolment to fulfilment.</p></div>
  <span class="ssp-admin-live-note"><i></i> Live database figures</span>
</header>
<?php if ($m['errors_24h'] > 0 && auth()->isDeveloper()): ?><div class="ssp-admin-system-alert"><?= icon('alert') ?><div><strong><?= (int) $m['errors_24h'] ?> system error(s) recorded in the last 24 hours.</strong> <a href="/admin/diagnostics?level=error">Review diagnostics <?= icon('arrow') ?></a></div></div><?php endif; ?>
<?php if ($m['pending_payments'] || $m['pending_reimbursements'] || $m['awaiting_fulfilment']): ?>
<section class="ssp-admin-attention" aria-labelledby="attention-title"><div class="ssp-admin-section-label"><span id="attention-title">Needs your attention</span><span>OPEN ITEMS</span></div>
  <?php if ($m['pending_payments']): ?><a href="/admin/payments?status=pending"><strong><?= (int) $m['pending_payments'] ?></strong><span>Payments awaiting review</span><?= icon('arrow') ?></a><?php endif; ?>
  <?php if ($m['awaiting_fulfilment']): ?><a href="/admin/orders?status=processing"><strong><?= (int) $m['awaiting_fulfilment'] ?></strong><span>Orders ready for fulfilment</span><?= icon('arrow') ?></a><?php endif; ?>
  <?php if ($m['pending_reimbursements']): ?><a href="/admin/reimbursements?status=pending"><strong><?= (int) $m['pending_reimbursements'] ?></strong><span>Reimbursement requests</span><?= icon('arrow') ?></a><?php endif; ?>
</section>
<?php endif; ?>
<section class="ssp-admin-overview" aria-label="Business overview">
  <div class="ssp-admin-section-label"><span>THE BUSINESS AT A GLANCE</span><span>LAST 30 DAYS WHERE NOTED</span></div>
  <div class="ssp-admin-ledger">
    <div><span>Students</span><strong><?= number_format($m['users']) ?></strong><small><?= number_format($m['active_students']) ?> active in 30 days</small></div>
    <div><span>Enrolments</span><strong><?= number_format($m['enrollments']) ?></strong><small>+<?= number_format($m['enrollments_30d']) ?> in 30 days</small></div>
    <div><span>Revenue</span><strong class="ssp-admin-revenue"><?= e($sumMoney($m['revenue_30d'])) ?></strong><small><?= number_format($m['orders_30d']) ?> paid orders</small></div>
    <div><span>Published learning</span><strong><?= (int) $m['courses_published'] ?></strong><small><?= (int) $m['courses_total'] ?> courses · <?= (int) $m['products_published'] ?> products live</small></div>
  </div>
</section>
<nav class="ssp-admin-workbench" aria-label="Common administration tasks">
  <a href="/admin/courses"><span>01</span><strong>Manage courses</strong><?= icon('arrow') ?></a>
  <a href="/admin/products"><span>02</span><strong>Study resources</strong><?= icon('arrow') ?></a>
  <a href="/admin/orders"><span>03</span><strong>Orders & fulfilment</strong><?= icon('arrow') ?></a>
  <a href="/admin/pages"><span>04</span><strong>Edit website</strong><?= icon('arrow') ?></a>
</nav>
<div class="ssp-admin-operations">
  <section class="ssp-admin-operation ssp-admin-orders"><header><div><span class="ssp-admin-section-label">COMMERCE</span><h2>Recent orders</h2></div><a href="/admin/orders">All orders <?= icon('arrow') ?></a></header>
    <?php if ($m['recent_orders']): ?><div class="table-wrap"><table class="table"><tbody><?php foreach ($m['recent_orders'] as $o): ?><tr><td><a href="/admin/orders/<?= e($o['public_id']) ?>"><strong><?= e($o['order_number']) ?></strong></a><small><?= e($o['name']) ?></small></td><td><?= status_badge($o['status']) ?></td><td class="num"><?= e(money((int) $o['total_minor'], $o['currency'])) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><p class="ssp-admin-empty">No orders have been placed yet.</p><?php endif; ?>
  </section>
  <section class="ssp-admin-operation ssp-admin-sessions"><header><div><span class="ssp-admin-section-label">TEACHING</span><h2>Coming up</h2></div><a href="/admin/sessions">Session calendar <?= icon('arrow') ?></a></header>
    <?php if ($m['upcoming_sessions']): ?><ol class="ssp-admin-session-list"><?php foreach ($m['upcoming_sessions'] as $s): ?><li><a href="/admin/sessions/<?= (int) $s['id'] ?>"><strong><?= e($s['title']) ?></strong><span><?= e($s['course_title']) ?></span><time><?= e(local_time($s['starts_at'], 'D j M, H:i')) ?></time></a></li><?php endforeach; ?></ol>
    <?php else: ?><p class="ssp-admin-empty">Nothing is scheduled at the moment.</p><?php endif; ?>
  </section>
  <section class="ssp-admin-operation"><header><div><span class="ssp-admin-section-label">INVENTORY</span><h2>Running low</h2></div><a href="/admin/products">View products <?= icon('arrow') ?></a></header>
    <?php if ($m['low_stock']): ?><ul class="ssp-admin-stock-list"><?php foreach ($m['low_stock'] as $s): ?><li><span><?= e($s['name']) ?></span><strong><?= (int) $s['free'] ?> left</strong></li><?php endforeach; ?></ul>
    <?php else: ?><p class="ssp-admin-empty">No products are below their stock threshold.</p><?php endif; ?>
  </section>
  <section class="ssp-admin-operation"><header><div><span class="ssp-admin-section-label">ACCOUNTABILITY</span><h2>Recent activity</h2></div></header>
    <?php if ($m['recent_audit']): ?><ol class="ssp-admin-audit-list"><?php foreach ($m['recent_audit'] as $a): ?><li><span class="code"><?= e($a['action']) ?></span><span><?= e($a['name']) ?></span><time><?= e(local_time($a['created_at'], 'j M, H:i')) ?></time></li><?php endforeach; ?></ol>
    <?php else: ?><p class="ssp-admin-empty">No activity has been logged yet.</p><?php endif; ?>
  </section>
</div>
</div>