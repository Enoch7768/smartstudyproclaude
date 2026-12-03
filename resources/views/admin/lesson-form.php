<?php $l = $lesson ?? []; $isNew = !$l; ?>
<div class="page-head ssp-admin-page-head"><div><a class="small" href="/admin/courses/<?= (int) $section['course_id'] ?>?tab=curriculum"><?= icon('back') ?> Curriculum</a><h1><?= $isNew ? 'New lesson' : 'Edit lesson' ?></h1><p class="muted" style="margin:0"><?= e($section['title']) ?></p></div></div>
<form class="card ssp-admin-form" method="post" enctype="multipart/form-data" novalidate style="max-width:860px" action="<?= $isNew ? '/admin/sections/' . (int) $section['id'] . '/lessons' : '/admin/lessons/' . (int) $l['id'] ?>"><?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('title', 'Lesson title', ['required' => true, 'value' => $l['title'] ?? '']) ?>
  <div class="form-grid">
    <?= form_field('content_type', 'Lesson type', ['type' => 'select', 'required' => true, 'options' => ['text' => 'Text', 'video' => 'Video', 'document' => 'Document (PDF)', 'image' => 'Image', 'audio' => 'Audio', 'resource' => 'Downloadable resource', 'assessment' => 'Assessment'], 'value' => $l['content_type'] ?? 'text']) ?>
    <?= form_field('duration_minutes', 'Minutes', ['type' => 'number', 'min' => 0, 'value' => $l['duration_minutes'] ?? '']) ?>
    <?= form_field('status', 'Status', ['type' => 'select', 'options' => ['published' => 'Published', 'draft' => 'Draft'], 'value' => $l['status'] ?? 'published']) ?>
  </div>
  <?= form_field('content', 'Lesson text', ['type' => 'textarea', 'rows' => 12, 'value' => $l['content'] ?? '', 'help' => 'Supports **bold**, *italic*, [links](https://…), ## headings, - and 1. lists. Optional for file lessons.']) ?>
  <?= form_field('media', 'File (video, audio, image, PDF or resource)', ['type' => 'file', 'help' => $media ? 'Current file: ' . $media['original_name'] . '. Upload to replace. Files are private and only served to enrolled students.' : 'Stored privately and only served to enrolled students.']) ?>
  <?= form_field('assessment_id', 'Assessment (for assessment lessons)', ['type' => 'select', 'options' => ['' => 'Choose…'] + array_column($assessments, 'title', 'id'), 'value' => $l['assessment_id'] ?? '']) ?>
  <?= form_field('is_preview', 'Free preview (visible to any signed-in user)', ['type' => 'checkbox', 'value' => $l['is_preview'] ?? 0]) ?>
  <button class="btn btn-primary" type="submit">Save lesson</button>
</form>
<?php if (!$isNew): ?><form method="post" action="/admin/lessons/<?= (int) $l['id'] ?>/delete" data-confirm="Delete this lesson? Student progress on it will be removed." style="margin-top:1rem"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-no-loading>Delete lesson</button></form><?php endif; ?>
