<?php
use App\Services\BlockRenderer;
$first = $blocks[0]['type'] ?? '';
if (!empty($isHome) || $first === 'hero'):
else: ?>
<section class="section tight ssp-page-title"><div class="container"><h1 style="margin:0"><?= e($title) ?></h1></div></section>
<?php endif; ?>
<?= BlockRenderer::render($blocks) ?>
