<section class="section tight page-banner ssp-page-title"><div class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page"><?= e($collection['name']) ?></li></ol></nav>
  <p class="eyebrow">COLLECTION</p><h1><?= e($collection['name']) ?></h1>
  <?php if ($collection['description'] !== ''): ?><p class="lead muted read"><?= e($collection['description']) ?></p><?php endif; ?>
</div></section>
<section class="section"><div class="container">
  <?php if (!$collection['entries']): ?><p class="muted">There is nothing published here yet.</p>
  <?php else: ?><div class="grid grid-3"><?php foreach ($collection['entries'] as $item): ?><article class="card ssp-collection-card"><h2><a href="/collections/<?= e($collection['slug']) ?>/<?= e($item['slug']) ?>"><?= e($item['title']) ?></a></h2><?php if ($item['summary'] !== ''): ?><p><?= e($item['summary']) ?></p><?php endif; ?><a class="btn btn-sm" href="/collections/<?= e($collection['slug']) ?>/<?= e($item['slug']) ?>">Read more <?= icon('arrow') ?></a></article><?php endforeach; ?></div><?php endif; ?>
</div></section>