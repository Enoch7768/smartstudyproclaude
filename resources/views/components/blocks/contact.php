<?php
$cEmail = (string) \App\Services\SettingsService::get('contact_email');
$cPhone = (string) \App\Services\SettingsService::get('contact_phone');
$cAddress = (string) \App\Services\SettingsService::get('contact_address');
$infoCards = array_filter([['pin', 'Location', $cAddress, null], ['phone', 'Call Us', $cPhone, $cPhone !== '' ? 'tel:' . preg_replace('/[^0-9+]/', '', $cPhone) : null], ['mail', 'Email Us', $cEmail, $cEmail !== '' ? 'mailto:' . $cEmail : null]], static fn ($row) => $row[2] !== '');
?>
<section class="section ssp-contact"><div class="container ssp-contact-grid">
  <?php if ($infoCards): ?>
  <div class="ssp-contact-info">
    <?php foreach ($infoCards as [$ico, $label, $value, $href]): ?>
      <div class="ssp-info-card"><span class="ssp-info-icon" aria-hidden="true"><?= icon($ico) ?></span><div><h3><?= e($label) ?></h3><p><?php if ($href): ?><a href="<?= e($href) ?>"><?= e($value) ?></a><?php else: ?><?= e($value) ?><?php endif; ?></p></div></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="ssp-contact-form">
    <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
    <?php if (!empty($c['intro'])): ?><p class="muted" data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
    <form method="post" action="/contact" novalidate>
      <?= csrf_field() ?>
      <?php component('form-errors'); ?>
      <div class="ssp-contact-row">
        <?= form_field('name', 'Your Name', ['required' => true, 'autocomplete' => 'name', 'maxlength' => 100]) ?>
        <?= form_field('email', 'Your Email', ['type' => 'email', 'required' => true, 'autocomplete' => 'email', 'maxlength' => 190]) ?>
      </div>
      <?= form_field('message', 'Message', ['type' => 'textarea', 'required' => true, 'maxlength' => 3000, 'rows' => 6]) ?>
      <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <button class="btn btn-primary btn-block btn-lg" type="submit">Send Message</button>
    </form>
  </div>
</div></section>
