<?php $s = $s ?? []; $new = !$s; ?>
<div class="page-head ssp-admin-page-head"><div><a class="small" href="/admin/sessions"><?= icon('back') ?> Sessions</a><h1><?= $new ? 'Schedule a session' : e($s['title']) ?></h1></div><?php if (!$new && $s['status'] !== 'cancelled'): ?><form method="post" action="/admin/sessions/<?= (int) $s['id'] ?>/cancel" data-confirm="Cancel this session and notify enrolled students?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-no-loading>Cancel session</button></form><?php endif; ?></div>
<?php if (!$courses): ?><div class="alert alert-warning"><?= icon('alert') ?><div>You need a live online, in-person or hybrid course first. <a href="/admin/courses/new">Create one</a>.</div></div><?php endif; ?>
<form class="card ssp-admin-form" method="post" action="<?= $new ? '/admin/sessions' : '/admin/sessions/' . (int) $s['id'] ?>" novalidate style="max-width:820px"><?= csrf_field() ?>
  <?php component('form-errors'); ?>
<?php if ($s && !empty($s['external_meeting_id']) && in_array($s['platform'], ['zoom', 'google_meet'], true)): ?>
  <div class="alert alert-info">This session is linked to a provider-managed <?= e($s['platform'] === 'zoom' ? 'Zoom' : 'Google Meet') ?> meeting. Its course, title, time and meeting link cannot be changed here. Cancel this session to remove the provider meeting, then create a new one.</div>
<?php endif; ?>
  <?= form_field('course_id', 'Course', ['type' => 'select', 'required' => true, 'options' => array_column($courses, 'title', 'id'), 'value' => $courseId]) ?>
  <?= form_field('title', 'Session title', ['required' => true, 'value' => $s['title'] ?? '']) ?>
  <?= form_field('description', 'Description', ['type' => 'textarea', 'rows' => 3, 'value' => $s['description'] ?? '']) ?>
  <div class="form-grid">
    <?= form_field('platform', 'Where it happens', ['type' => 'select', 'options' => \App\Services\LiveSessionService::PLATFORMS, 'value' => $s['platform'] ?? 'zoom']) ?>
    <?= form_field('capacity', 'Capacity (optional)', ['type' => 'number', 'min' => 1, 'value' => $s['capacity'] ?? '']) ?>
    <?= form_field('starts_local', 'Starts (' . config('app.timezone') . ')', ['type' => 'datetime-local', 'required' => true, 'value' => \App\Support\Clock::utcToInput($s['starts_at'] ?? null)]) ?>
    <?= form_field('ends_local', 'Ends', ['type' => 'datetime-local', 'required' => true, 'value' => \App\Support\Clock::utcToInput($s['ends_at'] ?? null)]) ?>
  </div>
  <?= form_field('meeting_url', 'Meeting link (https://)', ['type' => 'url', 'value' => $s['meeting_url'] ?? '', 'help' => 'Paste a Zoom or Google Meet link. Only enrolled students see it.']) ?>
  <?= form_field('auto_create', 'Create the meeting automatically (Zoom or Google Meet, if configured)', ['type' => 'checkbox']) ?>
  <div class="form-grid"><?= form_field('venue_name', 'Venue name (in person)', ['value' => $s['venue_name'] ?? '']) ?><?= form_field('venue_address', 'Venue address', ['value' => $s['venue_address'] ?? '']) ?></div>
  <button class="btn btn-primary" type="submit"><?= $new ? 'Schedule session' : 'Save changes' ?></button>
</form>
<?php if (!$new): ?>
<h2 style="font-size:1.3rem;margin-top:2rem">Attendance</h2>
<?php if ($attendees): ?><div class="table-wrap ssp-admin-table"><table class="table"><thead><tr><th>Student</th><th>Status</th><th></th></tr></thead><tbody><?php foreach ($attendees as $a): ?><tr><td><?= e($a['name']) ?><br><span class="small muted"><?= e($a['email']) ?></span></td><td><?= $a['status'] ? status_badge($a['status']) : '<span class="muted">Not registered</span>' ?></td><td class="right"><div class="actions" style="justify-content:flex-end"><?php foreach (['attended' => 'Present', 'absent' => 'Absent'] as $st => $lbl): ?><form method="post" action="/admin/sessions/<?= (int) $s['id'] ?>/attendance"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="status" value="<?= $st ?>"><button class="btn btn-sm" type="submit" data-no-loading><?= $lbl ?></button></form><?php endforeach; ?></div></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="muted">No enrolled students yet.</p><?php endif; ?>
<?php endif; ?>
