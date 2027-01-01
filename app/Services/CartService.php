<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class CartService
{
    public function __construct(private CourseService $courses = new CourseService(), private ProductService $products = new ProductService())
    {
    }

    private function sessionKey(): string
    {
        $key = session()->get('cart_key');
        if (!is_string($key) || $key === '') {
            $key = Str::token(16);
            session()->put('cart_key', $key);
        }
        return $key;
    }

    public function cart(bool $create = true): ?array
    {
        $userId = auth()->id();
        $sessionHash = $userId ? null : hash('sha256', $this->sessionKey());
        $sql = $userId
            ? "SELECT * FROM carts WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1"
            : "SELECT * FROM carts WHERE user_id IS NULL AND session_key_hash = ? AND status = 'active' ORDER BY id DESC LIMIT 1";
        $params = [$userId ?? $sessionHash];
        $cart = db()->one($sql, $params);
        if ($cart || !$create) {
            return $cart;
        }
        return db()->transaction(function (Database $db) use ($sql, $params, $userId, $sessionHash): array {
            $cart = $db->one($sql, $params);
            if ($cart) {
                return $cart;
            }
            $now = Clock::nowUtc();
            $id = $db->insert('carts', [
                'user_id' => $userId,
                'session_key_hash' => $userId ? null : $sessionHash,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            return $db->one('SELECT * FROM carts WHERE id = ?', [$id]) ?? throw new RuntimeException('Your cart could not be created.');
        });
    }

    public function mergeGuestCart(?string $guestKey, int $userId): void
    {
        if (!$guestKey || $userId < 1) {
            return;
        }
        db()->transaction(function (Database $db) use ($guestKey, $userId): void {
            $guest = $db->one("SELECT * FROM carts WHERE user_id IS NULL AND session_key_hash = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [hash('sha256', $guestKey)]);
            if (!$guest) {
                return;
            }
            $userCart = $db->one("SELECT * FROM carts WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$userId]);
            $now = Clock::nowUtc();
            if (!$userCart) {
                $claimed = $db->execute(
                    "UPDATE carts SET user_id = ?, session_key_hash = NULL, updated_at = ? WHERE id = ? AND user_id IS NULL AND status = 'active'",
                    [$userId, $now, (int) $guest['id']]
                );
                if ($claimed === 1) {
                    return;
                }
                return;
            }

            $guestItems = $db->all('SELECT * FROM cart_items WHERE cart_id = ? ORDER BY id', [(int) $guest['id']]);
            $userItems = $db->all('SELECT * FROM cart_items WHERE cart_id = ? ORDER BY id', [(int) $userCart['id']]);
            $guestCurrencies = [];
            $userCurrencies = [];
            foreach ($guestItems as $guestItem) {
                $resolved = $this->resolve($guestItem);
                if (empty($resolved['error'])) {
                    $guestCurrencies[(string) $resolved['currency']] = true;
                }
            }
            foreach ($userItems as $userItem) {
                $resolved = $this->resolve($userItem);
                if (empty($resolved['error'])) {
                    $userCurrencies[(string) $resolved['currency']] = true;
                }
            }
            if ((count($guestCurrencies) > 1) || (count($userCurrencies) > 1)
                || ($guestCurrencies && $userCurrencies && !array_intersect_key($guestCurrencies, $userCurrencies))) {
                return;
            }

            foreach ($guestItems as $item) {
                $existing = $db->one(
                    'SELECT * FROM cart_items WHERE cart_id = ? AND item_type = ? AND item_id = ? AND COALESCE(access_type, "") = COALESCE(?, "") ORDER BY id LIMIT 1',
                    [(int) $userCart['id'], $item['item_type'], $item['item_id'], $item['access_type']]
                );
                $singleQuantity = $item['item_type'] === 'course' || in_array($item['access_type'], ['read', 'download'], true);
                $quantity = $singleQuantity ? 1 : max(1, min(20, (int) $item['quantity']));
                if ($existing) {
                    $quantity = $singleQuantity ? 1 : min(20, (int) $existing['quantity'] + $quantity);
                    $db->update('cart_items', ['quantity' => $quantity, 'updated_at' => $now], 'id = ?', [(int) $existing['id']]);
                    continue;
                }
                $db->insert('cart_items', [
                    'cart_id' => (int) $userCart['id'],
                    'item_type' => $item['item_type'],
                    'item_id' => (int) $item['item_id'],
                    'access_type' => $item['access_type'],
                    'quantity' => $quantity,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $db->update('carts', ['updated_at' => $now], 'id = ?', [(int) $userCart['id']]);
            $db->execute("UPDATE carts SET status = 'abandoned', updated_at = ? WHERE id = ? AND user_id IS NULL AND status = 'active'", [$now, (int) $guest['id']]);
        });
    }

    public function add(string $type, int $id, ?string $access, int $quantity): void
    {
        $quantity = max(1, min(20, $quantity));
        $cart = $this->cart();
        if (!$cart) {
            throw new RuntimeException('Your cart could not be opened.');
        }
        db()->transaction(function (Database $db) use ($cart, $type, $id, $access, $quantity): void {
            $activeCart = $db->one("SELECT * FROM carts WHERE id = ? AND status = 'active'", [(int) $cart['id']]);
            if (!$activeCart) {
                throw new RuntimeException('Your cart is no longer active. Refresh and try again.');
            }
            $line = $this->resolve(['item_type' => $type, 'item_id' => $id, 'access_type' => $access, 'quantity' => $quantity, 'id' => 0]);
            if (!empty($line['error'])) {
                throw new RuntimeException($line['error']);
            }
            $existingCurrencies = array_unique(array_map(
                static fn (array $item): string => (string) $item['currency'],
                array_filter($this->lines($activeCart), static fn (array $item): bool => empty($item['error']))
            ));
            if ($existingCurrencies && !in_array($line['currency'], $existingCurrencies, true)) {
                throw new RuntimeException('Your cart can only contain items priced in one currency. Check out first or remove the other items.');
            }
            if ($type === 'course' || $line['kind'] === 'product:digital') {
                $quantity = 1;
            }
            if ($line['kind'] === 'product:physical' && $line['stock'] !== null && $quantity > $line['stock']) {
                throw new RuntimeException('Only ' . $line['stock'] . ' left in stock.');
            }

            $existing = $db->one(
                'SELECT * FROM cart_items WHERE cart_id = ? AND item_type = ? AND item_id = ? AND COALESCE(access_type, "") = COALESCE(?, "") ORDER BY id LIMIT 1',
                [(int) $activeCart['id'], $type, $id, $access]
            );
            $now = Clock::nowUtc();
            if ($existing) {
                if ($line['kind'] === 'product:physical') {
                    $newQty = min(20, (int) $existing['quantity'] + $quantity);
                    if ($line['stock'] !== null && $newQty > $line['stock']) {
                        throw new RuntimeException('Only ' . $line['stock'] . ' left in stock.');
                    }
                    $db->update('cart_items', ['quantity' => $newQty, 'updated_at' => $now], 'id = ?', [(int) $existing['id']]);
                }
            } else {
                $db->insert('cart_items', [
                    'cart_id' => (int) $activeCart['id'],
                    'item_type' => $type,
                    'item_id' => $id,
                    'access_type' => $access,
                    'quantity' => $quantity,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $db->update('carts', ['updated_at' => $now], 'id = ?', [(int) $activeCart['id']]);
        });
    }

    public function update(int $itemId, int $quantity): void
    {
        $cart = $this->cart(false);
        if (!$cart) {
            return;
        }
        db()->transaction(function (Database $db) use ($cart, $itemId, $quantity): void {
            $activeCart = $db->one("SELECT * FROM carts WHERE id = ? AND status = 'active'", [(int) $cart['id']]);
            if (!$activeCart) {
                return;
            }
            $item = $db->one('SELECT * FROM cart_items WHERE id = ? AND cart_id = ?', [$itemId, (int) $activeCart['id']]);
            if (!$item) {
                return;
            }
            $line = $this->resolve($item);
            if (($line['kind'] ?? '') !== 'product:physical' || !empty($line['error'])) {
                return;
            }
            $quantity = max(1, min(20, $quantity));
            if ($line['stock'] !== null && $quantity > $line['stock']) {
                throw new RuntimeException('Only ' . $line['stock'] . ' left in stock.');
            }
            $now = Clock::nowUtc();
            $db->execute('UPDATE cart_items SET quantity = ?, updated_at = ? WHERE id = ? AND cart_id = ?', [$quantity, $now, $itemId, (int) $activeCart['id']]);
            $db->update('carts', ['updated_at' => $now], 'id = ?', [(int) $activeCart['id']]);
        });
    }

    public function remove(int $itemId): void
    {
        $cart = $this->cart(false);
        if (!$cart) {
            return;
        }
        db()->transaction(function (Database $db) use ($cart, $itemId): void {
            $activeCart = $db->one("SELECT * FROM carts WHERE id = ? AND status = 'active'", [(int) $cart['id']]);
            if (!$activeCart) {
                return;
            }
            $db->execute('DELETE FROM cart_items WHERE id = ? AND cart_id = ?', [$itemId, (int) $activeCart['id']]);
            $db->update('carts', ['updated_at' => Clock::nowUtc()], 'id = ?', [(int) $activeCart['id']]);
        });
    }

    public function count(): int
    {
        $cart = $this->cart(false);
        return $cart ? (int) db()->value('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE cart_id = ?', [$cart['id']]) : 0;
    }

    public function lines(?array $cart = null): array
    {
        $cart ??= $this->cart(false);
        if (!$cart) {
            return [];
        }
        return array_map([$this, 'resolve'], db()->all('SELECT * FROM cart_items WHERE cart_id = ? ORDER BY id', [$cart['id']]));
    }

    public function resolve(array $item): array
    {
        $base = ['id' => (int) $item['id'], 'item_type' => $item['item_type'], 'item_id' => (int) $item['item_id'], 'access_type' => $item['access_type'], 'quantity' => (int) $item['quantity']];
        if ($item['item_type'] === 'course') {
            $course = $this->courses->find((int) $item['item_id']);
            if (!$course || $course['status'] !== 'published') {
                return $base + ['error' => 'This course is no longer available.', 'name' => $course['title'] ?? 'Course', 'currency' => config('app.currency'), 'unit_minor' => 0, 'total_minor' => 0, 'delivery_minor' => 0, 'kind' => 'course:app', 'stock' => null, 'slug' => $course['slug'] ?? ''];
            }
            $error = null;
            $userId = auth()->id();
            if ($userId && db()->value("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ? AND status = 'suspended'", [$userId, (int) $course['id']])) {
                $error = 'Your enrollment in this course is suspended. Contact support before purchasing access again.';
            } elseif ($userId && $this->courses->activeEnrollment($userId, (int) $course['id'])) {
                $error = 'You are already enrolled in this course.';
            }
            return $base + [
                'name' => $course['title'], 'slug' => $course['slug'], 'kind' => 'course:' . $course['delivery_type'], 'currency' => $course['currency'],
                'unit_minor' => (int) $course['effective_minor'], 'quantity' => 1, 'total_minor' => (int) $course['effective_minor'], 'delivery_minor' => in_array($course['delivery_type'], ['physical', 'hybrid'], true) ? (int) $course['delivery_fee_minor'] : 0, 'requires_shipping' => in_array($course['delivery_type'], ['physical', 'hybrid'], true),
                'stock' => null, 'detail' => CourseService::DELIVERY[$course['delivery_type']], 'error' => $error,
                'cover' => $course['cover_public_id'], 'seed' => $course['id'],
            ];
        }
        $product = $this->products->find((int) $item['item_id']);
        $unavailable = $base + ['error' => 'This product is no longer available.', 'name' => $product['name'] ?? 'Product', 'currency' => config('app.currency'), 'unit_minor' => 0, 'total_minor' => 0, 'delivery_minor' => 0, 'kind' => 'product:digital', 'stock' => null, 'slug' => $product['slug'] ?? ''];
        if (!$product || $product['status'] !== 'published') {
            return $unavailable;
        }
        if ($product['product_type'] === 'digital' && (string) $item['access_type'] === 'download') {
            return $base + ['error' => 'Digital resources are available through secure online reading only; downloads are disabled.', 'name' => $product['name'], 'currency' => $product['currency'], 'unit_minor' => 0, 'total_minor' => 0, 'delivery_minor' => 0, 'kind' => 'product:digital', 'stock' => null, 'slug' => $product['slug']];
        }
        $access = $product['product_type'] === 'physical' ? 'standard' : (string) $item['access_type'];
        $price = $this->products->priceFor($product, $access);
        if ($price === null || ($product['product_type'] === 'digital' && !in_array($access, ['read'], true))) {
            return $unavailable;
        }
        $error = null;
        $kind = 'product:' . $product['product_type'];
        $stock = null;
        $qty = (int) $item['quantity'];
        if ($product['product_type'] === 'physical') {
            $stock = max(0, (int) ($product['stock'] ?? 0));
            if ($stock < 1) {
                $error = 'This product is out of stock.';
            } elseif ($qty > $stock) {
                $error = 'Only ' . $stock . ' left in stock.';
            }
        } else {
            $qty = 1;
            $userId = auth()->id();
            if ($userId && ($this->products->entitlement($userId, (int) $product['id'], $access)
                || ($access === 'read' && $this->products->entitlement($userId, (int) $product['id'], 'download')))) {
                $error = 'You already have this access.';
            }
        }
        return $base + [
            'name' => $product['name'], 'slug' => $product['slug'], 'kind' => $kind, 'currency' => $product['currency'], 'access_type' => $product['product_type'] === 'physical' ? null : $access,
            'unit_minor' => $price, 'quantity' => $qty, 'total_minor' => $price * $qty, 'delivery_minor' => $product['product_type'] === 'physical' ? (int) $product['delivery_fee_minor'] : 0,
            'stock' => $stock, 'detail' => $product['product_type'] === 'physical' ? 'Physical item' : 'Online reading access',
            'error' => $error, 'cover' => $product['cover_public_id'], 'seed' => $product['id'] + 1000,
        ];
    }

    public function totals(array $lines): array
    {
        $valid = array_filter($lines, fn ($l) => empty($l['error']));
        $subtotal = array_sum(array_column($valid, 'total_minor'));
        $delivery = array_sum(array_column($valid, 'delivery_minor'));
        $currency = $valid ? reset($valid)['currency'] : (string) config('app.currency');
        return [
            'subtotal_minor' => $subtotal,
            'delivery_minor' => $delivery,
            'total_minor' => $subtotal + $delivery,
            'currency' => $currency,
            'has_physical' => (bool) array_filter($valid, fn ($l) => $l['kind'] === 'product:physical' || !empty($l['requires_shipping'])),
            'has_errors' => count($valid) !== count($lines),
            'count' => count($valid),
        ];
    }
}
