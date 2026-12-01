<?php page_title($title); \App\Core\View::set('noindex', true); ?>
<section class="section"><div class="narrow" style="text-align:center">
  <span class="eyebrow">Error <?= (int) $status ?></span>
  <h1><?= e($title) ?></h1>
  <p class="muted"><?= e($text) ?></p>
  <?php if (!empty($reference)): ?><p class="small">Quote this reference if you contact support: <strong class="code"><?= e($reference) ?></strong></p><?php endif; ?>
  <div class="row" style="justify-content:center;margin-top:1.5rem">
    <a class="btn btn-primary" href="/">Go to the homepage</a>
    <?php if ($status === 404): ?><a class="btn" href="/courses">Browse courses</a><?php endif; ?>
    <?php if ($status === 403 || $status === 401): ?><a class="btn" href="/login">Sign in</a><?php endif; ?>
  </div>
  <?php if (!empty($debug)): ?><pre class="log" style="text-align:left;margin-top:2rem"><?= e(get_class($debug) . ': ' . $debug->getMessage() . "\n" . $debug->getTraceAsString()) ?></pre><?php endif; ?>
</div></section>
