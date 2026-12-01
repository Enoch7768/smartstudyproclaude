<?php $hour = (int) local_time(\App\Support\Clock::nowUtc(), 'G'); $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening'); $first = explode(' ', trim($user['name']))[0]; ?>
<div class="ssp-student-dashboard">
<div class="welcome ssp-dashboard-welcome">
  <h1><?= e($greet) ?>, <?= e($first) ?>.</h1>
  <?php if ($continue): ?>
    <p style="opacity:.9;margin-bottom:1rem">Pick up <strong><?= e($continue['title']) ?></strong> where you left off.</p>
    <div style="max-width:420px;margin-bottom:1.25rem"><?= progress_bar((int) $continue['progress_percent'], 'Progress in ' . $continue['title']) ?><small><?= (int) $continue['progress_percent'] ?>% complete · <?= (int) $continue['completed_lessons'] ?> of <?= (int) $continue['total_lessons'] ?> lessons</small></div>
    <a class="btn btn-accent btn-lg" href="<?= in_array($continue['delivery_type'], ['app', 'hybrid'], true) ? '/learn/' . e($continue['slug']) : '/dashboard/sessions' ?>">Continue learning <?= icon('arrow') ?></a>
  <?php else: ?>
    <p style="opacity:.9;margin-bottom:1.25rem">You are not enrolled in a course yet. Find one that fits.</p>
    <a class="btn btn-accent btn-lg" href="/courses">Browse courses <?= icon('arrow') ?></a>
  <?php endif; ?>
</div>
<?php if ($pendingOrders): ?>
  <div class="alert alert-warning"><?= icon('alert') ?><div><strong>Finish your order</strong><?php foreach ($pendingOrders as $o): ?>Order <?= e($o['order_number']) ?> (<?= e(money((int) $o['total_minor'], $o['currency'])) ?>) is waiting for payment. <a href="/dashboard/orders/<?= e($o['public_id']) ?>">Open it</a>. <?php endforeach; ?></div></div>
<?php endif; ?>
<div class="stat-grid ssp-dashboard-stats">
  <div class="stat"><span class="label">Learning streak</span><span class="value streak"><?= icon('flame') ?> <?= (int) $streak ?> day<?= $streak === 1 ? '' : 's' ?></span><div class="week-dots" style="margin-top:.5rem" role="img" aria-label="Activity over the last 7 days"><?php foreach ($week as $d): ?><i class="<?= $d['on'] ? 'on' : '' ?>" title="<?= e($d['label']) ?>"></i><?php endforeach; ?></div></div>
  <div class="stat"><span class="label">Weekly goal</span><span class="value"><?= (int) $goal['done'] ?> / <?= (int) $goal['target'] ?></span><div class="sub">lessons this week</div><div style="margin-top:.5rem"><?= progress_bar((int) $goal['percent'], 'Weekly goal') ?></div></div>
  <div class="stat"><span class="label">Courses</span><span class="value"><?= count($enrollments) ?></span><div class="sub"><a href="/dashboard/courses">View all</a></div></div>
  <div class="stat"><span class="label">Certificates</span><span class="value"><?= (int) $certificates ?></span><div class="sub"><a href="/dashboard/certificates">View all</a></div></div>
</div>
<div class="grid cols-2 ssp-dashboard-columns">
  <section>
    <h2 style="font-size:1.4rem">My courses</h2>
    <?php if ($enrollments): ?><div class="stack"><?php foreach ($enrollments as $e): ?>
      <div class="card"><div class="row between"><div class="grow"><h3 style="margin:0;font-size:1.05rem"><a href="<?= in_array($e['delivery_type'], ['app', 'hybrid'], true) ? '/learn/' . e($e['slug']) : '/dashboard/sessions' ?>"><?= e($e['title']) ?></a></h3><span class="small muted"><?= e(delivery_label($e['delivery_type'])) ?></span></div><?= status_badge($e['status']) ?></div><div style="margin-top:.75rem"><?= progress_bar((int) $e['progress_percent'], 'Progress in ' . $e['title']) ?></div></div>
    <?php endforeach; ?></div>
    <?php else: ?><?php component('empty', ['title' => 'No courses yet', 'text' => 'Courses you enrol in will show up here.', 'icon' => 'book', 'action_url' => '/courses', 'action_label' => 'Browse courses']); ?><?php endif; ?>
  </section>
  <section>
    <h2 style="font-size:1.4rem">Upcoming sessions</h2>
    <?php if ($sessions): ?><div class="stack"><?php foreach ($sessions as $s): ?>
      <div class="card"><strong><?= e($s['title']) ?></strong><br><span class="small muted"><?= e($s['course_title']) ?></span><br><span class="small"><?= icon('calendar') ?> <?= e(local_time($s['starts_at'], 'D j M, H:i')) ?></span></div>
    <?php endforeach; ?><a href="/dashboard/sessions">All sessions</a></div>
    <?php else: ?><?php component('empty', ['title' => 'No upcoming sessions', 'text' => 'Live and in-person sessions for your courses will be listed here.', 'icon' => 'calendar']); ?><?php endif; ?>
    <h2 style="font-size:1.4rem;margin-top:2rem">Recent activity</h2>
    <?php if ($history): ?><ul class="timeline"><?php foreach ($history as $h): ?><li class="<?= $h['status'] === 'completed' ? 'done' : '' ?>"><a href="/learn/<?= e($h['course_slug']) ?>/<?= e($h['lesson_slug']) ?>"><?= e($h['lesson_title']) ?></a><br><span class="small muted"><?= e($h['course_title']) ?> · <?= e(local_time($h['updated_at'], 'j M, H:i')) ?></span></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted">Your recent lessons will appear here.</p><?php endif; ?>
  </section>
</div>
<h2 style="font-size:1.4rem;margin-top:2rem">Achievements</h2>
<div class="achievements ssp-dashboard-achievements"><?php foreach ($achievements as $a): ?><div class="achievement <?= $a['earned'] ? 'earned' : 'locked' ?>"><?= icon($a['earned'] ? 'award' : 'lock') ?> <strong><?= e($a['title']) ?></strong><br><span class="small muted"><?= $a['earned'] ? 'Earned' : e($a['hint']) ?></span></div><?php endforeach; ?></div>

</div>
