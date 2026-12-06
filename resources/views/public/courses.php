<?php $hasFilters = !empty($filters['q']) || !empty($filters['delivery']) || !empty($filters['category']) || !empty($filters['level']) || !empty($filters['price']); ?>
<section class="page-banner ssp-page-title ssp-page-title-center ssp-catalogue-heading"><div class="container">
  <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page">Courses</li></ol></nav>
  <h1>Our Courses</h1>
  <p>Browse guided programmes in subject learning, academic support, science and STEM projects, ICT and practical skills. Each course explains its learning goals and delivery format.</p>
</div></section>
<section class="section tight ssp-course-catalogue"><div class="container">
  <form class="filters ssp-catalogue-filters" method="get" action="/courses" role="search">
    <div class="ssp-filter-fields">
      <div class="field"><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="A skill, subject or idea"></div>
      <div class="field"><label for="delivery">How you learn</label><select id="delivery" name="delivery"><option value="">Every format</option><?php foreach (\App\Services\CourseService::DELIVERY as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['delivery'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="category">Subject</label><select id="category" name="category"><option value="">All subjects</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="level">Experience</label><select id="level" name="level"><option value="">Any level</option><?php foreach (\App\Services\CourseService::LEVELS as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['level'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="price">Investment</label><select id="price" name="price"><option value="">Any price</option><option value="free"<?= $filters['price'] === 'free' ? ' selected' : '' ?>>Free</option><option value="paid"<?= $filters['price'] === 'paid' ? ' selected' : '' ?>>Paid</option></select></div>
      <div class="field"><label for="sort">Order</label><select id="sort" name="sort"><?php foreach (['newest' => 'Recently added', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Title A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="ssp-filter-actions"><button class="btn btn-primary" type="submit" data-no-loading>Search courses</button><?php if ($hasFilters): ?><a class="ssp-clear-filters" href="/courses">Reset search</a><?php endif; ?></div>
  </form>
  <div class="ssp-results-bar"><p class="muted small" aria-live="polite"><strong><?= (int) $res['total'] ?></strong> course<?= $res['total'] === 1 ? '' : 's' ?> found</p></div>
  <?php if ($res['items']): ?>
    <div class="grid cols-3"><?php foreach ($res['items'] as $c) { component('course-card', ['c' => $c]); } ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/courses') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'No courses match your search', 'text' => 'Try a broader subject or remove one of your filters.', 'icon' => 'search', 'action_url' => '/courses', 'action_label' => 'Reset search']); ?>
  <?php endif; ?>
</div></section>