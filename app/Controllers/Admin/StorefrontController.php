<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\StorefrontLayoutService;
use App\Services\ProductService;
use App\Services\CourseService;
use RuntimeException;

final class StorefrontController extends Controller
{
    public function edit(Request $r): Response
    {
        $svc = new StorefrontLayoutService();
        page_title('Storefront editor');
        return $this->view('admin/storefront', [
            'catalogueLayout' => $svc->get('catalogue'),
            'productLayout' => $svc->get('product'),
            'courseLayout' => $svc->get('course'),
            'copy' => $svc->copy(),
            'productPreviewUrl' => ($preview = (new ProductService())->catalogue([], 1, 1)['items'][0] ?? null) ? '/products/' . $preview['slug'] : null,
            'coursePreviewUrl' => ($previewCourse = (new CourseService())->catalogue([], 1, 1)['items'][0] ?? null) ? '/courses/' . $previewCourse['slug'] : null,
        ], 'admin');
    }

    public function save(Request $r): Response
    {
        $svc = new StorefrontLayoutService();
        try {
            db()->transaction(function () use ($svc, $r) {
                $svc->save('catalogue', (array) $r->post('catalogue_order', []), (array) $r->post('catalogue_visible', []));
                $svc->save('product', (array) $r->post('product_order', []), (array) $r->post('product_visible', []));
                if (array_key_exists('course_order', $r->post) && array_key_exists('course_visible', $r->post)) {
                    if ($r->post('course_order') !== null || $r->post('course_visible') !== null) {
                    $svc->save('course', (array) $r->post('course_order', []), (array) $r->post('course_visible', []));
                }
                }
                $svc->saveCopy((array) $r->post('copy', []));
            });
        } catch (RuntimeException $e) {
            return $this->fail(['layout' => $e->getMessage()], $r->post, '/admin/storefront');
        }
        AuditService::admin('storefront.layout.update', 'storefront', null);
        flash('success', 'Storefront layout saved.');
        return $this->redirect('/admin/storefront');
    }
}
