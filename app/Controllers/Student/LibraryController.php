<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\MediaService;
use App\Services\ProductService;
use RuntimeException;

final class LibraryController extends Controller
{
    private function authorise(string $slug, int $fileId, string $access): array
    {
        $products = new ProductService();
        $product = $products->findBySlug($slug, false);
        $user = $this->user();
        if (!$product || $product['product_type'] !== 'digital') {
            $this->notFound();
        }
        if (!$products->entitlement((int) $user['id'], (int) $product['id'], $access) && $user['role'] !== 'admin') {
            $this->forbidden();
        }
        $file = db()->one("SELECT pf.*, m.*, pf.id AS pf_id, pf.access_type AS file_access FROM product_files pf JOIN media_files m ON m.id = pf.media_file_id WHERE pf.id = ? AND pf.product_id = ? AND m.visibility = 'private'", [$fileId, $product['id']]);
        if (!$file || !in_array($file['file_access'], [$access, 'both'], true)) {
            $this->notFound();
        }
        return [$product, $file];
    }

    public function read(Request $r, string $slug): Response
    {
        $products = new ProductService();
        $product = $products->findBySlug($slug, false);
        $user = $this->user();
        if (!$product || $product['product_type'] !== 'digital') {
            $this->notFound();
        }
        if (!$products->entitlement((int) $user['id'], (int) $product['id'], 'read') && $user['role'] !== 'admin') {
            $this->forbidden();
        }
        $files = array_values(array_filter($products->files((int) $product['id']), fn ($f) => in_array($f['access_type'], ['read', 'both'], true) && in_array($f['extension'], ['pdf', 'txt', 'md', 'csv', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'avif', 'tif', 'tiff', 'heic', 'heif', 'mp4', 'm4v', 'mov', 'webm', 'avi', 'mkv', 'mpeg', 'mpg', '3gp', 'ogv', 'mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac', 'wma', 'doc', 'docx', 'odt', 'rtf', 'xls', 'xlsx', 'ods', 'ppt', 'pptx', 'odp', 'zip', '7z', 'rar'], true)));
        if (!$files) {
            flash('info', 'This item cannot be shown in the browser.');
            return $this->redirect('/dashboard/library');
        }
        $current = $files[0];
        foreach ($files as $f) {
            if ((int) $f['id'] === (int) $r->query('file', 0)) {
                $current = $f;
            }
        }
        AuditService::activity('library.read', 'product', (int) $product['id']);
        page_title($product['name']);
        \App\Core\View::set('noindex', true);
        return $this->view('student/reader', ['product' => $product, 'files' => $files, 'current' => $current], 'student');
    }

    public function stream(Request $r, string $slug, string $fileId): Response
    {
        [$product, $file] = $this->authorise($slug, (int) $fileId, 'read');
        return $this->send($file, true, $r);
    }

    public function download(Request $r, string $slug, string $fileId): Response
    {
        [$product, $file] = $this->authorise($slug, (int) $fileId, 'download');
        AuditService::activity('library.download', 'product', (int) $product['id']);
        return $this->send($file, false, $r);
    }

    private function send(array $file, bool $inline, Request $r): Response
    {
        $svc = new MediaService();
        try {
            $path = $svc->path($file);
        } catch (RuntimeException) {
            $this->notFound();
        }
        $response = Response::file($path, $file['original_name'], $file['mime_type'], $inline, $r);
        $response->headers['Cache-Control'] = 'private, no-store, no-cache, must-revalidate, max-age=0';
        $response->headers['Pragma'] = 'no-cache';
        $response->headers['X-Robots-Tag'] = 'noindex, nofollow, noarchive';
        $response->headers['Cross-Origin-Resource-Policy'] = 'same-origin';
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        $response->headers['Referrer-Policy'] = 'same-origin';
        return $response;
    }
}
