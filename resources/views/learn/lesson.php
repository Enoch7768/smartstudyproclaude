<div class="ssp-lesson-page">
<?php $base = '/learn/' . e($course['slug']) . '/' . e($lesson['slug']); ?>
<span class="eyebrow"><?= e($lesson['section_title']) ?></span>
<h1 style="font-size:clamp(1.6rem,3vw,2.3rem)"><?= e($lesson['title']) ?></h1>
<?php if (!$canTrack): ?><div class="alert alert-info"><?= icon('info') ?><div>You are viewing this lesson as a preview. <a href="/courses/<?= e($course['slug']) ?>">Enrol</a> to track progress.</div></div><?php endif; ?>
<?php switch ($lesson['content_type']):
  case 'video': if ($media): ?><video class="lesson-media" controls preload="metadata" src="<?= $base ?>/media" aria-label="<?= e($lesson['title']) ?>"></video><?php endif; break;
  case 'audio': if ($media): ?><audio controls style="width:100%;margin-bottom:1rem" src="<?= $base ?>/media"></audio><?php endif; break;
  case 'image': if ($media): ?><img class="lesson-media" style="background:none" src="<?= $base ?>/media" alt="<?= e($media['alt_text'] ?: $lesson['title']) ?>"><?php endif; break;
  case 'document': if ($media): if ($media['extension'] === 'pdf'): ?><iframe class="lesson-frame" src="<?= $base ?>/media" title="<?= e($lesson['title']) ?>"></iframe><?php else: ?><p><a class="btn" href="<?= $base ?>/media?download=1"><?= icon('download') ?> Download <?= e($media['original_name']) ?></a></p><?php endif; endif; break;
  case 'resource': if ($media): ?><p><a class="btn" href="<?= $base ?>/media?download=1"><?= icon('download') ?> Download <?= e($media['original_name']) ?></a></p><?php endif; break;
  case 'assessment': if ($assessment): ?>
    <div class="card"><h3><?= e($assessment['title']) ?></h3><p class="muted">Pass mark <?= (int) $assessment['passing_score'] ?>%<?= $assessment['time_limit_minutes'] ? ' · ' . (int) $assessment['time_limit_minutes'] . ' minute limit' : '' ?><?= $assessment['max_attempts'] ? ' · ' . (int) $assessment['max_attempts'] . ' attempts' : '' ?></p>
    <?php if ($canTrack): ?><form method="post" action="/dashboard/assessments/<?= (int) $assessment['id'] ?>/start"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Start assessment</button></form><?php endif; ?></div>
  <?php endif; break;
endswitch; ?>
<?php if (!empty($lesson['content'])): ?><div class="prose"><?= markup($lesson['content']) ?></div><?php endif; ?>

<div class="lesson-nav no-print">
  <div class="row">
    <?php if ($prev): ?><a class="btn" href="/learn/<?= e($course['slug']) ?>/<?= e($prev['slug']) ?>"><?= icon('back') ?> Previous</a><?php endif; ?>
  </div>
  <div class="row">
    <?php if ($canTrack): ?>
      <form method="post" action="<?= $base ?>/bookmark"><?= csrf_field() ?><button class="btn" type="submit" data-no-loading aria-pressed="<?= $bookmarked ? 'true' : 'false' ?>"><?= icon('bookmark') ?> <?= $bookmarked ? 'Bookmarked' : 'Bookmark' ?></button></form>
      <?php if ($lesson['content_type'] !== 'assessment'): ?>
        <?php if ($done): ?>
          <span class="badge badge-success">Completed</span>
          <form method="post" action="<?= $base ?>/complete"><?= csrf_field() ?><input type="hidden" name="undo" value="1"><button class="btn btn-ghost btn-sm" type="submit" data-no-loading>Undo</button></form>
        <?php else: ?>
          <form method="post" action="<?= $base ?>/complete"><?= csrf_field() ?><input type="hidden" name="go_next" value="<?= $next ? '1' : '0' ?>"><button class="btn btn-primary" type="submit"><?= $next ? 'Mark complete and continue' : 'Mark complete' ?></button></form>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($next): ?><a class="btn" href="/learn/<?= e($course['slug']) ?>/<?= e($next['slug']) ?>">Next <?= icon('arrow') ?></a><?php endif; ?>
  </div>
</div>

</div>
