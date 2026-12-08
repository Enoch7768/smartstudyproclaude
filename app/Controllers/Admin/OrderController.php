<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\ReimbursementService;
use App\Support\Clock;
use App\Support\Money;
use RuntimeException;

final class OrderController extends Controller
{
    public function index(Request $r): Response
    {
        $status = (string) $r->query('status', '');
        $q = trim((string) $r->query('q', ''));
        $where = [];
        $params = [];
        if ($status !== '') {
            $where[] = 'o.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = "(o.order_number LIKE ? ESCAPE '\\' OR u.email LIKE ? ESCAPE '\\' OR u.name LIKE ? ESCAPE '\\')";
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like, $like);
        }
        $rows = db()->all('SELECT o.*, u.name AS user_name, u.email FROM orders o JOIN users u ON u.id = o.user_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY o.id DESC LIMIT 200', $params);
        page_title('Orders');
        return $this->view('admin/orders', ['rows' => $rows, 'status' => $status, 'q' => $q], 'admin');
    }

    public function show(Request $r, string $id): Response
    {
        $order = db()->one('SELECT o.*, u.name AS user_name, u.email, u.public_id AS user_public_id, u.id AS uid FROM orders o JOIN users u ON u.id = o.user_id WHERE o.public_id = ?', [$id]);
        if (!$order) {
            $this->notFound();
        }
        $reimb = new ReimbursementService();
        $items = db()->all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$order['id']]);
        foreach ($items as &$i) {
            $i['eligibility'] = $reimb->eligibility((int) $i['id']);
        }
        page_title('Order ' . $order['order_number']);
        return $this->view('admin/order', [
            'order' => $order, 'items' => $items, 'payments' => db()->all('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC', [$order['id']]),
            'shipment' => db()->one('SELECT * FROM shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$order['id']]),
            'reimbursements' => db()->all('SELECT * FROM reimbursements WHERE order_id = ? ORDER BY id DESC', [$order['id']]),
            'shipping' => $order['shipping_snapshot_json'] ? json_decode($order['shipping_snapshot_json'], true) : null,
        ], 'admin');
    }

    public function shipment(Request $r, string $id): Response
    {
        $order = db()->one('SELECT * FROM orders WHERE public_id = ?', [$id]);
        $shipment = $order ? db()->one('SELECT * FROM shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$order['id']]) : null;
        if (!$shipment) {
            $this->notFound();
        }
        $v = Validator::make($r->post, ['status' => 'required|in:pending,processing,dispatched,delivered,cancelled', 'tracking_number' => 'nullable|max:80', 'carrier' => 'nullable|max:80']);
        $back = '/admin/orders/' . $id;
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, $back);
        }
        $d = $v->data();
        $order_ = ['pending' => 0, 'processing' => 1, 'dispatched' => 2, 'delivered' => 3, 'cancelled' => -1];
        if ($d['status'] !== 'cancelled' && $order_[$d['status']] < $order_[$shipment['status']]) {
            flash('error', 'A shipment cannot move backwards.');
            return $this->redirect($back);
        }
        if ($d['status'] === 'dispatched' && empty($d['tracking_number']) && empty($shipment['tracking_number'])) {
            flash('error', 'Add a tracking number or reference before marking as dispatched.');
            return $this->redirect($back);
        }
        db()->transaction(function (Database $db) use ($shipment, $order, $d) {
            $now = Clock::nowUtc();
            $row = ['status' => $d['status'], 'tracking_number' => $d['tracking_number'] ?: $shipment['tracking_number'], 'carrier' => $d['carrier'] ?: $shipment['carrier'], 'updated_at' => $now];
            if ($d['status'] === 'dispatched' && !$shipment['shipped_at']) {
                $row['shipped_at'] = $now;
            }
            if ($d['status'] === 'delivered') {
                $row['delivered_at'] = $now;
            }
            $db->update('shipments', $row, 'id = ?', [$shipment['id']]);
            $db->run("UPDATE order_items SET fulfillment_status = ? WHERE id IN (SELECT order_item_id FROM shipment_items WHERE shipment_id = ?)", [$d['status'], $shipment['id']]);
            if ($d['status'] === 'delivered') {
                $pending = $db->value("SELECT COUNT(*) FROM order_items WHERE order_id = ? AND fulfillment_status IN ('pending','processing','dispatched')", [$order['id']]);
                if ((int) $pending === 0) {
                    $db->update('orders', ['status' => 'fulfilled', 'updated_at' => $now], 'id = ?', [$order['id']]);
                }
            }
            if (in_array($d['status'], ['dispatched', 'delivered'], true)) {
                (new NotificationService())->notify((int) $order['user_id'], 'order', $d['status'] === 'dispatched' ? 'Your order is on its way' : 'Your order was delivered', 'Order ' . $order['order_number'] . ' is now ' . $d['status'] . '.', '/dashboard/orders/' . $order['public_id'], true, 'shipment:' . $shipment['id'] . ':' . $d['status']);
            }
        });
        AuditService::admin('shipment.' . $d['status'], 'order', (int) $order['id'], ['status' => $shipment['status']], $d);
        flash('success', 'Shipment updated.');
        return $this->redirect($back);
    }

    public function cancel(Request $r, string $id): Response
    {
        $order = db()->one('SELECT * FROM orders WHERE public_id = ?', [$id]);
        if (!$order) {
            $this->notFound();
        }
        $ok = (new OrderService())->cancelUnpaid((int) $order['id'], 'Cancelled by administrator');
        if ($ok) {
            AuditService::admin('order.cancel', 'order', (int) $order['id']);
        }
        flash($ok ? 'success' : 'error', $ok ? 'Order cancelled and stock released.' : 'Only unpaid orders can be cancelled.');
        return $this->redirect('/admin/orders/' . $id);
    }

    public function payments(Request $r): Response
    {
        $status = (string) $r->query('status', '');
        $rows = db()->all('SELECT p.*, o.order_number, o.public_id AS order_public_id FROM payments p JOIN orders o ON o.id = p.order_id' . ($status !== '' ? ' WHERE p.status = ?' : '') . ' ORDER BY p.id DESC LIMIT 200', $status !== '' ? [$status] : []);
        page_title('Payments');
        return $this->view('admin/payments', ['rows' => $rows, 'status' => $status, 'events' => db()->all('SELECT * FROM payment_events ORDER BY id DESC LIMIT 10')], 'admin');
    }

    public function reconcile(Request $r): Response
    {
        $s = (new PaymentService())->reconcilePending();
        AuditService::admin('payments.reconcile', 'payment', null, null, $s);
        flash('success', "Checked {$s['checked']} pending payment(s): {$s['successful']} confirmed, {$s['failed']} failed, {$s['pending']} still pending.");
        return $this->redirect('/admin/payments');
    }

    public function reimbursements(Request $r): Response
    {
        $status = (string) $r->query('status', '');
        $rows = db()->all('SELECT rb.*, o.order_number, o.public_id AS order_public_id, u.name AS user_name, oi.item_name_snapshot FROM reimbursements rb JOIN orders o ON o.id = rb.order_id JOIN users u ON u.id = rb.user_id LEFT JOIN order_items oi ON oi.id = rb.order_item_id' . ($status !== '' ? ' WHERE rb.status = ?' : '') . ' ORDER BY rb.id DESC', $status !== '' ? [$status] : []);
        page_title('Reimbursements');
        return $this->view('admin/reimbursements', ['rows' => $rows, 'status' => $status], 'admin');
    }

    public function createReimbursement(Request $r, string $id): Response
    {
        $order = db()->one('SELECT * FROM orders WHERE public_id = ?', [$id]);
        $back = '/admin/orders/' . $id;
        $v = Validator::make($r->post, ['order_item_id' => 'required|int', 'amount' => 'required|numeric|min:0', 'reason' => 'required|min:5|max:500']);
        if (!$order || $v->fails()) {
            return $this->fail($v->errors(), $r->post, $back);
        }
        $d = $v->data();
        $item = db()->one('SELECT * FROM order_items WHERE id = ? AND order_id = ?', [$d['order_item_id'], $order['id']]);
        if (!$item) {
            $this->notFound();
        }
        try {
            (new ReimbursementService())->create((int) $item['id'], Money::toMinor($d['amount'], $item['currency']), $d['reason']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect($back);
        }
        flash('success', 'Reimbursement request recorded as pending.');
        return $this->redirect($back);
    }

    public function transitionReimbursement(Request $r, string $id): Response
    {
        try {
            (new ReimbursementService())->transition((int) $id, (string) $r->post('to'));
            flash('success', 'Reimbursement updated. Remember: completing it records the decision. Issue the actual refund in your payment provider dashboard.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/reimbursements');
    }
}
