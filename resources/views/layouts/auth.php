<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="auth-shell">
  <aside class="auth-brand">
    <a class="brand" href="/"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="" width="176" height="52"><span>SmartStudyPro</span></a>
    <blockquote>Learn a little every day. It adds up.</blockquote>
    <p class="small" style="position:relative;z-index:1;opacity:.85"><?= e((string) \App\Services\SettingsService::get('site_tagline')) ?></p>
  </aside>
  <main class="auth-main" id="main">
    <div class="auth-card">
      <a class="brand" href="/" style="margin-bottom:1.5rem;display:inline-flex"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="" width="34" height="34"><span class="hide-lg">SmartStudyPro</span></a>
      <?= $content ?>
    </div>
  </main>
</div>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
