<div class="page-head ssp-student-page-head"><h1>Bookmarks</h1></div>
<?php if (!$bookmarks): ?><?php component('empty', ['title' => 'Nothing bookmarked yet', 'text' => 'Use the bookmark button on a lesson to save it here.', 'icon' => 'bookmark']); ?>
<?php else: ?><div class="stack ssp-student-list"><?php foreach ($bookmarks as $b): ?>
  <div class="card row between ssp-student-list-card"><div><a href="/learn/<?= e($b['course_slug']) ?>/<?= e($b['lesson_slug']) ?>"><strong><?= e($b['lesson_title']) ?></strong></a><br><span class="small muted"><?= e($b['course_title']) ?> · saved <?= e(local_time($b['created_at'], 'j M Y')) ?></span></div><a class="btn btn-sm" href="/learn/<?= e($b['course_slug']) ?>/<?= e($b['lesson_slug']) ?>">Open</a></div>
<?php endforeach; ?></div><?php endif; ?>
