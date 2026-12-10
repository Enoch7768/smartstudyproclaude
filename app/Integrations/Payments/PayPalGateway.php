<?php

declare(strict_types=1);

namespace App\Integrations\Payments;

use App\Integrations\HttpClient;
use App\Support\Money;
use RuntimeException;

final class PayPalGateway implements PaymentGatewayInterface
{
    public function name(): string
    {
        return 'paypal';
    }

    public function label(): string
    {
        return 'PayPal';
    }

    public function configured(): bool
    {
        return (string) config('payments.paypal.client_id') !== '' && (string) config('payments.paypal.client_secret') !== '';
    }

    public function supportsCurrency(string $currency): bool
    {
        return in_array(strtoupper($currency), (array) config('payments.paypal.currencies', []), true);
    }

    private function base(): string
    {
        return match (strtolower(trim((string) config('payments.paypal.mode', 'sandbox')))) {
            'live', 'production' => 'https://api-m.paypal.com',
            'sandbox', 'test' => 'https://api-m.sandbox.paypal.com',
            default => throw new RuntimeException('PAYPAL_MODE must be sandbox or live.'),
        };
    }

    private function token(): string
    {
        $res = HttpClient::request('POST', $this->base() . '/v1/oauth2/token', ['Content-Type' => 'application/x-www-form-urlencoded'], 'grant_type=client_credentials', 20, config('payments.paypal.client_id') . ':' . config('payments.paypal.client_secret'));
        if ($res['status'] !== 200 || empty($res['json']['access_token'])) {
            throw new RuntimeException('PayPal authentication failed (HTTP ' . $res['status'] . ').');
        }
        return $res['json']['access_token'];
    }

    private function call(string $method, string $path, ?array $payload = null, array $extra = []): array
    {
        $headers = ['Authorization' => 'Bearer ' . $this->token(), 'Content-Type' => 'application/json'] + $extra;
        return HttpClient::request($method, $this->base() . $path, $headers, $payload === null ? ($method === 'POST' ? '{}' : null) : json_encode($payload));
    }

    public function initialize(array $payment): array
    {
        $res = $this->call('POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => $payment['public_id'],
                'custom_id' => $payment['public_id'],
                'description' => 'Order ' . $payment['order_number'],
                'amount' => ['currency_code' => $payment['currency'], 'value' => Money::toDecimal((int) $payment['amount_minor'], $payment['currency'])],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'return_url' => abs_url('/payments/return/' . $payment['public_id']),
                'cancel_url' => abs_url('/payments/cancel/' . $payment['public_id']),
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
            ]]],
        ], ['PayPal-Request-Id' => $payment['idempotency_key']]);
        if (!in_array($res['status'], [200, 201], true) || empty($res['json']['id'])) {
            throw new RuntimeException('PayPal could not create the payment (HTTP ' . $res['status'] . ').');
        }
        $url = null;
        foreach ($res['json']['links'] ?? [] as $link) {
            if (in_array($link['rel'] ?? '', ['payer-action', 'approve'], true)) {
                $url = $link['href'];
                break;
            }
        }
        if (!$url || !str_starts_with($url, 'https://')) {
            throw new RuntimeException('PayPal did not return an approval link.');
        }
        return ['redirect_url' => $url, 'provider_reference' => $res['json']['id']];
    }

    private function captureResult(array $data): array
    {
        $capture = $data['purchase_units'][0]['payments']['captures'][0] ?? null;
        if (!is_array($capture)) {
            return ['status' => 'pending'];
        }
        $captureStatus = strtoupper((string) ($capture['status'] ?? ''));
        if ($captureStatus === 'PENDING') {
            return ['status' => 'pending'];
        }
        if (in_array($captureStatus, ['DENIED', 'DECLINED', 'REFUNDED', 'PARTIALLY_REFUNDED'], true)) {
            return ['status' => 'failed', 'reason' => 'PayPal capture status: ' . $captureStatus];
        }
        if ($captureStatus !== 'COMPLETED') {
            return ['status' => 'pending'];
        }
        if (empty($capture['id'])) {
            return ['status' => 'failed', 'reason' => 'PayPal completed capture did not include a transaction reference.'];
        }
        $currency = strtoupper((string) ($capture['amount']['currency_code'] ?? ''));
        return [
            'status' => 'successful',
            'amount_minor' => Money::toMinor((string) ($capture['amount']['value'] ?? '0'), $currency),
            'currency' => $currency,
            'transaction_reference' => (string) $capture['id'],
        ];
    }

    private function captureErrorResult(int $httpStatus): array
    {
        if ($httpStatus === 0 || in_array($httpStatus, [408, 425, 429], true) || $httpStatus >= 500) {
            return ['status' => 'pending'];
        }
        return ['status' => 'failed', 'reason' => 'PayPal capture was rejected (HTTP ' . $httpStatus . ').'];
    }

    public function verify(string $reference): array
    {
        $order = $this->call('GET', '/v2/checkout/orders/' . rawurlencode($reference));
        if ($order['status'] !== 200 || !is_array($order['json'])) {
            throw new RuntimeException('PayPal order lookup failed (HTTP ' . $order['status'] . ').');
        }
        $data = $order['json'];
        if (($data['status'] ?? '') === 'APPROVED') {
            $capture = $this->call('POST', '/v2/checkout/orders/' . rawurlencode($reference) . '/capture', null, ['PayPal-Request-Id' => 'capture-' . $reference]);
            if (!in_array($capture['status'], [200, 201], true) || !is_array($capture['json'])) {
                return $this->captureErrorResult((int) ($capture['status'] ?? 0));
            }
            $data = $capture['json'];
        }
        $status = $data['status'] ?? '';
        if ($status === 'COMPLETED') {
            return $this->captureResult($data);
        }
        if (in_array($status, ['CREATED', 'PAYER_ACTION_REQUIRED', 'SAVED'], true)) {
            return ['status' => 'pending'];
        }
        return ['status' => 'failed', 'reason' => 'PayPal status: ' . $status];
    }

    public function processWebhook(array $headers, string $body): array
    {
        $webhookId = (string) config('payments.paypal.webhook_id');
        $event = json_decode($body, true);
        if ($webhookId === '' || !is_array($event) || empty($event['id']) || empty($event['event_type'])) {
            return ['valid' => false];
        }
        $h = array_change_key_case($headers, CASE_LOWER);
        $payload = [
            'auth_algo' => $h['paypal-auth-algo'] ?? '',
            'cert_url' => $h['paypal-cert-url'] ?? '',
            'transmission_id' => $h['paypal-transmission-id'] ?? '',
            'transmission_sig' => $h['paypal-transmission-sig'] ?? '',
            'transmission_time' => $h['paypal-transmission-time'] ?? '',
            'webhook_id' => $webhookId,
            'webhook_event' => $event,
        ];
        $json = json_encode($payload);
        $verify = $this->call('POST', '/v1/notifications/verify-webhook-signature', json_decode($json, true));
        if (($verify['json']['verification_status'] ?? '') !== 'SUCCESS') {
            return ['valid' => false];
        }
        $orderId = $event['resource']['supplementary_data']['related_ids']['order_id'] ?? ($event['resource']['id'] ?? null);
        if (!is_string($orderId) || $orderId === '') {
            return ['valid' => false];
        }
        return ['valid' => true, 'event_id' => (string) $event['id'], 'event_type' => (string) $event['event_type'], 'provider_reference' => $orderId];
    }
}
