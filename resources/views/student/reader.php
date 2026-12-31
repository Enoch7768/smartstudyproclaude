<div class="page-head"><div><a class="small" href="/dashboard/library"><?= icon('back') ?> My library</a><h1><?= e($product['name']) ?></h1></div></div>
<?php if (count($files) > 1): ?><div class="tabs" role="tablist"><?php foreach ($files as $f): ?><a href="/dashboard/library/<?= e($product['slug']) ?>/read?file=<?= (int) $f['id'] ?>"<?= (int) $f['id'] === (int) $current['id'] ? ' aria-current="page"' : '' ?>><?= e($f['original_name']) ?></a><?php endforeach; ?></div><?php endif; ?>
<?php $src = '/dashboard/library/' . e($product['slug']) . '/file/' . (int) $current['id']; ?>
<?php if (in_array($current['extension'], ['png', 'jpg', 'jpeg', 'webp'], true)): ?><img src="<?= $src ?>" alt="<?= e($current['original_name']) ?>" style="border:1.5px solid var(--ink);border-radius:8px;margin-inline:auto">
<?php elseif (in_array($current['extension'], ['mp4', 'webm'], true)): ?><video class="lesson-media" controls controlsList="nodownload noplaybackrate" disablepictureinpicture preload="metadata" oncontextmenu="return false" src="<?= $src ?>" aria-label="<?= e($current['original_name']) ?>"></video>
<?php elseif ($current['extension'] === 'mp3'): ?><audio controls controlsList="nodownload" preload="metadata" oncontextmenu="return false" src="<?= $src ?>"></audio>
<?php else: ?><iframe class="lesson-frame" src="<?= $src ?>" title="<?= e($product['name']) ?>"></iframe><?php endif; ?>
<p class="small muted" style="margin-top:1rem">You have online reading access to this item. It is for your personal use.</p>
