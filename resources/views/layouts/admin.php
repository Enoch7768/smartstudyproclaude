<?php
$user = current_user();
$links = [
    ['/admin', 'Dashboard', 'grid', true],
    ['/admin/courses', 'Courses', 'book', false],
    ['/admin/sessions', 'Live sessions', 'calendar', false],
    ['/admin/products', 'Products', 'package', false],
    ['/admin/orders', 'Orders', 'cart', false],
    ['/admin/payments', 'Payments', 'card', false],
    ['/admin/reimbursements', 'Reimbursements', 'activity', false],
    ['/admin/users', 'Students', 'users', false],
    ['/admin/pages', 'Pages', 'file', false],\n    ['/admin/storefront', 'Storefront', 'layout', false],
    ['/admin/media', 'Media', 'image', false],
    ['/admin/reports', 'Reports', 'chart', false],
    ['/admin/settings', 'Settings', 'tool', false],
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<link rel="stylesheet" href="<?= e(asset('css/admin-workspace.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin-operations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/mentor.css')) ?>">
</head>
<body class="admin-shell">
<a class="skip-link" href="#main">Skip to main content</a>
<div class="app-shell admin-shell ssp-admin-shell">
  <aside class="sidebar ssp-admin-sidebar" id="app-sidebar" aria-label="Administration navigation">
    <div class="row between"><a class="brand" href="/admin"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="176" height="52"></a><span class="admin-tag">ADMIN</span></div>
    <nav aria-label="Administration navigation">
      <ul class="side-nav">
        <?php foreach ($links as [$href, $label, $ic, $exact]): ?>
          <li><a href="<?= e($href) ?>"<?= is_active($href, $exact) ?>><?= icon($ic) ?> <?= e($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="side-label">System</div>
      <ul class="side-nav">
        <li><a href="/" target="_blank" rel="noopener"><?= icon('home') ?> View site</a></li>
        <li><a href="/dashboard"><?= icon('user') ?> Student view</a></li>
        <?php if (auth()->isDeveloper()): ?><li><a href="/admin/diagnostics"<?= is_active('/admin/diagnostics') ?>><?= icon('activity') ?> Diagnostics</a></li><?php endif; ?>
      </ul>
    </nav>
    <form method="post" action="/logout" style="margin-top:auto"><?= csrf_field() ?><button class="btn btn-block" type="submit" data-no-loading><?= icon('logout') ?> Sign out</button></form>
  </aside>
  <div class="app-main">
    <header class="app-top ssp-admin-top">
      <button type="button" class="icon-btn sidebar-toggle" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
      <span class="grow small muted"><?= e($user['name']) ?> · Administrator</span>
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
    </header>
    <main id="main" class="app-content ssp-admin-content"><?= $content ?></main>
  </div>
</div>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
