<?php
$formatIcon = static function (string $title, int $i): string {
    $t = strtolower($title);
    if (preg_match('/live|online|virtual/', $t)) return 'video';
    if (preg_match('/person|campus|classroom|venue/', $t)) return 'pin';
    if (preg_match('/hybrid|blend|mix/', $t)) return 'users';
    if (preg_match('/self|own pace|app|anytime/', $t)) return 'book';
    return ['book', 'video', 'pin', 'users', 'calendar', 'award'][$i % 6];
};
?>
<section class="section ssp-home-formats" id="formats"><div class="container">
  <div class="section-title">
    <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
    <?php if (!empty($c['intro'])): ?><p data-cms-editable data-cms-field="intro"><?= e($c['intro']) ?></p><?php endif; ?>
  </div>
  <div class="icon-grid">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <article class="icon-box">
        <span class="icon-box-mark" aria-hidden="true"><?= icon($formatIcon((string) $it['title'], $i)) ?></span>
        <h3 data-cms-editable data-cms-field="title" data-cms-item-index="<?= (int) $i ?>"><?= e($it['title']) ?></h3>
        <p data-cms-editable data-cms-field="text" data-cms-item-index="<?= (int) $i ?>"><?= e($it['text'] ?? '') ?></p>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
