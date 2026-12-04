<section class="section"><div class="narrow">
  <div class="credential-check-brand"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro"><span>Official credential registry</span></div>
  <span class="eyebrow">Credential registry</span>
  <h1>Verify a certificate</h1>
  <p class="muted">Confirm that a SmartStudyPro learning achievement was issued by us and remains valid.</p>
  <form method="post" action="/verify" class="row" style="align-items:flex-end;margin:1.5rem 0 2rem"><?= csrf_field() ?>
    <div class="field grow" style="margin:0"><label for="number">Certificate number</label><input id="number" name="number" value="<?= e($number) ?>" placeholder="SSP-2026-4F8A2C91D7B3E6A0" autocomplete="off" spellcheck="false" autocapitalize="characters"></div>
    <button class="btn btn-primary" type="submit">Check credential</button>
  </form>
  <?php if ($searched && $result): ?>
    <section class="credential-check" aria-live="polite">
      <header class="credential-check-head">
        <div><span class="eyebrow">SmartStudyPro · Credential record</span><h2 style="margin:.35rem 0 0"><?= $result['revoked'] ? 'Credential revoked' : ($result['signature_valid'] === true ? 'Cryptographic signature verified' : ($result['signature_valid'] === false ? 'Signature check failed' : 'Legacy registry record')) ?></h2></div>
        <div class="credential-check-mark" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="M24 4 29 9.2 36.2 8.5 38 15.5 44 20 41 26.5 43 33.5 36.2 36.2 32.5 42.5 25.5 40.5 19 44 14.5 38 7.5 36 8 28.8 4 23 9 17.5 9 10.5 16.2 9.5 24 4Z" stroke="currentColor" stroke-width="1.5"/><path d="m15 24 6 6 12-13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
      </header>
      <p class="credential-check-status <?= $result['revoked'] ? 'revoked' : ($result['signature_valid'] === true ? 'valid' : ($result['signature_valid'] === false ? 'invalid' : 'legacy')) ?>" style="margin:1.2rem 0 0"><?php if ($result['revoked']): ?>This certificate has been revoked<?php elseif ($result['signature_valid'] === true): ?>The Ed25519 digital signature is valid and the credential data is unchanged<?php elseif ($result['signature_valid'] === false): ?>The signature is invalid or the certificate data has been altered. Do not rely on this credential.<?php else: ?>This certificate predates cryptographic signing and is registry-only.<?php endif; ?></p>
      <dl class="credential-check-details">
        <div><dt>Certificate number</dt><dd class="code"><?= e($result['number']) ?></dd></div>
        <div><dt>Issue date</dt><dd><?= e(local_time($result['issued_at'], 'j F Y')) ?></dd></div>
        <div><dt>Programme completed</dt><dd><?= e($result['course']) ?></dd></div>
        <div><dt>Certificate holder</dt><dd><?= e($result['holder']) ?></dd></div>
      </dl>
    </section>
  <?php elseif ($searched): ?>
    <div class="alert alert-error" role="alert"><?= icon('alert') ?><div><strong>No matching certificate</strong>Check the certificate number and try again.</div></div>
  <?php endif; ?>
</div></section>