<?php page_title($title); \App\Core\View::set('noindex', true); ?>
<section class="section ssp-error-page">
  <div class="container ssp-error-inner">
    <span class="ssp-error-code">Error <?= (int) $status ?></span>
    <h1><?= e($title) ?></h1>
    <p class="ssp-error-copy"><?= e($text) ?></p>
    <?php if (!empty($reference)): ?>
      <p class="ssp-error-reference"><span>Support reference</span><strong class="code"><?= e($reference) ?></strong></p>
    <?php endif; ?>
    <div class="ssp-error-actions">
      <a class="btn btn-primary" href="/">Go to the homepage</a>
      <?php if ($status === 404): ?><a class="btn" href="/courses">Browse courses</a><?php endif; ?>
      <?php if ($status === 403 || $status === 401): ?><a class="btn" href="/login">Sign in</a><?php endif; ?>
    </div>
    <?php if (!empty($debug)): ?>
      <pre class="ssp-error-debug"><?= e(get_class($debug) . ': ' . $debug->getMessage() . "\n" . $debug->getTraceAsString()) ?></pre>
    <?php endif; ?>
  </div>
</section>
