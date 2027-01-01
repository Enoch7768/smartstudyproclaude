<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Services\CourseService;
use App\Services\ProductService;
use App\Services\StorefrontLayoutService;

final class CatalogueController extends Controller
{
    public function courses(Request $r): Response
    {
        $svc = new CourseService();
        $filters = [
            'q' => trim((string) $r->query('q', '')), 'category' => (string) $r->query('category', ''), 'delivery' => (string) $r->query('delivery', ''),
            'level' => (string) $r->query('level', ''), 'price' => (string) $r->query('price', ''), 'sort' => (string) $r->query('sort', 'newest'),
        ];
        $res = $svc->catalogue($filters, (int) $r->query('page', 1), 9);
        page_title('Courses');
        View::set('description', 'Browse self-paced, live online, in-person and hybrid courses.');
        return $this->view('public/courses', ['res' => $res, 'filters' => $filters, 'categories' => $svc->categories()]);
    }

    public function course(Request $r, string $slug): Response
    {
        $svc = new CourseService();
        $course = $svc->findBySlug($slug, !(auth()->isAdmin()));
        if (!$course) {
            $this->notFound();
        }
        $user = auth()->user();
        $enrollment = $user ? $svc->activeEnrollment((int) $user['id'], (int) $course['id']) : null;
        $sessions = db()->all("SELECT * FROM live_sessions WHERE course_id = ? AND status = 'scheduled' AND ends_at > datetime('now') ORDER BY starts_at LIMIT 6", [$course['id']]);
        foreach ($sessions as &$s) {
            $s['meeting_url'] = null;
        }
        page_title($course['title']);
        View::set('description', \App\Support\Str::excerpt((string) $course['short_description'], 155));
        return $this->view('public/course', [
            'course' => $course, 'curriculum' => $svc->curriculum((int) $course['id']), 'enrollment' => $enrollment, 'sessions' => $sessions,
            'courseLayout' => (new StorefrontLayoutService())->get('course'), 'storefrontCopy' => (new StorefrontLayoutService())->copy(),
            'outcomes' => array_values(array_filter(array_map('trim', explode("\n", (string) $course['learning_outcomes'])))),
            'requirements' => array_values(array_filter(array_map('trim', explode("\n", (string) $course['requirements'])))),
        ]);
    }

    public function products(Request $r): Response
    {
        $svc = new ProductService();
        $filters = ['q' => trim((string) $r->query('q', '')), 'type' => (string) $r->query('type', ''), 'category' => (string) $r->query('category', ''), 'sort' => (string) $r->query('sort', 'newest')];
        $res = $svc->catalogue($filters, (int) $r->query('page', 1), 9);
        page_title('Products');
        View::set('description', 'Study books, guides and resources: read securely online or have physical items delivered.');
        return $this->view('public/products', ['res' => $res, 'filters' => $filters, 'categories' => $svc->categories(), 'catalogueLayout' => (new StorefrontLayoutService())->get('catalogue'), 'storefrontCopy' => (new StorefrontLayoutService())->copy()]);
    }

    public function product(Request $r, string $slug): Response
    {
        $svc = new ProductService();
        $p = $svc->findBySlug($slug, !(auth()->isAdmin()));
        if (!$p) {
            $this->notFound();
        }
        $user = auth()->user();
        $owned = [];
        if ($user && $p['product_type'] === 'digital') {
            $owned['read'] = (bool) $svc->entitlement((int) $user['id'], (int) $p['id'], 'read')
                || (bool) $svc->entitlement((int) $user['id'], (int) $p['id'], 'download');
        }
        page_title($p['name']);
        View::set('description', \App\Support\Str::excerpt((string) $p['short_description'], 155));
        return $this->view('public/product', ['p' => $p, 'owned' => $owned, 'productLayout' => (new StorefrontLayoutService())->get('product'), 'storefrontCopy' => (new StorefrontLayoutService())->copy(), 'relatedProducts' => $svc->related((int) $p['id'], (string) ($p['category'] ?? ''), 4)]);
    }
}
