<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($t = page_title()) !== '' ? $t . ' · ' . config('app.name') : config('app.name')) ?></title>
<?php if ($d = \App\Core\View::get('description')): ?><meta name="description" content="<?= e($d) ?>"><?php endif; ?>
<?php if (\App\Core\View::get('noindex')): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<meta property="og:title" content="<?= e(page_title() ?: config('app.name')) ?>">
<meta property="og:site_name" content="<?= e(config('app.name')) ?>">
<link rel="canonical" href="<?= e(abs_url(app('request')->path)) ?>">
<link rel="icon" href="<?= e(asset('images/smartstudypro-logo.png')) ?>" type="image/png"><link rel="apple-touch-icon" href="<?= e(asset('images/smartstudypro-logo.png')) ?>">
<meta name="color-scheme" content="light dark">
<script src="<?= e(asset('js/theme.js')) ?>"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&family=Poppins:wght@500;600;700&family=Raleway:wght@600;700;800&family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/brand.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/interface-states.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/mentor.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/ssp-front.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/builder-render.css')) ?>">
