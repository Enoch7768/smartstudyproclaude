<section class="cta-band section"><div class="container row between">
  <div class="read"><h2><?= e($c['heading']) ?></h2><?php if (!empty($c['text'])): ?><p style="margin:0;opacity:.9"><?= e($c['text']) ?></p><?php endif; ?></div>
  <a class="btn btn-accent btn-lg" href="<?= e($c['button_url']) ?>"><?= e($c['button_label']) ?> <?= icon('arrow') ?></a>
</div></section>
