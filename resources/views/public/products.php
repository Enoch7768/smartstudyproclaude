<?php $hasFilters = !empty($filters['q']) || !empty($filters['type']) || !empty($filters['category']) || (($filters['sort'] ?? 'newest') !== 'newest'); ?>
<section class="page-banner ssp-page-title ssp-page-title-center ssp-product-index-heading"><div class="container">
  <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page">Products</li></ol></nav>
  <h1 data-storefront-copy="catalogue_heading"><?= e($storefrontCopy['catalogue_heading']) ?></h1>
  <p data-storefront-copy="catalogue_intro"><?= e($storefrontCopy['catalogue_intro']) ?></p>
</div></section>
<section class="section tight ssp-course-catalogue ssp-product-catalogue"><div class="container">
  <div class="ssp-catalogue-layout">
  <?php foreach ($catalogueLayout as $index => $section): if (!$section['visible']) continue; ?>
    <div class="ssp-catalogue-layout-section" data-storefront-section="<?= e($section['id']) ?>" style="order:<?= (int) $index ?>">
    <?php if ($section['id'] === 'filters'): ?>
      <form class="filters ssp-catalogue-filters" method="get" action="/products" role="search">
        <div class="ssp-filter-fields">
          <div class="field"><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, topic or keyword"></div>
          <div class="field"><label for="type">Format</label><select id="type" name="type"><option value="">Every format</option><option value="digital"<?= $filters['type'] === 'digital' ? ' selected' : '' ?>>Digital — read or download</option><option value="physical"<?= $filters['type'] === 'physical' ? ' selected' : '' ?>>Physical — delivered</option></select></div>
          <div class="field"><label for="category">Subject</label><select id="category" name="category"><option value="">All subjects</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="sort">Order</label><select id="sort" name="sort"><?php foreach (['newest' => 'Recently added', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="ssp-filter-actions"><button class="btn btn-primary" type="submit" data-no-loading>Search resources</button><?php if ($hasFilters): ?><a class="ssp-clear-filters" href="/products">Reset search</a><?php endif; ?></div>
      </form>
    <?php elseif ($section['id'] === 'results'): ?>
      <div class="ssp-results-bar"><p class="muted small" aria-live="polite"><strong><?= (int) $res['total'] ?></strong> resource<?= $res['total'] === 1 ? '' : 's' ?> found</p></div>
      <?php if ($res['items']): ?><div class="grid cols-3"><?php foreach ($res['items'] as $p) { component('product-card', ['p' => $p]); } ?></div><?= pagination_html($res['page'], $res['pages'], $filters, '/products') ?>
      <?php else: ?><?php component('empty', ['title' => 'No resources found here', 'text' => 'Try another search or broaden your filters.', 'icon' => 'package', 'action_url' => '/products', 'action_label' => 'Reset search']); ?><?php endif; ?>
    <?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
</div></section>