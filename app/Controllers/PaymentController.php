<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Integrations\Payments\DemoGateway;
use App\Services\PaymentService;
use App\Support\Clock;
use Throwable;

final class PaymentController extends Controller
{
    private function ownPayment(string $publicId): array
    {
        $payments = new PaymentService();
        $payment = $payments->findByPublicId($publicId);
        $order = $payment ? db()->one('SELECT * FROM orders WHERE id = ?', [$payment['order_id']]) : null;
        if (!$payment || !$order || (int) $order['user_id'] !== (int) $this->user()['id']) {
            $this->notFound();
        }
        return [$payment, $order];
    }

    public function return(Request $r, string $paymentId): Response
    {
        [$payment, $order] = $this->ownPayment($paymentId);
        $result = (new PaymentService())->verifyAndApply($payment);
        $to = '/dashboard/orders/' . $order['public_id'];
        match ($result['status']) {
            'successful' => flash('success', 'Payment received. Thank you.'),
            'pending' => flash('info', 'Your payment is still being confirmed. This page will update once the provider confirms it.'),
            'cancelled' => flash('warning', 'The payment was cancelled. You can try again.'),
            default => flash('error', 'The payment did not go through. You have not been charged for this order unless the provider confirms it.'),
        };
        return $this->redirect($to);
    }

    public function cancelled(Request $r, string $paymentId): Response
    {
        [$payment, $order] = $this->ownPayment($paymentId);
        $result = (new PaymentService())->verifyAndApply($payment);
        if ($result['status'] === 'successful') {
            flash('success', 'Payment received. Thank you.');
        } elseif ($result['status'] === 'pending') {
            flash('info', 'DPO has not confirmed the payment outcome yet. Please do not pay again; we are checking the transaction.');
        } else {
            flash('warning', 'Payment was not completed. You can try again from your order.');
        }
        return $this->redirect('/dashboard/orders/' . $order['public_id']);
    }

    public function demo(Request $r, string $reference): Response
    {
        $gateway = new DemoGateway();
        if (!$gateway->configured()) {
            $this->notFound();
        }
        $payment = (new PaymentService())->findByReference('demo', $reference);
        if (!$payment) {
            $this->notFound();
        }
        $order = db()->one('SELECT * FROM orders WHERE id = ?', [$payment['order_id']]);
        if ((int) $order['user_id'] !== (int) $this->user()['id']) {
            $this->notFound();
        }
        page_title('Demo payment');
        \App\Core\View::set('noindex', true);
        return $this->view('public/demo-payment', ['payment' => $payment, 'order' => $order, 'reference' => $reference], 'bare');
    }

    public function demoComplete(Request $r, string $reference): Response
    {
        $gateway = new DemoGateway();
        if (!$gateway->configured()) {
            $this->notFound();
        }
        $payments = new PaymentService();
        $payment = $payments->findByReference('demo', $reference);
        $order = $payment ? db()->one('SELECT * FROM orders WHERE id = ?', [$payment['order_id']]) : null;
        if (!$payment || (int) $order['user_id'] !== (int) $this->user()['id']) {
            $this->notFound();
        }
        $outcome = (string) $r->post('outcome');
        $gateway->resolve($reference, $outcome);
        return $this->redirect('/payments/' . ($outcome === 'cancelled' ? 'cancel' : 'return') . '/' . $payment['public_id']);
    }

    private function dpoWebhookResponse(bool $accepted, int $status = 200): Response
    {
        $value = $accepted ? 'OK' : 'ERROR';
        return Response::text('<?xml version="1.0" encoding="utf-8"?><API3G><Response>' . $value . '</Response></API3G>', $status, 'application/xml');
    }

    public function webhook(Request $r, string $provider): Response
    {
        if (!in_array($provider, ['dpo'], true)) {
            return Response::json(['received' => false], 404);
        }
        $isDpo = $provider === 'dpo';
        $payments = new PaymentService();
        try {
            $gateway = $payments->gateway($provider);
            $headers = [];
            foreach ($r->server as $k => $v) {
                if (str_starts_with($k, 'HTTP_')) {
                    $headers[str_replace('_', '-', substr($k, 5))] = $v;
                }
            }
            $event = $gateway->processWebhook($headers, $r->body());
        } catch (Throwable $e) {
            Logger::error('payment.webhook', $e->getMessage(), ['provider' => $provider], support_reference());
            return $isDpo ? $this->dpoWebhookResponse(false, 503) : Response::json(['received' => false], 500);
        }
        if (empty($event['valid'])) {
            Logger::warning('payment.webhook', 'Rejected webhook (verification failed)', ['provider' => $provider, 'ip' => $r->ip()]);
            return $isDpo ? $this->dpoWebhookResponse(false, 400) : Response::json(['received' => false], 400);
        }
        $payment = !empty($event['provider_reference']) ? $payments->findByReference($provider, (string) $event['provider_reference']) : null;
        if (!$payment && $isDpo && !empty($event['company_reference'])) {
            $candidate = $payments->findByPublicId((string) $event['company_reference']);
            if ($candidate && $candidate['provider'] === 'dpo') {
                $knownReference = trim((string) ($candidate['provider_reference'] ?? ''));
                if ($knownReference === '' || hash_equals($knownReference, (string) $event['provider_reference'])) {
                    if ($knownReference === '') {
                        db()->run('UPDATE payments SET provider_reference = ?, updated_at = ? WHERE id = ? AND provider = ? AND COALESCE(provider_reference, '') = ''', [
                            (string) $event['provider_reference'], Clock::nowUtc(), $candidate['id'], 'dpo',
                        ]);
                    }
                    $payment = db()->one('SELECT * FROM payments WHERE id = ?', [$candidate['id']]);
                }
            }
        }
        if (!$payment) {
            Logger::warning('payment.webhook', 'No matching payment was found for the provider event', ['provider' => $provider]);
            return $isDpo ? $this->dpoWebhookResponse(false, 404) : Response::json(['received' => false], 404);
        }
        if ($isDpo && !hash_equals((string) $payment['public_id'], (string) ($event['company_reference'] ?? ''))) {
            Logger::warning('payment.webhook', 'DPO callback company reference did not match the payment', ['payment' => $payment['public_id']]);
            return $this->dpoWebhookResponse(false, 400);
        }
        try {
            $result = $payments->verifyAndApply($payment, $event['event_id'] ?? null, $event['event_type'] ?? null);
        } catch (Throwable $e) {
            Logger::error('payment.webhook.apply', $e->getMessage(), ['provider' => $provider, 'payment' => $payment['public_id']], support_reference());
            return $isDpo ? $this->dpoWebhookResponse(false, 503) : Response::json(['received' => false], 500);
        }
        if ($isDpo) {
            if (($result['status'] ?? '') === 'pending') {
                return $this->dpoWebhookResponse(false, 503);
            }
            if (($result['status'] ?? '') !== 'successful') {
                Logger::warning('payment.webhook', 'DPO callback did not pass server-side transaction verification', ['payment' => $payment['public_id']]);
                return $this->dpoWebhookResponse(false, 400);
            }
            return $this->dpoWebhookResponse(true);
        }
        return Response::json(['received' => true]);
    }
}
