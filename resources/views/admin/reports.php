<?php
declare(strict_types=1);
?>
<section class="page-heading">
    <div>
        <p class="eyebrow">Business intelligence</p>
        <h1>Reports</h1>
        <p class="muted">Sales, payments, course completion, fulfilment and assessment performance.</p>
    </div>
    <nav class="report-export-links" aria-label="Export reports">
        <?php foreach (['sales' => 'Sales', 'payments' => 'Payments', 'enrollments' => 'Enrolments', 'assessments' => 'Assessments'] as $kind => $label): ?>
            <a class="button button-secondary" href="<?= e(url('/admin/reports') . '?' . http_build_query(['export' => $kind, 'from' => $from, 'to' => $to, 'course' => $courseId])) ?>"><?= e($label) ?> CSV</a>
        <?php endforeach; ?>
    </nav>
</section>
<form class="card filters" method="get" action="<?= e(url('/admin/reports')) ?>">
    <div class="form-grid">
        <label>From<input type="date" name="from" value="<?= e($from) ?>" required></label>
        <label>To<input type="date" name="to" value="<?= e($to) ?>" required></label>
        <label>Course<select name="course">
            <option value="">All courses</option>
            <?php foreach ($courses as $course): ?>
                <option value="<?= (int) $course['id'] ?>" <?= (int) $courseId === (int) $course['id'] ? 'selected' : '' ?>><?= e($course['title']) ?></option>
            <?php endforeach; ?>
        </select></label>
    </div>
    <div class="form-actions"><button class="button button-primary" type="submit">Apply filters</button></div>
</form>
<section class="card">
    <div class="section-heading"><div><h2>Sales by item</h2><p class="muted">Paid orders in the selected date range.</p></div></div>
    <?php if (!$d['sales']): ?>
        <p class="empty-state">No sales were recorded for this period.</p>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Item</th><th>Type</th><th>Access</th><th>Units</th><th>Revenue</th></tr></thead><tbody>
            <?php foreach ($d['sales'] as $row): ?>
                <tr><td><?= e($row['name']) ?></td><td><?= e(ucfirst((string) $row['kind'])) ?></td><td><?= e(ucfirst((string) ($row['access_type'] ?? 'standard'))) ?></td><td><?= (int) $row['units'] ?></td><td><?= e(money((int) $row['revenue'], (string) $row['currency'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="section-heading"><div><h2>Payment summary</h2><p class="muted">Provider status and settled value.</p></div></div>
    <?php if (!$d['payment_summary']): ?>
        <p class="empty-state">No payment activity was recorded for this period.</p>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Provider</th><th>Status</th><th>Transactions</th><th>Total</th></tr></thead><tbody>
            <?php foreach ($d['payment_summary'] as $row): ?>
                <tr><td><?= e(strtoupper((string) $row['provider'])) ?></td><td><?= status_badge((string) $row['status']) ?></td><td><?= (int) $row['n'] ?></td><td><?= e(money((int) $row['total'], (string) $row['currency'])) ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="section-heading"><div><h2>Course enrolments</h2><p class="muted">New enrolments and completed courses.</p></div></div>
    <?php if (!$d['enrollments']): ?>
        <p class="empty-state">No course enrolments were recorded for this period.</p>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Course</th><th>Enrolled</th><th>Completed</th></tr></thead><tbody>
            <?php foreach ($d['enrollments'] as $row): ?>
                <tr><td><?= e($row['title']) ?></td><td><?= (int) $row['enrolled'] ?></td><td><?= (int) $row['completed'] ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="section-heading"><div><h2>Fulfilment</h2><p class="muted">Shipment and delivery status.</p></div></div>
    <?php if (!$d['fulfilment']): ?>
        <p class="empty-state">No fulfilment activity was recorded for this period.</p>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Status</th><th>Shipments</th></tr></thead><tbody>
            <?php foreach ($d['fulfilment'] as $row): ?>
                <tr><td><?= status_badge((string) $row['status']) ?></td><td><?= (int) $row['n'] ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="section-heading"><div><h2>Assessment performance</h2><p class="muted">Graded attempts during the selected period.</p></div></div>
    <?php if (!$d['assessments']): ?>
        <p class="empty-state">No graded assessment attempts were recorded for this period.</p>
    <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Assessment</th><th>Attempts</th><th>Average score</th><th>Passes</th></tr></thead><tbody>
            <?php foreach ($d['assessments'] as $row): ?>
                <tr><td><?= e($row['title']) ?></td><td><?= (int) $row['attempts'] ?></td><td><?= $row['avg_score'] === null ? '—' : e(number_format((float) $row['avg_score'], 1) . '%') ?></td><td><?= (int) $row['passes'] ?></td></tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php endif; ?>
</section>