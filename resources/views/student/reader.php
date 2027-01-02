<div class="page-head"><div><a class="small" href="/dashboard/library"><?= icon('back') ?> My library</a><h1><?= e($product['name']) ?></h1></div></div>
<?php if (count($files) > 1): ?><div class="tabs" role="tablist"><?php foreach ($files as $f): ?><a href="/dashboard/library/<?= e($product['slug']) ?>/read?file=<?= (int) $f['id'] ?>"<?= (int) $f['id'] === (int) $current['id'] ? ' aria-current="page"' : '' ?>><?= e($f['original_name']) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php
$base = '/dashboard/library/' . $product['slug'] . '/file/';
$tracks = [];
foreach ($files as $f) {
    if (in_array($f['extension'], ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac', 'wma'], true)) {
        $tracks[] = ['src' => $base . (int) $f['id'], 'title' => pathinfo($f['original_name'], PATHINFO_FILENAME)];
    }
}
component('media-viewer', ['ext' => $current['extension'], 'src' => $base . (int) $current['id'], 'title' => $current['original_name'], 'subtitle' => $product['name'], 'tracks' => $tracks, 'nextUrl' => null]);
?>
<p class="small muted" style="margin-top:1rem">You have online reading access to this item. It is for your personal use.</p>
