<div class="page-head"><h1>Pages</h1></div>
<div class="alert alert-info"><?= icon('info') ?><div>Pages are built from blocks. Edits are saved as a draft and only go live when you press Publish. Site navigation is edited in <a href="/admin/settings">Settings</a>.</div></div>
<div class="table-wrap" style="margin-bottom:2rem"><table class="table"><thead><tr><th>Page</th><th>Address</th><th>Status</th><th class="right">Blocks</th><th>Updated</th></tr></thead><tbody>
<?php foreach ($pages as $p): ?><tr><td><a href="/admin/pages/<?= (int) $p['id'] ?>"><strong><?= e($p['title']) ?></strong></a><?= $p['page_type'] === 'home' ? ' <span class="tag">Home</span>' : '' ?></td><td class="code"><?= $p['page_type'] === 'home' ? '/' : '/' . e($p['slug']) ?></td><td><?= status_badge($p['status']) ?></td><td class="num"><?= (int) $p['block_count'] ?></td><td><?= e(local_time($p['updated_at'], 'j M Y, H:i')) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
<form class="card" method="post" action="/admin/pages" novalidate style="max-width:560px"><?= csrf_field() ?><h3>New page</h3>
  <?php component('form-errors'); ?>
  <?= form_field('title', 'Title', ['required' => true]) ?>
  <?= form_field('slug', 'Address (optional)', ['help' => 'Lowercase letters, numbers and hyphens. Generated from the title if empty.']) ?>
  <button class="btn btn-primary" type="submit">Create page</button></form>
