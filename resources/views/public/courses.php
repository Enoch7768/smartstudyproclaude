<?php $hasFilters = !empty($filters['q']) || !empty($filters['delivery']) || !empty($filters['category']) || !empty($filters['level']) || !empty($filters['price']); ?>
<section class="section tight ssp-page-title ssp-catalogue-heading"><div class="container">
  <span class="eyebrow">Find your next step</span>
  <h1 style="margin:0">Explore courses</h1>
  <p class="muted" style="margin:.65rem 0 0;max-width:60ch">Self-paced in the app, live online, in person, or a mix. Find a course that fits your goals and your week.</p>
  <div class="ssp-catalogue-path"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Courses</span></div>
</div></section>
<section class="section tight ssp-course-catalogue"><div class="container">
  <form class="filters ssp-catalogue-filters" method="get" action="/courses" role="search">
    <div class="ssp-filter-intro"><span class="eyebrow">Course finder</span><h2>What would you like to learn?</h2><p>Use the filters to narrow down your options.</p></div>
    <div class="ssp-filter-fields">
      <div class="field"><label for="q">Search courses</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Try a subject or skill"></div>
      <div class="field"><label for="delivery">Learning format</label><select id="delivery" name="delivery"><option value="">Any format</option><?php foreach (\App\Services\CourseService::DELIVERY as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['delivery'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="category">Category</label><select id="category" name="category"><option value="">All categories</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="level">Level</label><select id="level" name="level"><option value="">Any level</option><?php foreach (\App\Services\CourseService::LEVELS as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['level'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="price">Price</label><select id="price" name="price"><option value="">Any price</option><option value="free"<?= $filters['price'] === 'free' ? ' selected' : '' ?>>Free</option><option value="paid"<?= $filters['price'] === 'paid' ? ' selected' : '' ?>>Paid</option></select></div>
      <div class="field"><label for="sort">Sort by</label><select id="sort" name="sort"><?php foreach (['newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Title A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="ssp-filter-actions"><button class="btn btn-primary" type="submit" data-no-loading>Find courses <?= icon('arrow') ?></button><?php if ($hasFilters): ?><a class="ssp-clear-filters" href="/courses">Clear filters</a><?php endif; ?></div>
  </form>
  <div class="ssp-results-bar"><p class="muted small" aria-live="polite"><strong><?= (int) $res['total'] ?></strong> course<?= $res['total'] === 1 ? '' : 's' ?> found</p><span class="ssp-results-note">Choose a course to see its curriculum, format and price.</span></div>
  <?php if ($res['items']): ?>
    <div class="grid cols-3 ssp-course-grid"><?php foreach ($res['items'] as $c) { component('course-card', ['c' => $c]); } ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/courses') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'No courses match your search', 'text' => 'Try removing a filter or searching for something broader.', 'icon' => 'search', 'action_url' => '/courses', 'action_label' => 'Clear filters']); ?>
  <?php endif; ?>
</div></section>
