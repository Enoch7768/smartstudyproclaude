<?php
$res = (new \App\Services\ProductService())->catalogue(['type' => ($c['kind'] ?? 'any') === 'any' ? '' : $c['kind']], 1, max(1, min(12, (int) ($c['count'] ?? 3))));
?>
<section class="section alt"><div class="container">
  <div class="row between section-head" style="max-width:none">
    <div><?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?><?php if (!empty($c['intro'])): ?><p><?= e($c['intro']) ?></p><?php endif; ?></div>
    <a class="btn" href="/products">All products <?= icon('arrow') ?></a>
  </div>
  <?php if ($res['items']): ?>
    <div class="grid cols-3"><?php foreach ($res['items'] as $p) { component('product-card', ['p' => $p]); } ?></div>
  <?php else: ?>
    <?php component('empty', ['title' => 'Products are coming soon', 'text' => 'Study resources will appear here once they are published.', 'icon' => 'package']); ?>
  <?php endif; ?>
</div></section>
