<?php $id = (int) $p['id']; $digital = $p['product_type'] === 'digital'; $cur = $p['currency']; $tabs = ['details' => 'Details', 'pricing' => 'Pricing'] + ($digital ? ['files' => 'Files'] : ['inventory' => 'Stock']); ?>
<div class="page-head ssp-admin-page-head ssp-admin-editor-head"><div><a class="small" href="/admin/products"><?= icon('back') ?> Products</a><h1><?= e($p['name']) ?></h1></div>
  <div class="actions"><?= status_badge($p['status']) ?><span class="tag"><?= e($p['product_type']) ?></span><a class="btn btn-sm" href="/products/<?= e($p['slug']) ?>" target="_blank">View public page</a>
  <?php if ($p['status'] !== 'published'): ?><form method="post" action="/admin/products/<?= $id ?>/status"><?= csrf_field() ?><input type="hidden" name="status" value="published"><button class="btn btn-primary btn-sm" type="submit">Publish</button></form>
  <?php else: ?><form method="post" action="/admin/products/<?= $id ?>/status" data-confirm="Unpublish this product?"><?= csrf_field() ?><input type="hidden" name="status" value="draft"><button class="btn btn-sm" type="submit" data-no-loading>Unpublish</button></form><?php endif; ?></div></div>
<?php if ($p['status'] !== 'published' && $problems): ?><div class="alert alert-warning"><?= icon('alert') ?><div><strong>Before you can publish</strong><ul style="margin:.25rem 0 0;padding-left:1.1rem"><?php foreach ($problems as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
<nav class="tabs ssp-admin-tabs ssp-admin-editor-tabs"><?php foreach ($tabs as $k => $l): ?><a href="/admin/products/<?= $id ?>?tab=<?= $k ?>"<?= $tab === $k ? ' class="is-active" aria-current="page"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></nav>
<?php component('form-errors'); ?>
<?php if ($tab === 'details'): ?>
<form class="card ssp-admin-form" method="post" action="/admin/products/<?= $id ?>" novalidate style="max-width:760px"><?= csrf_field() ?>
  <?= form_field('name', 'Name', ['required' => true, 'value' => $p['name']]) ?>
  <?= form_field('short_description', 'Short description', ['type' => 'textarea', 'rows' => 2, 'required' => true, 'value' => $p['short_description']]) ?>
  <?= form_field('category', 'Category', ['value' => $p['category']]) ?>
  <?= form_field('description', 'Full description', ['type' => 'textarea', 'rows' => 8, 'value' => $p['description']]) ?>
  <?php if (!$digital): ?><?= form_field('delivery_fee', 'Delivery fee per order line (' . $cur . ')', ['type' => 'number', 'step' => 'any', 'min' => 0, 'value' => \App\Support\Money::toInput((int) $p['delivery_fee_minor'], $cur), 'help' => 'Charged once per product line, not per unit. 0 means delivery is included.']) ?><?php endif; ?>
  <?= form_field('cover_media_id', 'Cover image from media library', ['type' => 'select', 'options' => ['' => 'No cover image'] + array_column($coverMedia, 'original_name', 'id'), 'value' => $p['cover_media_id'] ?? '', 'help' => 'Upload or manage images in the Media Manager, then select one here.']) ?>
  <p class="small"><a href="/admin/media?category=images" target="_blank" rel="noopener">Open Media Manager ↗</a></p>
  <button class="btn btn-primary" type="submit">Save details</button>
</form>
<div class="row" style="margin-top:1.5rem"><?php if ($p['status'] === 'draft'): ?><form method="post" action="/admin/products/<?= $id ?>/status" data-confirm="Archive this product?"><?= csrf_field() ?><input type="hidden" name="status" value="archived"><button class="btn btn-sm" type="submit" data-no-loading>Archive</button></form><?php endif; ?>
<form method="post" action="/admin/products/<?= $id ?>/delete" data-confirm="Delete this product permanently?"><?= csrf_field() ?><button class="btn btn-danger btn-sm" type="submit" data-no-loading>Delete product</button></form></div>
<?php elseif ($tab === 'pricing'): ?>
<form class="card ssp-admin-form" method="post" action="/admin/products/<?= $id ?>/pricing" novalidate style="max-width:620px"><?= csrf_field() ?>
  <?= form_field('currency', 'Currency', ['type' => 'select', 'options' => array_combine(\App\Support\Money::supported(), \App\Support\Money::supported()), 'value' => $cur, 'required' => true]) ?>
  <?php if ($digital): ?>
    <p class="muted">Set a price for each way buyers can use the product. Leave one empty to not offer it. Reading and downloading are priced independently.</p>
    <div class="form-grid"><?= form_field('read', 'Read online price', ['type' => 'number', 'step' => 'any', 'min' => 0, 'value' => \App\Support\Money::toInput($p['read_minor'] === null ? null : (int) $p['read_minor'], $cur)]) ?><?= form_field('download', 'Download price', ['type' => 'number', 'step' => 'any', 'min' => 0, 'value' => \App\Support\Money::toInput($p['download_minor'] === null ? null : (int) $p['download_minor'], $cur)]) ?></div>
  <?php else: ?>
    <?= form_field('standard', 'Price', ['type' => 'number', 'step' => 'any', 'min' => 0, 'required' => true, 'value' => \App\Support\Money::toInput($p['standard_minor'] === null ? null : (int) $p['standard_minor'], $cur)]) ?>
  <?php endif; ?>
  <button class="btn btn-primary" type="submit">Save pricing</button>
</form>
<?php elseif ($tab === 'files'): ?>
<?php if ($files): ?><div class="table-wrap ssp-admin-table" style="margin-bottom:1.5rem"><table class="table"><thead><tr><th>File</th><th>For</th><th class="right">Size</th><th></th></tr></thead><tbody><?php foreach ($files as $f): ?><tr><td><?= e($f['original_name']) ?></td><td><?= e(ucfirst($f['access_type'])) ?></td><td class="num"><?= number_format($f['size_bytes'] / 1024, 0) ?> KB</td><td class="right"><form method="post" action="/admin/products/<?= $id ?>/files/<?= (int) $f['id'] ?>/delete" data-confirm="Remove this file?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Remove</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<form class="card ssp-admin-form" method="post" action="/admin/products/<?= $id ?>/files" novalidate style="max-width:620px"><?= csrf_field() ?><h3>Attach a file</h3>
  <?= form_field('media_id', 'Private file from media library', ['type' => 'select', 'required' => true, 'options' => ['' => 'Choose a library file'] + array_column($fileMedia, 'original_name', 'id'), 'help' => 'Upload documents, images, videos or audio in the Media Manager with Private visibility.']) ?>
  <p class="small"><a href="/admin/media?category=documents" target="_blank" rel="noopener">Open Media Manager ↗</a></p>
  <?= form_field('access_type', 'Who can use it', ['type' => 'select', 'options' => ['read' => 'Online reading only', 'download' => 'Download only', 'both' => 'Reading and download'], 'help' => 'PDF, text, image, video and audio files can be read in the browser when supported by the device.']) ?>
  <button class="btn btn-primary" type="submit">Attach file</button></form>
<?php else: ?>
<div class="grid cols-2" style="align-items:start">
<form class="card ssp-admin-form" method="post" action="/admin/products/<?= $id ?>/inventory" novalidate><?= csrf_field() ?><h3>Stock</h3>
  <?php if ($inv): ?><p class="small muted">Reserved for unpaid orders: <strong><?= (int) $inv['quantity_reserved'] ?></strong>. On sale now: <strong><?= (int) $inv['quantity_available'] - (int) $inv['quantity_reserved'] ?></strong>.</p><?php endif; ?>
  <?= form_field('quantity_available', 'Units in stock', ['type' => 'number', 'min' => 0, 'required' => true, 'value' => $inv['quantity_available'] ?? 0]) ?>
  <?= form_field('low_stock_threshold', 'Low-stock warning at', ['type' => 'number', 'min' => 0, 'required' => true, 'value' => $inv['low_stock_threshold'] ?? 3]) ?>
  <?= form_field('reason', 'Reason for change', ['maxlength' => 160, 'placeholder' => 'e.g. New delivery from printer']) ?>
  <button class="btn btn-primary" type="submit">Update stock</button></form>
<div class="card ssp-admin-panel"><h3>Recent stock movements</h3><?php if ($moves): ?><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($moves as $m): ?><li class="row between small"><span><?= e(ucfirst($m['movement_type'])) ?> <span class="muted">· <?= e((string) $m['reason']) ?></span></span><span class="num"><?= $m['quantity_change'] > 0 ? '+' : '' ?><?= (int) $m['quantity_change'] ?></span></li><?php endforeach; ?></ul><?php else: ?><p class="muted">No movements yet.</p><?php endif; ?></div>
</div>
<?php endif; ?>
