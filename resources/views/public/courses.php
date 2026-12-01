<section class="section tight" style="background:var(--surface-2);border-bottom:1.5px solid var(--line)"><div class="container"><span class="eyebrow">Catalogue</span><h1 style="margin:0">Courses</h1><p class="muted" style="margin:.5rem 0 0;max-width:60ch">Self-paced in the app, live online, in person, or a mix. Pick what fits your week.</p></div></section>
<section class="section tight"><div class="container">
  <form class="filters" method="get" action="/courses" role="search">
    <div class="field"><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Title, topic or category"></div>
    <div class="field"><label for="delivery">Format</label><select id="delivery" name="delivery"><option value="">Any</option><?php foreach (\App\Services\CourseService::DELIVERY as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['delivery'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="category">Category</label><select id="category" name="category"><option value="">All</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="level">Level</label><select id="level" name="level"><option value="">Any</option><?php foreach (\App\Services\CourseService::LEVELS as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['level'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="price">Price</label><select id="price" name="price"><option value="">Any</option><option value="free"<?= $filters['price'] === 'free' ? ' selected' : '' ?>>Free</option><option value="paid"<?= $filters['price'] === 'paid' ? ' selected' : '' ?>>Paid</option></select></div>
    <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Title A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary" type="submit" data-no-loading>Apply</button>
  </form>
  <p class="muted small" aria-live="polite"><?= (int) $res['total'] ?> course<?= $res['total'] === 1 ? '' : 's' ?> found</p>
  <?php if ($res['items']): ?>
    <div class="grid cols-3"><?php foreach ($res['items'] as $c) { component('course-card', ['c' => $c]); } ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/courses') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'No courses match your search', 'text' => 'Try removing a filter or searching for something broader.', 'icon' => 'search', 'action_url' => '/courses', 'action_label' => 'Clear filters']); ?>
  <?php endif; ?>
</div></section>
