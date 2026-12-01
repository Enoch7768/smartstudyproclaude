<?php $qs = http_build_query(['from' => $from, 'to' => $to, 'course' => $courseId]); ?>
<div class="page-head ssp-admin-page-head"><div><span class="ssp-admin-kicker">PERFORMANCE</span><h1>Reports</h1><p class="small muted">Review sales, learning activity and payment outcomes across a selected period.</p></div></div>
<form class="row card" method="get" action="/admin/reports" style="align-items:flex-end;margin-bottom:1.5rem">
  <div class="field" style="margin:0"><label for="from">From</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="field" style="margin:0"><label for="to">To</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="field" style="margin:0"><label for="course">Course</label><select id="course" name="course"><option value="">All courses</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $courseId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
  <button class="btn btn-primary" type="submit" data-no-loading>Apply</button></form>
<?php
$section = function (string $title, string $export, array $rows, callable $render, array $head) use ($qs) { ?>
<section style="margin-bottom:2rem"><div class="row between"><h2 style="font-size:1.25rem"><?= e($title) ?></h2><?php if ($rows): ?><a class="btn btn-sm" href="/admin/reports?<?= e($qs) ?>&export=<?= e($export) ?>">Export CSV</a><?php endif; ?></div>
<?php if ($rows): ?><div class="table-wrap"><table class="table"><thead><tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($rows as $r) { echo '<tr>' . $render($r) . '</tr>'; } ?></tbody></table></div>
<?php else: ?><p class="muted">No data for this period.</p><?php endif; ?></section>
<?php };
$section('Sales by item', 'sales', $d['sales'], fn ($r) => '<td>' . e($r['name']) . '<br><span class="small muted">' . e($r['kind'] . ($r['access_type'] ? ' · ' . $r['access_type'] : '')) . '</span></td><td class="num">' . (int) $r['units'] . '</td><td class="num">' . e(money((int) $r['revenue'], $r['currency'])) . '</td>', ['Item', 'Units', 'Revenue']);
$section('Enrolments and completions', 'enrollments', $d['enrollments'], fn ($r) => '<td>' . e($r['title']) . '</td><td class="num">' . (int) $r['enrolled'] . '</td><td class="num">' . (int) $r['completed'] . '</td>', ['Course', 'Enrolled', 'Completed']);
$section('Payments by provider and status', 'payments', $d['payment_summary'], fn ($r) => '<td>' . e(strtoupper($r['provider'])) . '</td><td>' . status_badge($r['status']) . '</td><td class="num">' . (int) $r['n'] . '</td><td class="num">' . e(money((int) $r['total'], $r['currency'])) . '</td>', ['Provider', 'Status', 'Count', 'Total']);
$section('Assessment results', 'assessments', $d['assessments'], fn ($r) => '<td>' . e($r['title']) . '</td><td class="num">' . (int) $r['attempts'] . '</td><td class="num">' . ($r['avg_score'] === null ? '—' : e($r['avg_score']) . '%') . '</td><td class="num">' . (int) $r['passes'] . '</td>', ['Assessment', 'Graded attempts', 'Average score', 'Passes']);
?>
<?php if ($d['fulfilment']): ?><h2 style="font-size:1.25rem">Fulfilment</h2><div class="row"><?php foreach ($d['fulfilment'] as $f): ?><span><?= status_badge($f['status']) ?> <strong><?= (int) $f['n'] ?></strong></span><?php endforeach; ?></div><?php endif; ?>
