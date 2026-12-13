<?php $id = (int) $course['id']; $tabs = ['details' => 'Details', 'pricing' => 'Pricing', 'curriculum' => 'Curriculum', 'assessments' => 'Assessments', 'sessions' => 'Sessions', 'students' => 'Students']; ?>
<div class="page-head ssp-admin-page-head ssp-admin-editor-head"><div><a class="small" href="/admin/courses"><?= icon('back') ?> Courses</a><h1><?= e($course['title']) ?></h1></div>
  <div class="actions"><?= status_badge($course['status']) ?><a class="btn btn-sm" href="/courses/<?= e($course['slug']) ?>" target="_blank">View public page</a>
  <?php if ($course['status'] !== 'published'): ?><form method="post" action="/admin/courses/<?= $id ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="published"><button class="btn btn-primary btn-sm" type="submit">Publish</button></form>
  <?php else: ?><form method="post" action="/admin/courses/<?= $id ?>/status" data-confirm="Unpublish this course? It will disappear from the catalogue. Enrolled students keep access."><?= csrf_field() ?><input type="hidden" name="status" value="draft"><button class="btn btn-sm" type="submit" data-no-loading>Unpublish</button></form><?php endif; ?></div></div>
<?php if ($course['status'] !== 'published' && $problems): ?><div class="alert alert-warning"><?= icon('alert') ?><div><strong>Before you can publish</strong><ul style="margin:.25rem 0 0;padding-left:1.1rem"><?php foreach ($problems as $p): ?><li><?= e($p) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
<nav class="tabs ssp-admin-tabs ssp-admin-editor-tabs" aria-label="Course sections"><?php foreach ($tabs as $k => $l): ?><a href="/admin/courses/<?= $id ?>?tab=<?= $k ?>"<?= $tab === $k ? ' class="is-active" aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>
<?php component('form-errors'); ?>

<?php if ($tab === 'details'): ?>
<form class="card ssp-admin-form" method="post" action="/admin/courses/<?= $id ?>" novalidate style="max-width:820px"><?= csrf_field() ?>
  <?= form_field('title', 'Title', ['required' => true, 'value' => $course['title']]) ?>
  <?= form_field('short_description', 'Short description', ['type' => 'textarea', 'required' => true, 'rows' => 2, 'value' => $course['short_description']]) ?>
  <div class="form-grid">
    <?= form_field('delivery_type', 'Delivery format', ['type' => 'select', 'required' => true, 'options' => \App\Services\CourseService::DELIVERY, 'value' => $course['delivery_type']]) ?>
    <?= form_field('course_level', 'Level', ['type' => 'select', 'options' => ['' => 'Not set'] + \App\Services\CourseService::LEVELS, 'value' => $course['course_level']]) ?>
    <?= form_field('category', 'Category', ['value' => $course['category']]) ?>
    <?= form_field('duration_minutes', 'Total minutes', ['type' => 'number', 'min' => 0, 'value' => $course['duration_minutes']]) ?>
    <?= form_field('enrollment_limit', 'Maximum students (optional)', ['type' => 'number', 'min' => 1, 'max' => 100000, 'value' => $course['enrollment_limit'], 'help' => 'Leave blank for unlimited enrollment. Existing enrolled students and pending seat reservations count toward this limit.']) ?>
  </div>
  <?= form_field('description', 'Full description', ['type' => 'textarea', 'rows' => 8, 'value' => $course['description']]) ?>
  <?= form_field('learning_outcomes', 'What students will learn (one per line)', ['type' => 'textarea', 'rows' => 4, 'value' => $course['learning_outcomes']]) ?>
  <?= form_field('requirements', 'Requirements (one per line)', ['type' => 'textarea', 'rows' => 3, 'value' => $course['requirements']]) ?>
  <?= form_field('cover_media_id', 'Cover image from media library', ['type' => 'select', 'options' => ['' => 'Use generated cover'] + array_column($coverMedia, 'original_name', 'id'), 'value' => $course['cover_media_id'] ?? '', 'help' => 'Upload or manage images in the Media Manager, then select one here.']) ?>
  <p class="small"><a href="/admin/media?category=images" target="_blank" rel="noopener">Open Media Manager ↗</a></p>
  <button class="btn btn-primary" type="submit">Save details</button>
</form>
<?php if (in_array($course['status'], ['draft', 'archived'], true)): ?>
<div class="row" style="margin-top:1.5rem">
  <?php if ($course['status'] === 'draft'): ?><form method="post" action="/admin/courses/<?= $id ?>/status" data-confirm="Archive this course?"><?= csrf_field() ?><input type="hidden" name="status" value="archived"><button class="btn btn-sm" type="submit" data-no-loading>Archive</button></form><?php endif; ?>
  <form method="post" action="/admin/courses/<?= $id ?>/delete" data-confirm="Delete this course permanently? This cannot be undone."><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-no-loading>Delete course</button></form>
</div><?php endif; ?>

<?php elseif ($tab === 'pricing'): $cur = $course['currency'] ?? config('app.currency'); ?>
<form class="card ssp-admin-form" method="post" action="/admin/courses/<?= $id ?>/pricing" novalidate style="max-width:620px"><?= csrf_field() ?>
  <p class="muted">Leave the price at 0 for a free course. Prices are stored as whole minor units (<?= e($cur) ?> uses <?= \App\Support\Money::exponent($cur) ?> decimals).</p>
  <?= form_field('currency', 'Currency', ['type' => 'select', 'options' => array_combine(\App\Support\Money::supported(), \App\Support\Money::supported()), 'value' => $cur, 'required' => true]) ?>
  <div class="form-grid">
    <?= form_field('price', 'Regular price', ['type' => 'number', 'step' => 'any', 'min' => 0, 'required' => true, 'value' => \App\Support\Money::toInput($course['price_minor'] === null ? 0 : (int) $course['price_minor'], $cur)]) ?>
    <?= form_field('sale_price', 'Sale price (optional)', ['type' => 'number', 'step' => 'any', 'min' => 0, 'value' => \App\Support\Money::toInput($course['sale_price_minor'] === null ? null : (int) $course['sale_price_minor'], $cur)]) ?>
    <?php if (in_array($course['delivery_type'], ['physical', 'hybrid'], true)): ?>
      <?= form_field('delivery_fee', 'In-person delivery fee', ['type' => 'number', 'step' => 'any', 'min' => 0, 'value' => \App\Support\Money::toInput((int) ($course['delivery_fee_minor'] ?? 0), $cur), 'help' => 'Added once per course enrollment, in the same currency as the course price.']) ?>
    <?php endif; ?>
    <?= form_field('valid_from', 'Sale starts (optional)', ['type' => 'date']) ?>
    <?= form_field('valid_until', 'Sale ends (optional)', ['type' => 'date']) ?>
  </div>
  <button class="btn btn-primary" type="submit">Save pricing</button>
</form>

<?php elseif ($tab === 'curriculum'): ?>
<?php if (!in_array($course['delivery_type'], ['app', 'hybrid'], true)): ?><div class="alert alert-info"><?= icon('info') ?><div>This course is delivered <?= e(strtolower(delivery_label($course['delivery_type']))) ?>. Lessons are optional, but available if you want to add resources.</div></div><?php endif; ?>
<?php foreach ($curriculum as $s): ?>
<section class="card" style="margin-bottom:1rem">
  <div class="row between"><form method="post" action="/admin/sections/<?= (int) $s['id'] ?>/update" class="row grow" style="gap:.5rem"><?= csrf_field() ?><label class="sr-only" for="st<?= (int) $s['id'] ?>">Section title</label><input class="input grow" id="st<?= (int) $s['id'] ?>" name="title" value="<?= e($s['title']) ?>"><button class="btn btn-sm" type="submit" data-no-loading>Rename</button></form>
  <div class="actions">
    <form method="post" action="/admin/sections/<?= (int) $s['id'] ?>/move"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="btn btn-sm" type="submit" data-no-loading aria-label="Move section up">↑</button></form>
    <form method="post" action="/admin/sections/<?= (int) $s['id'] ?>/move"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="btn btn-sm" type="submit" data-no-loading aria-label="Move section down">↓</button></form>
    <form method="post" action="/admin/sections/<?= (int) $s['id'] ?>/delete" data-confirm="Delete this section and all its lessons?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Delete</button></form></div></div>
  <?php if ($s['lessons']): ?><div class="table-wrap ssp-admin-table" style="margin-top:1rem"><table class="table"><tbody><?php foreach ($s['lessons'] as $l): ?><tr><td><a href="/admin/lessons/<?= (int) $l['id'] ?>"><?= e($l['title']) ?></a> <?= (int) $l['is_preview'] ? '<span class="tag">Preview</span>' : '' ?></td><td><?= e(ucfirst($l['content_type'])) ?></td><td><?= status_badge($l['status']) ?></td><td class="right"><div class="actions" style="justify-content:flex-end">
    <form method="post" action="/admin/lessons/<?= (int) $l['id'] ?>/move"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="btn btn-sm" type="submit" data-no-loading aria-label="Move up">↑</button></form>
    <form method="post" action="/admin/lessons/<?= (int) $l['id'] ?>/move"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="btn btn-sm" type="submit" data-no-loading aria-label="Move down">↓</button></form>
    <a class="btn btn-sm" href="/admin/lessons/<?= (int) $l['id'] ?>">Edit</a></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
  <p style="margin:1rem 0 0"><a class="btn btn-sm btn-primary" href="/admin/sections/<?= (int) $s['id'] ?>/lessons/new">Add lesson</a></p>
</section>
<?php endforeach; ?>
<form class="card row" method="post" action="/admin/courses/<?= $id ?>/sections" style="align-items:flex-end"><?= csrf_field() ?><div class="field grow" style="margin:0"><label for="new-sec">New section title</label><input id="new-sec" name="title" required maxlength="160"></div><button class="btn btn-primary" type="submit">Add section</button></form>

<?php elseif ($tab === 'assessments'): ?>
<?php if ($assessments): ?><div class="table-wrap ssp-admin-table" style="margin-bottom:1.5rem"><table class="table"><thead><tr><th>Assessment</th><th>Status</th><th class="right">Questions</th><th class="right">Pass mark</th></tr></thead><tbody><?php foreach ($assessments as $a): ?><tr><td><a href="/admin/assessments/<?= (int) $a['id'] ?>"><?= e($a['title']) ?></a></td><td><?= status_badge($a['status']) ?></td><td class="num"><?= (int) $a['questions'] ?></td><td class="num"><?= (int) $a['passing_score'] ?>%</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<form class="card ssp-admin-form" method="post" action="/admin/courses/<?= $id ?>/assessments" novalidate style="max-width:620px"><?= csrf_field() ?><h3>New assessment</h3>
  <?= form_field('title', 'Title', ['required' => true]) ?>
  <?= form_field('instructions', 'Instructions', ['type' => 'textarea', 'rows' => 3]) ?>
  <div class="form-grid"><?= form_field('passing_score', 'Pass mark (%)', ['type' => 'number', 'min' => 0, 'max' => 100, 'value' => 50, 'required' => true]) ?><?= form_field('time_limit_minutes', 'Time limit (minutes)', ['type' => 'number', 'min' => 1, 'help' => 'Leave empty for no limit.']) ?><?= form_field('max_attempts', 'Maximum attempts', ['type' => 'number', 'min' => 1, 'help' => 'Leave empty for unlimited.']) ?></div>
  <button class="btn btn-primary" type="submit">Create assessment</button></form>

<?php elseif ($tab === 'sessions'): ?>
<div class="row between" style="margin-bottom:1rem"><span class="muted">Live online, in-person and hybrid courses run on scheduled sessions.</span><a class="btn btn-primary" href="/admin/sessions/new?course=<?= $id ?>">Schedule a session</a></div>
<?php if ($sessions): ?><div class="table-wrap ssp-admin-table"><table class="table"><tbody><?php foreach ($sessions as $s): ?><tr><td><a href="/admin/sessions/<?= (int) $s['id'] ?>"><?= e($s['title']) ?></a></td><td><?= e(local_time($s['starts_at'], 'D j M Y, H:i')) ?></td><td><?= e(\App\Services\LiveSessionService::PLATFORMS[$s['platform']]) ?></td><td><?= status_badge($s['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><?php component('empty', ['title' => 'No sessions yet', 'icon' => 'calendar']); ?><?php endif; ?>

<?php else: ?>
<form class="card row" method="post" action="/admin/courses/<?= $id ?>/enrol" style="align-items:flex-end;margin-bottom:1rem"><?= csrf_field() ?><div class="field grow" style="margin:0"><label for="en">Enrol a student by email (no payment)</label><input id="en" type="email" name="email" required></div><button class="btn" type="submit">Enrol</button></form>
<?php if ($students): ?><div class="table-wrap ssp-admin-table"><table class="table"><thead><tr><th>Student</th><th>Status</th><th class="right">Progress</th><th>Enrolled</th><th></th></tr></thead><tbody><?php foreach ($students as $s): ?><tr><td><?= e($s['name']) ?><br><span class="small muted"><?= e($s['email']) ?></span></td><td><?= status_badge($s['status']) ?></td><td class="num"><?= (int) $s['pct'] ?>%</td><td><?= e(local_time($s['enrolled_at'], 'j M Y')) ?></td><td class="right"><form method="post" action="/admin/enrollments/<?= (int) $s['id'] ?>/status" class="row" style="gap:.25rem;justify-content:flex-end"><?= csrf_field() ?><label class="sr-only" for="es<?= (int) $s['id'] ?>">Status</label><select id="es<?= (int) $s['id'] ?>" name="status" class="input" style="width:auto;min-height:36px"><?php foreach (['active', 'suspended', 'cancelled'] as $st): ?><option<?= $s['status'] === $st ? ' selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?></select><button class="btn btn-sm" type="submit" data-no-loading>Set</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><?php component('empty', ['title' => 'No students yet', 'icon' => 'users']); ?><?php endif; ?>
<?php endif; ?>
