<section class="section tight"><div class="container"><figure class="ssp-cms-quote">
  <blockquote data-cms-editable data-cms-field="quote">“<?= nl2br(e($c['quote'] ?? '')) ?>”</blockquote>
  <?php if (!empty($c['author']) || !empty($c['role'])): ?><figcaption><?php if (!empty($c['author'])): ?><strong data-cms-editable data-cms-field="author"><?= e($c['author']) ?></strong><?php endif; ?><?php if (!empty($c['role'])): ?> <span data-cms-editable data-cms-field="role"><?= e($c['role']) ?></span><?php endif; ?></figcaption><?php endif; ?>
</figure></div></section>
