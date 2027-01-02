<?php $id = (int) $m['id']; ?>
<div class="page-head ssp-admin-page-head"><div><a class="small" href="/admin/media"><?= icon('back') ?> Media library</a><h1><?= e($m['original_name']) ?></h1></div></div>
<?php component('media-viewer', ['ext' => $m['extension'], 'src' => '/admin/media/' . $id . '/file', 'title' => $m['original_name'], 'subtitle' => 'Media library', 'tracks' => [], 'nextUrl' => null]); ?>
<div class="card">
  <p class="muted"><?= e($m['mime_type']) ?>, <?= number_format($m['size_bytes'] / 1048576, 2) ?> MB, <?= e($m['visibility']) ?></p>
  <h2>Used in</h2>
  <?php if ($usage): ?><ul><?php foreach ($usage as $u): ?><li><?= e($u) ?></li><?php endforeach; ?></ul><?php else: ?><p class="muted">Not used anywhere yet.</p><?php endif; ?>
  <form method="post" action="/admin/media/<?= $id ?>/rename"><?= csrf_field() ?><label class="field"><span>File name</span><input name="name" maxlength="140" value="<?= e($m['original_name']) ?>" required></label><button class="btn btn-sm" type="submit">Rename</button></form>
  <?php if ($m['media_category'] === 'images'): ?><form method="post" action="/admin/media/<?= $id ?>/alt"><?= csrf_field() ?><label class="field"><span>Image description</span><input name="alt_text" maxlength="160" value="<?= e($m['alt_text'] ?? '') ?>"></label><button class="btn btn-sm" type="submit">Save description</button></form><?php endif; ?>
  <form method="post" action="/admin/media/<?= $id ?>/replace" enctype="multipart/form-data"><?= csrf_field() ?><label class="field"><span>Replace file</span><input type="file" name="file" required></label><button class="btn btn-sm" type="submit">Replace</button></form>
  <?php if (!$usage): ?><form method="post" action="/admin/media/<?= $id ?>/delete" data-confirm="Delete this file permanently?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Delete</button></form><?php endif; ?>
</div>
