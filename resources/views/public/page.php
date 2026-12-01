<?php
use App\Services\BlockRenderer;
$first = $blocks[0]['type'] ?? '';
if (!empty($isHome) || $first === 'hero'):
else: ?>
<section class="section tight ssp-page-title"><div class="container"><h1 style="margin:0"><?= e($title) ?></h1></div></section>
<?php endif; ?>
<?php if (!empty($isHome)): ?><div class="ssp-home-page"><?= BlockRenderer::render($blocks) ?></div><?php else: ?><?= BlockRenderer::render($blocks) ?><?php endif; ?>
