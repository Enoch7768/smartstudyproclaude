<div class="no-print" style="padding:1rem;text-align:center"><button class="btn btn-primary" type="button" id="print-btn">Print or save as PDF</button> <a class="btn" href="/dashboard/certificates">Back</a></div>
<div class="cert">
  <span class="meta">Certificate of completion</span>
  <h1><?= e(config('app.name')) ?></h1>
  <p>This certifies that</p>
  <div class="name"><?= e($cert['student_name_snapshot']) ?></div>
  <p>has successfully completed</p>
  <h2 style="font-size:1.8rem"><?= e($cert['course_title_snapshot']) ?></h2>
  <p class="meta" style="margin-top:2rem">Issued <?= e(local_time($cert['issued_at'], 'j F Y')) ?><br>Certificate no. <?= e($cert['certificate_number']) ?><br>Verify at <?= e(abs_url('/verify/' . $cert['certificate_number'])) ?></p>
  <?php if ($cert['revoked_at']): ?><p style="color:#b42318;font-weight:700">This certificate has been revoked.</p><?php endif; ?>
</div>
<script src="<?= e(asset('js/print.js')) ?>" defer></script>
