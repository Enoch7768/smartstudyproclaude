<?php
use App\\Services\\BlockRenderer;
use App\\Services\\Builder\\DocumentRenderer;

$isAbout = ($slug ?? '') === 'about';
$displayBlocks = $blocks;
$displayDocument = $document;
if ($isAbout) {
    $displayBlocks = array_values(array_filter($blocks, static fn (array $block): bool => ($block['type'] ?? '') !== 'hero'));
    $stripHeroNodes = static function (array $nodes) use (&$stripHeroNodes): array {
        $result = [];
        foreach ($nodes as $node) {
            if (!is_array($node)) continue;
            $type = (string) ($node['type'] ?? '');
            $props = (array) ($node['props'] ?? []);
            if ($type === 'hero' || ($type === 'legacy-block' && ($props['blockType'] ?? '') === 'hero')) continue;
            if (isset($node['children']) && is_array($node['children'])) {
                $node['children'] = $stripHeroNodes($node['children']);
            }
            $result[] = $node;
        }
        return $result;
    };
    if (is_array($displayDocument) && isset($displayDocument['nodes']) && is_array($displayDocument['nodes'])) {
        $displayDocument['nodes'] = $stripHeroNodes($displayDocument['nodes']);
    }
}
$first = $displayBlocks[0]['type'] ?? '';
$pageClass = !empty($isHome) ? 'ssp-home-page' : 'ssp-cms-page';
if ($isAbout) $pageClass .= ' ssp-about-page';
if ($isAbout): ?>
<section class="ssp-about-heading">
  <div class="container">
    <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page"><?= e($title) ?></li></ol></nav>
    <h1><?= e($title) ?></h1>
    <?php if (!empty($description)): ?><p><?= e($description) ?></p><?php endif; ?>
  </div>
</section>
<?php elseif (!empty($isHome) || $first === 'hero'): ?>
<?php else: ?>
<section class="section tight page-banner ssp-page-title ssp-page-title-center"><div class="container">
  <nav class="breadcrumbs ssp-catalogue-path" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li aria-current="page"><?= e($title) ?></li></ol></nav>
  <h1><?= e($title) ?></h1>
  <?php if (!empty($description)): ?><p><?= e($description) ?></p><?php endif; ?>
</div></section>
<?php endif; ?>
<div class="<?= e($pageClass) ?>" data-public-page="<?= !empty($isHome) ? 'home' : e((string) ($slug ?? '')) ?>"><?= $isAbout ? (!empty($displayDocument) ? DocumentRenderer::render($displayDocument) : BlockRenderer::render($displayBlocks, !empty($isPreview))) : (isset($renderedHtml) && is_string($renderedHtml) ? $renderedHtml : (!empty($document) ? DocumentRenderer::render($document) : BlockRenderer::render($blocks, !empty($isPreview)))) ?></div>
