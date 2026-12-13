<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use RuntimeException;

final class ShipmentService
{
    private const TRANSITIONS = [
        'pending' => ['processing', 'cancelled'],
        'processing' => ['dispatched', 'cancelled'],
        'dispatched' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function __construct(private InventoryService $inventory = new InventoryService())
    {
    }

    public function allowedTransitions(string $status): array
    {
        return self::TRANSITIONS[$status] ?? [];
    }

    public function transition(Database $db, int $shipmentId, string $status, ?string $trackingNumber, ?string $carrier): array
    {
        return $db->transaction(function (Database $db) use ($shipmentId, $status, $trackingNumber, $carrier): array {
            $shipment = $db->one(
                'SELECT s.*, o.id AS order_id, o.user_id, o.order_number, o.public_id AS order_public_id, o.status AS order_status FROM shipments s JOIN orders o ON o.id = s.order_id WHERE s.id = ?',
                [$shipmentId]
            );
            if (!$shipment) {
                throw new RuntimeException('Shipment not found.');
            }

            $current = (string) $shipment['status'];
            $sameState = $status === $current;
            $terminal = in_array($current, ['delivered', 'cancelled'], true);
            if ($terminal) {
                throw new RuntimeException('This shipment is closed and can no longer be changed.');
            }
            if (!$sameState && !in_array($status, self::TRANSITIONS[$current] ?? [], true)) {
                throw new RuntimeException('Invalid shipment transition from ' . $current . ' to ' . $status . '.');
            }

            $tracking = trim((string) ($trackingNumber ?? ''));
            $tracking = $tracking !== '' ? $tracking : ($shipment['tracking_number'] ?? null);
            $carrierValue = trim((string) ($carrier ?? ''));
            $carrierValue = $carrierValue !== '' ? $carrierValue : ($shipment['carrier'] ?? null);
            if ($status === 'dispatched' && !$tracking) {
                throw new RuntimeException('Add a tracking number or reference before marking as dispatched.');
            }

            $now = Clock::nowUtc();
            $row = [
                'tracking_number' => $tracking,
                'carrier' => $carrierValue,
                'updated_at' => $now,
            ];
            if (!$sameState) {
                $row['status'] = $status;
                if ($status === 'dispatched') {
                    $row['shipped_at'] = $now;
                }
                if ($status === 'delivered') {
                    $row['delivered_at'] = $now;
                }
            }
            $changed = $db->update('shipments', $row, 'id = ? AND status = ?', [$shipmentId, $current]);
            if (!$sameState && $changed !== 1) {
                throw new RuntimeException('Shipment status changed concurrently. Refresh the order and try again.');
            }
            if (!$sameState) {
                $db->run(
                    'UPDATE order_items SET fulfillment_status = ? WHERE id IN (SELECT order_item_id FROM shipment_items WHERE shipment_id = ?)',
                    [$status, $shipmentId]
                );
            }

            if ($status === 'cancelled' && !$sameState) {
                $items = $db->all(
                    "SELECT oi.item_id, si.quantity FROM shipment_items si JOIN order_items oi ON oi.id = si.order_item_id
                     WHERE si.shipment_id = ? AND oi.item_kind_snapshot = 'product:physical'",
                    [$shipmentId]
                );
                foreach ($items as $item) {
                    $this->inventory->returnToStock(
                        $db,
                        (int) $item['item_id'],
                        (int) $item['quantity'],
                        (int) $shipment['order_id'],
                        'Shipment cancelled before dispatch'
                    );
                }
            }

            if ($status === 'cancelled' && !$sameState) {
                $openPhysicalItems = (int) $db->value(
                    "SELECT COUNT(*) FROM order_items WHERE order_id = ? AND item_kind_snapshot = 'product:physical' AND fulfillment_status NOT IN ('delivered','cancelled')",
                    [$shipment['order_id']]
                );
                if ($openPhysicalItems === 0 && in_array($shipment['order_status'], ['paid', 'processing'], true)) {
                    $remainingItems = (int) $db->value(
                        "SELECT COUNT(*) FROM order_items WHERE order_id = ? AND fulfillment_status <> 'cancelled'",
                        [$shipment['order_id']]
                    );
                    $pendingSupport = (bool) $db->value(
                        "SELECT 1 FROM order_items WHERE order_id = ? AND item_kind_snapshot = 'support:service' AND fulfillment_status <> 'cancelled' LIMIT 1",
                        [$shipment['order_id']]
                    );
                    $orderStatus = $remainingItems === 0 ? 'cancelled' : ($pendingSupport ? 'paid' : 'fulfilled');
                    $db->update('orders', ['status' => $orderStatus, 'updated_at' => $now], 'id = ?', [$shipment['order_id']]);
                }
            }

            if ($status === 'delivered' && !$sameState) {
                $open = (int) $db->value(
                    "SELECT COUNT(*) FROM order_items WHERE order_id = ? AND item_kind_snapshot = 'product:physical' AND fulfillment_status <> 'delivered'",
                    [$shipment['order_id']]
                );
                if ($open === 0) {
                    $db->update('orders', ['status' => 'fulfilled', 'updated_at' => $now], 'id = ?', [$shipment['order_id']]);
                }
            }

            if (!$sameState && in_array($status, ['dispatched', 'delivered', 'cancelled'], true)) {
                $title = match ($status) {
                    'dispatched' => 'Your order is on its way',
                    'delivered' => 'Your order was delivered',
                    default => 'Your shipment was cancelled',
                };
                $message = 'Order ' . $shipment['order_number'] . ' shipment is now ' . $status . '.';
                (new NotificationService())->notify(
                    (int) $shipment['user_id'],
                    'order',
                    $title,
                    $message,
                    '/dashboard/orders/' . $shipment['order_public_id'],
                    true,
                    'shipment:' . $shipmentId . ':' . $status
                );
            }

            return ['before' => $shipment, 'status' => $status, 'changed' => !$sameState];
        });
    }
}
