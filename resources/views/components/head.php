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
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
