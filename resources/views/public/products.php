<?php $hasFilters = !empty($filters['q']) || !empty($filters['type']) || !empty($filters['category']) || (($filters['sort'] ?? 'newest') !== 'newest'); ?>
<section class="section tight ssp-page-title ssp-product-index-heading"><div class="container">
  <span class="eyebrow">THE STUDY SHOP / FIELD NOTES</span>
  <h1 style="margin:0">Tools for the work ahead.</h1>
  <p style="margin:.8rem 0 0;max-width:62ch">Books, guides and study materials. Choose a digital resource to read or download, or have a physical item delivered.</p>
  <div class="ssp-catalogue-path"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Study resources</span></div>
</div></section>
<section class="section tight ssp-course-catalogue ssp-product-catalogue"><div class="container">
  <form class="filters ssp-catalogue-filters" method="get" action="/products" role="search">
    <div class="ssp-filter-intro"><span class="eyebrow">THE RESOURCE INDEX</span><h2>Find something useful.</h2><p>Search the collection or narrow it by format and subject.</p></div>
    <div class="ssp-filter-fields">
      <div class="field"><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, topic or keyword"></div>
      <div class="field"><label for="type">Format</label><select id="type" name="type"><option value="">Every format</option><option value="digital"<?= $filters['type'] === 'digital' ? ' selected' : '' ?>>Digital — read or download</option><option value="physical"<?= $filters['type'] === 'physical' ? ' selected' : '' ?>>Physical — delivered</option></select></div>
      <div class="field"><label for="category">Subject</label><select id="category" name="category"><option value="">All subjects</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="sort">Order</label><select id="sort" name="sort"><?php foreach (['newest' => 'Recently added', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="ssp-filter-actions"><button class="btn btn-primary" type="submit" data-no-loading>Explore resources <?= icon('arrow') ?></button><?php if ($hasFilters): ?><a class="ssp-clear-filters" href="/products">Reset search</a><?php endif; ?></div>
  </form>
  <div class="ssp-results-bar"><p class="muted small" aria-live="polite"><strong><?= (int) $res['total'] ?></strong> resource<?= $res['total'] === 1 ? '' : 's' ?> in the collection</p><span class="ssp-results-note">Digital access and delivery options are shown on each item.</span></div>
  <?php if ($res['items']): ?>
    <div class="ssp-resource-index"><?php foreach ($res['items'] as $i => $p):
      $prices = array_filter([$p['standard_minor'], $p['read_minor'], $p['download_minor']], fn ($v) => $v !== null);
      $from = $prices ? min($prices) : null;
      $out = $p['product_type'] === 'physical' && (int) ($p['stock'] ?? 0) < 1;
    ?>
      <article class="ssp-resource-entry">
        <span class="ssp-resource-number"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <a class="ssp-resource-image" href="/products/<?= e($p['slug']) ?>" tabindex="-1" aria-hidden="true"><?= cover_html($p['cover_public_id'] ?? null, $p['id'] + 1000, $p['name']) ?></a>
        <div class="ssp-resource-copy">
          <div class="ssp-resource-meta"><span><?= $p['product_type'] === 'digital' ? 'DIGITAL EDITION' : 'PHYSICAL ITEM' ?></span><?php if (!empty($p['category'])): ?><span><?= e($p['category']) ?></span><?php endif; ?><?php if ($out): ?><span>OUT OF STOCK</span><?php endif; ?></div>
          <h2><a href="/products/<?= e($p['slug']) ?>"><?= e($p['name']) ?></a></h2>
          <p><?= e(\\App\\Support\\Str::excerpt((string) $p['short_description'], 145)) ?></p>
          <div class="ssp-resource-foot"><span><?= $p['product_type'] === 'digital' ? 'Read online or download' : 'Delivered to your address' ?></span><strong><?= $from === null ? '' : (count($prices) > 1 ? 'From ' : '') . e(money((int) $from, $p['currency'])) ?></strong></div>
        </div>
        <a class="ssp-resource-open" href="/products/<?= e($p['slug']) ?>" aria-label="View <?= e($p['name']) ?>"><?= icon('arrow') ?></a>
      </article>
    <?php endforeach; ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/products') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'No resources found here', 'text' => 'Try another search or broaden your filters.', 'icon' => 'package', 'action_url' => '/products', 'action_label' => 'Reset search']); ?>
  <?php endif; ?>
</div></section>