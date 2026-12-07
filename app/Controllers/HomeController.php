<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Services\BlockRenderer;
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
        page_title($content['seo_title'] ?: ($page['page_type'] === 'home' ? '' : $content['title']));
        if (!empty($content['seo_description'])) {
            View::set('description', $content['seo_description']);
        }
        return $this->view('public/page', ['title' => $content['title'], 'description' => (string) ($content['seo_description'] ?? ''), 'blocks' => $blocks, 'document' => $document, 'isHome' => $page['page_type'] === 'home']);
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
