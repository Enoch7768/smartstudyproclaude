<?php
$res = (new \App\Services\CourseService())->catalogue(['category' => $c['category'] ?? ''], 1, max(1, min(12, (int) ($c['count'] ?? 3))));
?>
<section class="section"><div class="container">
  <div class="section-title section-title-split">
    <div><?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?><?php if (!empty($c['intro'])): ?><p data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?></div>
    <a class="btn" href="/courses">All courses <?= icon('arrow') ?></a>
  </div>
  <?php if ($res['items']): ?>
    <div class="grid cols-3"><?php foreach ($res['items'] as $course) { component('course-card', ['c' => $course]); } ?></div>
  <?php else: ?>
    <?php component('empty', ['title' => 'Courses are on their way', 'text' => 'New courses will appear here as soon as they are published.', 'icon' => 'book']); ?>
  <?php endif; ?>
</div></section>
