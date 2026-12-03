<div class="page-head ssp-admin-page-head"><h1>Settings</h1></div>
<?php component('form-errors'); ?>
<div class="grid cols-2 ssp-admin-settings-grid" style="align-items:start">
<form class="card ssp-admin-form" method="post" action="/admin/settings" novalidate><?= csrf_field() ?>
  <h3>Site and contact</h3>
  <?= form_field('site_tagline', 'Tagline', ['required' => true, 'value' => $tagline]) ?>
  <?= form_field('contact_email', 'Contact email', ['type' => 'email', 'required' => true, 'value' => $email, 'help' => 'Contact form messages are sent here.']) ?>
  <?= form_field('contact_phone', 'Phone', ['value' => $phone]) ?>
  <?= form_field('contact_address', 'Address', ['value' => $address]) ?>
  <?= form_field('ai_daily_token_limit', 'AI daily token limit per student', ['type' => 'number', 'min' => 0, 'value' => $aiLimit, 'help' => 'Leave empty to use the server default.']) ?>
  <section class="ssp-admin-nav-editor" data-nav-editor><div class="ssp-admin-nav-editor-head"><div><label for="nav-main-source">Main navigation</label><p class="help">Drag links to reorder them. Use the arrow buttons for keyboard access.</p></div><button class="btn btn-sm" type="button" data-nav-add>Add link</button></div><textarea id="nav-main-source" name="nav_main" rows="6" data-nav-source><?= e($navMain) ?></textarea><div class="ssp-admin-nav-items" data-nav-items></div></section>
  <section class="ssp-admin-nav-editor" data-nav-editor><div class="ssp-admin-nav-editor-head"><div><label for="nav-footer-source">Footer links</label><p class="help">Keep legal and support links easy to find.</p></div><button class="btn btn-sm" type="button" data-nav-add>Add link</button></div><textarea id="nav-footer-source" name="nav_footer" rows="5" data-nav-source><?= e($navFooter) ?></textarea><div class="ssp-admin-nav-items" data-nav-items></div></section>
  <button class="btn btn-primary" type="submit">Save settings</button>
</form>
<div class="card ssp-admin-panel"><h3>Integrations</h3><p class="small muted">Secrets live in the server's .env file and are never shown here.</p>
  <ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($integrations as $name => $on): ?><li class="row between"><span><?= e($name) ?></span><?= $on ? status_badge('active') : '<span class="badge badge-neutral">Not configured</span>' ?></li><?php endforeach; ?></ul></div>
</div>
