<div class="page-head ssp-admin-page-head"><h1>New course</h1></div>
<form class="card ssp-admin-form" method="post" action="/admin/courses" novalidate style="max-width:820px"><?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('title', 'Title', ['required' => true, 'maxlength' => 160]) ?>
  <?= form_field('short_description', 'Short description', ['type' => 'textarea', 'required' => true, 'rows' => 2, 'maxlength' => 300, 'help' => 'Shown on cards and in search results.']) ?>
  <div class="form-grid">
    <?= form_field('delivery_type', 'Delivery format', ['type' => 'select', 'required' => true, 'options' => \App\Services\CourseService::DELIVERY, 'value' => 'app']) ?>
    <?= form_field('course_level', 'Level', ['type' => 'select', 'options' => ['' => 'Not set'] + \App\Services\CourseService::LEVELS]) ?>
    <?= form_field('category', 'Category', ['maxlength' => 80]) ?>
    <?= form_field('duration_minutes', 'Total minutes (optional)', ['type' => 'number', 'min' => 0]) ?>
    <?= form_field('enrollment_limit', 'Maximum students (optional)', ['type' => 'number', 'min' => 1, 'max' => 100000, 'help' => 'Leave blank for unlimited enrollment.']) ?>
  </div>
  <?= form_field('description', 'Full description', ['type' => 'textarea', 'rows' => 8, 'help' => 'Supports **bold**, *italic*, [links](https://…) and - lists.']) ?>
  <?= form_field('learning_outcomes', 'What students will learn (one per line)', ['type' => 'textarea', 'rows' => 4]) ?>
  <?= form_field('requirements', 'Requirements (one per line)', ['type' => 'textarea', 'rows' => 3]) ?>
  <button class="btn btn-primary" type="submit">Create draft</button> <a class="btn btn-ghost" href="/admin/courses">Cancel</a>
</form>
