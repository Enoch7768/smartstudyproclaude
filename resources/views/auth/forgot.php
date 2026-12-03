<span class="eyebrow">Account help</span>
<h1 style="font-size:2rem">Reset your password</h1>
<p class="muted">Enter your email and we will send you a link to choose a new password.</p>
<form class="ssp-auth-form" method="post" action="/forgot-password" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('email', 'Email address', ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'autofocus' => true]) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Send reset link</button>
</form>
<p class="small" style="margin-top:1rem"><a href="/login">Back to sign in</a></p>
