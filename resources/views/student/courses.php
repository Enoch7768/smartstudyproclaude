<div class="page-head ssp-student-page-head"><h1>My courses</h1><a class="btn" href="/courses">Find more courses</a></div>
<?php if (!$enrollments): ?><?php component('empty', ['title' => 'You have not enrolled in any courses', 'text' => 'Browse the catalogue to find your first one.', 'icon' => 'book', 'action_url' => '/courses', 'action_label' => 'Browse courses']); ?>
<?php else: ?><div class="grid cols-3 ssp-student-course-grid"><?php foreach ($enrollments as $e): ?>
  <article class="card flat card-hover course-card ssp-student-course-card">
    <?= cover_html($e['cover_public_id'], $e['course_id'], $e['title']) ?>
    <div class="card-body">
      <div class="card-meta"><span class="tag"><?= e(delivery_label($e['delivery_type'])) ?></span><?= status_badge($e['status']) ?></div>
      <h3 class="card-title"><a href="<?= in_array($e['delivery_type'], ['app', 'hybrid'], true) ? '/learn/' . e($e['slug']) : '/dashboard/sessions' ?>"><?= e($e['title']) ?></a></h3>
      <?= progress_bar((int) $e['progress_percent'], 'Progress') ?>
      <?php $sessionOnly = in_array($e['delivery_type'], ['live_online', 'physical'], true) && (int) $e['total_lessons'] === 0; ?>
      <p class="small muted" style="margin:0"><?= (int) $e['progress_percent'] ?>% · <?= $sessionOnly ? (int) $e['completed_sessions'] . '/' . (int) $e['total_sessions'] . ' sessions attended' : (int) $e['completed_lessons'] . '/' . (int) $e['total_lessons'] . ' lessons' ?></p>
    </div>
  </article>
<?php endforeach; ?></div><?php endif; ?>
