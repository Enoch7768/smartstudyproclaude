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
  /* Public CMS content and catalogue controls: final cascade layer for WCAG contrast. */
  body.ssp-public-site main#main .ssp-about-intro,
  body.ssp-public-site main#main .ssp-about-points p[data-cms-field="text"],
  body.ssp-public-site main#main .ssp-cms-block-layout p[data-cms-field="text"],
  body.ssp-public-site main#main .ssp-cms-block-layout p[data-cms-field="intro"],
  body.ssp-public-site main#main .ssp-empty-state p,
  body.ssp-public-site main#main .empty p,
  body.ssp-public-site main#main .results-bar .muted,
  body.ssp-public-site main#main .ssp-results-bar .muted {
    color: #475569 !important;
  }
  body.ssp-public-site main#main .ssp-about-copy .ssp-eyebrow {
    color: #0c086b !important;
  }
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title p,
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title p[data-cms-field="intro"] {
    color: #475569 !important;
  }
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title h2,
  body.ssp-public-site main#main .ssp-cms-block-layout .section-title h3,
  body.ssp-public-site main#main .ssp-empty-state h3,
  body.ssp-public-site main#main .empty h3 {
    color: #0c086b !important;
  }
  body.ssp-public-site main#main .filters label,
  body.ssp-public-site main#main .ssp-catalogue-filters label {
    color: #0c086b !important;
  }
  body.ssp-public-site main#main .filters input,
  body.ssp-public-site main#main .filters select,
  body.ssp-public-site main#main .ssp-catalogue-filters input,
  body.ssp-public-site main#main .ssp-catalogue-filters select {
    color: #0f172a !important;
  }
  body.ssp-public-site main#main .filters input::placeholder,
  body.ssp-public-site main#main .ssp-catalogue-filters input::placeholder {
    color: #475569 !important;
    opacity: 1;
  }
  body.ssp-public-site main#main .filters button[type="submit"],
  body.ssp-public-site main#main .ssp-catalogue-filters button[type="submit"],
  body.ssp-public-site main#main .btn-primary,
  body.ssp-public-site main#main .btn-sm {
    color: #ffffff !important;
    background: #a84300 !important;
    border-color: #a84300 !important;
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
