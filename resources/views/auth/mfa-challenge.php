<span class="eyebrow">Account protection</span>
<h1>Verify it's you</h1>
<p>Your password was accepted. Enter the six-digit code from your authenticator app, or use an unused recovery code.</p>
<?php component('form-errors'); ?>
<form class="ssp-auth-form" method="post" action="/mfa/challenge">
  <?= csrf_field() ?>
  <?= form_field('code', 'Authenticator or recovery code', ['required' => true, 'autocomplete' => 'one-time-code', 'autofocus' => true]) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Verify and sign in</button>
</form>
<form method="post" action="/mfa/cancel" style="margin-top:1rem"><?= csrf_field() ?><button class="btn btn-quiet btn-block" type="submit">Cancel sign-in</button></form>
