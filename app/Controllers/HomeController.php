<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Services\BlockRenderer;
use App\Services\Builder\PublishedPageService;
use App\Services\PageService;
use App\Services\SettingsService;

final class HomeController extends Controller
{
    public function home(Request $r): Response
    {
        $pages = new PageService();
        $page = $pages->home();
        if (!$page) {
            return $this->view('public/home-fallback', []);
        }
        return $this->renderPage($page, $pages);
    }

    public function page(Request $r, string $slug): Response
    {
        $pages = new PageService();
        $page = $pages->findPublished($slug);
        if (!$page || $page['page_type'] === 'home') {
            $this->notFound();
        }
        return $this->renderPage($page, $pages);
    }

    private function renderPage(array $page, PageService $pages): Response
    {
        $content = $pages->publishedContent($page);
        $blocks = $content['blocks'] ?? [];
        $document = $content['document'] ?? null;
        $artifact = PublishedPageService::read((int) $page['id'], $content);
        $seoTitle = (string) ($content['seo_title'] ?: $content['title']);
        $seoDescription = (string) ($content['seo_description'] ?? '');
        $canonical = abs_url(app('request')->path);
        page_title($content['seo_title'] ?: ($page['page_type'] === 'home' ? '' : $content['title']));
        View::set('description', $seoDescription);
        View::set('og_title', $seoTitle);
        View::set('og_description', $seoDescription);
        View::set('page_stylesheet', $artifact['stylesheet'] ?? null);
        View::set('structured_data', json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $seoTitle,
            'description' => $seoDescription,
            'url' => $canonical,
            'isPartOf' => ['@type' => 'WebSite', 'name' => (string) config('app.name'), 'url' => rtrim((string) config('app.url'), '/')],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT));
        return $this->view('public/page', [
            'title' => $content['title'],
            'slug' => (string) $page['slug'],
            'description' => $seoDescription,
            'blocks' => $blocks,
            'document' => $document,
            'renderedHtml' => $artifact['html'] ?? null,
            'isHome' => $page['page_type'] === 'home',
        ]);
    }

    public function cookies(Request $r): Response
    {
        page_title('Cookie and browser storage notice');
        View::set('description', 'How SmartStudyPro uses essential session storage and your display preferences.');
        return $this->view('public/cookies', [], 'public');
    }

    public function sitemap(Request $r): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $entries = ['/' => null, '/courses' => null, '/products' => null, '/cookies' => null];
        $pages = db()->all("SELECT slug, page_type, COALESCE(published_at, updated_at) AS lastmod FROM pages WHERE status = 'published' AND published_revision_id IS NOT NULL AND is_system = 0 ORDER BY slug");
        foreach ($pages as $page) {
            $path = $page['page_type'] === 'home' ? '/' : '/' . rawurlencode((string) $page['slug']);
            $entries[$path] = $page['lastmod'] ?: null;
        }
        foreach ([['service' => new \App\Services\CourseService(), 'prefix' => '/courses/'], ['service' => new \App\Services\ProductService(), 'prefix' => '/products/']] as $catalogue) {
            $pageNumber = 1;
            do {
                $batch = $catalogue['service']->catalogue([], $pageNumber, 100, true);
                foreach ($batch['items'] as $item) {
                    $slug = trim((string) ($item['slug'] ?? ''));
                    if ($slug === '') continue;
                    $lastmod = $item['updated_at'] ?? $item['published_at'] ?? $item['created_at'] ?? null;
                    $entries[$catalogue['prefix'] . rawurlencode($slug)] = $lastmod ?: null;
                }
                $pageNumber++;
            } while ($pageNumber <= (int) $batch['pages']);
        }
        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'];
        foreach ($entries as $path => $lastmod) {
            $xml[] = '<url><loc>' . htmlspecialchars($base . $path, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . ($lastmod ? '<lastmod>' . gmdate('Y-m-d', strtotime((string) $lastmod)) . '</lastmod>' : '')
                . '</url>';
        }
        $xml[] = '</urlset>';
        return new Response(implode('', $xml), 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=300']);
    }

    public function llms(Request $r): Response
    {
        $base = rtrim((string) config('app.url'), '/');
        $body = [
            '# SmartStudyPro',
            '',
            '> SmartStudyPro provides academic support, practical learning programmes and educational products that help students strengthen understanding and make progress.',
            '',
            '## Public resources',
            '',
            '- [Home](' . $base . '/): Overview of SmartStudyPro and its services.',
            '- [Courses](' . $base . '/courses): Public course catalogue.',
            '- [Products](' . $base . '/products): Public educational products catalogue.',
            '- [About](' . $base . '/about): Company and service information, when published.',
            '- [Privacy](' . $base . '/privacy): Privacy information.',
            '- [Terms](' . $base . '/terms): Terms and conditions.',
            '- [Cookie notice](' . $base . '/cookies): Browser storage and cookie information.',
            '- [Sitemap](' . $base . '/sitemap.xml): Public indexable pages.',
            '',
            '## Guidance',
            '',
            'Use only publicly available pages. Do not attempt to access account dashboards, student records, course lessons requiring enrolment, private support requests, checkout information, administrator areas, or unpublished CMS previews. Product and course details, prices, availability and policies can change; verify them on the live page.',
            '',
            'SmartStudyPro content is educational information and is not a substitute for qualified professional advice where such advice is required.',
        ];
        return Response::text(implode("\n", $body), 200, 'text/plain')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function robots(Request $r): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /learn\nDisallow: /checkout\nDisallow: /cart\nDisallow: /login\nDisallow: /register\nDisallow: /verify-email\nDisallow: /forgot-password\nDisallow: /reset-password\nDisallow: /auth\nDisallow: /orders\nDisallow: /payments\nSitemap: "
            . rtrim((string) config('app.url'), '/') . "/sitemap.xml\n";
        return Response::text($body, 200, 'text/plain')->header('Cache-Control', 'public, max-age=3600');
    }

    public function contact(Request $r): Response
    {
        if (trim((string) $r->post('website')) !== '') {
            flash('success', 'Thank you. Your message has been sent.');
            return $this->redirect('/contact');
        }
        $v = Validator::make($r->post, ['name' => 'required|max:100', 'email' => 'required|email|max:190', 'message' => 'required|min:10|max:3000']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/contact');
        }
        $limiter = app('rate');
        if ($limiter->hit('contact:' . $r->ip(), 3600) > 5) {
            flash('error', 'You have sent several messages recently. Please try again later.');
            return $this->redirect('/contact');
        }
        $d = $v->data();
        $to = (string) SettingsService::get('contact_email');
        $ok = $to !== '' && app('mailer')->send($to, 'Website message from ' . preg_replace('/[\r\n]+/', ' ', $d['name']), "From: {$d['name']} <{$d['email']}>\n\n{$d['message']}");
        flash($ok ? 'success' : 'error', $ok ? 'Thank you. Your message has been sent.' : 'We could not send your message right now. Please email us directly.');
        return $this->redirect('/contact');
    }
}
