<?php
$nav = \App\Services\SettingsService::nav('nav_main');
$footer = \App\Services\SettingsService::nav('nav_footer');
$user = current_user();
$cartCount = (new \App\Services\CartService())->count();
$path = app('request')->path;
$contactEmail = (string) \App\Services\SettingsService::get('contact_email');
$contactPhone = (string) \App\Services\SettingsService::get('contact_phone');
?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
</head>
<body class="ssp-public-site">
<a class="skip-link" href="#main">Skip to main content</a>
<?php if (!empty($previewBanner)): ?><div class="preview-banner" role="status"><?= e($previewBanner) ?></div><?php endif; ?>
<header class="site-header ssp-site-header" data-site-header>
  <div class="container nav ssp-nav">
    <a class="brand ssp-brand" href="/" aria-label="<?= e(config('app.name')) ?> home"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="60" height="60"></a>
    <nav aria-label="Main navigation"><ul class="nav-links" id="primary-nav">
      <?php foreach ($nav as $item): $active = $item['url'] === '/' ? $path === '/' : str_starts_with($path, $item['url']); ?>
        <li><a href="<?= e($item['url']) ?>"<?= $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
      <?php endforeach; ?>
      <?php if (!$user): ?><li class="nav-only-mobile"><a href="/login">Sign in</a></li><?php endif; ?>
    </ul></nav>
    <div class="nav-end ssp-nav-end">
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
      <a class="icon-btn" href="/cart" aria-label="Cart, <?= (int) $cartCount ?> items"><?= icon('cart') ?><?php if ($cartCount): ?><span class="count"><?= (int) $cartCount ?></span><?php endif; ?></a>
      <?php if ($user): ?>
        <a class="btn btn-primary btn-sm ssp-header-cta" href="<?= $user['role'] === 'admin' ? '/admin' : '/dashboard' ?>"><?= $user['role'] === 'admin' ? 'Admin' : 'My learning' ?></a>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm hide-sm ssp-signin" href="/login">Sign in</a>
        <a class="btn btn-primary btn-sm ssp-header-cta hide-sm" href="/register">Get started</a>
      <?php endif; ?>
      <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="primary-nav" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<main id="main"><?= $content ?></main>
<footer class="site-footer ssp-site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-about">
        <a class="footer-logo" href="/" aria-label="<?= e(config('app.name')) ?> home"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="84" height="84"></a>
        <p><?= e((string) \App\Services\SettingsService::get('site_tagline')) ?></p>
      </div>
      <div>
        <h4>Explore</h4>
        <ul>
          <li><a href="/courses">Courses</a></li><li><a href="/products">Study resources</a></li>
          <?php if ($user): ?><li><a href="/dashboard">My learning</a></li><?php else: ?><li><a href="/login">Sign in</a></li><li><a href="/register">Create account</a></li><?php endif; ?>
        </ul>
      </div>
      <div>
        <h4>Help and legal</h4>
        <ul><?php foreach ($footer as $item): ?><li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li><?php endforeach; ?></ul>
      </div>
      <?php if ($contactEmail !== '' || $contactPhone !== ''): ?>
      <div>
        <h4>Contact</h4>
        <ul>
          <?php if ($contactEmail !== ''): ?><li><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></li><?php endif; ?>
          <?php if ($contactPhone !== ''): ?><li><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contactPhone)) ?>"><?= e($contactPhone) ?></a></li><?php endif; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
    <div class="footer-bottom"><span>© <?= date('Y') ?> <?= e(config('app.name')) ?>. All rights reserved.</span></div>
  </div>
</footer>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
