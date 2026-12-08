<span class="eyebrow">Welcome back</span>
<h1 style="font-size:2rem">Sign in</h1>
<?php if (!empty($expired)): ?><div class="alert alert-info"><?= icon('info') ?><div>Your session expired. Please sign in again.</div></div><?php endif; ?>
<?php if ((new \\App\\Integrations\\GoogleOAuth())->configured()): ?>
<a class="ssp-google-button" href="/auth/google"><span class="ssp-google-mark" aria-hidden="true">G</span><span>Continue with Google</span></a>
<div class="ssp-auth-divider"><span>or use your email</span></div>
<?php endif; ?>
<form class="ssp-auth-form" method="post" action="/login" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('email', 'Email address', ['type' => 'email', 'required' => true, 'autocomplete' => 'username', 'autofocus' => true]) ?>
  <?= form_field('password', 'Password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Sign in</button>
</form>
<p class="row between small" style="margin-top:1rem"><a href="/forgot-password">Forgot your password?</a><span>New here? <a href="/register">Create an account</a></span></p>
