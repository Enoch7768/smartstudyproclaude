<?php \App\Core\View::set('noindex', true); ?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="auth-shell ssp-auth-shell">
  <aside class="auth-brand ssp-auth-brand">
    <a class="brand" href="/"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="176" height="52"></a>
    <blockquote class="ssp-auth-quote">Learn on your schedule. Meet live. Practise in person.</blockquote>
    <p class="small" style="position:relative;z-index:1;opacity:.85"><?= e((string) \App\Services\SettingsService::get('site_tagline')) ?></p>
  </aside>
  <main class="auth-main ssp-auth-main" id="main">
    <div class="auth-card ssp-auth-card">
      <a class="brand" href="/" style="margin-bottom:1.5rem;display:inline-flex"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="176" height="52"></a>
      <?= $content ?>
    </div>
  </main>
</div>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ((array) \\App\\Core\\View::get('scripts', []) as $script): ?><script src="<?= e(asset($script)) ?>" defer></script><?php endforeach; ?>
</body>
</html>
