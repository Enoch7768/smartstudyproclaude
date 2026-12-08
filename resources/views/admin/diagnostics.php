<div class="page-head"><h1>Diagnostics</h1><div class="actions"><a class="btn btn-sm" href="/admin/diagnostics/export">Download safe export</a><span class="admin-tag">DEVELOPER</span></div></div>
<div class="alert alert-info"><?= icon('shield') ?><div>This area is restricted to developer accounts. Secrets, passwords, tokens and card data are never shown or logged. Request summaries contain route templates, status, timing and content type only; query strings, headers, request bodies and response bodies are not stored.</div></div>
<h2 style="font-size:1.25rem">Health checks</h2>
<div class="table-wrap" style="margin-bottom:2rem"><table class="table"><tbody><?php foreach ($checks as $c): ?><tr><td><?= $c['ok'] ? status_badge('successful') : status_badge('failed') ?></td><td><?= e($c['name']) ?></td><td class="small muted"><?= e($c['detail']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="grid cols-2" style="margin-bottom:2rem">
  <div class="card"><h3>Environment</h3><dl class="kv"><?php foreach ($env as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e((string) $v) ?></dd><?php endforeach; ?></dl></div>
  <div class="card"><h3>Payment and AI signals</h3><?php if ($failedPayments): ?><ul style="list-style:none;padding:0;margin:0 0 1rem" class="stack"><?php foreach ($failedPayments as $p): ?><li class="small"><?= status_badge($p['status']) ?> <?= e($p['order_number']) ?> · <?= e($p['provider']) ?> · <?= e((string) $p['failure_reason']) ?></li><?php endforeach; ?></ul><?php else: ?><p class="muted small">No failed or pending payments.</p><?php endif; ?><p class="small">AI provider errors in 24h: <strong><?= (int) $aiErrors ?></strong></p>
    <hr>
    <h4>Email outbox</h4>
    <p class="small">Queued/retry: <strong><?= (int) $outboxCounts['pending'] ?></strong> · Processing: <strong><?= (int) $outboxCounts['processing'] ?></strong> · Terminal failures: <strong><?= (int) $outboxCounts['failed'] ?></strong></p>
    <?php if ($failedOutbox): ?><h4>Failed transactional emails</h4>
    <ul class="stack" style="list-style:none;padding:0;margin:.5rem 0 1rem">
      <?php foreach ($failedOutbox as $mail): ?><li class="small row between"><span>#<?= (int) $mail['id'] ?> · <?= e($mail['subject']) ?> · <?= (int) $mail['attempts'] ?> attempts</span><form method="post" action="/admin/diagnostics/outbox/<?= (int) $mail['id'] ?>/retry"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Retry</button></form></li><?php endforeach; ?>
    </ul><?php endif; ?>
    <h4>Latest backup set</h4>
    <p class="small"><strong><?= e($latestBackup) ?></strong></p>
    <h4>Payment reconciliation</h4>
    <p class="small">Pending PayPal/DPO older than 5 minutes: <strong><?= (int) $stalePaymentCount ?></strong> · Recorded provider errors: <strong><?= (int) $reconciliationErrors ?></strong></p>
  </div>
</div>
<h2 style="font-size:1.25rem">Slow and failed requests</h2>
<p class="small muted">Only requests that failed or took at least 750 ms are retained. Routes are recorded as templates; no query values or request/response bodies are captured.</p>
<?php if (!$requestSummaries): ?><p class="muted">No slow or failed requests have been recorded.</p><?php else: ?>
<div class="table-wrap" style="margin-bottom:2rem"><table class="table"><thead><tr><th>Request</th><th>Route</th><th>Response</th><th>Duration</th><th>When</th></tr></thead><tbody>
<?php foreach ($requestSummaries as $summary): ?><tr><td><span class="code"><?= e($summary['request_id']) ?></span><div class="small muted"><?= e($summary['method']) ?> · <?= e($summary['content_type']) ?></div></td><td class="code"><?= e($summary['route']) ?></td><td><?= (int) $summary['response_status'] ?></td><td><?= number_format((int) $summary['duration_ms']) ?> ms</td><td class="small muted"><?= e(local_time($summary['created_at'], 'j M, H:i:s')) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<h2 style="font-size:1.25rem">System log</h2>
<form class="row" method="get" action="/admin/diagnostics" style="margin-bottom:1rem;align-items:flex-end"><div class="field" style="margin:0"><label for="ref">Support reference</label><input id="ref" name="ref" value="<?= e($ref) ?>" placeholder="SSP-XXXXXXXX"></div><div class="field" style="margin:0"><label for="lv">Level</label><select id="lv" name="level"><option value="">All</option><option<?= $level === 'error' ? ' selected' : '' ?>>error</option><option<?= $level === 'warning' ? ' selected' : '' ?>>warning</option></select></div><button class="btn" type="submit" data-no-loading>Search</button></form>
<?php if (!$logs): ?><p class="muted">No log entries match.</p><?php endif; ?>
<?php foreach ($logs as $l): ?>
<div class="card" style="margin-bottom:.75rem"><div class="row between"><div><?= status_badge($l['level']) ?> <strong><?= e($l['category']) ?></strong><?php if ($l['support_reference']): ?> <span class="code"><?= e($l['support_reference']) ?></span><?php endif; ?></div><span class="small muted"><?= e(local_time($l['created_at'], 'j M Y, H:i:s')) ?></span></div>
<p style="margin:.5rem 0"><?= e($l['message']) ?></p>
<?php if (!empty($l['ctx']['probable_cause'])): ?><p class="small"><strong>Probable cause:</strong> <?= e($l['ctx']['probable_cause']) ?></p><?php endif; ?>
<?php if ($l['ctx']): ?><details><summary class="small">Context (redacted)</summary><pre class="log"><?= e(json_encode($l['ctx'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre></details><?php endif; ?></div>
<?php endforeach; ?>
