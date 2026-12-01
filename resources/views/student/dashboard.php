<?php $hour = (int) local_time(\App\Support\Clock::nowUtc(), 'G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'); $first = explode(' ', trim($user['name']))[0]; ?>
<div class="ssp-student-dashboard ssp-learning-home">
  <header class="ssp-learning-greeting">
    <div>
      <span class="ssp-workspace-kicker">YOUR LEARNING DESK <span> / </span> OVERVIEW</span>
      <h1><?= e($greet) ?>, <?= e($first) ?>.</h1>
      <p><?= $continue ? 'Your next step is already waiting.' : 'A new skill starts with one good decision.' ?></p>
    </div>
    <span class="ssp-learning-glyph" aria-hidden="true">S<span>.</span></span>
  </header>

  <?php if ($pendingOrders): ?>
    <div class="alert alert-warning"><?= icon('alert') ?><div><strong>Finish your order</strong><?php foreach ($pendingOrders as $o): ?>Order <?= e($o['order_number']) ?> (<?= e(money((int) $o['total_minor'], $o['currency'])) ?>) is waiting for payment. <a href="/dashboard/orders/<?= e($o['public_id']) ?>">Open it</a>. <?php endforeach; ?></div></div>
  <?php endif; ?>

  <section class="ssp-learning-focus">
    <div class="ssp-learning-focus-copy">
      <span class="ssp-focus-label"><?= $continue ? 'PICK UP WHERE YOU LEFT OFF' : 'YOUR NEXT CHAPTER' ?></span>
      <?php if ($continue): ?>
        <h2><?= e($continue['title']) ?></h2>
        <p><?= e(delivery_label($continue['delivery_type'])) ?> <span aria-hidden="true">·</span> <?= (int) $continue['completed_lessons'] ?> of <?= (int) $continue['total_lessons'] ?> lessons completed</p>
        <a class="ssp-focus-link" href="<?= in_array($continue['delivery_type'], ['app', 'hybrid'], true) ? '/learn/' . e($continue['slug']) : '/dashboard/sessions' ?>">Continue learning <span aria-hidden="true">↗</span></a>
      <?php else: ?>
        <h2>Find something worth learning.</h2>
        <p>Explore courses built for the way you want to grow.</p>
        <a class="ssp-focus-link" href="/courses">Explore courses <span aria-hidden="true">↗</span></a>
      <?php endif; ?>
    </div>
    <?php if ($continue): ?>
      <div class="ssp-focus-progress">
        <span class="ssp-focus-label">COURSE PROGRESS</span>
        <strong><?= (int) $continue['progress_percent'] ?><small>%</small></strong>
        <?= progress_bar((int) $continue['progress_percent'], 'Progress in ' . $continue['title']) ?>
        <span class="ssp-focus-caption">Keep the momentum going.</span>
      </div>
    <?php else: ?>
      <div class="ssp-focus-progress ssp-focus-empty"><span class="ssp-focus-label">START HERE</span><strong>01<span>.</span></strong><span class="ssp-focus-caption">One course can change your direction.</span></div>
    <?php endif; ?>
  </section>

  <section class="ssp-learning-metrics" aria-label="Your learning at a glance">
    <div class="ssp-learning-metric ssp-metric-streak">
      <span class="ssp-metric-label">CURRENT STREAK</span>
      <strong><?= (int) $streak ?><small> days</small></strong>
      <div class="week-dots" role="img" aria-label="Activity over the last 7 days"><?php foreach ($week as $d): ?><i class="<?= $d['on'] ? 'on' : '' ?>" title="<?= e($d['label']) ?>"></i><?php endforeach; ?></div>
    </div>
    <div class="ssp-learning-metric">
      <span class="ssp-metric-label">WEEKLY GOAL</span>
      <strong><?= (int) $goal['done'] ?><small> / <?= (int) $goal['target'] ?></small></strong>
      <span class="ssp-metric-note">lessons completed</span>
      <?= progress_bar((int) $goal['percent'], 'Weekly goal') ?>
    </div>
    <div class="ssp-learning-metric">
      <span class="ssp-metric-label">YOUR COURSES</span>
      <strong><?= count($enrollments) ?></strong>
      <a class="ssp-metric-link" href="/dashboard/courses">View learning <span aria-hidden="true">↗</span></a>
    </div>
    <div class="ssp-learning-metric">
      <span class="ssp-metric-label">CERTIFICATES</span>
      <strong><?= (int) $certificates ?></strong>
      <a class="ssp-metric-link" href="/dashboard/certificates">View achievements <span aria-hidden="true">↗</span></a>
    </div>
  </section>

  <div class="ssp-learning-content-grid">
    <section class="ssp-learning-courses">
      <div class="ssp-learning-section-head"><div><span class="ssp-section-index">01 / IN PROGRESS</span><h2>My courses</h2></div><a href="/dashboard/courses">All courses <span aria-hidden="true">↗</span></a></div>
      <?php if ($enrollments): ?>
        <div class="ssp-enrollment-list">
          <?php foreach ($enrollments as $e): ?>
            <article class="ssp-enrollment-row">
              <span class="ssp-enrollment-mark" aria-hidden="true"><?= str_pad((string) (array_search($e, $enrollments, true) + 1), 2, '0', STR_PAD_LEFT) ?></span>
              <div class="ssp-enrollment-main">
                <div class="ssp-enrollment-title"><h3><a href="<?= in_array($e['delivery_type'], ['app', 'hybrid'], true) ? '/learn/' . e($e['slug']) : '/dashboard/sessions' ?>"><?= e($e['title']) ?></a></h3><?= status_badge($e['status']) ?></div>
                <span class="ssp-enrollment-type"><?= e(delivery_label($e['delivery_type'])) ?></span>
                <div class="ssp-enrollment-progress"><?= progress_bar((int) $e['progress_percent'], 'Progress in ' . $e['title']) ?><span><?= (int) $e['progress_percent'] ?>%</span></div>
              </div>
              <a class="ssp-enrollment-arrow" href="<?= in_array($e['delivery_type'], ['app', 'hybrid'], true) ? '/learn/' . e($e['slug']) : '/dashboard/sessions' ?>" aria-label="Continue <?= e($e['title']) ?>">↗</a>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <?php component('empty', ['title' => 'No courses yet', 'text' => 'Courses you enrol in will show up here.', 'icon' => 'book', 'action_url' => '/courses', 'action_label' => 'Browse courses']); ?>
      <?php endif; ?>
    </section>

    <aside class="ssp-learning-side-content">
      <section class="ssp-learning-sessions">
        <div class="ssp-learning-section-head"><div><span class="ssp-section-index">02 / ON THE CALENDAR</span><h2>Upcoming sessions</h2></div></div>
        <?php if ($sessions): ?>
          <div class="ssp-session-list">
            <?php foreach ($sessions as $s): ?>
              <article class="ssp-session-row"><span class="ssp-session-date"><?= e(local_time($s['starts_at'], 'd')) ?><small><?= e(local_time($s['starts_at'], 'M')) ?></small></span><div><h3><?= e($s['title']) ?></h3><p><?= e($s['course_title']) ?></p><span><?= e(local_time($s['starts_at'], 'D j M, H:i')) ?></span></div></article>
            <?php endforeach; ?>
          </div>
          <a class="ssp-text-link" href="/dashboard/sessions">See all sessions <span aria-hidden="true">↗</span></a>
        <?php else: ?>
          <?php component('empty', ['title' => 'No upcoming sessions', 'text' => 'Live and in-person sessions for your courses will be listed here.', 'icon' => 'calendar']); ?>
        <?php endif; ?>
      </section>
      <section class="ssp-learning-activity">
        <div class="ssp-learning-section-head"><div><span class="ssp-section-index">03 / YOUR JOURNEY</span><h2>Recent activity</h2></div></div>
        <?php if ($history): ?>
          <ul class="ssp-activity-list"><?php foreach ($history as $h): ?><li class="<?= $h['status'] === 'completed' ? 'done' : '' ?>"><span class="ssp-activity-dot"></span><div><a href="/learn/<?= e($h['course_slug']) ?>/<?= e($h['lesson_slug']) ?>"><?= e($h['lesson_title']) ?></a><p><?= e($h['course_title']) ?> <span>·</span> <?= e(local_time($h['updated_at'], 'j M, H:i')) ?></p></div></li><?php endforeach; ?></ul>
        <?php else: ?><p class="ssp-learning-empty-note">Your recent lessons will appear here.</p><?php endif; ?>
      </section>
    </aside>
  </div>

  <section class="ssp-learning-achievements">
    <div class="ssp-learning-section-head"><div><span class="ssp-section-index">04 / MILESTONES</span><h2>Achievements</h2></div></div>
    <div class="ssp-achievement-list"><?php foreach ($achievements as $a): ?><div class="ssp-achievement-item <?= $a['earned'] ? 'earned' : 'locked' ?>"><?= icon($a['earned'] ? 'award' : 'lock') ?><div><strong><?= e($a['title']) ?></strong><span><?= $a['earned'] ? 'Earned' : e($a['hint']) ?></span></div></div><?php endforeach; ?></div>
  </section>
</div>
