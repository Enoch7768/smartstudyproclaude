<?php $u = current_user(); $passkeyCount = count($factors['passkeys'] ?? []); ?>
<div class="page-head ssp-student-page-head"><h1>Account</h1></div>
<?php component('form-errors'); ?>
<div class="grid cols-2 ssp-account-grid">
  <form class="card ssp-account-panel" method="post" action="/dashboard/account/profile" novalidate><?= csrf_field() ?>
    <h3>Profile</h3>
    <?= form_field('name', 'Full name', ['required' => true, 'value' => $u['name'], 'autocomplete' => 'name']) ?>
    <div class="field"><label for="acct-email">Email</label><input id="acct-email" type="email" value="<?= e($u['email']) ?>" disabled><p class="help">Contact support to change your email.</p></div>
    <?= form_field('phone', 'Phone', ['type' => 'tel', 'value' => $u['phone'] ?? '', 'autocomplete' => 'tel']) ?>
    <?= form_field('country', 'Country', ['value' => $profile['country'] ?? '', 'autocomplete' => 'country-name']) ?>
    <?= form_field('bio', 'About you', ['type' => 'textarea', 'value' => $profile['bio'] ?? '', 'rows' => 3, 'maxlength' => 500]) ?>
    <button class="btn btn-primary" type="submit">Save profile</button>
  </form>
  <form class="card" method="post" action="/dashboard/account/password" novalidate<?= (!$factors['totp'] && $passkeyCount > 0) ? ' data-passkey-remove-reauth' : '' ?>><?= csrf_field() ?>
    <h3>Change password</h3>
    <?= form_field('current_password', 'Current password', ['type' => 'password', 'required' => true, 'autocomplete' => 'current-password']) ?>
    <?php if ($factors['totp']): ?>
      <?= form_field('code', 'Authenticator or unused recovery code', ['required' => true, 'autocomplete' => 'one-time-code']) ?>
    <?php elseif ($passkeyCount > 0): ?>
      <?= form_field('code', 'Unused recovery code (or verify with a passkey)', ['autocomplete' => 'one-time-code']) ?>
      <p class="small muted" role="status" aria-live="polite" data-mfa-status></p>
    <?php endif; ?>
    <?= form_field('password', 'New password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password', 'help' => 'At least 8 characters. Other devices are signed out.']) ?>
    <?= form_field('password_confirmation', 'Confirm new password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
    <button class="btn btn-primary" type="submit">Change password</button>
  </form>
  <form class="card" method="post" action="/dashboard/account/goal" novalidate><?= csrf_field() ?>
    <h3>Weekly learning goal</h3>
    <?= form_field('weekly_lessons_target', 'Lessons per week', ['type' => 'number', 'min' => 1, 'max' => 50, 'value' => $goal['target'], 'required' => true]) ?>
    <button class="btn" type="submit">Save goal</button>
  </form>
  <form class="card" method="post" action="/dashboard/account/preferences"><?= csrf_field() ?>
    <h3>Notifications</h3>
    <?= form_field('in_app_enabled', 'Show updates in the app', ['type' => 'checkbox', 'value' => $prefs['in_app_enabled']]) ?>
    <?= form_field('email_enabled', 'Email me about orders, sessions and certificates', ['type' => 'checkbox', 'value' => $prefs['email_enabled']]) ?>
    <?= form_field('marketing_enabled', 'Send me news and offers', ['type' => 'checkbox', 'value' => $prefs['marketing_enabled']]) ?>
    <p class="small muted">Payment and account notices are always sent.</p>
    <button class="btn" type="submit">Save preferences</button>
  </form>
</div>
