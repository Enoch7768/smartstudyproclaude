<div class="page-head"><h1>My library</h1><a class="btn" href="/products">Browse products</a></div>
<?php if (!$items): ?><?php component('empty', ['title' => 'Your library is empty', 'text' => 'Digital products you buy appear here to read securely in your browser.', 'icon' => 'file', 'action_url' => '/products', 'action_label' => 'Browse products']); ?>
<?php else: ?><div class="grid cols-3 ssp-student-product-grid"><?php foreach ($items as $i): ?>
  <article class="card flat card-hover ssp-student-product-card">
    <?= cover_html($i['cover_public_id'], $i['pid'] + 1000, $i['name']) ?>
    <div class="card-body">
      <h3 class="card-title"><?= e($i['name']) ?></h3>
      <span class="badge badge-primary">Read online</span>
      <div class="actions" style="margin-top:.5rem">
        <a class="btn btn-primary btn-sm" href="/dashboard/library/<?= e($i['slug']) ?>/read"><?= icon('book') ?> Open viewer</a>
      </div>
    </div>
  </article>
<?php endforeach; ?></div><?php endif; ?>
