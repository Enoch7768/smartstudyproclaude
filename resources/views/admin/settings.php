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
  <?= form_field('nav_main', 'Main navigation (one link per line: Label | /path)', ['type' => 'textarea', 'rows' => 6, 'value' => $navMain]) ?>
  <?= form_field('nav_footer', 'Footer links', ['type' => 'textarea', 'rows' => 5, 'value' => $navFooter]) ?>
  <button class="btn btn-primary" type="submit">Save settings</button>
</form>
<div class="card ssp-admin-panel"><h3>Integrations</h3><p class="small muted">Secrets live in the server's .env file and are never shown here.</p>
  <ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($integrations as $name => $on): ?><li class="row between"><span><?= e($name) ?></span><?= $on ? status_badge('active') : '<span class="badge badge-neutral">Not configured</span>' ?></li><?php endforeach; ?></ul></div>
</div>
