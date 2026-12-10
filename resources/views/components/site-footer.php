<?php
$builderChrome = \App\Services\Builder\BuilderChromeService::render('footer');
?>
<?php if ($builderChrome !== null): ?>
<?= $builderChrome ?>
<?php else: ?>
<?php
$nav = \App\Services\SettingsService::nav('nav_main');
$footer = \App\Services\SettingsService::nav('nav_footer');
$contactEmail = (string) \App\Services\SettingsService::get('contact_email');
$contactPhone = (string) \App\Services\SettingsService::get('contact_phone');
$contactAddress = (string) \App\Services\SettingsService::get('contact_address');
$offerings = (array) config('app.footer_offerings', []);
$social = array_filter((array) config('app.social', []), static fn ($url) => is_string($url) && preg_match('#^https?://#i', $url) === 1);
$socialLabels = ['x' => ['X (Twitter)', 'twitter-x'], 'facebook' => ['Facebook', 'facebook'], 'instagram' => ['Instagram', 'instagram'], 'linkedin' => ['LinkedIn', 'linkedin']];
$brand = (string) config('app.name');
$brandHead = str_ends_with($brand, 'Pro') ? substr($brand, 0, -3) : $brand;
$brandTail = str_ends_with($brand, 'Pro') ? 'Pro' : '';
?>
<footer class="site-footer ssp-site-footer ssp-footer">
  <div class="container">
    <div class="footer-grid ssp-footer-grid">
      <div class="footer-about">
        <a class="ssp-footer-brand" href="/" aria-label="<?= e($brand) ?> home"><?= e($brandHead) ?><?php if ($brandTail !== ''): ?><span><?= e($brandTail) ?></span><?php endif; ?></a>
        <p class="ssp-footer-tagline"><?= e((string) \App\Services\SettingsService::get('site_tagline')) ?></p>
        <ul class="ssp-footer-contact">
          <?php if ($contactAddress !== ''): ?><li><?= icon('pin') ?><span><?= e($contactAddress) ?></span></li><?php endif; ?>
          <?php if ($contactPhone !== ''): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $contactPhone)) ?>"><?= e($contactPhone) ?></a></li><?php endif; ?>
          <?php if ($contactEmail !== ''): ?><li><?= icon('mail') ?><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></li><?php endif; ?>
        </ul>
        <?php if ($social): ?><div class="ssp-social" aria-label="Social media">
          <?php foreach ($social as $key => $url): if (!isset($socialLabels[$key])) { continue; } ?>
            <a class="ssp-social-btn" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($socialLabels[$key][0]) ?>"><?= icon($socialLabels[$key][1]) ?></a>
          <?php endforeach; ?>
        </div><?php endif; ?>
      </div>
      <nav aria-label="Quick navigation"><h4>Quick Navigation</h4><ul><?php foreach ($nav as $item): ?><li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li><?php endforeach; ?></ul></nav>
      <?php if ($offerings): ?><div><h4>Core Educational Offerings</h4><ul class="ssp-footer-offerings"><?php foreach ($offerings as $offer): ?><li><?= icon('chevron') ?><span><?= e((string) $offer) ?></span></li><?php endforeach; ?></ul></div><?php endif; ?>
    </div>
    <div class="footer-bottom ssp-footer-bottom">
      <span>© <?= date('Y') ?> <strong><?= e($brand) ?></strong>. All Rights Reserved.</span>
      <ul class="ssp-footer-legal"><?php foreach ($footer as $item): ?><li><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a></li><?php endforeach; ?></ul>
    </div>
  </div>
</footer>
<?php endif; ?>
<nav class="ssp-legal-access" aria-label="Legal information"><a href="/privacy">Privacy policy</a><a href="/terms">Terms and conditions</a><a href="/cookies">Cookie notice</a></nav>
<button type="button" class="ssp-scroll-top" data-scroll-top aria-label="Back to top" hidden><?= icon('arrow-up') ?></button>
