<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use RuntimeException;

final class FulfilmentService
{
    public function __construct(private InventoryService $inventory = new InventoryService(), private NotificationService $notes = new NotificationService())
    {
    }

    public function fulfilPaidOrder(Database $db, array $order): void
    {
        $now = Clock::nowUtc();
        $physicalItems = [];
        foreach ($db->all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]) as $item) {
            if ($item['item_type'] === 'course') {
                $this->enrol($db, (int) $order['user_id'], (int) $item['item_id'], (int) $item['id'], $item['item_name_snapshot']);
            } elseif ($item['item_kind_snapshot'] === 'support:service') {
                (new SupportDeskService())->markQuotePaid($db, (int) $item['item_id']);
                $this->notes->notify((int) $order['user_id'], 'support', 'Your academic support work is underway', 'Payment is confirmed. The SmartStudyPro team can now begin work on your request.', '/dashboard/support');
            } elseif ($item['item_kind_snapshot'] === 'product:digital') {
                $db->run(
                    'INSERT OR IGNORE INTO digital_entitlements (user_id, product_id, order_item_id, access_type, status, granted_at) VALUES (?,?,?,?,?,?)',
                    [$order['user_id'], $item['item_id'], $item['id'], $item['access_type'], 'active', $now]
                );
                $this->notes->notify((int) $order['user_id'], 'order', 'Access granted', 'You can now ' . ($item['access_type'] === 'read' ? 'read' : 'download') . ' ' . $item['item_name_snapshot'] . '.', '/dashboard/library');
            } else {
                $this->inventory->sell($db, (int) $item['item_id'], (int) $item['quantity'], (int) $order['id']);
                $db->update('order_items', ['fulfillment_status' => 'processing'], 'id = ?', [$item['id']]);
                $physicalItems[] = $item;
            }
        }
        $status = 'paid';
        if ($physicalItems) {
            $shipmentId = $db->insert('shipments', ['order_id' => $order['id'], 'status' => 'pending', 'created_at' => $now, 'updated_at' => $now]);
            foreach ($physicalItems as $item) {
                $db->insert('shipment_items', ['shipment_id' => $shipmentId, 'order_item_id' => $item['id'], 'quantity' => $item['quantity']]);
            }
            $status = 'processing';
        }
        $db->update('orders', ['status' => $status, 'updated_at' => $now], 'id = ?', [$order['id']]);
        $this->notes->notify((int) $order['user_id'], 'payment', 'Payment received', 'Thank you. Order ' . $order['order_number'] . ' is confirmed.', '/dashboard/orders/' . $order['public_id'], true, 'order:' . $order['id'] . ':payment-received');
    }

    public function enrol(Database $db, int $userId, int $courseId, ?int $orderItemId, string $courseTitle): int
    {
        if ($orderItemId !== null) {
            $reserved = $db->execute(
                "UPDATE course_enrollment_reservations SET status = 'consumed' WHERE order_item_id = ? AND course_id = ? AND user_id = ? AND status = 'held' AND expires_at > ?",
                [$orderItemId, $courseId, $userId, Clock::nowUtc()]
            );
            if ($reserved !== 1) {
                throw new RuntimeException('The reserved course seat is no longer available. Payment requires administrator review.');
            }
        }
        $existing = $db->one("SELECT id, order_item_id, status, expires_at FROM enrollments WHERE user_id = ? AND course_id = ? AND status IN ('active','completed','suspended') ORDER BY id DESC LIMIT 1", [$userId, $courseId]);
        if ($existing) {
            if ($existing['status'] === 'suspended') {
                throw new RuntimeException('This course enrollment is suspended. Contact support before purchasing access again.');
            }
            $expired = $existing['expires_at'] !== null && $existing['expires_at'] <= Clock::nowUtc();
            if (!$expired) {
                if ($orderItemId && !$existing['order_item_id']) {
                    $db->update('enrollments', ['order_item_id' => $orderItemId, 'updated_at' => Clock::nowUtc()], 'id = ?', [$existing['id']]);
                }
                return (int) $existing['id'];
            }
            $db->update('enrollments', ['status' => 'expired', 'updated_at' => Clock::nowUtc()], 'id = ?', [$existing['id']]);
        }
        $now = Clock::nowUtc();
        $id = $db->insert('enrollments', ['user_id' => $userId, 'course_id' => $courseId, 'order_item_id' => $orderItemId, 'status' => 'active', 'enrolled_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
        $total = (int) $db->value("SELECT COUNT(*) FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.status = 'published'", [$courseId]);
        $db->insert('course_progress', ['enrollment_id' => $id, 'total_lessons' => $total, 'updated_at' => $now]);
        $slug = (string) $db->value('SELECT slug FROM courses WHERE id = ?', [$courseId]);
        $this->notes->notify($userId, 'enrollment', 'You are enrolled', 'Welcome to ' . $courseTitle . '. Start whenever you are ready.', '/learn/' . $slug);
        return $id;
    }
}
