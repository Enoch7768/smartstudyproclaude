<header class="ssp-admin-index-head"><div><span class="ssp-admin-kicker">SITE / INBOX</span><h1>Form submissions</h1><p>Responses collected from forms published across your SmartStudyPro pages.</p></div><span class="tag"><?= count($submissions) ?> recent</span></header>
<?php if (!$submissions): ?>
  <?php component('empty', ['title' => 'No responses yet', 'text' => 'When someone submits a published website form, their response will appear here.', 'icon' => 'inbox']); ?>
<?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Page</th><th>Response</th><th>Received</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
  <?php foreach ($submissions as $submission): ?>
    <tr>
      <td><strong><?= e($submission['page_title']) ?></strong><div class="muted small">/<?= e($submission['page_slug']) ?></div></td>
      <td><div class="ssp-form-submission-preview"><?php foreach (array_slice($submission['fields'], 0, 3, true) as $field): ?><span><strong><?= e($field['label'] ?? 'Response') ?>:</strong> <?= e(is_bool($field['value'] ?? null) ? (($field['value'] ?? false) ? 'Yes' : 'No') : \App\Support\Str::excerpt((string) ($field['value'] ?? ''), 90)) ?></span><?php endforeach; ?></div></td>
      <td><?= e(local_time($submission['created_at'], 'D j M Y, H:i')) ?></td>
      <td><?= !empty($submission['read_at']) ? '<span class="tag">Read</span>' : '<span class="badge badge-warning">New</span>' ?></td>
      <td class="text-right"><div class="row gap-sm justify-end"><?php if (empty($submission['read_at'])): ?><form method="post" action="/admin/form-submissions/<?= (int) $submission['id'] ?>/read"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Mark read</button></form><?php endif; ?><form method="post" action="/admin/form-submissions/<?= (int) $submission['id'] ?>/delete" data-confirm="Delete this response permanently?"><?= csrf_field() ?><button class="btn btn-sm danger" type="submit">Delete</button></form></div></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>