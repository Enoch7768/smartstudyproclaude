<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use RuntimeException;

final class InventoryService
{
    public function reserve(Database $db, int $productId, int $qty, int $orderId): void
    {
        $this->assertMovementArguments($productId, $qty, $orderId);
        $changed = $db->execute(
            'UPDATE product_inventory SET quantity_reserved = quantity_reserved + ?, updated_at = ? WHERE product_id = ? AND quantity_available - quantity_reserved >= ?',
            [$qty, Clock::nowUtc(), $productId, $qty]
        );
        if ($changed !== 1) {
            throw new RuntimeException('Not enough stock for one of the items in your order.');
        }
        $this->movement($db, $productId, $orderId, 'reservation', $qty, 'Reserved at checkout');
    }

    public function release(Database $db, int $productId, int $qty, int $orderId, string $reason): void
    {
        $this->assertMovementArguments($productId, $qty, $orderId);
        $orderReserved = (int) $db->value(
            "SELECT COALESCE(SUM(CASE movement_type
                WHEN 'reservation' THEN quantity_change
                WHEN 'release' THEN -quantity_change
                WHEN 'sale' THEN quantity_change
                ELSE 0 END), 0)
             FROM inventory_movements WHERE product_id = ? AND order_id = ?",
            [$productId, $orderId]
        );
        if ($orderReserved < $qty) {
            throw new RuntimeException('This order does not hold enough reserved stock to release.');
        }
        $changed = $db->execute(
            'UPDATE product_inventory SET quantity_reserved = quantity_reserved - ?, updated_at = ? WHERE product_id = ? AND quantity_reserved >= ?',
            [$qty, Clock::nowUtc(), $productId, $qty]
        );
        if ($changed !== 1) {
            throw new RuntimeException('The inventory reservation is missing or smaller than the quantity being released.');
        }
        $this->movement($db, $productId, $orderId, 'release', $qty, $reason);
    }

    public function sell(Database $db, int $productId, int $qty, int $orderId): void
    {
        $this->assertMovementArguments($productId, $qty, $orderId);
        $orderReserved = (int) $db->value(
            "SELECT COALESCE(SUM(CASE movement_type
                WHEN 'reservation' THEN quantity_change
                WHEN 'release' THEN -quantity_change
                WHEN 'sale' THEN quantity_change
                ELSE 0 END), 0)
             FROM inventory_movements WHERE product_id = ? AND order_id = ?",
            [$productId, $orderId]
        );
        if ($orderReserved < $qty) {
            throw new RuntimeException('This order does not hold enough reserved stock to complete the sale.');
        }
        $changed = $db->execute(
            'UPDATE product_inventory SET quantity_available = quantity_available - ?, quantity_reserved = quantity_reserved - ?, updated_at = ? WHERE product_id = ? AND quantity_reserved >= ? AND quantity_available >= ?',
            [$qty, $qty, Clock::nowUtc(), $productId, $qty, $qty]
        );
        if ($changed !== 1) {
            throw new RuntimeException('Stock reservation is missing for a paid order item.');
        }
        $this->movement($db, $productId, $orderId, 'sale', -$qty, 'Order paid');
    }

    public function returnToStock(Database $db, int $productId, int $qty, int $orderId, string $reason): void
    {
        $this->assertMovementArguments($productId, $qty, $orderId);
        $orderSold = (int) $db->value(
            "SELECT COALESCE(SUM(CASE movement_type
                WHEN 'sale' THEN -quantity_change
                WHEN 'return' THEN -quantity_change
                ELSE 0 END), 0)
             FROM inventory_movements WHERE product_id = ? AND order_id = ?",
            [$productId, $orderId]
        );
        if ($orderSold < $qty) {
            throw new RuntimeException('This order does not have enough sold stock available to return.');
        }
        $changed = $db->execute(
            'UPDATE product_inventory SET quantity_available = quantity_available + ?, updated_at = ? WHERE product_id = ?',
            [$qty, Clock::nowUtc(), $productId]
        );
        if ($changed !== 1) {
            throw new RuntimeException('Inventory record is missing for a cancelled shipment item.');
        }
        $this->movement($db, $productId, $orderId, 'return', $qty, $reason);
    }

    public function adjust(int $productId, int $newAvailable, int $threshold, string $reason): void
    {
        if ($productId < 1 || $newAvailable < 0 || $threshold < 0) {
            throw new RuntimeException('Inventory product, available quantity and low-stock threshold must be non-negative valid values.');
        }
        db()->transaction(function (Database $db) use ($productId, $newAvailable, $threshold, $reason) {
            $row = $db->one('SELECT * FROM product_inventory WHERE product_id = ?', [$productId]);
            $now = Clock::nowUtc();
            if (!$row) {
                $db->insert('product_inventory', ['product_id' => $productId, 'quantity_available' => $newAvailable, 'quantity_reserved' => 0, 'low_stock_threshold' => $threshold, 'updated_at' => $now]);
                $this->movement($db, $productId, null, 'restock', $newAvailable, $reason);
                return;
            }
            if ($newAvailable < (int) $row['quantity_reserved']) {
                throw new RuntimeException('Stock cannot go below the ' . $row['quantity_reserved'] . ' units reserved for pending orders.');
            }
            $diff = $newAvailable - (int) $row['quantity_available'];
            $db->update('product_inventory', ['quantity_available' => $newAvailable, 'low_stock_threshold' => $threshold, 'updated_at' => $now], 'product_id = ?', [$productId]);
            if ($diff !== 0) {
                $this->movement($db, $productId, null, $diff > 0 ? 'restock' : 'adjustment', $diff, $reason);
            }
        });
    }

    private function assertMovementArguments(int $productId, int $qty, int $orderId): void
    {
        if ($productId < 1 || $qty < 1 || $orderId < 1) {
            throw new RuntimeException('Inventory product, order and quantity must be positive values.');
        }
    }

    private function movement(Database $db, int $productId, ?int $orderId, string $type, int $change, string $reason): void
    {
        $db->insert('inventory_movements', ['product_id' => $productId, 'order_id' => $orderId, 'movement_type' => $type, 'quantity_change' => $change, 'reason' => $reason, 'created_at' => Clock::nowUtc()]);
    }
}
