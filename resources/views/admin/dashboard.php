<?php $sumMoney = fn (array $rows) => $rows ? implode(' · ', array_map(fn ($x) => money((int) $x['total'], $x['currency']), $rows)) : 'None yet'; ?>
<div class="ssp-admin-dashboard ssp-console-dashboard">
  <header class="ssp-console-head">
    <div>
      <div class="ssp-console-kicker">
        <span class="ssp-console-dot" aria-hidden="true"></span>
        <span>OPERATIONS CONSOLE</span>
        <span class="ssp-console-sep">/</span>
        <span>OVERVIEW</span>
      </div>
      <h1>Platform Overview</h1>
      <p>Real-time telemetry across courses, commerce, fulfilment, and learner activity.</p>
    </div>
    <div class="ssp-console-head-actions">
      <a class="btn btn-sm" href="/admin/reports"><?= icon('chart') ?> Reports</a>
      <a class="btn btn-sm" href="/admin/products/new">+ New product</a>
      <a class="btn btn-sm btn-primary" href="/admin/courses/new">+ New course</a>
    </div>
  </header>

  <?php if ($m['errors_24h'] > 0 && auth()->isDeveloper()): ?>
    <div class="ssp-admin-system-alert">
      <?= icon('alert') ?>
      <div>
        <strong><?= (int) $m['errors_24h'] ?> system error(s) recorded in the last 24 hours.</strong>
        <a href="/admin/diagnostics?level=error">Review diagnostics <?= icon('arrow') ?></a>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($m['pending_payments'] || $m['pending_reimbursements'] || $m['awaiting_fulfilment']): ?>
    <section class="ssp-console-incidents" aria-labelledby="attention-title">
      <div class="ssp-console-section-bar">
        <span id="attention-title">ACTION REQUIRED</span>
        <span>OPEN QUEUES</span>
      </div>
      <div class="ssp-console-incident-grid">
        <?php if ($m['pending_payments']): ?>
          <a class="ssp-console-incident" href="/admin/payments?status=pending">
            <span class="ssp-console-incident-label">Payments awaiting review</span>
            <strong class="ssp-console-num"><?= (int) $m['pending_payments'] ?></strong>
            <span class="ssp-console-incident-cta">Inspect queue <?= icon('arrow') ?></span>
          </a>
        <?php endif; ?>
        <?php if ($m['awaiting_fulfilment']): ?>
          <a class="ssp-console-incident" href="/admin/orders?status=processing">
            <span class="ssp-console-incident-label">Orders ready for fulfilment</span>
            <strong class="ssp-console-num"><?= (int) $m['awaiting_fulfilment'] ?></strong>
            <span class="ssp-console-incident-cta">Dispatch orders <?= icon('arrow') ?></span>
          </a>
        <?php endif; ?>
        <?php if ($m['pending_reimbursements']): ?>
          <a class="ssp-console-incident" href="/admin/reimbursements?status=pending">
            <span class="ssp-console-incident-label">Reimbursement requests</span>
            <strong class="ssp-console-num"><?= (int) $m['pending_reimbursements'] ?></strong>
            <span class="ssp-console-incident-cta">Review requests <?= icon('arrow') ?></span>
          </a>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="ssp-console-metrics" aria-label="Business overview">
    <div class="ssp-console-section-bar">
      <span>KEY METRICS</span>
      <span>30-DAY WINDOW</span>
    </div>
    <div class="ssp-console-kpi-grid">
      <article class="ssp-console-kpi">
        <div class="ssp-console-kpi-top">
          <span>Students</span>
          <svg class="ssp-console-spark" viewBox="0 0 64 20" aria-hidden="true"><polyline fill="none" stroke="currentColor" stroke-width="1.75" points="2,16 14,13 26,14 38,8 50,10 62,4"/></svg>
        </div>
        <strong class="ssp-console-num"><?= number_format($m['users']) ?></strong>
        <small><?= number_format($m['active_students']) ?> active in 30 days</small>
      </article>
      <article class="ssp-console-kpi">
        <div class="ssp-console-kpi-top">
          <span>Enrolments</span>
          <svg class="ssp-console-spark" viewBox="0 0 64 20" aria-hidden="true"><polyline fill="none" stroke="currentColor" stroke-width="1.75" points="2,17 14,15 26,11 38,12 50,6 62,3"/></svg>
        </div>
        <strong class="ssp-console-num"><?= number_format($m['enrollments']) ?></strong>
        <small>+<?= number_format($m['enrollments_30d']) ?> in 30 days</small>
      </article>
      <article class="ssp-console-kpi">
        <div class="ssp-console-kpi-top">
          <span>Revenue (30d)</span>
          <svg class="ssp-console-spark" viewBox="0 0 64 20" aria-hidden="true"><polyline fill="none" stroke="currentColor" stroke-width="1.75" points="2,15 14,12 26,13 38,7 50,8 62,2"/></svg>
        </div>
        <strong class="ssp-console-num ssp-admin-revenue"><?= e($sumMoney($m['revenue_30d'])) ?></strong>
        <small><?= number_format($m['orders_30d']) ?> paid orders</small>
      </article>
      <article class="ssp-console-kpi">
        <div class="ssp-console-kpi-top">
          <span>Published Catalog</span>
          <svg class="ssp-console-spark" viewBox="0 0 64 20" aria-hidden="true"><rect x="4" y="10" width="8" height="8" rx="1" fill="currentColor" opacity=".45"/><rect x="18" y="7" width="8" height="11" rx="1" fill="currentColor" opacity=".65"/><rect x="32" y="5" width="8" height="13" rx="1" fill="currentColor" opacity=".8"/><rect x="46" y="2" width="8" height="16" rx="1" fill="currentColor"/></svg>
        </div>
        <strong class="ssp-console-num"><?= (int) $m['courses_published'] ?></strong>
        <small><?= (int) $m['courses_total'] ?> courses · <?= (int) $m['products_published'] ?> products live</small>
      </article>
    </div>
  </section>

  <div class="ssp-console-panels">
    <section class="ssp-console-panel">
      <header class="ssp-console-panel-head">
        <div>
          <span class="ssp-console-panel-kicker">COMMERCE</span>
          <h2>Recent orders</h2>
        </div>
        <a class="btn btn-sm" href="/admin/orders">All orders <?= icon('arrow') ?></a>
      </header>
      <div class="ssp-console-panel-body">
        <?php if ($m['recent_orders']): ?>
          <div class="table-wrap">
            <table class="table">
              <tbody>
                <?php foreach ($m['recent_orders'] as $o): ?>
                  <tr>
                    <td>
                      <a href="/admin/orders/<?= e($o['public_id']) ?>"><strong class="ssp-console-mono"><?= e($o['order_number']) ?></strong></a>
                      <div class="small muted"><?= e($o['name']) ?></div>
                    </td>
                    <td><?= status_badge($o['status']) ?></td>
                    <td class="num ssp-console-mono"><?= e(money((int) $o['total_minor'], $o['currency'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="ssp-admin-empty">No orders have been placed yet.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="ssp-console-panel">
      <header class="ssp-console-panel-head">
        <div>
          <span class="ssp-console-panel-kicker">TEACHING</span>
          <h2>Upcoming live sessions</h2>
        </div>
        <a class="btn btn-sm" href="/admin/sessions">Calendar <?= icon('arrow') ?></a>
      </header>
      <div class="ssp-console-panel-body">
        <?php if ($m['upcoming_sessions']): ?>
          <ol class="ssp-console-list">
            <?php foreach ($m['upcoming_sessions'] as $s): ?>
              <li>
                <a href="/admin/sessions/<?= (int) $s['id'] ?>">
                  <div>
                    <strong><?= e($s['title']) ?></strong>
                    <span class="small muted"><?= e($s['course_title']) ?></span>
                  </div>
                  <time class="ssp-console-mono"><?= e(local_time($s['starts_at'], 'D j M, H:i')) ?></time>
                </a>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php else: ?>
          <p class="ssp-admin-empty">Nothing is scheduled at the moment.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="ssp-console-panel">
      <header class="ssp-console-panel-head">
        <div>
          <span class="ssp-console-panel-kicker">INVENTORY</span>
          <h2>Low stock alerts</h2>
        </div>
        <a class="btn btn-sm" href="/admin/products">Products <?= icon('arrow') ?></a>
      </header>
      <div class="ssp-console-panel-body">
        <?php if ($m['low_stock']): ?>
          <ul class="ssp-console-list">
            <?php foreach ($m['low_stock'] as $s): ?>
              <li class="ssp-console-list-row">
                <span><?= e($s['name']) ?></span>
                <strong class="ssp-console-mono"><?= (int) $s['free'] ?> left</strong>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="ssp-admin-empty">No products are below their stock threshold.</p>
        <?php endif; ?>
      </div>
    </section>

    <section class="ssp-console-panel">
      <header class="ssp-console-panel-head">
        <div>
          <span class="ssp-console-panel-kicker">AUDIT LOG</span>
          <h2>Recent activity</h2>
        </div>
      </header>
      <div class="ssp-console-panel-body">
        <?php if ($m['recent_audit']): ?>
          <ol class="ssp-console-list">
            <?php foreach ($m['recent_audit'] as $a): ?>
              <li class="ssp-console-list-row">
                <div>
                  <span class="code"><?= e($a['action']) ?></span>
                  <span class="small muted"><?= e($a['name']) ?></span>
                </div>
                <time class="ssp-console-mono small muted"><?= e(local_time($a['created_at'], 'j M, H:i')) ?></time>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php else: ?>
          <p class="ssp-admin-empty">No activity has been logged yet.</p>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>
