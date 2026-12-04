<section class="section"><div class="narrow">
  <span class="eyebrow">Certificate check</span>
  <h1>Verify a certificate</h1>
  <form method="post" action="/verify" class="row" style="align-items:flex-end;margin-bottom:2rem"><?= csrf_field() ?>
    <div class="field grow" style="margin:0"><label for="number">Certificate number</label><input id="number" name="number" value="<?= e($number) ?>" placeholder="SSP-2026-ABCD1234" autocomplete="off"></div>
    <button class="btn btn-primary" type="submit">Verify</button>
  </form>
  <?php if ($searched && $result): ?>
    <div class="card" style="border-color:<?= $result['revoked'] || $result['signature_valid'] === false ? 'var(--danger)' : 'var(--success)' ?>">
      <?php if ($result['revoked']): ?>
        <?= status_badge('failed') ?> <strong>This certificate has been revoked.</strong>
      <?php elseif ($result['signature_valid'] === true): ?>
        <?= status_badge('successful') ?> <strong>This certificate is valid. Its digital signature is verified.</strong>
      <?php elseif ($result['signature_valid'] === false): ?>
        <?= status_badge('failed') ?> <strong>The signature check failed. This certificate may have been altered.</strong>
      <?php else: ?>
        <span class="badge badge-warning">Legacy record</span> <strong>This certificate predates digital signing.</strong>
      <?php endif; ?>
      <dl class="kv" style="margin-top:1rem"><dt>Certificate</dt><dd class="code"><?= e($result['number']) ?></dd><dt>Course</dt><dd><?= e($result['course']) ?></dd><dt>Holder</dt><dd><?= e($result['holder']) ?></dd><dt>Issued</dt><dd><?= e(local_time($result['issued_at'], 'j F Y')) ?></dd></dl>
    </div>
  <?php elseif ($searched): ?>
    <div class="alert alert-error"><?= icon('alert') ?><div><strong>No certificate found</strong>Check the number and try again.</div></div>
  <?php endif; ?>
</div></section>