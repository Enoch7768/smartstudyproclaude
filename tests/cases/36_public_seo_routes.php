<?php

declare(strict_types=1);

T::group('SEO and answer-engine discovery: public crawl endpoints are safe and consistent');
T::fresh();

$courseId = make_course('Public SEO Biology Course');
$course = db()->one('SELECT slug FROM courses WHERE id = ?', [$courseId]);
$productId = make_product('Public SEO Study Guide', 'digital', ['download' => 25000]);
$product = db()->one('SELECT slug FROM products WHERE id = ?', [$productId]);

$client = new Client();
$robots = $client->get('/robots.txt');
T::eq($robots->status, 200, 'robots.txt is served successfully');
T::contains($client->body(), 'User-agent: *', 'robots.txt declares a default crawler policy');
T::contains($client->body(), 'Disallow: /dashboard', 'robots.txt excludes private student dashboards');
T::contains($client->body(), 'Disallow: /admin', 'robots.txt excludes administration routes');
T::contains($client->body(), 'Sitemap: http://localhost:3000/sitemap.xml', 'robots.txt advertises the configured canonical sitemap');

$sitemap = $client->get('/sitemap.xml');
T::eq($sitemap->status, 200, 'sitemap.xml is served successfully');
T::contains($sitemap->headers['Content-Type'] ?? '', 'application/xml', 'sitemap uses an XML content type');
T::contains($client->body(), '<?xml version="1.0" encoding="UTF-8"?>', 'sitemap includes an XML declaration');
T::contains($client->body(), '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', 'sitemap uses the standard sitemap namespace');
T::contains($client->body(), 'http://localhost:3000/courses/' . rawurlencode((string) $course['slug']), 'published course is included in the sitemap');
T::contains($client->body(), 'http://localhost:3000/products/' . rawurlencode((string) $product['slug']), 'published product is included in the sitemap');
T::lacks($client->body(), 'http://localhost:3000/dashboard', 'private dashboard URLs are not included in the sitemap');
T::lacks($client->body(), 'http://localhost:3000/admin', 'admin URLs are not included in the sitemap');
T::contains($client->body(), '</urlset>', 'sitemap closes its XML document');

$llms = $client->get('/llms.txt');
T::eq($llms->status, 200, 'llms.txt is served successfully');
T::contains($client->body(), '# SmartStudyPro', 'llms.txt identifies the public site');
T::contains($client->body(), '/courses', 'llms.txt links to the public course catalogue');
T::contains($client->body(), '/products', 'llms.txt links to the public product catalogue');
T::contains($client->body(), 'Do not attempt to access account dashboards', 'llms.txt tells AI crawlers to avoid private student and account data');
