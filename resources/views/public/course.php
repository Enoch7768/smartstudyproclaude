<?php $free = (int) $course['effective_minor'] === 0; $isAdmin = auth()->isAdmin(); ?>
<section class="section tight ssp-page-title ssp-course-heading"><div class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/courses">Courses</a></li><li aria-current="page"><?= e($course['title']) ?></li></ol></nav>
  <div class="row" style="margin-bottom:.75rem"><span class="tag"><?= e(delivery_label($course['delivery_type'])) ?></span><?php if ($course['category']): ?><span class="tag"><?= e($course['category']) ?></span><?php endif; ?><?php if ($course['course_level']): ?><span class="tag"><?= e(\App\Services\CourseService::LEVELS[$course['course_level']]) ?></span><?php endif; ?><?php if ($course['status'] !== 'published'): ?><?= status_badge($course['status']) ?><?php endif; ?></div>
  <h1><?= e($course['title']) ?></h1>
  <p class="lead muted read"><?= e((string) $course['short_description']) ?></p>
</div></section>
<section class="section tight ssp-course-detail"><div class="container detail-grid">
  <div>
    <div class="cover ssp-course-cover" style="border:1.5px solid var(--ink);border-radius:12px;margin-bottom:1.5rem"><?= $course['cover_public_id'] ? '<img src="/media/' . e($course['cover_public_id']) . '" alt="">' : '' ?></div>
    <?php if (!$course['cover_public_id']): ?><?= cover_html(null, $course['id'], $course['title']) ?><?php endif; ?>
    <div class="prose">
      <h2>About this course</h2>
      <?= markup($course['description']) ?>
    </div>
    <?php if ($outcomes): ?>
      <h3 style="margin-top:2rem">What you will learn</h3>
      <ul class="checklist"><?php foreach ($outcomes as $o): ?><li><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if ($requirements): ?>
      <h3>Before you start</h3>
      <ul class="prose"><?php foreach ($requirements as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <?php if (in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?>
      <h3 style="margin-top:2rem">Curriculum</h3>
      <?php if ($curriculum && array_filter($curriculum, fn ($s) => $s['lessons'])): ?>
        <div class="curriculum">
          <?php foreach ($curriculum as $i => $s): if (!$s['lessons']) continue; ?>
            <details<?= $i === 0 ? ' open' : '' ?>><summary><?= e($s['title']) ?> <span class="muted small">· <?= count($s['lessons']) ?> lessons</span></summary>
              <ul><?php foreach ($s['lessons'] as $l): ?><li><?= icon($l['content_type'] === 'video' ? 'video' : ($l['content_type'] === 'assessment' ? 'edit' : 'file')) ?><span class="grow"><?= e($l['title']) ?></span><?php if ((int) $l['is_preview']): ?><span class="tag">Preview</span><?php endif; ?><?php if ($l['duration_minutes']): ?><span class="small muted"><?= (int) $l['duration_minutes'] ?> min</span><?php endif; ?></li><?php endforeach; ?></ul>
            </details>
          <?php endforeach; ?>
        </div>
      <?php else: ?><p class="muted">The lesson list will appear here once lessons are published.</p><?php endif; ?>
    <?php endif; ?>
    <?php if ($sessions): ?>
      <h3 style="margin-top:2rem">Upcoming sessions</h3>
      <div class="stack">
        <?php foreach ($sessions as $s): ?>
          <div class="card"><div class="row between"><div><strong><?= e($s['title']) ?></strong><br><span class="muted small"><?= icon('calendar') ?> <?= e(local_time($s['starts_at'], 'D j M Y, H:i')) ?> – <?= e(local_time($s['ends_at'], 'H:i')) ?> (<?= e($s['timezone']) ?>)</span><?php if ($s['platform'] === 'physical'): ?><br><span class="muted small"><?= icon('pin') ?> <?= e($s['venue_name']) ?><?= $s['venue_address'] ? ', ' . e($s['venue_address']) : '' ?></span><?php else: ?><br><span class="muted small"><?= e(\App\Services\LiveSessionService::PLATFORMS[$s['platform']]) ?> · link shared after you enrol</span><?php endif; ?></div></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <aside class="card sticky-card ssp-enrol-card">
    <div class="price-big" style="margin-bottom:1rem"><?= price_html($course) ?></div>
    <?php if ($enrollment): ?>
      <p><?= status_badge($enrollment['status']) ?> You are enrolled.</p>
      <?php if (in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?><a class="btn btn-primary btn-block btn-lg" href="/learn/<?= e($course['slug']) ?>">Continue learning</a><?php else: ?><a class="btn btn-primary btn-block btn-lg" href="/dashboard/sessions">View my sessions</a><?php endif; ?>
    <?php elseif ($course['status'] !== 'published'): ?>
      <p class="muted">This course is not published, so it cannot be bought.</p>
      <?php if ($isAdmin && in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?><a class="btn btn-block" href="/learn/<?= e($course['slug']) ?>">Preview lessons</a><?php endif; ?>
    <?php else: ?>
      <form method="post" action="/cart/add">
        <?= csrf_field() ?>
        <input type="hidden" name="item_type" value="course"><input type="hidden" name="item_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="back" value="/courses/<?= e($course['slug']) ?>">
        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= $free ? 'Enrol for free' : 'Add to cart' ?></button>
      </form>
      <?php if ($free): ?><p class="small muted" style="margin-top:.75rem">Free courses are confirmed at checkout. No payment needed.</p><?php endif; ?>
    <?php endif; ?>
    <hr style="border:0;border-top:1.5px solid var(--line);margin:1.25rem 0">
    <dl class="kv small">
      <dt>Format</dt><dd><?= e(delivery_label($course['delivery_type'])) ?></dd>
      <?php if ($course['duration_minutes']): ?><dt>Time</dt><dd><?= (int) floor($course['duration_minutes'] / 60) ?>h <?= (int) ($course['duration_minutes'] % 60) ?>m</dd><?php endif; ?>
      <?php if ((int) $course['lesson_count']): ?><dt>Lessons</dt><dd><?= (int) $course['lesson_count'] ?></dd><?php endif; ?>
      <?php if ($course['course_level']): ?><dt>Level</dt><dd><?= e(\App\Services\CourseService::LEVELS[$course['course_level']]) ?></dd><?php endif; ?>
      <dt>Certificate</dt><dd>On completion</dd>
    </dl>
  </aside>
</div></section>
