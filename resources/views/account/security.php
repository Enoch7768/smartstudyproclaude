<?php
$recoveryCodes = session()->get('mfa_recovery_codes_once', []);
session()->forget('mfa_recovery_codes_once');
?>
<div class="page-head"><h1>Account security</h1><p class="muted">Protect your SmartStudyPro account with an authenticator app. Passkeys and security keys are being added next.</p></div>
<?php component('form-errors'); ?>
<?php if ($recoveryCodes): ?>
<section class="card" aria-labelledby="recovery-title">
  <h2 id="recovery-title">Save your recovery codes</h2>
  <p>Each code works once. Store them somewhere private. They will not be shown again.</p>
  <div class="grid cols-2"><?php foreach ($recoveryCodes as $code): ?><code><?= e($code) ?></code><?php endforeach; ?></div>
  <button class="btn" type="button" onclick="navigator.clipboard.writeText(<?= e(json_encode(implode("\n", $recoveryCodes))) ?>)">Copy recovery codes</button>
</section>
<?php endif; ?>
<section class="card">
  <h2>Authenticator app</h2>
  <?php if ($factors['totp']): ?>
    <p class="badge badge-success">Enabled</p>
    <p>Your account requires an authenticator code after your password when you sign in.</p>
    <form method="post" action="/account/security/totp/disable" class="stack">
      <?= csrf_field() ?>
      <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?= form_field('code', 'Authenticator code or unused recovery code', ['required' => true, 'autocomplete' => 'one-time-code']) ?>
      <button class="btn btn-danger" type="submit">Disable authenticator</button>
    </form>
    <p class="muted small"><?= (int) $factors['recovery_remaining'] ?> recovery codes remaining.</p>
  <?php elseif ($setupSecret): ?>
    <p>In your authenticator app, add an account manually with this setup key:</p>
    <p><code class="selectable"><?= e($setupSecret) ?></code></p>
    <p class="small muted">Account: <?= e(current_user()['email']) ?> · Type: time-based · Digits: 6 · Period: 30 seconds</p>
    <p><a href="<?= e($setupUri) ?>">Open in an authenticator app</a></p>
    <form method="post" action="/account/security/totp/confirm" class="stack">
      <?= csrf_field() ?>
      <?= form_field('code', 'Six-digit authenticator code', ['required' => true, 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'maxlength' => 6]) ?>
      <button class="btn btn-primary" type="submit">Verify and enable</button>
    </form>
  <?php else: ?>
    <p>Use an authenticator app to generate a fresh sign-in code. This works even when your phone has no network connection.</p>
    <form method="post" action="/account/security/totp/start" class="stack">
      <?= csrf_field() ?>
      <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <button class="btn btn-primary" type="submit">Set up authenticator app</button>
    </form>
  <?php endif; ?>
</section>
<section class="card">
  <h2>Passkeys and security keys</h2>
  <p>Passkeys can use your device's fingerprint, face unlock or PIN. External FIDO2 security keys are also supported by modern browsers. This enrollment option is the next MFA implementation step; it is not active yet.</p>
</section>
