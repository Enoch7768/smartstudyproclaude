<?php $hasFilters = !empty($filters['q']) || !empty($filters['delivery']) || !empty($filters['category']) || !empty($filters['level']) || !empty($filters['price']); ?>
<section class="section tight ssp-page-title ssp-catalogue-heading"><div class="container">
  <span class="eyebrow">A place to begin</span>
  <h1 style="margin:0">Find what moves you forward.</h1>
  <p style="margin:.8rem 0 0;max-width:62ch">Explore practical learning, taught in the way that works for your life — on your own time, live with others, or in person.</p>
  <div class="ssp-catalogue-path"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Courses</span></div>
</div></section>
<section class="section tight ssp-course-catalogue"><div class="container">
  <form class="filters ssp-catalogue-filters" method="get" action="/courses" role="search">
    <div class="ssp-filter-intro"><span class="eyebrow">THE COURSE INDEX</span><h2>What are you here to learn?</h2><p>Search by subject, then narrow the field until it feels right.</p></div>
    <div class="ssp-filter-fields">
      <div class="field"><label for="q">Search</label><input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="A skill, subject or idea"></div>
      <div class="field"><label for="delivery">How you learn</label><select id="delivery" name="delivery"><option value="">Every format</option><?php foreach (\\App\\Services\\CourseService::DELIVERY as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['delivery'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="category">Subject</label><select id="category" name="category"><option value="">All subjects</option><?php foreach ($categories as $cat): ?><option<?= $filters['category'] === $cat ? ' selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="level">Experience</label><select id="level" name="level"><option value="">Any level</option><?php foreach (\\App\\Services\\CourseService::LEVELS as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['level'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="price">Investment</label><select id="price" name="price"><option value="">Any price</option><option value="free"<?= $filters['price'] === 'free' ? ' selected' : '' ?>>Free</option><option value="paid"<?= $filters['price'] === 'paid' ? ' selected' : '' ?>>Paid</option></select></div>
      <div class="field"><label for="sort">Order</label><select id="sort" name="sort"><?php foreach (['newest' => 'Recently added', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'title' => 'Title A–Z'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['sort'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="ssp-filter-actions"><button class="btn btn-primary" type="submit" data-no-loading>Show courses <?= icon('arrow') ?></button><?php if ($hasFilters): ?><a class="ssp-clear-filters" href="/courses">Reset search</a><?php endif; ?></div>
  </form>
  <div class="ssp-results-bar"><p class="muted small" aria-live="polite"><strong><?= (int) $res['total'] ?></strong> course<?= $res['total'] === 1 ? '' : 's' ?> to explore</p><span class="ssp-results-note">Open a course to see its full outline, format and price.</span></div>
  <?php if ($res['items']): ?>
    <div class="ssp-course-index"><?php foreach ($res['items'] as $i => $c): ?>
      <article class="ssp-course-entry">
        <span class="ssp-course-entry-number"><?= str_pad((string) ($i + 1 + (($res['page'] - 1) * 12)), 2, '0', STR_PAD_LEFT) ?></span>
        <a class="ssp-course-entry-image" href="/courses/<?= e($c['slug']) ?>" tabindex="-1" aria-hidden="true"><?= cover_html($c['cover_public_id'] ?? null, $c['id'], $c['title']) ?></a>
        <div class="ssp-course-entry-copy">
          <div class="ssp-course-entry-meta"><span><?= e(delivery_label($c['delivery_type'])) ?></span><?php if (!empty($c['category'])): ?><span><?= e($c['category']) ?></span><?php endif; ?><?php if (!empty($c['course_level'])): ?><span><?= e(\\App\\Services\\CourseService::LEVELS[$c['course_level']] ?? '') ?></span><?php endif; ?></div>
          <h2><a href="/courses/<?= e($c['slug']) ?>"><?= e($c['title']) ?></a></h2>
          <p><?= e(\\App\\Support\\Str::excerpt((string) $c['short_description'], 150)) ?></p>
          <div class="ssp-course-entry-foot"><span><?= (int) $c['lesson_count'] > 0 ? (int) $c['lesson_count'] . ' lessons' : 'Course details' ?></span><span><?= price_html($c) ?></span></div>
        </div>
        <a class="ssp-course-entry-open" href="/courses/<?= e($c['slug']) ?>" aria-label="Explore <?= e($c['title']) ?>"><?= icon('arrow') ?></a>
      </article>
    <?php endforeach; ?></div>
    <?= pagination_html($res['page'], $res['pages'], $filters, '/courses') ?>
  <?php else: ?>
    <?php component('empty', ['title' => 'Nothing in this part of the catalogue yet', 'text' => 'Try a broader subject or remove one of your filters.', 'icon' => 'search', 'action_url' => '/courses', 'action_label' => 'Reset search']); ?>
  <?php endif; ?>
</div></section>