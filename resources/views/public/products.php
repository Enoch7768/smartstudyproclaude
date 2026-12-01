<?php $hasFilters = !empty($filters['q']) || !empty($filters['type']) || !empty($filters['category']) || (($filters['sort'] ?? 'newest') !== 'newest'); ?>
<section class="section tight ssp-page-title ssp-catalogue-heading"><div class="container">
  <span class="eyebrow">The study shop</span>
  <h1 style="margin:0">Resources for your next step</h1>
  <p class="muted" style="margin:.65rem 0 0;max-width:60ch">Find digital books and guides to read or download, plus physical study materials delivered to you.</p>
  <div class="ssp-catalogue-path"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Study resources</span></div>
</div></section>
<section class="section tight ssp-course-catalogue ssp-product-catalogue"><div class="container">
  <form class="filters ssp-catalogue-filters" method="get" action="/products" role="search">
    <div class="ssp-filter-intro"><span class="eyebrow">Resource finder</span><h2>Find the right study resource</h2><p>Choose the kind of resource you need.</p></div>
    <div class="ssp-filter-fields">
      <div class="field"><label for="q">Search resources</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, topic or category"></div>
      <div class="field"><label for="type">Resource type</label><select id="type" name="type"><option value="">All types</option><option value="digital"<?= $filters['type'] === 'digital' ? ' selected' : '' ?>>Digital</option><option value="physical"<?= $filters['type'] === 'physical' ? ' selected' : '' ?>>Physical</option></select></div>
      <div class="field"><label for="category">Category</label><select id="category" name="category"><option value="">All categories</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="ssp-filter-actions"><button class="btn btn-primary" type="submit" data-no-loading>Find resources <?= icon('arrow') ?></button><?php if ($hasFilters): ?><a class="ssp-clear-filters" href="/products">Clear filters</a><?php endif; ?></div>
  </form>
  <div class="ssp-results-bar"><p class="muted small" aria-live="polite"><strong><?= (int) $res['total'] ?></strong> product<?= $res['total'] === 1 ? '' : 's' ?> found</p><span class="ssp-results-note">Access options and delivery details are shown on each product.</span></div>
  <?php if ($res['items']): ?>
    <div class="grid cols-3 ssp-course-grid ssp-product-grid"><?php foreach ($res['items'] as $p) { component('product-card', ['p' => $p]); } ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/products') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'No products match your search', 'text' => 'Try a different search or clear the filters.', 'icon' => 'package', 'action_url' => '/products', 'action_label' => 'Clear filters']); ?>
  <?php endif; ?>
</div></section>
