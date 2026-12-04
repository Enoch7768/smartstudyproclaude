<div class="no-print" style="padding:1rem;text-align:center"><button class="btn btn-primary" type="button" id="print-btn">Print or save as PDF</button> <a class="btn" href="/dashboard/certificates">Back</a></div>
<div class="cert">
  <?php if (!empty($cert['signature_payload']) && !empty($cert['signature']) && !empty($cert['signature_key_id'])): ?>
    <script type="application/json" id="ssp-credential-proof"><?= json_encode(['type' => 'Ed25519', 'key_id' => $cert['signature_key_id'], 'payload' => $cert['signature_payload'], 'signature' => $cert['signature']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?></script>
  <?php endif; ?>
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