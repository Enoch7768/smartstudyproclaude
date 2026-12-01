<div class="ssp-lesson-page">
<?php $base = '/learn/' . e($course['slug']) . '/' . e($lesson['slug']); ?>
<header class="ssp-lesson-heading">
  <div class="ssp-lesson-context"><span><?= e($lesson['section_title']) ?></span><span aria-hidden="true">/</span><a href="/courses/<?= e($course['slug']) ?>"><?= e($course['title']) ?></a></div>
  <span class="ssp-lesson-type"><?= e(ucfirst($lesson['content_type'])) ?><?= !empty($lesson['duration_minutes']) ? ' · ' . (int) $lesson['duration_minutes'] . ' min' : '' ?></span>
  <h1><?= e($lesson['title']) ?></h1>
  <?php if (!$canTrack): ?><div class="alert alert-info"><?= icon('info') ?><div>You are viewing this lesson as a preview. <a href="/courses/<?= e($course['slug']) ?>">Enrol</a> to track progress.</div></div><?php endif; ?>
</header>
<section class="ssp-lesson-stage" aria-label="Lesson material">
<?php switch ($lesson['content_type']):
  case 'video': if ($media): ?><video class="lesson-media" controls preload="metadata" src="<?= $base ?>/media" aria-label="<?= e($lesson['title']) ?>"></video><?php endif; break;
  case 'audio': if ($media): ?><div class="ssp-audio-stage"><span class="ssp-audio-mark"><?= icon('audio-lines') ?></span><div><span class="ssp-section-index">LISTEN & LEARN</span><p><?= e($lesson['title']) ?></p></div><audio controls preload="metadata" src="<?= $base ?>/media"></audio></div><?php endif; break;
  case 'image': if ($media): ?><img class="lesson-media ssp-lesson-image" src="<?= $base ?>/media" alt="<?= e($media['alt_text'] ?: $lesson['title']) ?>"><?php endif; break;
  case 'document': if ($media): if ($media['extension'] === 'pdf'): ?><iframe class="lesson-frame" src="<?= $base ?>/media" title="<?= e($lesson['title']) ?>"></iframe><?php else: ?><div class="ssp-download-stage"><span class="ssp-section-index">COURSE MATERIAL</span><strong><?= e($media['original_name']) ?></strong><a class="btn btn-primary" href="<?= $base ?>/media?download=1"><?= icon('download') ?> Download file</a></div><?php endif; endif; break;
  case 'resource': if ($media): ?><div class="ssp-download-stage"><span class="ssp-section-index">COURSE RESOURCE</span><strong><?= e($media['original_name']) ?></strong><a class="btn btn-primary" href="<?= $base ?>/media?download=1"><?= icon('download') ?> Download resource</a></div><?php endif; break;
  case 'assessment': if ($assessment): ?>
    <div class="ssp-assessment-stage"><span class="ssp-section-index">CHECK YOUR UNDERSTANDING</span><h2><?= e($assessment['title']) ?></h2><p>Pass mark <?= (int) $assessment['passing_score'] ?>%<?= $assessment['time_limit_minutes'] ? ' · ' . (int) $assessment['time_limit_minutes'] . ' minute limit' : '' ?><?= $assessment['max_attempts'] ? ' · ' . (int) $assessment['max_attempts'] . ' attempts' : '' ?></p>
    <?php if ($canTrack): ?><form method="post" action="/dashboard/assessments/<?= (int) $assessment['id'] ?>/start"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Start assessment <?= icon('arrow') ?></button></form><?php endif; ?></div>
  <?php endif; break;
endswitch; ?>
</section>
<?php if (!empty($lesson['content'])): ?><article class="ssp-lesson-reading"><span class="ssp-section-index">THE LESSON</span><div class="prose"><?= markup($lesson['content']) ?></div></article><?php endif; ?>
<footer class="lesson-nav no-print">
  <div class="ssp-lesson-prev"><?php if ($prev): ?><a class="btn" href="/learn/<?= e($course['slug']) ?>/<?= e($prev['slug']) ?>"><?= icon('back') ?> Previous lesson</a><?php endif; ?></div>
  <div class="ssp-lesson-actions">
    <?php if ($canTrack): ?>
      <form method="post" action="<?= $base ?>/bookmark"><?= csrf_field() ?><button class="btn" type="submit" data-no-loading aria-pressed="<?= $bookmarked ? 'true' : 'false' ?>"><?= icon('bookmark') ?> <?= $bookmarked ? 'Saved' : 'Save lesson' ?></button></form>
      <?php if ($lesson['content_type'] !== 'assessment'): ?>
        <?php if ($done): ?><span class="badge badge-success">Completed</span><form method="post" action="<?= $base ?>/complete"><?= csrf_field() ?><input type="hidden" name="undo" value="1"><button class="btn btn-ghost btn-sm" type="submit" data-no-loading>Undo</button></form>
        <?php else: ?><form method="post" action="<?= $base ?>/complete"><?= csrf_field() ?><input type="hidden" name="go_next" value="<?= $next ? '1' : '0' ?>"><button class="btn btn-primary" type="submit"><?= $next ? 'Complete & continue' : 'Complete lesson' ?></button></form><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($next): ?><a class="btn ssp-lesson-next" href="/learn/<?= e($course['slug']) ?>/<?= e($next['slug']) ?>">Next lesson <?= icon('arrow') ?></a><?php endif; ?>
  </div>
</footer>
</div>