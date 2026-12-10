<span class="eyebrow">One quick step</span>
<h1 style="font-size:2rem">Verify your email</h1>
<p>We sent a verification link to the address you used to register. Open that message and follow the link within 24 hours. SmartStudyPro creates your account only after the email address is confirmed.</p>
<form class="ssp-auth-form" method="post" action="/verify-email/resend" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('email', 'Email address', ['type' => 'email', 'required' => true, 'autocomplete' => 'email']) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Send a new verification link</button>
</form>
<p class="small" style="margin-top:1rem">Already verified? <a href="/login">Sign in</a></p>
