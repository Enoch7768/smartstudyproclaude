<section class="section tight"><div class="container"><div class="detail-grid">
  <div>
    <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
    <?php if (!empty($c['intro'])): ?><p class="muted" data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
    <form method="post" action="/contact" class="card" novalidate>
      <?= csrf_field() ?>
      <?php component('form-errors'); ?>
      <?= form_field('name', 'Your name', ['required' => true, 'autocomplete' => 'name', 'maxlength' => 100]) ?>
      <?= form_field('email', 'Email address', ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'maxlength' => 190]) ?>
      <?= form_field('message', 'How can we help?', ['type' => 'textarea', 'required' => true, 'maxlength' => 3000, 'rows' => 6]) ?>
      <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <button class="btn btn-primary" type="submit">Send message</button>
    </form>
  </div>
  <aside class="card">
    <h3>Other ways to reach us</h3>
    <dl class="kv">
      <?php if ($v = \App\Services\SettingsService::get('contact_email')): ?><dt>Email</dt><dd><?= e($v) ?></dd><?php endif; ?>
      <?php if ($v = \App\Services\SettingsService::get('contact_phone')): ?><dt>Phone</dt><dd><?= e($v) ?></dd><?php endif; ?>
      <?php if ($v = \App\Services\SettingsService::get('contact_address')): ?><dt>Address</dt><dd><?= e($v) ?></dd><?php endif; ?>
    </dl>
  </aside>
</div></div></section>
