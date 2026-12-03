<span class="eyebrow">Almost done</span>
<h1 style="font-size:2rem">Choose a new password</h1>
<form class="ssp-auth-form" method="post" action="/reset-password/<?= e($token) ?>" novalidate>
  <?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('password', 'New password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 8 characters.', 'autofocus' => true]) ?>
  <?= form_field('password_confirmation', 'Confirm new password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
  <button class="btn btn-primary btn-block btn-lg" type="submit">Update password</button>
</form>
