<?php
$recoveryCodes = session()->get('mfa_recovery_codes_once', []);
session()->forget('mfa_recovery_codes_once');
$passkeyCount = count($factors['passkeys']);
?>
<div class="page-head"><h1>Account security</h1><p class="muted">Add a second layer of protection to your SmartStudyPro account. MFA is available to students and administrators.</p></div>
<?php component('form-errors'); ?>
<?php if ($recoveryCodes): ?>
<section class="card" aria-labelledby="recovery-title">
  <h2 id="recovery-title">Save your recovery codes</h2>
  <p>Each code works once. Store these somewhere private. They will not be shown again.</p>
  <div class="grid cols-2"><?php foreach ($recoveryCodes as $code): ?><code><?= e($code) ?></code><?php endforeach; ?></div>
  <p class="small muted">Copy or print these codes now. Keep them private and never share them.</p>
</section>
<?php endif; ?>
<section class="card" aria-labelledby="authenticator-title">
  <h2 id="authenticator-title">Authenticator app</h2>
  <?php if ($factors['totp']): ?>
    <p class="badge badge-success">Enabled</p>
    <p>Your account requires a time-based code after your password when you sign in.</p>
    <form method="post" action="/account/security/totp/disable" class="stack">
      <?= csrf_field() ?>
      <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?= form_field('code', 'Authenticator code or unused recovery code', ['required' => true, 'autocomplete' => 'one-time-code']) ?>
      <button class="btn btn-danger" type="submit">Disable authenticator</button>
    </form>
    <p class="small muted"><?= (int) $factors['recovery_remaining'] ?> recovery codes remaining.</p>
  <?php elseif ($setupSecret): ?>
    <p>Scan this code with Google Authenticator, Microsoft Authenticator, 1Password or another TOTP app. Your account details and code timing are configured automatically.</p>
    <?php if ($setupQr): ?>
      <div class="mfa-qr-panel">
        <img class="mfa-qr-image" src="<?= e($setupQr) ?>" alt="Private QR code for setting up your SmartStudyPro authenticator" width="260" height="260">
        <div class="mfa-qr-details">
          <strong><?= e(current_user()['name'] ?? current_user()['email']) ?></strong>
          <span>SmartStudyPro</span>
          <span>6-digit code · refreshes every 30 seconds</span>
        </div>
      </div>
    <?php endif; ?>
    <details class="mfa-manual-setup">
      <summary>Can't scan the QR code? Enter the setup key manually</summary>
      <p><code class="selectable"><?= e($setupSecret) ?></code></p>
      <p class="small muted">Account: <?= e(current_user()['email']) ?> · Issuer: SmartStudyPro · SHA-1 · 6 digits · 30 seconds</p>
      <p><a href="<?= e($setupUri) ?>">Open in an authenticator app</a></p>
    </details>
    <form method="post" action="/account/security/totp/confirm" class="stack">
      <?= csrf_field() ?>
      <?= form_field('code', 'Six-digit authenticator code', ['required' => true, 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'maxlength' => 6]) ?>
      <button class="btn btn-primary" type="submit">Verify and enable</button>
    </form>
  <?php else: ?>
    <p>Authenticator apps generate sign-in codes even when your phone has no network connection.</p>
    <form method="post" action="/account/security/totp/start" class="stack"<?= (!$factors['totp'] && $passkeyCount > 0) ? ' data-totp-start-reauth' : '' ?>>
      <?= csrf_field() ?>
      <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?php if ($passkeyCount > 0): ?><?= form_field('mfa_code', 'Unused recovery code (optional if using a passkey)', ['autocomplete' => 'one-time-code']) ?><?php endif; ?>
      <button class="btn btn-primary" type="submit">Set up authenticator app</button>
      <?php if ($passkeyCount > 0): ?><p class="small muted" role="status" aria-live="polite" data-mfa-status></p><?php endif; ?>
    </form>
  <?php endif; ?>
</section>
<section class="card" aria-labelledby="passkeys-title">
  <h2 id="passkeys-title">Passkeys and physical security keys</h2>
  <p>Use fingerprint, face unlock or your device PIN, or register an external FIDO2 security key. Your biometric data stays on your device; SmartStudyPro receives a cryptographic proof.</p>
  <?php if ($passkeyCount): ?>
    <h3>Your registered passkeys</h3>
    <div class="stack">
      <?php foreach ($factors['passkeys'] as $passkey): ?>
        <form class="card" method="post" action="/account/security/passkeys/<?= (int) $passkey['id'] ?>/remove"<?= !$factors['totp'] ? ' data-passkey-remove-reauth' : '' ?>>
          <?= csrf_field() ?>
          <div class="row between"><strong><?= e($passkey['name']) ?></strong><span class="small muted">Added <?= e(local_time($passkey['created_at'], 'j M Y')) ?></span></div>
          <?php if ($factors['totp']): ?>
            <?= form_field('code', 'Authenticator or recovery code', ['required' => true, 'autocomplete' => 'one-time-code']) ?>
          <?php elseif ($passkeyCount > 0): ?>
            <?= form_field('code', 'Unused recovery code (or verify with a passkey)', ['autocomplete' => 'one-time-code']) ?>
            <?php if ($passkeyCount === 1): ?><p class="small muted">Removing your final passkey will turn off MFA for this account.</p>
            <label class="check"><input type="checkbox" name="confirm_disable_mfa" value="1" required> I understand this removes my final MFA method.</label><?php endif; ?>
          <?php endif; ?>
          <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
          <button class="btn btn-danger btn-sm" type="submit">Remove passkey</button>
          <?php if (!$factors['totp']): ?><p class="small muted" role="status" aria-live="polite" data-mfa-status></p><?php endif; ?>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <div class="stack" style="margin-top:1rem" data-passkey-totp="<?= $factors['totp'] ? '1' : '0' ?>" data-passkey-reauth="<?= (!$factors['totp'] && $passkeyCount > 0) ? '1' : '0' ?>">
    <?= csrf_field() ?>
    <?= form_field('passkey_name', 'Name this passkey', ['value' => 'My device', 'maxlength' => 80, 'help' => 'For example: My phone or Laptop security key.', 'id' => 'passkey-name']) ?>
    <?= form_field('passkey_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password', 'id' => 'passkey-password']) ?>
    <?php if ($factors['totp']): ?>
      <?= form_field('passkey_mfa_code', 'Authenticator or recovery code', ['required' => true, 'autocomplete' => 'one-time-code', 'id' => 'passkey-mfa-code']) ?>
    <?php elseif ($passkeyCount > 0): ?>
      <?= form_field('passkey_mfa_code', 'Unused recovery code (or verify with a passkey)', ['autocomplete' => 'one-time-code', 'id' => 'passkey-mfa-code']) ?>
    <?php endif; ?>
    <button class="btn btn-primary" type="button" data-passkey-register>Add a passkey or security key</button>
    <p class="small muted" role="status" aria-live="polite" data-passkey-register-status></p>
  </div>
  <p class="small muted"><?= (int) $factors['recovery_remaining'] ?> recovery codes available. Save a new set whenever you enroll your first MFA method.</p>
</section>

<section class="card" aria-labelledby="sessions-title">
  <h2 id="sessions-title">Active sessions</h2>
  <p>Review devices currently signed in to your account. You can sign out individual devices or all other sessions. Your current session is kept active.</p>
  <?php if (count($sessions) > 1): ?>
    <form method="post" action="/account/security/sessions/revoke-others" class="stack"<?= (!$factors['totp'] && $passkeyCount > 0) ? ' data-passkey-remove-reauth' : '' ?>>
      <?= csrf_field() ?>
      <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
      <?php if ($factors['totp']): ?>
        <?= form_field('code', 'Authenticator or unused recovery code', ['required' => true, 'autocomplete' => 'one-time-code']) ?>
      <?php elseif ($passkeyCount > 0): ?>
        <?= form_field('code', 'Unused recovery code (or verify with a passkey)', ['autocomplete' => 'one-time-code']) ?>
      <?php endif; ?>
      <button class="btn btn-danger btn-sm" type="submit">Sign out all other devices</button>
      <?php if (!$factors['totp'] && $passkeyCount > 0): ?><p class="small muted" role="status" aria-live="polite" data-mfa-status></p><?php endif; ?>
    </form>
  <?php endif; ?>
  <div class="stack">
    <?php foreach ($sessions as $activeSession): ?>
      <article class="card">
        <div class="row between">
          <strong><?= !empty($activeSession['is_current']) ? 'This device' : 'Other signed-in device' ?></strong>
          <?php if (!empty($activeSession['is_current'])): ?><span class="badge badge-success">Current session</span><?php endif; ?>
        </div>
        <p class="small muted">Signed in <?= e(local_time($activeSession['created_at'], 'j M Y, g:i a')) ?> · Last active <?= e(local_time($activeSession['last_activity_at'], 'j M Y, g:i a')) ?></p>
        <?php if (empty($activeSession['is_current'])): ?>
          <form method="post" action="/account/security/sessions/<?= (int) $activeSession['id'] ?>/revoke" class="stack"<?= (!$factors['totp'] && $passkeyCount > 0) ? ' data-passkey-remove-reauth' : '' ?>>
            <?= csrf_field() ?>
            <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
            <?php if ($factors['totp']): ?>
              <?= form_field('code', 'Authenticator or unused recovery code', ['required' => true, 'autocomplete' => 'one-time-code']) ?>
            <?php elseif ($passkeyCount > 0): ?>
              <?= form_field('code', 'Unused recovery code (or verify with a passkey)', ['autocomplete' => 'one-time-code']) ?>
            <?php endif; ?>
            <button class="btn btn-danger btn-sm" type="submit">Sign out this device</button>
            <?php if (!$factors['totp'] && $passkeyCount > 0): ?><p class="small muted" role="status" aria-live="polite" data-mfa-status></p><?php endif; ?>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>
