<?php $free = (int) $course['effective_minor'] === 0; $isAdmin = auth()->isAdmin(); ?>
<section class="section tight ssp-page-title ssp-course-heading"><div class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><a href="/courses">Courses</a></li><li aria-current="page"><?= e($course['title']) ?></li></ol></nav>
  <div class="ssp-course-detail-kicker"><span><?= e(delivery_label($course['delivery_type'])) ?></span><?php if ($course['category']): ?><span><?= e($course['category']) ?></span><?php endif; ?><?php if ($course['course_level']): ?><span><?= e(\\App\\Services\\CourseService::LEVELS[$course['course_level']]) ?></span><?php endif; ?><?php if ($course['status'] !== 'published'): ?><?= status_badge($course['status']) ?><?php endif; ?></div>
  <h1><?= e($course['title']) ?></h1>
  <p class="lead muted read"><?= e((string) $course['short_description']) ?></p>
  <div class="ssp-course-heading-facts"><?php if ($course['duration_minutes']): ?><span><?= (int) floor($course['duration_minutes'] / 60) ?>h <?= (int) ($course['duration_minutes'] % 60) ?>m of learning</span><?php endif; ?><?php if ((int) $course['lesson_count']): ?><span><?= (int) $course['lesson_count'] ?> lessons</span><?php endif; ?><span>Certificate on completion</span></div>
</div></section>
<section class="section tight ssp-course-detail"><div class="container detail-grid">
  <div class="ssp-course-story">
    <div class="ssp-course-cover"><?= $course['cover_public_id'] ? '<img src="/media/' . e($course['cover_public_id']) . '" alt="">' : cover_html(null, $course['id'], $course['title']) ?></div>
    <div class="prose ssp-course-description"><span class="ssp-section-index">01 / THE COURSE</span><h2>Start with the why.</h2><?= markup($course['description']) ?></div>
    <?php if ($outcomes): ?>
      <section class="ssp-course-outcomes"><span class="ssp-section-index">02 / YOUR TAKEAWAYS</span><h2>What you'll leave knowing</h2><ul class="checklist"><?php foreach ($outcomes as $o): ?><li><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <?php if ($requirements): ?>
      <section class="ssp-course-requirements"><span class="ssp-section-index">03 / BEFORE YOU BEGIN</span><h2>What you'll need</h2><ul><?php foreach ($requirements as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <?php if (in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?>
      <section class="ssp-course-curriculum"><span class="ssp-section-index">04 / THE LEARNING PATH</span><h2>Inside the course</h2>
      <?php if ($curriculum && array_filter($curriculum, fn ($s) => $s['lessons'])): ?>
        <div class="curriculum"><?php foreach ($curriculum as $i => $s): if (!$s['lessons']) continue; ?>
          <details<?= $i === 0 ? ' open' : '' ?>><summary><span class="ssp-curriculum-number"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span class="ssp-curriculum-title"><?= e($s['title']) ?></span><span class="muted small"><?= count($s['lessons']) ?> lessons</span></summary>
            <ul><?php foreach ($s['lessons'] as $l): ?><li><?= icon($l['content_type'] === 'video' ? 'video' : ($l['content_type'] === 'assessment' ? 'edit' : 'file')) ?><span class="grow"><?= e($l['title']) ?></span><?php if ((int) $l['is_preview']): ?><span class="tag">Preview</span><?php endif; ?><?php if ($l['duration_minutes']): ?><span class="small muted"><?= (int) $l['duration_minutes'] ?> min</span><?php endif; ?></li><?php endforeach; ?></ul>
          </details><?php endforeach; ?></div>
      <?php else: ?><p class="muted">The lesson list will appear here once lessons are published.</p><?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if ($sessions): ?>
      <section class="ssp-course-sessions"><span class="ssp-section-index">05 / MEET & LEARN</span><h2>Upcoming sessions</h2><div class="ssp-session-index">
        <?php foreach ($sessions as $s): ?><article class="ssp-session-entry"><div><strong><?= e($s['title']) ?></strong><span><?= e(local_time($s['starts_at'], 'D j M Y, H:i')) ?> – <?= e(local_time($s['ends_at'], 'H:i')) ?> (<?= e($s['timezone']) ?>)</span></div><p><?php if ($s['platform'] === 'physical'): ?><?= icon('pin') ?> <?= e($s['venue_name']) ?><?= $s['venue_address'] ? ', ' . e($s['venue_address']) : '' ?><?php else: ?><?= e(\\App\\Services\\LiveSessionService::PLATFORMS[$s['platform']]) ?> · joining details shared after enrolment<?php endif; ?></p></article><?php endforeach; ?>
      </div></section>
    <?php endif; ?>
  </div>
  <aside class="ssp-enrol-card">
    <span class="ssp-section-index">YOUR NEXT STEP</span><div class="price-big"><?= price_html($course) ?></div>
    <?php if ($enrollment): ?>
      <p><?= status_badge($enrollment['status']) ?> You are enrolled.</p>
      <?php if (in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?><a class="btn btn-primary btn-block btn-lg" href="/learn/<?= e($course['slug']) ?>">Continue learning <?= icon('arrow') ?></a><?php else: ?><a class="btn btn-primary btn-block btn-lg" href="/dashboard/sessions">View my sessions <?= icon('arrow') ?></a><?php endif; ?>
    <?php elseif ($course['status'] !== 'published'): ?>
      <p class="muted">This course is not published, so it cannot be bought.</p>
      <?php if ($isAdmin && in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?><a class="btn btn-block" href="/learn/<?= e($course['slug']) ?>">Preview lessons</a><?php endif; ?>
    <?php else: ?>
      <form method="post" action="/cart/add">
        <?= csrf_field() ?>
        <input type="hidden" name="item_type" value="course"><input type="hidden" name="item_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="back" value="/courses/<?= e($course['slug']) ?>">
        <button class="btn btn-primary btn-block btn-lg" type="submit"><?= $free ? 'Enrol for free' : 'Add to cart' ?> <?= icon('arrow') ?></button>
      </form>
      <?php if ($free): ?><p class="small muted" style="margin-top:.75rem">Free courses are confirmed at checkout. No payment needed.</p><?php endif; ?>
    <?php endif; ?>
    <div class="ssp-enrol-divider"></div><dl class="kv small">
      <dt>Format</dt><dd><?= e(delivery_label($course['delivery_type'])) ?></dd>
      <?php if ($course['duration_minutes']): ?><dt>Time</dt><dd><?= (int) floor($course['duration_minutes'] / 60) ?>h <?= (int) ($course['duration_minutes'] % 60) ?>m</dd><?php endif; ?>
      <?php if ((int) $course['lesson_count']): ?><dt>Lessons</dt><dd><?= (int) $course['lesson_count'] ?></dd><?php endif; ?>
      <?php if ($course['course_level']): ?><dt>Level</dt><dd><?= e(\\App\\Services\\CourseService::LEVELS[$course['course_level']]) ?></dd><?php endif; ?>
      <dt>Certificate</dt><dd>On completion</dd>
    </dl>
  </aside>
</div></section>