<?php
$nav = \\App\\Services\\SettingsService::nav('nav_main');
$footer = \\App\\Services\\SettingsService::nav('nav_footer');
$user = current_user();
$cartCount = (new \\App\\Services\\CartService())->count();
$path = app('request')->path;
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/brand.css')) ?>">
</head>
<body class="ssp-public-site">
<a class="skip-link" href="#main">Skip to main content</a>
<?php if (!empty($previewBanner)): ?><div class="preview-banner" role="status"><?= e($previewBanner) ?></div><?php endif; ?>
<header class="site-header ssp-site-header">
  <div class="container nav ssp-nav">
    <a class="brand ssp-brand" href="/" aria-label="<?= e(config('app.name')) ?> home"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="190" height="58"></a>
    <ul class="nav-links" id="primary-nav" aria-label="Main">
      <?php foreach ($nav as $item): $active = $item['url'] === '/' ? $path === '/' : str_starts_with($path, $item['url']); ?>
        <li><a href="<?= e($item['url']) ?>"<?= $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <div class="nav-end ssp-nav-end">
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
      <a class="icon-btn" href="/cart" aria-label="Cart, <?= (int) $cartCount ?> items"><?= icon('cart') ?><?php if ($cartCount): ?><span class="count"><?= (int) $cartCount ?></span><?php endif; ?></a>
      <?php if ($user): ?>
        <a class="btn btn-sm ssp-header-cta" href="<?= $user['role'] === 'admin' ? '/admin' : '/dashboard' ?>"><?= $user['role'] === 'admin' ? 'Admin' : 'My learning' ?></a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm hide-sm ssp-signin" href="/login">Sign in</a>
        <a class="btn btn-primary btn-sm ssp-header-cta hide-sm" href="/register">Get started</a>
      <?php endif; ?>
      <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="primary-nav" aria-expanded="false" aria-label="Menu"><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<main id="main"><?= $content ?></main>
<footer class="site-footer ssp-site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <a class="brand ssp-footer-brand" href="/" style="color:inherit"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="190" height="58"></a>
        <p style="margin-top:1rem;max-width:36ch;opacity:.85"><?= e((string) \\App\\Services\\SettingsService::get('site_tagline')) ?></p>
      </div>
      <div>
        <h4>Explore</h4>
        <ul>
          <li><a href="/courses">Courses</a></li><li><a href="/products">Products</a></li>
          <?php if ($user): ?><li><a href="/dashboard">My learning</a></li><?php else: ?><li><a href="/login">Sign in</a></li><li><a href="/register">Create account</a></li><?php endif; ?>
        </ul>
      </div>
      <div>
        <h4>Help and legal</h4>
        <ul>
          <?php foreach ($footer as $item): ?><li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li><?php endforeach; ?>
        </ul>
        <?php if ($email = \\App\\Services\\SettingsService::get('contact_email')): ?><p class="small" style="margin-top:1rem"><?= e($email) ?><?= ($ph = \\App\\Services\\SettingsService::get('contact_phone')) ? ' · ' . e($ph) : '' ?></p><?php endif; ?>
      </div>
    </div>
    <div class="footer-bottom">© <?= date('Y') ?> <?= e(config('app.name')) ?>. All rights reserved.</div>
  </div>
</footer>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
