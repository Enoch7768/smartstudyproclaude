<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use RuntimeException;
use App\Support\Str;

final class ProductService
{
    private function base(): string
    {
        return "SELECT p.*,
            (SELECT price_minor FROM product_pricing WHERE product_id = p.id AND access_type = 'standard' AND is_active = 1) AS standard_minor,
            (SELECT price_minor FROM product_pricing WHERE product_id = p.id AND access_type = 'read' AND is_active = 1) AS read_minor,
            (SELECT price_minor FROM product_pricing WHERE product_id = p.id AND access_type = 'download' AND is_active = 1) AS download_minor,
            COALESCE((SELECT currency FROM product_pricing WHERE product_id = p.id AND is_active = 1 LIMIT 1), :cur) AS currency,
            (SELECT quantity_available - quantity_reserved FROM product_inventory WHERE product_id = p.id) AS stock,
            (SELECT public_id FROM media_files m WHERE m.id = p.cover_media_id AND m.visibility = 'public') AS cover_public_id
            FROM products p";
    }

    public function catalogue(array $f, int $page = 1, int $perPage = 9, bool $publishedOnly = true): array
    {
        $where = [];
        $params = [':cur' => config('app.currency')];
        if ($publishedOnly) {
            $where[] = "p.status = 'published'";
        }
        if (!empty($f['q'])) {
            $where[] = "(p.name LIKE :q ESCAPE '\\' OR p.short_description LIKE :q ESCAPE '\\' OR p.category LIKE :q ESCAPE '\\')";
            $params[':q'] = '%' . addcslashes((string) $f['q'], '%_\\') . '%';
        }
        if (in_array($f['type'] ?? '', ['digital', 'physical'], true)) {
            $where[] = 'p.product_type = :t';
            $params[':t'] = $f['type'];
        }
        if (!empty($f['category'])) {
            $where[] = 'p.category = :cat';
            $params[':cat'] = $f['category'];
        }
        $order = match ($f['sort'] ?? 'newest') {
            'price_asc' => 'COALESCE(standard_minor, read_minor, download_minor, 0) ASC',
            'price_desc' => 'COALESCE(standard_minor, read_minor, download_minor, 0) DESC',
            'name' => 'p.name COLLATE NOCASE',
            default => 'COALESCE(p.published_at, p.created_at) DESC, p.id DESC',
        };
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) db()->value('SELECT COUNT(*) FROM products p' . $sqlWhere, array_diff_key($params, [':cur' => 1]));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $items = db()->all($this->base() . $sqlWhere . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function categories(): array
    {
        return array_column(db()->all("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category != '' AND status = 'published' ORDER BY category"), 'category');
    }

    public function related(int $productId, string $category = '', int $limit = 4): array
    {
        $where = ["p.status = 'published'", 'p.id != :id'];
        $params = [':cur' => config('app.currency'), ':id' => $productId];
        if ($category !== '') {
            $where[] = 'p.category = :category';
            $params[':category'] = $category;
        }
        $limit = min(8, max(1, $limit));
        return db()->all($this->base() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT ' . $limit, $params);
    }

    public function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        return db()->one($this->base() . ' WHERE p.slug = :s' . ($publishedOnly ? " AND p.status = 'published'" : ''), [':cur' => config('app.currency'), ':s' => $slug]);
    }

    public function find(int $id): ?array
    {
        return db()->one($this->base() . ' WHERE p.id = :id', [':cur' => config('app.currency'), ':id' => $id]);
    }

    public function priceFor(array $product, string $accessType): ?int
    {
        $key = match ($accessType) { 'read' => 'read_minor', 'download' => 'download_minor', default => 'standard_minor' };
        return isset($product[$key]) ? (int) $product[$key] : null;
    }

    public function uniqueSlug(string $base, ?int $exceptId = null): string
    {
        $slug = Str::slug($base);
        $candidate = $slug;
        $i = 2;
        while (db()->value('SELECT 1 FROM products WHERE slug = ?' . ($exceptId ? ' AND id != ?' : ''), $exceptId ? [$candidate, $exceptId] : [$candidate])) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    public function files(int $productId): array
    {
        return db()->all("SELECT pf.*, m.original_name, m.mime_type, m.extension, m.size_bytes, m.public_id AS media_public_id FROM product_files pf JOIN media_files m ON m.id = pf.media_file_id WHERE pf.product_id = ? AND m.visibility = 'private' ORDER BY pf.id", [$productId]);
    }

    public function removeFile(int $productId, int $fileId): ?int
    {
        return db()->transaction(function (Database $db) use ($productId, $fileId): ?int {
            $product = $db->one('SELECT * FROM products WHERE id = ?', [$productId]);
            $file = $db->one('SELECT * FROM product_files WHERE id = ? AND product_id = ?', [$fileId, $productId]);
            if (!$product || !$file) {
                return null;
            }

            $required = [];
            if ($product['status'] === 'published') {
                foreach (['read', 'download'] as $access) {
                    if ($db->value('SELECT 1 FROM product_pricing WHERE product_id = ? AND access_type = ? AND is_active = 1', [$productId, $access])) {
                        $required[] = $access;
                    }
                }
            }
            foreach ($db->all(
                "SELECT DISTINCT access_type FROM digital_entitlements WHERE product_id = ? AND status = 'active' AND (expires_at IS NULL OR expires_at > ?)",
                [$productId, Clock::nowUtc()]
            ) as $row) {
                $required[] = (string) $row['access_type'];
            }
            foreach ($db->all(
                "SELECT DISTINCT oi.access_type FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.item_type = 'product' AND oi.item_id = ? AND oi.access_type IN ('read', 'download') AND o.status != 'cancelled'",
                [$productId]
            ) as $row) {
                $required[] = (string) $row['access_type'];
            }

            foreach (array_unique($required) as $access) {
                if (!in_array($file['access_type'], [$access, 'both'], true)) {
                    continue;
                }
                $replacement = $db->value(
                    "SELECT 1 FROM product_files WHERE product_id = ? AND id != ? AND access_type IN (?, 'both') LIMIT 1",
                    [$productId, $fileId, $access]
                );
                if (!$replacement) {
                    throw new RuntimeException('This is the last file supporting existing ' . $access . ' access. Add a replacement before removing it.');
                }
            }

            $db->run('DELETE FROM product_files WHERE id = ? AND product_id = ?', [$fileId, $productId]);
            return (int) $file['media_file_id'];
        });
    }

    public function delete(int $productId): array
    {
        return db()->transaction(function (Database $db) use ($productId): array {
            $product = $db->one('SELECT * FROM products WHERE id = ?', [$productId]);
            if (!$product) {
                throw new RuntimeException('Product not found.');
            }
            if ($db->value("SELECT 1 FROM order_items WHERE item_type = 'product' AND item_id = ? LIMIT 1", [$productId])) {
                throw new RuntimeException('This product has been ordered, so it cannot be deleted. Archive it instead.');
            }
            $db->run("DELETE FROM cart_items WHERE item_type = 'product' AND item_id = ?", [$productId]);
            $deleted = $db->execute('DELETE FROM products WHERE id = ?', [$productId]);
            if ($deleted !== 1) {
                throw new RuntimeException('Product could not be deleted.');
            }
            return $product;
        });
    }

    public function setStatus(int $productId, string $status): array
    {
        if (!in_array($status, ['published', 'draft', 'archived'], true)) {
            throw new RuntimeException('Invalid product status.');
        }
        return db()->transaction(function (Database $db) use ($productId, $status): array {
            $product = $db->one('SELECT * FROM products WHERE id = ?', [$productId]);
            if (!$product) {
                throw new RuntimeException('Product not found.');
            }
            if ($status === 'published') {
                $problems = $this->publishProblems($productId);
                if ($problems) {
                    throw new RuntimeException('Cannot publish yet: ' . implode(' ', $problems));
                }
            }
            $now = Clock::nowUtc();
            $data = ['status' => $status, 'updated_at' => $now];
            if ($status === 'published' && !$product['published_at']) {
                $data['published_at'] = $now;
            }
            $changed = $db->update('products', $data, 'id = ?', [$productId]);
            if ($changed !== 1) {
                throw new RuntimeException('Product status could not be updated.');
            }
            return $product;
        });
    }

    public function publishProblems(int $productId): array
    {
        $p = $this->find($productId);
        $problems = [];
        if (!$p) {
            return ['Product not found.'];
        }
        if (trim((string) $p['description']) === '') {
            $problems[] = 'Add a description.';
        }
        if ($p['product_type'] === 'physical') {
            if ($p['standard_minor'] === null) {
                $problems[] = 'Set a price.';
            }
            if (db()->value('SELECT 1 FROM product_inventory WHERE product_id = ?', [$productId]) === null) {
                $problems[] = 'Set the stock quantity.';
            }
        } else {
            if ($p['read_minor'] === null && $p['download_minor'] === null) {
                $problems[] = 'Set a reading price, a download price, or both.';
            }
            $files = $this->files($productId);
            if (!$files) {
                $problems[] = 'Attach a file.';
            }
            if ($p['read_minor'] !== null && !array_filter($files, fn ($f) => in_array($f['access_type'], ['read', 'both'], true) && in_array($f['extension'], ['pdf', 'txt', 'md', 'csv', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'avif', 'tif', 'tiff', 'heic', 'heif', 'mp4', 'm4v', 'webm', 'mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac'], true))) {
                $problems[] = 'Attach a PDF, text, image, video or audio file that can be viewed online.';
            }
            if ($p['download_minor'] !== null && !array_filter($files, fn ($f) => in_array($f['access_type'], ['download', 'both'], true))) {
                $problems[] = 'Attach a file that can be downloaded.';
            }
        }
        return $problems;
    }

    public function savePrice(int $productId, string $access, ?int $minor, string $currency): void
    {
        $now = Clock::nowUtc();
        db()->transaction(function ($db) use ($productId, $access, $minor, $currency, $now) {
            if (!$db->value('SELECT 1 FROM products WHERE id = ?', [$productId])) {
                throw new RuntimeException('Product not found.');
            }
            if ($minor !== null) {
                $otherCurrency = $db->value('SELECT currency FROM product_pricing WHERE product_id = ? AND access_type != ? AND is_active = 1 LIMIT 1', [$productId, $access]);
                if ($otherCurrency !== null && (string) $otherCurrency !== $currency) {
                    throw new RuntimeException('All active prices for a product must use the same currency.');
                }
            }
            $db->run('UPDATE product_pricing SET is_active = 0, updated_at = ? WHERE product_id = ? AND access_type = ? AND is_active = 1', [$now, $productId, $access]);
            if ($minor !== null) {
                $db->insert('product_pricing', ['product_id' => $productId, 'access_type' => $access, 'price_minor' => $minor, 'currency' => $currency, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        });
    }

    public function entitlement(int $userId, int $productId, string $access): ?array
    {
        return db()->one("SELECT * FROM digital_entitlements WHERE user_id = ? AND product_id = ? AND access_type = ? AND status = 'active' AND (expires_at IS NULL OR expires_at > ?)", [$userId, $productId, $access, Clock::nowUtc()]);
    }
}
