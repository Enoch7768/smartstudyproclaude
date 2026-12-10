<span class="eyebrow">Start learning</span>
<h1 style="font-size:2rem">Create your account</h1>
<?php if ((new \App\Integrations\GoogleOAuth())->configured()): ?>
<form method="post" action="/auth/google/consent" class="ssp-google-consent-form">
  <?= csrf_field() ?>
  <label class="field check"><input type="checkbox" name="terms" value="1" required><span>I agree to the <a href="/terms" target="_blank" rel="noopener">Terms</a> and acknowledge the <a href="/privacy" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>
  <button class="ssp-google-button" type="submit"><span class="ssp-google-mark" aria-hidden="true">G</span><span>Continue with Google</span></button>
</form>
<div class="ssp-auth-divider"><span>or use your email</span></div>
<?php endif; ?>
<form class="ssp-auth-form" method="post" action="/register" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('name', 'Full name', ['required' => true, 'autocomplete' => 'name', 'autofocus' => true]) ?>
  <?= form_field('email', 'Email address', ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
  <?= form_field('phone', 'Phone (optional)', ['type' => 'tel', 'autocomplete' => 'tel']) ?>
  <?= form_field('password', 'Password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 8 characters.']) ?>
  <?= form_field('password_confirmation', 'Confirm password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <?= form_field('terms', 'I agree to the <a href="/terms" target="_blank" rel="noopener">terms</a> and <a href="/privacy" target="_blank" rel="noopener">privacy policy</a>', ['type' => 'checkbox', 'required' => true, 'html' => true]) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Create account</button>
</form>
<p class="small" style="margin-top:1rem">Already have an account? <a href="/login">Sign in</a></p>
