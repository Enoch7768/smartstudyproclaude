<?php \App\Core\View::set('noindex', true); ?>
<?php
$user = current_user();
$unread = (new \App\Services\NotificationService())->unreadCount((int) $user['id']);
$links = [
    ['/dashboard', 'Overview', 'home', true],
    ['/dashboard/courses', 'My courses', 'book', false],
    ['/dashboard/sessions', 'Live sessions', 'calendar', false],
    ['/dashboard/assessments', 'Assessments', 'edit', false],
    ['/dashboard/certificates', 'Certificates', 'award', false],
    ['/dashboard/bookmarks', 'Bookmarks', 'bookmark', false],
    ['/dashboard/library', 'My library', 'file', false],
    ['/dashboard/orders', 'Orders', 'package', false],
    ['/dashboard/support', 'Academic support', 'message', false],
    ['/dashboard/ai', 'AI companion', 'message', false],
    ['/dashboard/notifications', 'Notifications', 'bell', false],
    ['/dashboard/account', 'Account', 'user', false],
    ['/account/security', 'Account security', 'shield', false],
];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<link rel="stylesheet" href="<?= e(asset('css/support-desk.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/media-viewer.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="app-shell ssp-student-shell">
  <aside class="sidebar ssp-student-sidebar" id="app-sidebar" aria-label="Student navigation">
    <a class="brand" href="/"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="176" height="52"></a>
    <nav aria-label="Student navigation">
      <ul class="side-nav">
        <?php foreach ($links as [$href, $label, $ic, $exact]): ?>
          <li><a href="<?= e($href) ?>"<?= is_active($href, $exact) ?>><?= icon($ic) ?> <?= e($label) ?><?php if ($href === '/dashboard/notifications' && $unread): ?><span class="count"><?= (int) $unread ?></span><?php endif; ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="side-label">Explore</div>
      <ul class="side-nav">
        <li><a href="/courses"><?= icon('search') ?> Browse courses</a></li>
        <li><a href="/products"><?= icon('package') ?> Products</a></li>
        <?php if ($user['role'] === 'admin'): ?><li><a href="/admin"><?= icon('shield') ?> Admin area</a></li><?php endif; ?>
      </ul>
    </nav>
    <form method="post" action="/logout" style="margin-top:auto"><?= csrf_field() ?><button class="btn btn-block" type="submit" data-no-loading><?= icon('logout') ?> Sign out</button></form>
  </aside>
  <div class="app-main">
    <header class="app-top ssp-student-top">
      <button type="button" class="icon-btn sidebar-toggle" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
      <span class="grow small muted hide-sm">Signed in as <strong><?= e($user['name']) ?></strong></span>
      <span class="grow hide-lg"></span>
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
      <a class="icon-btn" href="/dashboard/notifications" aria-label="Notifications, <?= (int) $unread ?> unread"><?= icon('bell') ?><?php if ($unread): ?><span class="count"><?= (int) $unread ?></span><?php endif; ?></a>
      <a class="icon-btn" href="/cart" aria-label="Cart"><?= icon('cart') ?></a>
    </header>
    <main id="main" class="app-content ssp-student-content"><?= $content ?></main>
  </div>
</div>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/markdown-renderer.js')) ?>" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" defer></script>
<script src="<?= e(asset('js/media-viewer.js')) ?>" defer></script>
<?php foreach ((array) \App\Core\View::get('scripts', []) as $s): ?><script src="<?= e(asset($s)) ?>" defer></script><?php endforeach; ?>
</body>
</html>
