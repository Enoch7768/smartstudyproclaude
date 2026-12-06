<div class="page-head ssp-student-page-head"><div><span class="eyebrow">Your achievements</span><h1>Certificates</h1><p class="muted">A permanent record of the learning you have completed.</p></div></div>
<?php if (!$items): ?>
  <?php component('empty', ['title' => 'Your next achievement starts here', 'text' => 'Complete a course, including any required assessments, and your certificate will appear here, ready to print and share.', 'icon' => 'award', 'action_url' => '/dashboard/courses', 'action_label' => 'Explore my courses']); ?>
<?php else: ?>
  <div class="grid cols-2 ssp-certificate-grid">
  <?php foreach ($items as $c): ?>
    <article class="card cert-gallery-card">
      <div class="cert-gallery-preview" aria-hidden="true"><div><div class="cert-gallery-brand">SmartStudyPro</div><div class="cert-gallery-title">Certificate<br>of Achievement</div><div class="cert-gallery-name"><?= e($c['course_title_snapshot']) ?></div></div></div>
      <div class="cert-gallery-body">
        <div class="row between" style="align-items:center;margin-bottom:.6rem"><span class="tag">Certificate earned</span><?= $c['revoked_at'] ? status_badge('cancelled') : status_badge('successful') ?></div>
        <h3><?= e($c['course_title_snapshot']) ?></h3>
        <p class="small muted">Issued <?= e(local_time($c['issued_at'], 'j F Y')) ?></p>
        <p class="small code"><?= e($c['certificate_number']) ?></p>
        <div class="actions">
          <?php if (!$c['revoked_at']): ?><a class="btn btn-primary btn-sm" href="/dashboard/certificates/<?= e($c['public_id']) ?>" target="_blank" rel="noopener">View certificate</a><?php endif; ?>
          <a class="btn btn-sm" href="/verify/<?= e($c['certificate_number']) ?>">Check certificate</a>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
<?php endif; ?>