<div class="page-head ssp-admin-page-head"><h1>New product</h1></div>
<form class="card ssp-admin-form" method="post" action="/admin/products" novalidate style="max-width:760px"><?= csrf_field() ?>
  <?php component('form-errors'); ?>
  <?= form_field('name', 'Name', ['required' => true]) ?>
  <?= form_field('product_type', 'Kind', ['type' => 'select', 'required' => true, 'options' => ['digital' => 'Digital (read online or download)', 'physical' => 'Physical (delivered)'], 'help' => 'This cannot be changed later.']) ?>
  <?= form_field('short_description', 'Short description', ['type' => 'textarea', 'rows' => 2, 'required' => true]) ?>
  <?= form_field('category', 'Category') ?>
  <?= form_field('description', 'Full description', ['type' => 'textarea', 'rows' => 6]) ?>
  <button class="btn btn-primary" type="submit">Create draft</button> <a class="btn btn-ghost" href="/admin/products">Cancel</a>
</form>
