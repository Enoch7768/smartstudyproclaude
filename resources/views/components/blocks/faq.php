<section class="section tight"><div class="container narrow" style="margin-inline:auto">
  <?php if (!empty($c['heading'])): ?><h2 data-cms-editable data-cms-field="heading"><?= e($c['heading']) ?></h2><?php endif; ?>
  <div class="faq">
    <?php foreach ($c['items'] ?? [] as $i => $it): ?>
      <details><summary data-cms-editable data-cms-field="question" data-cms-item-index="<?= (int) $i ?>"><?= e($it['question']) ?></summary><p data-cms-editable data-cms-field="answer" data-cms-item-index="<?= (int) $i ?>"><?= e($it['answer']) ?></p></details>
    <?php endforeach; ?>
  </div>
</div></section>
