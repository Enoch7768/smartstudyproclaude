<div class="page-head"><h1>My library</h1><a class="btn" href="/products">Browse products</a></div>
<?php if (!$items): ?><?php component('empty', ['title' => 'Your library is empty', 'text' => 'Digital products you buy appear here to read online or download.', 'icon' => 'file', 'action_url' => '/products', 'action_label' => 'Browse products']); ?>
<?php else: ?><div class="grid cols-3"><?php foreach ($items as $i): ?>
  <article class="card flat">
    <?= cover_html($i['cover_public_id'], $i['pid'] + 1000, $i['name']) ?>
    <div class="card-body">
      <h3 class="card-title"><?= e($i['name']) ?></h3>
      <span class="badge badge-primary"><?= $i['access_type'] === 'read' ? 'Read online' : 'Download' ?></span>
      <div class="actions" style="margin-top:.5rem">
        <?php if ($i['access_type'] === 'read'): ?><a class="btn btn-primary btn-sm" href="/dashboard/library/<?= e($i['slug']) ?>/read"><?= icon('book') ?> Read</a>
        <?php else: foreach ($i['files'] as $f): ?><a class="btn btn-primary btn-sm" href="/dashboard/library/<?= e($i['slug']) ?>/download/<?= (int) $f['id'] ?>"><?= icon('download') ?> <?= e(\App\Support\Str::excerpt($f['original_name'], 28)) ?></a><?php endforeach; endif; ?>
      </div>
    </div>
  </article>
<?php endforeach; ?></div><?php endif; ?>
