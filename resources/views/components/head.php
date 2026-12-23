<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($t = page_title()) !== '' ? $t . ' · ' . config('app.name') : config('app.name')) ?></title>
<?php if ($d = \App\Core\View::get('description')): ?><meta name="description" content="<?= e($d) ?>"><?php endif; ?>
<?php if (\App\Core\View::get('noindex')): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<meta property="og:title" content="<?= e((string) \App\Core\View::get('og_title', page_title() ?: config('app.name'))) ?>">
<meta property="og:description" content="<?= e((string) \App\Core\View::get('og_description', \App\Core\View::get('description', ''))) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= e(abs_url(app('request')->path)) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e((string) \App\Core\View::get('og_title', page_title() ?: config('app.name'))) ?>">
<meta name="twitter:description" content="<?= e((string) \App\Core\View::get('og_description', \App\Core\View::get('description', ''))) ?>">
<?php if ($schema = \App\Core\View::get('structured_data')): ?><script type="application/ld+json"><?= $schema ?></script><?php endif; ?>
<meta property="og:site_name" content="<?= e(config('app.name')) ?>">
<link rel="canonical" href="<?= e(abs_url(app('request')->path)) ?>">
<link rel="icon" href="<?= e(asset('images/smartstudypro-logo.png')) ?>" type="image/png"><link rel="apple-touch-icon" href="<?= e(asset('images/smartstudypro-logo.png')) ?>">
<meta name="color-scheme" content="light dark">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<script src="<?= e(asset('js/page-motion.js')) ?>" defer></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link id="ssp-web-fonts" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print">
<noscript><link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet"></noscript>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/brand.css')) ?>" media="print" data-deferred-stylesheet>
<link rel="stylesheet" href="<?= e(asset('css/interface-states.css')) ?>" media="print" data-deferred-stylesheet>
<link rel="stylesheet" href="<?= e(asset('css/mentor.css')) ?>" media="print" data-deferred-stylesheet>
<link rel="stylesheet" href="<?= e(asset('css/ssp-front.css')) ?>" media="print" data-deferred-stylesheet>
<link rel="stylesheet" href="<?= e(asset('css/builder-render.css')) ?>" media="print" data-deferred-stylesheet>
<?php if ($builderCss = \App\Core\View::get('page_stylesheet')): ?><link rel="stylesheet" href="<?= e($builderCss) ?>" media="print" data-deferred-stylesheet><?php endif; ?>
<noscript>
  <link rel="stylesheet" href="<?= e(asset('css/brand.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/interface-states.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/mentor.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/ssp-front.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/builder-render.css')) ?>">
  <?php if ($builderCss = \App\Core\View::get('page_stylesheet')): ?><link rel="stylesheet" href="<?= e($builderCss) ?>"><?php endif; ?>
</noscript>