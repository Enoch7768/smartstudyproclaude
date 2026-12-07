<?php $id = (int) $a['id']; ?>
<div class="page-head ssp-admin-page-head"><div><a class="small" href="/admin/courses/<?= (int) $a['course_id'] ?>?tab=assessments"><?= icon('back') ?> <?= e($a['course_title']) ?></a><h1><?= e($a['title']) ?></h1></div>
<div class="actions"><?= status_badge($a['status']) ?>
<?php if ($a['status'] !== 'published'): ?><form method="post" action="/admin/assessments/<?= $id ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="published"><button class="btn btn-primary btn-sm" type="submit">Publish</button></form>
<?php else: ?><form method="post" action="/admin/assessments/<?= $id ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="draft"><button class="btn btn-sm" type="submit" data-no-loading>Unpublish</button></form><?php endif; ?></div></div>
<?php component('form-errors'); ?>
<div class="grid cols-2" style="align-items:start">
  <?php if (!$attempts): ?><form class="card ssp-admin-form" method="post" action="/admin/assessments/<?= $id ?>" novalidate><?= csrf_field() ?><h3>Settings</h3>
    <?= form_field('title', 'Title', ['required' => true, 'value' => $a['title']]) ?>
    <?= form_field('instructions', 'Instructions', ['type' => 'textarea', 'rows' => 3, 'value' => $a['instructions']]) ?>
    <div class="form-grid"><?= form_field('passing_score', 'Pass mark (%)', ['type' => 'number', 'min' => 0, 'max' => 100, 'value' => $a['passing_score'], 'required' => true]) ?><?= form_field('time_limit_minutes', 'Time limit (min)', ['type' => 'number', 'min' => 1, 'value' => $a['time_limit_minutes']]) ?><?= form_field('max_attempts', 'Max attempts', ['type' => 'number', 'min' => 1, 'value' => $a['max_attempts']]) ?></div>
    <button class="btn btn-primary" type="submit">Save settings</button>
    <?php if ($attempts): ?><p class="small muted" style="margin-top:.75rem"><?= (int) $attempts ?> attempt(s) recorded. Question content and scoring rules are locked after the first attempt to protect student results.</p><?php endif; ?>
  </form><?php else: ?><div class="card"><p class="muted">Students have started this assessment. Questions are locked so their recorded answers and scores remain accurate.</p></div><?php endif; ?>
  <?php if (!$attempts): ?><form class="card ssp-admin-form" method="post" action="/admin/assessments/<?= $id ?>/questions" novalidate><?= csrf_field() ?>
    <h3><?= $editing ? 'Edit question' : 'Add a question' ?></h3>
    <?php if ($editing): ?><input type="hidden" name="question_id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>
    <?= form_field('question_type', 'Type', ['type' => 'select', 'options' => ['single_choice' => 'Single choice', 'multiple_choice' => 'Multiple choice', 'true_false' => 'True or false'], 'value' => $editing['question_type'] ?? 'single_choice']) ?>
    <?= form_field('question_text', 'Question', ['type' => 'textarea', 'rows' => 2, 'required' => true, 'value' => $editing['question_text'] ?? '']) ?>
    <?= form_field('options_text', 'Options, one per line. Start the correct one(s) with *', ['type' => 'textarea', 'rows' => 5, 'value' => $editing ? $svc->optionsText($editing) : '', 'help' => 'Example: *Kampala. Not needed for true or false.']) ?>
    <?php $tf = $editing && $editing['question_type'] === 'true_false' ? (json_decode($editing['correct_answer_json'], true)[0] ?? 'true') : 'true'; ?>
    <?= form_field('tf_answer', 'Correct answer (true or false questions)', ['type' => 'select', 'options' => ['true' => 'True', 'false' => 'False'], 'value' => $tf]) ?>
    <div class="form-grid"><?= form_field('points', 'Points', ['type' => 'number', 'min' => 1, 'value' => $editing['points'] ?? 1, 'required' => true]) ?></div>
    <?= form_field('explanation', 'Explanation (shown after submitting)', ['type' => 'textarea', 'rows' => 2, 'value' => $editing['explanation'] ?? '']) ?>
    <button class="btn btn-primary" type="submit"><?= $editing ? 'Update question' : 'Add question' ?></button> <?php if ($editing): ?><a class="btn btn-ghost" href="/admin/assessments/<?= $id ?>">Cancel</a><?php endif; ?>
  </form><?php else: ?><div class="card"><p class="muted">Students have started this assessment. Questions are locked so their recorded answers and scores remain accurate.</p></div><?php endif; ?>
</div>
<h2 class="ssp-admin-section-heading">Questions (<?= count($questions) ?>)</h2>
<?php if (!$questions): ?><p class="muted">No questions yet.</p><?php endif; ?>
<?php foreach ($questions as $i => $q): $correct = json_decode($q['correct_answer_json'], true) ?: []; ?>
  <div class="card" style="margin-bottom:.75rem"><div class="row between" style="align-items:flex-start"><div><strong><?= $i + 1 ?>. <?= e($q['question_text']) ?></strong> <span class="tag"><?= e(str_replace('_', ' ', $q['question_type'])) ?></span> <span class="small muted"><?= (int) $q['points'] ?> pt</span>
    <ul style="margin:.5rem 0 0;padding-left:1.2rem"><?php foreach ($svc->options($q) as $o): ?><li><?= in_array($o['id'], $correct, true) ? '<strong>' . e($o['text']) . ' ✓</strong>' : e($o['text']) ?></li><?php endforeach; ?></ul></div>
    <?php if (!$attempts): ?><div class="actions"><a class="btn btn-sm" href="/admin/assessments/<?= $id ?>?question=<?= (int) $q['id'] ?>">Edit</a><form method="post" action="/admin/assessments/<?= $id ?>/questions/<?= (int) $q['id'] ?>/delete" data-confirm="Delete this question?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Delete</button></form></div><?php else: ?><span class="small muted">Locked after attempts</span><?php endif; ?></div></div>
<?php endforeach; ?>
<form method="post" action="/admin/assessments/<?= $id ?>/delete" data-confirm="Delete this assessment permanently?" style="margin-top:1.5rem"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-no-loading>Delete assessment</button></form>
