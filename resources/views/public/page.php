<?php
use App\Services\BlockRenderer;
use App\Services\Builder\DocumentRenderer;
$first = $blocks[0]['type'] ?? '';
if (!empty($isHome) || $first === 'hero'):
else: ?>
<section class="section tight page-banner ssp-page-title ssp-page-title-center"><div class="container">
  <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page"><?= e($title) ?></li></ol></nav>
  <h1><?= e($title) ?></h1>
  <?php if (!empty($description)): ?><p><?= e($description) ?></p><?php endif; ?>
</div></section>
<?php endif; ?>
<div class="<?= !empty($isHome) ? 'ssp-home-page' : 'ssp-cms-page' ?>"><?= isset($renderedHtml) && is_string($renderedHtml) ? $renderedHtml : (!empty($document) ? DocumentRenderer::render($document) : BlockRenderer::render($blocks, !empty($isPreview))) ?></div>
