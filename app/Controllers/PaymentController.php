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
        if (!$isDpo) {
            return Response::json(['received' => false], 404);
        }
        $contentLength = (string) ($r->server['CONTENT_LENGTH'] ?? $r->header('Content-Length') ?? '');
        if ($contentLength !== '' && ctype_digit($contentLength) && (int) $contentLength > 16384) {
            return $this->dpoWebhookResponse(false, 413);
        }
        $contentType = strtolower(trim((string) ($r->server['CONTENT_TYPE'] ?? $r->header('Content-Type') ?? '')));
        if ($contentType !== '' && !preg_match('~^(application|text)/xml(?:\\s*;|$)~i', $contentType)) {
            return $this->dpoWebhookResponse(false, 415);
        }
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
            return $this->dpoWebhookResponse(false, 503);
        }
        if (empty($event['valid'])) {
            Logger::warning('payment.webhook', 'Rejected DPO callback payload', ['provider' => $provider, 'ip' => $r->ip()]);
            return $this->dpoWebhookResponse(false, 400);
        }
        $payment = !empty($event['company_reference']) ? $payments->findByPublicId((string) $event['company_reference']) : null;
        if (!$payment || $payment['provider'] !== 'dpo') {
            Logger::warning('payment.webhook', 'No matching DPO payment was found for the company reference', ['provider' => $provider]);
            return $this->dpoWebhookResponse(false, 404);
        }
        $knownReference = trim((string) ($payment['provider_reference'] ?? ''));
        if ($knownReference !== '' && !hash_equals($knownReference, (string) $event['provider_reference'])) {
            Logger::warning('payment.webhook', 'DPO callback token did not match the stored transaction token', ['payment' => $payment['public_id']]);
            return $this->dpoWebhookResponse(false, 400);
        }
        try {
            $result = $payments->verifyAndApply($payment, $event['event_id'] ?? null, $event['event_type'] ?? null, true);
        } catch (Throwable $e) {
            Logger::error('payment.webhook.apply', $e->getMessage(), ['provider' => $provider, 'payment' => $payment['public_id']], support_reference());
            return $this->dpoWebhookResponse(false, 503);
        }
        if (!empty($result['verification_mismatch'])) {
            Logger::warning('payment.webhook', 'DPO server verification did not match the callback company reference', ['payment' => $payment['public_id']]);
            return $this->dpoWebhookResponse(false, 400);
        }
        if (($result['status'] ?? '') === 'pending' || !empty($result['error'])) {
            return $this->dpoWebhookResponse(false, 503);
        }
        if (($result['status'] ?? '') !== 'successful') {
            Logger::warning('payment.webhook', 'DPO callback was verified but did not produce a payable success', ['payment' => $payment['public_id'], 'status' => $result['status'] ?? 'unknown']);
        }
        return $this->dpoWebhookResponse(true);
    }
}
