<section class="cta-band section"><div class="container cta-inner">
  <div class="cta-copy"><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php if (!empty($c['text'])): ?><p data-cms-editable data-cms-field="text"><?= e($c['text']) ?></p><?php endif; ?></div>
  <a class="btn btn-primary btn-lg" href="<?= e($c['button_url']) ?>"><?= e($c['button_label']) ?> <?= icon('arrow') ?></a>
</div></section>
