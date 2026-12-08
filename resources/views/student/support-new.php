<div class="page-head ssp-student-page-head"><div><a class="small" href="/dashboard/support"><?= icon('back') ?> Academic support</a><h1>Tell us what you need help with</h1><p class="muted">Share the context, your level and the deadline. A clear brief helps us give useful support.</p></div></div>
<?php component('form-errors'); ?>
<form method="post" action="/dashboard/support" enctype="multipart/form-data" class="card stack" style="max-width:850px"><?= csrf_field() ?>
  <div class="form-grid">
    <div class="field"><label for="category">What do you need?</label><select id="category" name="category" required><option value="homework_help">Homework help</option><option value="science_project">Science project support</option><option value="academic_guidance">Academic guidance</option></select></div>
    <div class="field"><label for="subject_area">Subject or project area</label><input id="subject_area" name="subject_area" required maxlength="100" placeholder="e.g. Biology, Mathematics, Renewable energy"></div>
    <div class="field"><label for="academic_level">Academic level</label><input id="academic_level" name="academic_level" required maxlength="80" placeholder="e.g. Senior 4, Diploma, First year"></div>
    <div class="field"><label for="deadline_at">When do you need it? <span class="muted">(optional)</span></label><input id="deadline_at" name="deadline_at" type="datetime-local"></div>
  </div>
  <div class="field"><label for="title">Request title</label><input id="title" name="title" required minlength="5" maxlength="140" placeholder="A short description of what you need"></div>
  <div class="field"><label for="description">Explain what you're working on</label><textarea id="description" name="description" rows="7" required minlength="20" maxlength="5000" placeholder="What is the question or project? What have you tried so far? Where are you getting stuck?"></textarea><small class="muted">Include the exact question or project brief where possible. Do not include passwords or sensitive personal information.</small></div>
  <div class="field"><label for="attachments">Add supporting files <span class="muted">(optional, up to 5)</span></label><input id="attachments" name="attachments[]" type="file" multiple accept=".pdf,.txt,.docx,.xlsx,.pptx,.jpg,.jpeg,.png,.webp"><small class="muted">Files are private to you and the SmartStudyPro team. ZIP archives are not accepted.</small></div>
  <div class="row between"><a class="btn" href="/dashboard/support">Cancel</a><button class="btn btn-primary" type="submit">Send support request <?= icon('arrow-right') ?></button></div>
</form>
