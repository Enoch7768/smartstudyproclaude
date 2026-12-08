<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class OrderService
{
    public function __construct(private CartService $cart = new CartService(), private InventoryService $inventory = new InventoryService())
    {
    }

    public function createFromCart(int $userId, ?array $shipping, array $billing): array
    {
        $this->expireStale();
        $cart = $this->cart->cart(false);
        if (!$cart) {
            throw new RuntimeException('Your cart is empty.');
        }
        $lines = $this->cart->lines($cart);
        if (!$lines) {
            throw new RuntimeException('Your cart is empty.');
        }
        foreach ($lines as $line) {
            if (!empty($line['error'])) {
                throw new RuntimeException($line['name'] . ': ' . $line['error']);
            }
        }
        $totals = $this->cart->totals($lines);
        if (count(array_unique(array_column($lines, 'currency'))) > 1) {
            throw new RuntimeException('All items in an order must use the same currency.');
        }
        if ($totals['has_physical'] && !$shipping) {
            throw new RuntimeException('Delivery details are required for physical items.');
        }
        return db()->transaction(function (Database $db) use ($cart, $lines, $totals, $userId, $shipping, $billing) {
            $now = Clock::nowUtc();
            $orderId = $db->insert('orders', [
                'public_id' => Str::publicId(),
                'order_number' => $this->orderNumber($db),
                'user_id' => $userId,
                'status' => 'awaiting_payment',
                'currency' => $totals['currency'],
                'subtotal_minor' => $totals['subtotal_minor'],
                'delivery_minor' => $totals['delivery_minor'],
                'discount_minor' => 0,
                'tax_minor' => 0,
                'total_minor' => $totals['total_minor'],
                'billing_snapshot_json' => json_encode($billing, JSON_UNESCAPED_UNICODE),
                'shipping_snapshot_json' => $shipping ? json_encode($shipping, JSON_UNESCAPED_UNICODE) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            foreach ($lines as $line) {
                $physical = $line['kind'] === 'product:physical';
                $db->insert('order_items', [
                    'order_id' => $orderId,
                    'item_type' => $line['item_type'],
                    'item_id' => $line['item_id'],
                    'item_name_snapshot' => $line['name'],
                    'item_kind_snapshot' => $line['kind'],
                    'access_type' => $line['access_type'],
                    'quantity' => $line['quantity'],
                    'unit_price_minor' => $line['unit_minor'],
                    'total_price_minor' => $line['total_minor'],
                    'delivery_minor' => $line['delivery_minor'],
                    'currency' => $line['currency'],
                    'fulfillment_status' => $physical ? 'pending' : 'not_applicable',
                    'created_at' => $now,
                ]);
                if ($physical) {
                    $this->inventory->reserve($db, $line['item_id'], $line['quantity'], $orderId);
                }
            }
            $db->update('carts', ['status' => 'converted', 'updated_at' => $now], 'id = ?', [$cart['id']]);
            return $db->one('SELECT * FROM orders WHERE id = ?', [$orderId]);
        });
    }

    private function orderNumber(Database $db): string
    {
        do {
            $number = 'SSP-' . gmdate('ymd') . '-' . random_int(10000, 99999);
        } while ($db->value('SELECT 1 FROM orders WHERE order_number = ?', [$number]));
        return $number;
    }

    public function findForUser(string $publicId, int $userId): ?array
    {
        return db()->one('SELECT * FROM orders WHERE public_id = ? AND user_id = ?', [$publicId, $userId]);
    }

    public function find(int $id): ?array
    {
        return db()->one('SELECT * FROM orders WHERE id = ?', [$id]);
    }

    public function items(int $orderId): array
    {
        return db()->all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
    }

    public function cancelUnpaid(int $orderId, string $reason = 'Cancelled before payment'): bool
    {
        return (bool) db()->transaction(function (Database $db) use ($orderId, $reason) {
            $order = $db->one('SELECT * FROM orders WHERE id = ?', [$orderId]);
            if (!$order || !in_array($order['status'], ['awaiting_payment', 'pending'], true)) {
                return false;
            }
            if ($db->value("SELECT 1 FROM payments WHERE order_id = ? AND status = 'successful'", [$orderId])) {
                return false;
            }
            foreach ($db->all("SELECT * FROM order_items WHERE order_id = ? AND item_kind_snapshot = 'product:physical'", [$orderId]) as $item) {
                $this->inventory->release($db, (int) $item['item_id'], (int) $item['quantity'], $orderId, $reason);
            }
            $db->run("UPDATE order_items SET fulfillment_status = CASE WHEN fulfillment_status = 'not_applicable' THEN 'not_applicable' ELSE 'cancelled' END WHERE order_id = ?", [$orderId]);
            $db->run("UPDATE payments SET status = 'cancelled', updated_at = ? WHERE order_id = ? AND status IN ('initiated','pending')", [Clock::nowUtc(), $orderId]);
            $db->update('orders', ['status' => 'cancelled', 'updated_at' => Clock::nowUtc()], 'id = ?', [$orderId]);
            return true;
        });
    }

    public function expireStale(int $minutes = 60): int
    {
        $cutoff = Clock::plusMinutes(-$minutes);
        $count = 0;
        foreach (db()->all("SELECT id FROM orders WHERE status = 'awaiting_payment' AND created_at < ?", [$cutoff]) as $row) {
            $hasPending = db()->value("SELECT 1 FROM payments WHERE order_id = ? AND status IN ('initiated','pending') AND updated_at > ?", [$row['id'], Clock::plusMinutes(-15)]);
            if (!$hasPending && $this->cancelUnpaid((int) $row['id'], 'Order expired unpaid')) {
                $count++;
            }
        }
        return $count;
    }
}
