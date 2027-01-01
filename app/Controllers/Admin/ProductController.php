<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\InventoryService;
use App\Services\ProductService;
use App\Support\Clock;
use App\Support\Money;
use App\Support\Str;
use RuntimeException;

final class ProductController extends Controller
{
    private const RULES = [
        'name' => 'required|min:2|max:160', 'short_description' => 'required|max:300', 'description' => 'nullable|max:20000', 'category' => 'nullable|max:80',
        'product_type' => 'required|in:digital,physical',
    ];

    public function index(Request $r): Response
    {
        $q = trim((string) $r->query('q', ''));
        $rows = db()->all(
            "SELECT p.*, (SELECT COALESCE(MIN(price_minor), 0) FROM product_pricing WHERE product_id = p.id AND is_active = 1) AS from_minor,
             (SELECT currency FROM product_pricing WHERE product_id = p.id AND is_active = 1 LIMIT 1) AS currency,
             (SELECT quantity_available - quantity_reserved FROM product_inventory WHERE product_id = p.id) AS stock
             FROM products p" . ($q !== '' ? " WHERE p.name LIKE ? ESCAPE '\\'" : '') . ' ORDER BY p.updated_at DESC',
            $q !== '' ? ['%' . addcslashes($q, '%_\\') . '%'] : []
        );
        page_title('Products');
        return $this->view('admin/products', ['rows' => $rows, 'q' => $q], 'admin');
    }

    public function create(Request $r): Response
    {
        page_title('New product');
        return $this->view('admin/product-new', [], 'admin');
    }

    public function store(Request $r): Response
    {
        $v = Validator::make($r->post, self::RULES);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/products/new');
        }
        $d = $v->data();
        $now = Clock::nowUtc();
        $id = db()->insert('products', [
            'public_id' => Str::publicId(), 'name' => $d['name'], 'slug' => (new ProductService())->uniqueSlug($d['name']), 'short_description' => $d['short_description'],
            'description' => $d['description'], 'category' => $d['category'], 'product_type' => $d['product_type'], 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now,
        ]);
        AuditService::admin('product.create', 'product', $id, null, ['name' => $d['name']]);
        flash('success', 'Product created as a draft.');
        return $this->redirect('/admin/products/' . $id . '?tab=pricing');
    }

    public function edit(Request $r, string $id): Response
    {
        $svc = new ProductService();
        $p = $svc->find((int) $id);
        if (!$p) {
            $this->notFound();
        }
        $tab = in_array($r->query('tab'), ['details', 'pricing', 'files', 'inventory'], true) ? $r->query('tab') : 'details';
        page_title('Edit ' . $p['name']);
        return $this->view('admin/product-edit', [
            'p' => $p, 'tab' => $tab, 'problems' => $svc->publishProblems((int) $p['id']), 'files' => $svc->files((int) $p['id']),
            'coverMedia' => db()->all("SELECT id, original_name FROM media_files WHERE visibility = 'public' AND media_category = 'images' ORDER BY CASE WHEN id = " . (int) ($p['cover_media_id'] ?? 0) . " THEN 0 ELSE 1 END, id DESC LIMIT 300"), 'fileMedia' => db()->all("SELECT id, original_name, media_category FROM media_files WHERE visibility = 'private' AND media_category IN ('documents','images','videos','audio') ORDER BY id DESC LIMIT 500"), 'inv' => db()->one('SELECT * FROM product_inventory WHERE product_id = ?', [$p['id']]),
            'moves' => db()->all('SELECT * FROM inventory_movements WHERE product_id = ? ORDER BY id DESC LIMIT 15', [$p['id']]),
        ], 'admin');
    }

    public function update(Request $r, string $id): Response
    {
        $p = db()->one('SELECT * FROM products WHERE id = ?', [(int) $id]);
        if (!$p) {
            $this->notFound();
        }
        $v = Validator::make($r->post, ['name' => 'required|min:2|max:160', 'short_description' => 'required|max:300', 'description' => 'nullable|max:20000', 'category' => 'nullable|max:80', 'delivery_fee' => 'nullable|numeric|min:0', 'cover_media_id' => 'nullable|int']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/products/' . $id);
        }
        $d = $v->data();
        $cover = $r->post('cover_media_id') === null || $r->post('cover_media_id') === '' ? null : (int) $r->post('cover_media_id');
        if ($cover !== null && !db()->value("SELECT 1 FROM media_files WHERE id = ? AND visibility = 'public' AND media_category = 'images'", [$cover])) {
            return $this->fail(['cover_media_id' => 'Choose an image from the public media library.'], $r->post, '/admin/products/' . $id);
        }
        $currency = (string) (db()->value('SELECT currency FROM product_pricing WHERE product_id = ? AND is_active = 1 LIMIT 1', [$p['id']]) ?? config('app.currency'));
        $fee = $p['product_type'] === 'physical' && $d['delivery_fee'] !== null ? Money::toMinor($d['delivery_fee'], $currency) : (int) $p['delivery_fee_minor'];
        db()->update('products', ['name' => $d['name'], 'short_description' => $d['short_description'], 'description' => $d['description'], 'category' => $d['category'], 'cover_media_id' => $cover, 'delivery_fee_minor' => $fee, 'updated_at' => Clock::nowUtc()], 'id = ?', [$p['id']]);
        AuditService::admin('product.update', 'product', (int) $p['id']);
        flash('success', 'Product saved.');
        return $this->redirect('/admin/products/' . $id);
    }

    public function pricing(Request $r, string $id): Response
    {
        $p = db()->one('SELECT * FROM products WHERE id = ?', [(int) $id]);
        if (!$p) {
            $this->notFound();
        }
        $back = '/admin/products/' . $id . '?tab=pricing';
        $v = Validator::make($r->post, ['currency' => 'required|in:' . implode(',', Money::supported()), 'standard' => 'nullable|numeric|min:0', 'read' => 'nullable|numeric|min:0']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, $back);
        }
        $d = $v->data();
        $svc = new ProductService();
        $keys = $p['product_type'] === 'physical' ? ['standard'] : ['read'];
        $existingCurrency = db()->value('SELECT currency FROM product_pricing WHERE product_id = ? AND is_active = 1 LIMIT 1', [$p['id']]);
        db()->transaction(function () use ($svc, $p, $keys, $d, $existingCurrency) {
            if ($existingCurrency && $existingCurrency !== $d['currency']) {
                foreach (['standard', 'read', 'download'] as $k) {
                    if (!in_array($k, $keys, true)) {
                        $svc->savePrice((int) $p['id'], $k, null, $d['currency']);
                    }
                }
            }
            foreach ($keys as $k) {
                $svc->savePrice((int) $p['id'], $k, $d[$k] !== null ? Money::toMinor($d[$k], $d['currency']) : null, $d['currency']);
            }
            if ($p['product_type'] === 'digital') {
                $svc->savePrice((int) $p['id'], 'download', null, $d['currency']);
            }
        });
        AuditService::admin('product.pricing', 'product', (int) $p['id'], null, $d);
        flash('success', 'Pricing saved.');
        return $this->redirect($back);
    }

    public function inventory(Request $r, string $id): Response
    {
        $p = db()->one("SELECT * FROM products WHERE id = ? AND product_type = 'physical'", [(int) $id]);
        if (!$p) {
            $this->notFound();
        }
        $v = Validator::make($r->post, ['quantity_available' => 'required|int|min:0|max:1000000', 'low_stock_threshold' => 'required|int|min:0|max:100000', 'reason' => 'nullable|max:160']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/products/' . $id . '?tab=inventory');
        }
        $d = $v->data();
        try {
            (new InventoryService())->adjust((int) $p['id'], $d['quantity_available'], $d['low_stock_threshold'], $d['reason'] ?: 'Manual adjustment');
        } catch (RuntimeException $e) {
            return $this->fail(['quantity_available' => $e->getMessage()], $r->post, '/admin/products/' . $id . '?tab=inventory');
        }
        AuditService::admin('product.inventory', 'product', (int) $p['id'], null, $d);
        flash('success', 'Stock updated.');
        return $this->redirect('/admin/products/' . $id . '?tab=inventory');
    }

    public function addFile(Request $r, string $id): Response
    {
        $p = db()->one("SELECT * FROM products WHERE id = ? AND product_type = 'digital'", [(int) $id]);
        if (!$p) {
            $this->notFound();
        }
        $back = '/admin/products/' . $id . '?tab=files';
        $access = (string) $r->post('access_type');
        $mediaId = filter_var($r->post('media_id'), FILTER_VALIDATE_INT);
        $m = $mediaId ? db()->one("SELECT * FROM media_files WHERE id = ? AND visibility = 'private' AND media_category IN ('documents','images','videos','audio') AND extension IN ('pdf','txt','md','csv','png','jpg','jpeg','webp','gif','bmp','avif','tif','tiff','heic','heif','mp4','m4v','mov','webm','avi','mkv','mpeg','mpg','3gp','ogv','mp3','m4a','aac','wav','ogg','oga','opus','flac','wma')", [$mediaId]) : null;
        if (!in_array($access, ['read', 'both'], true) || !$m) {
            return $this->fail(['media_id' => 'Choose a private PDF, text, image, video or audio file that can be viewed in the browser. Downloads are disabled.'], [], $back);
        }
        if (db()->value('SELECT 1 FROM product_files WHERE product_id = ? AND media_file_id = ?', [$p['id'], $m['id']])) {
            return $this->fail(['media_id' => 'This file is already attached to the product.'], [], $back);
        }
        db()->insert('product_files', ['product_id' => $p['id'], 'media_file_id' => $m['id'], 'access_type' => $access, 'created_at' => Clock::nowUtc()]);
        AuditService::admin('product.file_add', 'product', (int) $p['id'], null, ['media' => $m['public_id'], 'access' => $access]);
        flash('success', 'File attached. Files are stored privately and only served to buyers.');
        return $this->redirect($back);
    }

    public function removeFile(Request $r, string $id, string $fileId): Response
    {
        try {
            $mediaId = (new ProductService())->removeFile((int) $id, (int) $fileId);
            if ($mediaId !== null) {
                AuditService::admin('product.file_remove', 'product', (int) $id, null, ['media_id' => $mediaId]);
                flash('success', 'File detached from the product. The asset remains in the Media Manager.');
            }
        } catch (\RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/products/' . $id . '?tab=files');
    }

    public function status(Request $r, string $id): Response
    {
        $to = (string) $r->post('status');
        if (!in_array($to, ['published', 'draft', 'archived'], true)) {
            $this->notFound();
        }
        try {
            $previous = (new ProductService())->setStatus((int) $id, $to);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'Product not found.') {
                $this->notFound();
            }
            flash('error', $e->getMessage());
            return $this->redirect('/admin/products/' . $id);
        }
        AuditService::admin('product.' . $to, 'product', (int) $id, ['status' => $previous['status']], ['status' => $to]);
        flash('success', 'Product is now ' . $to . '.');
        return $this->redirect('/admin/products/' . $id);
    }

    public function delete(Request $r, string $id): Response
    {
        try {
            $product = (new ProductService())->delete((int) $id);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'Product not found.') {
                $this->notFound();
            }
            flash('error', $e->getMessage());
            return $this->redirect('/admin/products/' . $id);
        }
        AuditService::admin('product.delete', 'product', (int) $id, ['name' => $product['name']]);
        flash('success', 'Product deleted.');
        return $this->redirect('/admin/products');
    }
}
