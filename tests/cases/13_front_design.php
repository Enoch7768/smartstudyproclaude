<?php

use App\Services\BlockRegistry;
use App\Services\BlockRenderer;

T::group('Front-facing design mirrors the original SmartStudyPro site');
T::fresh();
$root = dirname(__DIR__, 2);
$ratio = static function (string $a, string $b): float {
    $lum = static function (string $hex): float {
        $hex = ltrim($hex, '#');
        $ch = array_map(static fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [0, 2, 4]);
        $ch = array_map(static fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $ch);
        return 0.2126 * $ch[0] + 0.7152 * $ch[1] + 0.0722 * $ch[2];
    };
    [$hi, $lo] = [max($lum($a), $lum($b)), min($lum($a), $lum($b))];
    return ($hi + 0.05) / ($lo + 0.05);
};

$c = new Client();
$home = $c->get('/');
T::eq($home->status, 200, 'home renders with the reference layout');
$body = $c->body();
T::contains($body, 'Build understanding. Put ideas into action.', 'home hero explains the company purpose');
T::contains($body, 'ssp-pixels', 'hero carries the three-square accent');
T::contains($body, 'ssp-about-grid', 'home has the About split section');
T::contains($body, 'Explore Courses', 'home introduces the course catalogue');
T::contains($body, 'Learning that fits the work', 'home explains course delivery formats');
T::contains($body, 'Educational Products', 'home introduces the product catalogue');
T::contains($body, 'Explore Courses', 'header has the Explore Courses call to action');
T::contains($body, 'aria-label="Cart, 0 items"', 'header shows the cart icon');
T::contains($body, 'Quick Navigation', 'footer has the Quick Navigation column');
T::contains($body, 'Core Educational Offerings', 'footer has the offerings column');
T::contains($body, 'data-scroll-top', 'footer includes the back-to-top control');
T::contains($body, 'css/ssp-front.css', 'front design stylesheet is linked');
T::contains($body, 'js/front.js', 'front script is linked (no inline script)');
T::lacks($body, '<script>', 'no inline scripts are added (CSP safe)');
foreach (['Home', 'About', 'Courses', 'Products', 'Contact'] as $label) {
    T::contains($body, '>' . $label . '</a>', 'default navigation includes ' . $label);
}

$about = $c->get('/about');
T::eq($about->status, 200, 'About page renders');
T::contains($c->body(), 'About SmartStudyPro', 'About page banner uses the reference title');
T::contains($c->body(), 'Why SmartStudyPro exists', 'About page explains the company purpose');
T::contains($c->body(), 'Our mission and vision', 'About page explains its mission and vision');
$aboutBlockSource = (string) file_get_contents($root . '/resources/views/components/blocks/about.php');
T::ok(is_file($root . '/public/assets/images/smartbase-home-hero.jpg'), 'About block fallback image exists in the public assets');
T::contains($aboutBlockSource, "asset('images/smartbase-home-hero.jpg')", 'About block fallback uses an image that is present in the repository');
T::contains($c->body(), 'The principles behind our work', 'About page explains its learning principles');

T::eq($c->get('/learning-formats')->status, 404, 'learning formats are presented on the homepage, not as a separate page');
$verification = $c->get('/verify');
T::lacks($c->body(), 'Ed25519', 'public certificate verification hides signing implementation details');
T::lacks($c->body(), 'Cryptographic signature', 'public certificate verification uses plain language');

$contact = $c->get('/contact');
T::eq($contact->status, 200, 'Contact page renders');
T::contains($c->body(), 'Get In Touch', 'Contact banner uses the reference title');
T::contains($c->body(), 'Send Us A Message', 'Contact form panel uses the reference heading');
T::contains($c->body(), 'name="website"', 'Contact honeypot is preserved');

$coursesPage = $c->get('/courses');
T::contains($c->body(), 'Browse guided programmes in subject learning', 'course catalogue explains the programmes it contains');
$productsPage = $c->get('/products');
T::contains($c->body(), 'All categories', 'product filters use product categories');

foreach (['/courses' => 'Our Courses', '/products' => 'Products', '/cart' => 'Shopping Cart'] as $path => $heading) {
    $c->get($path);
    T::contains($c->body(), 'ssp-page-title-center', $path . ' uses the centred page banner');
    T::contains($c->body(), $heading, $path . ' heading matches the reference');
}

foreach (['/login' => 'Sign in', '/register' => 'Create your account'] as $path => $heading) {
    $c->get($path);
    T::contains($c->body(), $heading, $path . ' keeps the original sign-in screen');
    T::lacks($c->body(), 'ssp-auth-page', $path . ' is not wrapped in the public shell');
    T::lacks($c->body(), 'Quick Navigation', $path . ' keeps its own standalone layout');
}

T::group('About block validation and rendering');
[$ok, $okErrors] = BlockRegistry::sanitize('about', ['heading' => 'Our story', 'items' => [['title' => 'One', 'text' => 'Two']], 'image_side' => 'left']);
[$bad, $badErrors] = BlockRegistry::sanitize('about', ['intro' => 'No heading here']);
T::eq($okErrors, [], 'a valid About block passes validation');
T::eq($ok['image_side'] ?? null, 'left', 'About block keeps a valid image side');
T::ok(isset($badErrors['heading']), 'About block requires a heading');
T::ok(BlockRegistry::exists('about'), 'About block is registered');
$html = BlockRenderer::render([['type' => 'about', 'content' => ['heading' => 'Our story', 'intro' => 'Intro', 'items' => [['title' => 'Point', 'text' => 'Detail']], 'image_side' => 'left', 'image_alt' => 'Alt']]]);
T::contains($html, 'is-image-left', 'About block honours the image side');
T::contains($html, 'Point', 'About block renders its key points');
T::lacks($html, '<b>', 'About block output is escaped');
$hero = BlockRenderer::render([['type' => 'hero', 'content' => ['heading' => 'Hi']]]);
T::contains($hero, 'hero-m', 'hero renders even when layout options are missing');

T::group('Front stylesheet safeguards');
$css = (string) file_get_contents($root . '/public/assets/css/ssp-front.css');
T::ok($ratio('#ffffff', '#bf5500') >= 4.5, 'white text on the button orange meets WCAG AA');
T::ok($ratio('#0c086b', '#ffffff') >= 7, 'navy text on white meets AAA');
T::ok($ratio('#c9cbe6', '#07044a') >= 7, 'footer text on navy meets AAA');
T::ok($ratio('#ffb066', '#0c086b') >= 4.5, 'breadcrumb accent on the navy banner meets AA');
T::contains($css, ':root[data-theme="dark"] body.ssp-public-site', 'dark theme tokens are defined');
T::contains($css, 'prefers-reduced-motion', 'front styles respect reduced motion');
T::contains($css, 'min-height: 44px', 'header controls keep 44px touch targets');
T::contains($css, '@media (max-width: 960px)', 'header collapses at the mobile breakpoint');
T::contains($css, '@media (max-width: 820px)', 'front layouts stack on tablets');
$js = (string) file_get_contents($root . '/public/assets/js/front.js');
T::contains($js, 'prefers-reduced-motion', 'scroll-to-top respects reduced motion');
