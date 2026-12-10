<span class="eyebrow">Account protection</span>
<h1>Verify it's you</h1>
<p>Your password was accepted. Enter the six-digit code from your authenticator app, use a one-time recovery code, or continue with a passkey/security key.</p>
<?php component('form-errors'); ?>
<form class="ssp-auth-form" method="post" action="/mfa/challenge">
  <?= csrf_field() ?>
  <?= form_field('code', 'Authenticator or recovery code', ['required' => true, 'autocomplete' => 'one-time-code', 'autofocus' => true]) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Verify and sign in</button>
</form>
<?php if (!empty($hasPasskeys)): ?>
<div style="margin-top:1rem">
  <?= csrf_field() ?>
  <button class="btn btn-block" type="button" data-passkey-login>Use a passkey or security key</button>
  <p class="small muted" role="status" aria-live="polite" data-mfa-status></p>
</div>
<?php endif; ?>
<form method="post" action="/mfa/cancel" style="margin-top:1rem"><?= csrf_field() ?><button class="btn btn-quiet btn-block" type="submit">Cancel sign-in</button></form>
