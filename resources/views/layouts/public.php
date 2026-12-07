<?php use App\Services\Builder\BuilderThemeService; ?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<style id="ssp-site-builder-theme"><?= (new BuilderThemeService())->css() ?></style>
<link rel="stylesheet" href="<?= e(asset('css/builder-render.css')) ?>">
</head>
<body class="ssp-public-site">
<a class="skip-link" href="#main">Skip to main content</a>
<?php if (!empty($previewBanner)): ?><div class="preview-banner" role="status"><?= e($previewBanner) ?></div><?php endif; ?>
<?php component('site-header'); ?>
<main id="main"><?= $content ?></main>
<?php component('site-footer'); ?>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/front.js')) ?>" defer></script>
</body>
</html>
