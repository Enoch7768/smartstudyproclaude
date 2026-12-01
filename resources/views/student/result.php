<div class="page-head"><div><a class="small" href="/dashboard/assessments"><?= icon('back') ?> Assessments</a><h1><?= e($assessment['title']) ?></h1></div></div>
<div class="card <?= $attempt['passed'] ? 'celebrate' : '' ?>" style="margin-bottom:1.5rem;border-color:<?= $attempt['passed'] ? 'var(--success)' : 'var(--danger)' ?>">
  <div class="row between"><div><span class="eyebrow"><?= $attempt['status'] === 'expired' ? 'Time ran out' : ($attempt['passed'] ? 'Passed' : 'Not passed yet') ?></span><div class="price-big"><?= (int) $attempt['score'] ?>%</div><p class="muted" style="margin:.25rem 0 0">Pass mark <?= (int) $assessment['passing_score'] ?>%</p></div>
  <div class="actions">
    <?php if ($attempt['passed']): ?><a class="btn btn-primary" href="/learn/<?= e($course['slug']) ?>">Back to course</a>
    <?php elseif ($attemptsLeft === null || $attemptsLeft > 0): ?><form method="post" action="/dashboard/assessments/<?= (int) $assessment['id'] ?>/start"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Try again<?= $attemptsLeft !== null ? ' (' . $attemptsLeft . ' left)' : '' ?></button></form>
    <?php else: ?><span class="muted">No attempts left</span><?php endif; ?></div></div>
</div>
<h2 style="font-size:1.4rem">Review</h2>
<?php if (!$review['revealed']): ?><p class="small muted">Correct answers are shown once you pass or use your last attempt.</p><?php endif; ?>
<?php foreach ($review['rows'] as $i => $row): ?>
  <div class="question"><p><strong>Question <?= $i + 1 ?>.</strong> <?= e($row['question']) ?> <?= $row['is_correct'] ? status_badge('successful') : status_badge('failed') ?></p>
    <?php foreach ($row['options'] as $o): $picked = in_array($o['id'], $row['given'], true); $isRight = $row['correct'] !== null && in_array($o['id'], $row['correct'], true); ?>
      <div class="choice <?= $isRight ? 'is-correct' : ($picked && $row['correct'] !== null ? 'is-wrong' : '') ?>"><span><?= $picked ? '● ' : '○ ' ?><?= e($o['text']) ?><?= $picked ? ' <span class="small muted">(your answer)</span>' : '' ?><?= $isRight ? ' <span class="small">(correct)</span>' : '' ?></span></div>
    <?php endforeach; ?>
    <?php if ($row['explanation']): ?><p class="small muted" style="margin:.5rem 0 0"><strong>Explanation:</strong> <?= e($row['explanation']) ?></p><?php endif; ?>
  </div>
<?php endforeach; ?>
