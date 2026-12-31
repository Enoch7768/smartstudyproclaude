<?php
use App\Services\Builder\BuilderThemeService;
\App\Core\View::set('noindex', true);

$user = current_user() ?? ['id' => 0, 'name' => 'Guest'];
$unread = $user['id'] ? (new \App\Services\NotificationService())->unreadCount((int) $user['id']) : 0;
$navGroups = $navGroups ?? [
        'Overview' => [
            ['/admin', 'Dashboard', 'grid', true],
        ],
        'Learning' => [
            ['/admin/courses', 'Courses', 'book', false],
            ['/admin/sessions', 'Live sessions', 'calendar', false],
            ['/admin/users', 'Students', 'users', false],
            ['/admin/support', 'Academic support', 'message', false],
        ],
        'Commerce' => [
            ['/admin/products', 'Products', 'package', false],
            ['/admin/orders', 'Orders', 'cart', false],
            ['/admin/payments', 'Payments', 'card', false],
            ['/admin/reimbursements', 'Reimbursements', 'activity', false],
        ],
        'Content & Insights' => [
            ['/admin/pages', 'Pages', 'file', false],
            ['/admin/storefront', 'Storefront', 'layout', false],
            ['/admin/media', 'Media', 'image', false],
            ['/admin/reports', 'Reports', 'chart', false],
        ],
        'Configuration' => [
            ['/admin/settings', 'Settings', 'tool', false],
            ['/account/security', 'Account security', 'shield', false],
        ],
    ];
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<link rel="stylesheet" href="<?= e(asset('css/admin-workspace.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin-operations.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/upload-manager.css')) ?>">
<style id="ssp-site-builder-theme"><?= (new BuilderThemeService())->css() ?></style>
</head>
<body class="admin-shell">
<a class="skip-link" href="#main">Skip to main content</a>
<div class="app-shell admin-shell ssp-admin-shell">
  <aside class="sidebar ssp-admin-sidebar" id="app-sidebar" aria-label="Administration navigation">
    <div class="row between"><a class="brand" href="/admin"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="176" height="52"></a><span class="admin-tag">ADMIN</span></div>
    <nav aria-label="Administration navigation">
      <?php foreach ($navGroups as $groupLabel => $groupLinks): ?>
        <div class="side-label"><?= e($groupLabel) ?></div>
        <ul class="side-nav">
          <?php foreach ($groupLinks as [$href, $label, $ic, $exact]): ?>
            <li><a href="<?= e($href) ?>"<?= is_active($href, $exact) ?>><?= icon($ic) ?> <?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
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
      <div class="ssp-console-bar-left">
        <span class="ssp-console-badge">CONSOLE</span>
        <span class="ssp-console-env"><?= e(strtoupper((string) config('app.env', 'production'))) ?></span>
      </div>
      <div class="ssp-console-bar-right">
        <span class="ssp-console-user"><?= e($user['name']) ?> · <strong>Admin</strong></span>
        <a class="icon-btn" href="/dashboard/notifications" aria-label="Notifications, <?= (int) $unread ?> unread"><?= icon('bell') ?><?php if ($unread): ?><span class="count"><?= (int) $unread ?></span><?php endif; ?></a>
        <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
      </div>
    </header>
    <main id="main" class="app-content ssp-admin-content"><?= $content ?></main>
  </div>
</div>
<?php component('flash'); component('confirm'); ?>
<dialog class="ssp-drive-picker" data-drive-picker aria-labelledby="ssp-drive-picker-title">
  <header><div><span class="ssp-admin-kicker">SMARTSTUDYPRO DRIVE</span><h2 id="ssp-drive-picker-title">Choose from your media library</h2><p class="small muted" data-drive-context>Select an existing asset or upload a new one.</p></div><button type="button" data-drive-close aria-label="Close media library">×</button></header>
  <div class="ssp-drive-toolbar"><input type="search" data-drive-search placeholder="Search your files" aria-label="Search your media library"><label class="ssp-drive-upload"><span>＋ Upload</span><input type="file" data-drive-upload></label></div>
  <nav class="ssp-drive-tabs" aria-label="Media categories"><button type="button" data-drive-category="all">All files</button><button type="button" data-drive-category="images">Images</button><button type="button" data-drive-category="documents">Documents</button><button type="button" data-drive-category="videos">Videos</button><button type="button" data-drive-category="audio">Audio</button></nav>
  <p class="small muted" data-drive-status role="status" aria-live="polite"></p>
  <div class="ssp-drive-grid" data-drive-grid><p class="muted">Loading your library…</p></div>
</dialog>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/media-optimizer.js')) ?>" defer></script>
<script src="<?= e(asset('js/upload-manager.js?v=9')) ?>" defer></script>
<?php foreach ((array) \App\Core\View::get('scripts', []) as $script): ?><script src="<?= e(asset($script)) ?>" defer></script><?php endforeach; ?>
</body>
</html>
