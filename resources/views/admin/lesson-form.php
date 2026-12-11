<?php $l = $lesson ?? []; $isNew = !$l; ?>
<div class="page-head ssp-admin-page-head"><div><a class="small" href="/admin/courses/<?= (int) $section['course_id'] ?>?tab=curriculum"><?= icon('back') ?> Curriculum</a><h1><?= $isNew ? 'New lesson' : 'Edit lesson' ?></h1><p class="muted" style="margin:0"><?= e($section['title']) ?></p></div></div>
<form class="card ssp-admin-form" method="post" novalidate style="max-width:860px" action="<?= $isNew ? '/admin/sections/' . (int) $section['id'] . '/lessons' : '/admin/lessons/' . (int) $l['id'] ?>"><?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('title', 'Lesson title', ['required' => true, 'value' => $l['title'] ?? '']) ?>
  <div class="form-grid">
    <?= form_field('content_type', 'Lesson type', ['type' => 'select', 'required' => true, 'options' => ['text' => 'Text', 'video' => 'Video', 'document' => 'Document (PDF)', 'image' => 'Image', 'audio' => 'Audio', 'resource' => 'Downloadable resource', 'assessment' => 'Assessment'], 'value' => $l['content_type'] ?? 'text']) ?>
    <?= form_field('duration_minutes', 'Minutes', ['type' => 'number', 'min' => 0, 'value' => $l['duration_minutes'] ?? '']) ?>
    <?= form_field('status', 'Status', ['type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft'], 'value' => $l['status'] ?? 'published']) ?>
  </div>
  <?= form_field('content', 'Lesson text', ['type' => 'textarea', 'rows' => 12, 'value' => $l['content'] ?? '', 'help' => 'Supports **bold**, *italic*, [links](https://…), ## headings, - and 1. lists. Optional for file lessons.']) ?>
  <?php $allowedCategories = match ($l['content_type'] ?? 'text') { 'video' => ['videos'], 'audio' => ['audio'], 'image' => ['images'], 'document', 'resource' => ['documents', 'images'], default => [] }; $availableLessonMedia = array_filter($mediaOptions ?? [], static fn ($item) => in_array($item['media_category'], $allowedCategories, true)); ?>
  <?= form_field('media_id', 'Lesson file from media library', ['type' => 'select', 'options' => ['' => 'No file selected'] + array_column($availableLessonMedia, 'original_name', 'id'), 'value' => $l['media_id'] ?? '', 'help' => 'Files must first be uploaded in the Media Manager with Private visibility. Only files matching the lesson type are accepted.']) ?>
  <p class="small"><a href="/admin/media" target="_blank" rel="noopener">Open Media Manager ↗</a></p>
  <?= form_field('assessment_id', 'Assessment (for assessment lessons)', ['type' => 'select', 'options' => ['' => 'Choose…'] + array_column($assessments, 'title', 'id'), 'value' => $l['assessment_id'] ?? '']) ?>
  <?= form_field('is_preview', 'Free preview (visible to any signed-in user)', ['type' => 'checkbox', 'value' => $l['is_preview'] ?? 0]) ?>
  <button class="btn btn-primary" type="submit">Save lesson</button>
</form>
<?php if (!$isNew): ?><form method="post" action="/admin/lessons/<?= (int) $l['id'] ?>/delete" data-confirm="Delete this lesson? Student progress on it will be removed." style="margin-top:1rem"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-no-loading>Delete lesson</button></form><?php endif; ?>
