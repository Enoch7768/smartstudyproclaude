<?php if (!empty($token)): ?>
<span class="eyebrow">One final step</span>
<h1 style="font-size:2rem">Choose your account password</h1>
<p>Your email link has been opened, but your account is not active yet. Set a password now to confirm the registration. This replaces any password entered before the email address was verified.</p>
<form class="ssp-auth-form" method="post" action="/verify-email/<?= e($token) ?>" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('password', 'Create your password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'minlength' => 8]) ?>
  <?= form_field('password_confirmation', 'Confirm your password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'minlength' => 8]) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Confirm email and activate account</button>
</form>
<?php else: ?>
<span class="eyebrow">One quick step</span>
<h1 style="font-size:2rem">Verify your email</h1>
<p>We sent a verification link to the address you used to register. Open that message to continue. Simply opening the link will not activate the account; you will be asked to choose a password first.</p>
<form class="ssp-auth-form" method="post" action="/verify-email/resend" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('email', 'Email address', ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Send a new verification link</button>
</form>
<p class="small" style="margin-top:1rem">Already verified? <a href="/login">Sign in</a></p>
<?php endif; ?>
