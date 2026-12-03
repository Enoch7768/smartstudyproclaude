<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Integrations\Payments\DemoGateway;
use App\Services\AuditService;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Clock;
use RuntimeException;
use Throwable;

final class CheckoutController extends Controller
{
    public function show(Request $r): Response
    {
        $cart = new CartService();
        $lines = $cart->lines();
        $totals = $cart->totals($lines);
        if (!$lines) {
            flash('info', 'Your cart is empty.');
            return $this->redirect('/courses');
        }
        $payments = new PaymentService();
        $methods = $totals['total_minor'] > 0 ? $payments->available($totals['currency']) : [];
        $address = db()->one("SELECT * FROM user_addresses WHERE user_id = ? AND address_type = 'shipping' ORDER BY is_default DESC, id DESC LIMIT 1", [$this->user()['id']]);
        page_title('Checkout');
        \App\Core\View::set('noindex', true);
        return $this->view('public/checkout', ['lines' => $lines, 'totals' => $totals, 'methods' => $methods, 'address' => $address, 'user' => $this->user()]);
    }

    public function place(Request $r): Response
    {
        $user = $this->user();
        $cart = new CartService();
        $lines = $cart->lines();
        $totals = $cart->totals($lines);
        $rules = ['billing_name' => 'required|max:120', 'billing_email' => 'required|email|max:190'];
        $shipping = null;
        if ($totals['has_physical']) {
            $rules += [
                'ship_name' => 'required|max:120', 'ship_phone' => 'required|phone', 'ship_line1' => 'required|max:190', 'ship_line2' => 'nullable|max:190',
                'ship_city' => 'required|max:100', 'ship_region' => 'nullable|max:100', 'ship_postal' => 'nullable|max:20', 'ship_country' => 'required|max:100',
            ];
        }
        $methods = $totals['total_minor'] > 0 ? (new PaymentService())->available($totals['currency']) : [];
        if ($totals['total_minor'] > 0) {
            $rules['provider'] = 'required|in:' . implode(',', array_keys($methods) ?: ['none']);
        }
        $v = Validator::make($r->post, $rules, ['provider' => 'Payment method']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/checkout');
        }
        $d = $v->data();
        $billing = ['name' => $d['billing_name'], 'email' => $d['billing_email']];
        if ($totals['has_physical']) {
            $shipping = [
                'recipient_name' => $d['ship_name'], 'phone' => $d['ship_phone'], 'address_line_1' => $d['ship_line1'], 'address_line_2' => $d['ship_line2'] ?? '',
                'city' => $d['ship_city'], 'region' => $d['ship_region'] ?? '', 'postal_code' => $d['ship_postal'] ?? '', 'country' => $d['ship_country'],
            ];
            if ($r->post('save_address') === '1') {
                $now = Clock::nowUtc();
                db()->run("UPDATE user_addresses SET is_default = 0 WHERE user_id = ? AND address_type = 'shipping'", [$user['id']]);
                db()->insert('user_addresses', $shipping + ['user_id' => $user['id'], 'address_type' => 'shipping', 'is_default' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
        try {
            $order = (new OrderService())->createFromCart((int) $user['id'], $shipping, $billing);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/cart');
        }
        AuditService::activity('order.created', 'order', (int) $order['id'], ['total_minor' => $order['total_minor']]);
        $payments = new PaymentService();
        if ((int) $order['total_minor'] === 0) {
            $payments->completeFree($order);
            flash('success', 'You are all set. Your access is ready.');
            return $this->redirect('/dashboard/orders/' . $order['public_id']);
        }
        try {
            $init = $payments->initiate($order, $d['provider']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/dashboard/orders/' . $order['public_id']);
        }
        return $this->redirect($init['redirect_url']);
    }

    public function pay(Request $r, string $orderId): Response
    {
        $orders = new OrderService();
        $order = $orders->findForUser($orderId, (int) $this->user()['id']);
        if (!$order) {
            $this->notFound();
        }
        $payments = new PaymentService();
        $provider = (string) $r->post('provider');
        try {
            $init = $payments->initiate($order, $provider);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/dashboard/orders/' . $order['public_id']);
        }
        return $this->redirect($init['redirect_url']);
    }

    public function cancel(Request $r, string $orderId): Response
    {
        $orders = new OrderService();
        $order = $orders->findForUser($orderId, (int) $this->user()['id']);
        if (!$order) {
            $this->notFound();
        }
        $done = $orders->cancelUnpaid((int) $order['id']);
        flash($done ? 'success' : 'error', $done ? 'Order cancelled.' : 'This order can no longer be cancelled.');
        return $this->redirect('/dashboard/orders');
    }
}
