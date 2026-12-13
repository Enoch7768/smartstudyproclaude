<div class="page-head ssp-student-page-head ssp-assessment-head"><div><h1><?= e($assessment['title']) ?></h1><p class="muted" style="margin:0">Pass mark <?= (int) $assessment['passing_score'] ?>% · <?= count($questions) ?> questions · attempt <?= (int) $attempt['attempt_number'] ?></p></div>
<?php if ($secondsLeft !== null): ?><div class="timer" id="timer" data-seconds="<?= (int) $secondsLeft ?>" role="timer" aria-live="off">--:--</div><?php endif; ?></div>
<?php if ($secondsLeft === 0): ?><p class="muted" role="status">Time is up. Your answers from this tab are saved; submit them now. The server allows a short delivery grace period, but no extra answering time.</p><?php endif; ?>
<?php if ($assessment['instructions']): ?><div class="prose" style="margin-bottom:1.5rem"><?= markup($assessment['instructions']) ?></div><?php endif; ?>
<form method="post" action="/dashboard/attempts/<?= (int) $attempt['id'] ?>/submit" id="attempt-form" data-attempt-id="<?= (int) $attempt['id'] ?>" data-confirm="Submit your answers? You cannot change them after submitting." data-no-loading>
  <?= csrf_field() ?>
  <?php foreach ($questions as $i => $q): $multi = $q['question_type'] === 'multiple_choice'; ?>
    <div class="question ssp-question-card"><fieldset>
      <legend><span class="muted">Question <?= $i + 1 ?> · <?= (int) $q['points'] ?> pt<?= $q['points'] > 1 ? 's' : '' ?></span><br><?= e($q['question_text']) ?><?= $multi ? ' <span class="small muted">(choose all that apply)</span>' : '' ?></legend>
      <?php foreach ($q['options'] as $o): ?>
        <label class="choice"><input type="<?= $multi ? 'checkbox' : 'radio' ?>" name="q[<?= (int) $q['id'] ?>]<?= $multi ? '[]' : '' ?>" value="<?= e($o['id']) ?>"><span><?= e($o['text']) ?></span></label>
      <?php endforeach; ?>
    </fieldset></div>
  <?php endforeach; ?>
  <button class="btn btn-primary btn-lg" type="submit">Submit answers</button>
</form>
