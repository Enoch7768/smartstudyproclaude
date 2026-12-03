<section class="section tight"><div class="container narrow" style="margin-inline:auto">
  <?php if (!empty($c['heading'])): ?><h2><?= e($c['heading']) ?></h2><?php endif; ?>
  <div class="faq">
    <?php foreach ($c['items'] ?? [] as $it): ?>
      <details><summary><?= e($it['question']) ?></summary><p><?= e($it['answer']) ?></p></details>
    <?php endforeach; ?>
  </div>
</div></section>
