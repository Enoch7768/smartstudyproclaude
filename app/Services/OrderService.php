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
        return db()->transaction(function (Database $db) use ($cart, $userId, $shipping, $billing) {
            $activeCart = $db->one(
                "SELECT * FROM carts WHERE id = ? AND user_id = ? AND status = 'active'",
                [(int) $cart['id'], $userId]
            );
            if (!$activeCart) {
                throw new RuntimeException('Your cart has already been checked out or is no longer active. Refresh your cart.');
            }

            $lines = $this->cart->lines($activeCart);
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
                $orderItemId = $db->insert('order_items', [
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
                if ($line['item_type'] === 'course') {
                    $db->run("UPDATE course_enrollment_reservations SET status = 'released' WHERE course_id = ? AND user_id = ? AND status = 'held' AND expires_at <= ?", [$line['item_id'], $userId, $now]);
                    if ($db->value("SELECT 1 FROM course_enrollment_reservations WHERE course_id = ? AND user_id = ? AND status = 'held' AND expires_at > ?", [$line['item_id'], $userId, $now])) {
                        throw new RuntimeException('You already have a checkout holding a seat in this course. Finish or cancel that order first.');
                    }
                    try {
                        $db->insert('course_enrollment_reservations', [
                            'course_id' => $line['item_id'], 'user_id' => $userId, 'order_item_id' => $orderItemId,
                            'status' => 'held', 'expires_at' => Clock::plusMinutes(60), 'created_at' => $now,
                        ]);
                    } catch (\PDOException $e) {
                        throw new RuntimeException('This course has reached its enrollment limit or a seat is already reserved for your account.', 0, $e);
                    }
                }
            }
            $converted = $db->execute(
                "UPDATE carts SET status = 'converted', updated_at = ? WHERE id = ? AND user_id = ? AND status = 'active'",
                [$now, (int) $activeCart['id'], $userId]
            );
            if ($converted !== 1) {
                throw new RuntimeException('Your cart changed during checkout. Refresh and try again.');
            }
            return $db->one('SELECT * FROM orders WHERE id = ?', [$orderId]) ?? throw new RuntimeException('The order could not be created.');
        });
    }

    public function createFromSupportQuote(int $quoteId, int $userId): array
    {
        return db()->transaction(function (Database $db) use ($quoteId, $userId): array {
            $quote = $db->one(
                "SELECT q.*, r.public_id AS request_public_id, r.id AS request_id, r.title AS request_title, r.status AS request_status
                 FROM support_quotes q JOIN support_requests r ON r.id = q.request_id
                 WHERE q.id = ? AND r.user_id = ? AND q.status = 'sent'",
                [$quoteId, $userId]
            );
            if (!$quote || $quote['request_status'] !== 'quoted' || ($quote['expires_at'] && $quote['expires_at'] <= Clock::nowUtc())) {
                throw new RuntimeException('This quote is no longer available.');
            }
            SupportDeskService::assertTransition((string) $quote['request_status'], 'awaiting_payment');
            $now = Clock::nowUtc();
            $number = $this->orderNumber($db);
            $orderId = $db->insert('orders', [
                'public_id' => Str::publicId(), 'order_number' => $number, 'user_id' => $userId,
                'status' => 'awaiting_payment', 'currency' => $quote['currency'],
                'subtotal_minor' => $quote['amount_minor'], 'delivery_minor' => 0, 'discount_minor' => 0,
                'tax_minor' => 0, 'total_minor' => $quote['amount_minor'],
                'billing_snapshot_json' => null, 'shipping_snapshot_json' => null,
                'notes' => 'Academic support quote ' . $quoteId, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $db->insert('order_items', [
                'order_id' => $orderId, 'item_type' => 'product', 'item_id' => $quoteId,
                'item_name_snapshot' => 'Academic support: ' . $quote['request_title'],
                'item_kind_snapshot' => 'support:service', 'access_type' => null, 'quantity' => 1,
                'unit_price_minor' => $quote['amount_minor'], 'total_price_minor' => $quote['amount_minor'],
                'delivery_minor' => 0, 'currency' => $quote['currency'],
                'fulfillment_status' => 'not_applicable', 'created_at' => $now,
            ]);
            $db->update('support_quotes', ['status' => 'accepted', 'order_id' => $orderId, 'updated_at' => $now], 'id = ?', [$quoteId]);
            $db->update('support_requests', ['status' => 'awaiting_payment', 'updated_at' => $now], 'id = ?', [$quote['request_id']]);
            $db->insert('support_status_history', [
                'request_id' => $quote['request_id'], 'actor_user_id' => $userId, 'from_status' => 'quoted',
                'to_status' => 'awaiting_payment', 'note' => 'Student accepted the quote; payment is required', 'created_at' => $now,
            ]);
            $db->insert('support_messages', [
                'request_id' => $quote['request_id'], 'sender_user_id' => null, 'sender_role' => 'system',
                'visibility' => 'student', 'body' => 'You accepted the quote. Order ' . $number . ' is ready for payment.',
                'created_at' => $now,
            ]);
            return $db->one('SELECT * FROM orders WHERE id = ?', [$orderId]) ?? throw new RuntimeException('The support order could not be created.');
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

    public function cancelUnpaid(int $orderId, string $reason = 'Cancelled before payment', bool $allowExpiredDpo = false): bool
    {
        return (bool) db()->transaction(function (Database $db) use ($orderId, $reason, $allowExpiredDpo) {
            $order = $db->one('SELECT * FROM orders WHERE id = ?', [$orderId]);
            if (!$order || !in_array($order['status'], ['awaiting_payment', 'pending'], true)) {
                return false;
            }
            if ($db->value("SELECT 1 FROM payments WHERE order_id = ? AND status = 'successful'", [$orderId])) {
                return false;
            }
            if (!$allowExpiredDpo && $db->value("SELECT 1 FROM payments WHERE order_id = ? AND provider = 'dpo' AND status IN ('initiated','pending')", [$orderId])) {
                return false;
            }
            $db->run("UPDATE course_enrollment_reservations SET status = 'released' WHERE order_item_id IN (SELECT id FROM order_items WHERE order_id = ?) AND status = 'held'", [$orderId]);
            foreach ($db->all("SELECT * FROM order_items WHERE order_id = ? AND item_kind_snapshot = 'product:physical'", [$orderId]) as $item) {
                $this->inventory->release($db, (int) $item['item_id'], (int) $item['quantity'], $orderId, $reason);
            }
            foreach ($db->all("SELECT item_id FROM order_items WHERE order_id = ? AND item_kind_snapshot = 'support:service'", [$orderId]) as $item) {
                $quote = $db->one('SELECT * FROM support_quotes WHERE id = ? AND order_id = ?', [$item['item_id'], $orderId]);
                if ($quote && $quote['status'] === 'accepted') {
                    $db->update('support_quotes', ['status' => 'cancelled', 'updated_at' => Clock::nowUtc()], 'id = ?', [$quote['id']]);
                    $request = $db->one('SELECT * FROM support_requests WHERE id = ?', [$quote['request_id']]);
                    if ($request && $request['status'] === 'awaiting_payment') {
                        SupportDeskService::assertTransition((string) $request['status'], 'submitted');
                        $db->update('support_requests', ['status' => 'submitted', 'updated_at' => Clock::nowUtc()], 'id = ?', [$request['id']]);
                        $db->insert('support_status_history', [
                            'request_id' => $request['id'], 'actor_user_id' => null, 'from_status' => 'awaiting_payment',
                            'to_status' => 'submitted', 'note' => 'The unpaid support order was cancelled', 'created_at' => Clock::nowUtc(),
                        ]);
                    }
                }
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
            $hasPending = db()->value("SELECT 1 FROM payments WHERE order_id = ? AND (
                (provider = 'dpo' AND status IN ('initiated','pending') AND created_at > ?)
                OR (provider <> 'dpo' AND status IN ('initiated','pending') AND updated_at > ?)
            )", [$row['id'], Clock::plusMinutes(-60), Clock::plusMinutes(-15)]);
            if (!$hasPending && $this->cancelUnpaid((int) $row['id'], 'Order expired unpaid', true)) {
                $count++;
            }
        }
        return $count;
    }
}
