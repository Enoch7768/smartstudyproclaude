<?php use App\Services\Builder\BuilderThemeService; ?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<style id="ssp-site-builder-theme"><?= (new BuilderThemeService())->css() ?></style>
<style id="ssp-public-contrast">
  /* Keep public CMS copy readable even when editable theme tokens are low-contrast. */
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title p,
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title p[data-cms-field="intro"],
  body.ssp-public-site main#main .ssp-cms-block-layout .ssp-empty-state p,
  body.ssp-public-site main#main .ssp-cms-block-layout .ssp-empty-state .muted {
    color: #475569 !important;
  }
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title h2,
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title h3,
  body.ssp-public-site main#main .ssp-cms-block-layout .ssp-empty-state h3 {
    color: #0c086b !important;
  }
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title-split.section-title > .btn,
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title .btn {
    color: #0c086b !important;
    background: #ffffff !important;
    border-color: #0c086b !important;
  }
  body.ssp-public-site main#main .is-active:not(.btn) {
    color: #a34700 !important;
  }
  body.ssp-public-site main#main .btn-sm.btn-primary,
  body.ssp-public-site main#main .btn-sm.ssp-header-cta {
    color: #ffffff !important;
    background: #a34700 !important;
    border-color: #a34700 !important;
  }
</style>
</head>
<body class="ssp-public-site">
<a class="skip-link" href="#main">Skip to main content</a>
<?php if (!empty($previewBanner)): ?><div class="preview-banner" role="status"><?= e($previewBanner) ?></div><?php endif; ?>
<?php component('site-header'); ?>
<main id="main"><?= $content ?></main>
<?php component('site-footer'); ?>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/public.js')) ?>" defer></script>
<script src="<?= e(asset('js/front.js')) ?>" defer></script>
</body>
</html>
