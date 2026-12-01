<section class="section tight" style="background:var(--surface-2);border-bottom:1.5px solid var(--line)"><div class="container"><span class="eyebrow">Study resources</span><h1 style="margin:0">Products</h1><p class="muted" style="margin:.5rem 0 0;max-width:60ch">Read online, download, or get a physical copy delivered.</p></div></section>
<section class="section tight"><div class="container">
  <form class="filters" method="get" action="/products" role="search">
    <div class="field"><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, topic or category"></div>
    <div class="field"><label for="type">Kind</label><select id="type" name="type"><option value="">All</option><option value="digital"<?= $filters['type'] === 'digital' ? ' selected' : '' ?>>Digital</option><option value="physical"<?= $filters['type'] === 'physical' ? ' selected' : '' ?>>Physical</option></select></div>
    <div class="field"><label for="category">Category</label><select id="category" name="category"><option value="">All</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'name' => 'Name A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary" type="submit" data-no-loading>Apply</button>
  </form>
  <p class="muted small" aria-live="polite"><?= (int) $res['total'] ?> product<?= $res['total'] === 1 ? '' : 's' ?> found</p>
  <?php if ($res['items']): ?>
    <div class="grid cols-3"><?php foreach ($res['items'] as $p) { component('product-card', ['p' => $p]); } ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/products') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'No products match your search', 'text' => 'Try a different search or clear the filters.', 'icon' => 'package', 'action_url' => '/products', 'action_label' => 'Clear filters']); ?>
  <?php endif; ?>
</div></section>
