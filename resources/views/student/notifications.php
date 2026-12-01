<div class="page-head"><h1>Notifications</h1><?php if ($items): ?><form method="post" action="/dashboard/notifications/read-all"><?= csrf_field() ?><button class="btn btn-sm" type="submit" data-no-loading>Mark all as read</button></form><?php endif; ?></div>
<?php if (!$items): ?><?php component('empty', ['title' => 'You are all caught up', 'text' => 'Updates about payments, sessions and certificates will appear here.', 'icon' => 'bell']); ?>
<?php else: ?><div class="stack"><?php foreach ($items as $n): ?>
  <a class="card card-hover" style="display:block;text-decoration:none;color:inherit;<?= $n['read_at'] ? '' : 'border-left:5px solid var(--accent)' ?>" href="/dashboard/notifications/<?= (int) $n['id'] ?>/open"><div class="row between"><strong><?= e($n['title']) ?></strong><span class="small muted"><?= e(local_time($n['created_at'], 'j M, H:i')) ?></span></div><p class="small muted" style="margin:.25rem 0 0"><?= e($n['message']) ?></p></a>
<?php endforeach; ?></div><?php endif; ?>
