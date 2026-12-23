<?php
$builderChrome = \App\Services\Builder\BuilderChromeService::render('header');
?>
<?php if ($builderChrome !== null): ?>
<?= $builderChrome ?>
<?php else: ?>
<?php
$nav = \App\Services\SettingsService::nav('nav_main');
$user = current_user();
$cartCount = (new \App\Services\CartService())->count();
$path = app('request')->path;
$accountUrl = $user ? ($user['role'] === 'admin' ? '/admin' : '/dashboard') : '/login';
$accountLabel = $user ? ($user['role'] === 'admin' ? 'Admin area' : 'My learning') : 'Sign in';
?>
<header class="site-header ssp-site-header ssp-header" data-site-header>
  <div class="container nav ssp-nav">
    <a class="brand ssp-brand" href="/" aria-label="<?= e(config('app.name')) ?> home"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="60" height="60" decoding="async"></a>
    <nav class="ssp-nav-main" aria-label="Main navigation"><ul class="nav-links" id="primary-nav">
      <?php foreach ($nav as $item): $active = $item['url'] === '/' ? $path === '/' : str_starts_with($path, $item['url']); ?>
        <li><a href="<?= e($item['url']) ?>"<?= $active ? ' class="is-active" aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
      <?php endforeach; ?>
      <?php if (!$user): ?><li class="nav-only-mobile"><a href="/register">Create account</a></li><?php endif; ?>
    </ul></nav>
    <div class="nav-end ssp-nav-end">
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
      <a class="icon-btn" href="/cart" aria-label="Cart, <?= (int) $cartCount ?> items"><?= icon('cart') ?><?php if ($cartCount): ?><span class="count"><?= (int) $cartCount ?></span><?php endif; ?></a>
      <a class="icon-btn ssp-account-link" href="<?= e($accountUrl) ?>" aria-label="<?= e($accountLabel) ?>"><?= icon('user') ?></a>
      <a class="btn btn-primary btn-sm ssp-header-cta hide-sm" href="/courses">Explore Courses</a>
      <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="primary-nav" aria-expanded="false" aria-label="Open menu"><?= icon('menu') ?></button>
    </div>
  </div>
</header>
<?php endif; ?>
