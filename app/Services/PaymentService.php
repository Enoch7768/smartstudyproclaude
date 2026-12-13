<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Integrations\Payments\DemoGateway;
use App\Integrations\Payments\DpoGateway;
use App\Integrations\Payments\PaymentGatewayInterface;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;
use Throwable;

final class PaymentService
{
    public function __construct(private FulfilmentService $fulfilment = new FulfilmentService(), private OrderService $orders = new OrderService(), private array $gateways = [])
    {
    }

    public function gateway(string $name): PaymentGatewayInterface
    {
        if (isset($this->gateways[$name]) && $this->gateways[$name] instanceof PaymentGatewayInterface) {
            return $this->gateways[$name];
        }
        return match ($name) {
            'demo' => new DemoGateway(),
            'dpo' => new DpoGateway(),
            default => throw new RuntimeException('Unknown payment provider.'),
        };
    }

    public function available(string $currency): array
    {
        $out = [];
        foreach (['dpo', 'demo'] as $name) {
            $g = $this->gateway($name);
            if ($g->configured() && $g->supportsCurrency($currency)) {
                $out[$name] = $g;
            }
        }
        return $out;
    }

    public function initiate(array $order, string $provider): array
    {
        if (!in_array($order['status'], ['awaiting_payment', 'pending'], true)) {
            throw new RuntimeException('This order can no longer be paid.');
        }
        $gateway = $this->gateway($provider);
        if (!$gateway->configured() || !$gateway->supportsCurrency($order['currency'])) {
            throw new RuntimeException('That payment method is not available for this order.');
        }
        $now = Clock::nowUtc();
        $publicId = Str::publicId();
        $reserved = db()->transaction(function (Database $db) use ($order, $provider, $now, $publicId) {
            $fresh = $db->one('SELECT * FROM orders WHERE id = ?', [$order['id']]);
            if (!$fresh || !in_array($fresh['status'], ['awaiting_payment', 'pending'], true) || (int) $fresh['total_minor'] < 1) {
                throw new RuntimeException('This order can no longer be paid.');
            }
            if ($db->value("SELECT 1 FROM payments WHERE order_id = ? AND status IN ('initiated', 'pending') LIMIT 1", [$order['id']])) {
                throw new RuntimeException('A payment is already in progress. Wait for confirmation before trying again.');
            }
            $id = $db->insert('payments', [
                'public_id' => $publicId, 'order_id' => $fresh['id'], 'provider' => $provider, 'amount_minor' => $fresh['total_minor'], 'currency' => $fresh['currency'],
                'status' => 'initiated', 'idempotency_key' => Str::token(16), 'created_at' => $now, 'updated_at' => $now,
            ]);
            return ['id' => $id, 'order' => $fresh];
        });
        $paymentId = $reserved['id'];
        $payment = db()->one('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        try {
            $result = $gateway->initialize($payment + ['order_number' => $reserved['order']['order_number']]);
        } catch (Throwable $e) {
            $ambiguousDpo = $provider === 'dpo';
            db()->update('payments', [
                'status' => $ambiguousDpo ? 'initiated' : 'failed',
                'failure_reason' => $ambiguousDpo ? 'initialization_outcome_unknown' : mb_substr($e->getMessage(), 0, 250),
                'updated_at' => Clock::nowUtc(),
            ], "id = ? AND status = 'initiated'", [$paymentId]);
            $latest = db()->one('SELECT * FROM payments WHERE id = ?', [$paymentId]);
            if ($ambiguousDpo && $latest && in_array($latest['status'], ['successful', 'refunded', 'partially_refunded', 'failed', 'cancelled'], true)) {
                Logger::warning('payment.initiate', 'DPO initialization returned an error after a terminal callback outcome was already recorded', ['provider' => $provider, 'payment' => $publicId, 'status' => $latest['status']]);
                return ['payment' => $latest, 'redirect_url' => '/dashboard/orders/' . $reserved['order']['public_id']];
            }
            Logger::error('payment.initiate', $e->getMessage(), ['provider' => $provider, 'payment' => $publicId, 'outcome' => $ambiguousDpo ? 'unknown' : 'failed'], support_reference());
            if ($ambiguousDpo) {
                throw new RuntimeException('DPO has not confirmed whether the payment session was created. Do not pay again yet; your order is being checked automatically.');
            }
            throw new RuntimeException('We could not start the payment. Please try again or choose another method.');
        }
        // The provider may deliver and verify a callback before initialize() returns.
        // Never let this slower initialization response downgrade a terminal payment.
        db()->update('payments', ['status' => 'pending', 'provider_reference' => $result['provider_reference'], 'updated_at' => Clock::nowUtc()], "id = ? AND status = 'initiated'", [$paymentId]);
        $latest = db()->one('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        $redirect = $latest && $latest['status'] === 'pending'
            ? $result['redirect_url']
            : '/dashboard/orders/' . $reserved['order']['public_id'];
        return ['payment' => $latest, 'redirect_url' => $redirect];
    }

    public function completeFree(array $order): void
    {
        if ((int) $order['total_minor'] !== 0) {
            throw new RuntimeException('Order is not free.');
        }
        db()->transaction(function (Database $db) use ($order) {
            $fresh = $db->one('SELECT * FROM orders WHERE id = ?', [$order['id']]);
            if (!$fresh || !in_array($fresh['status'], ['awaiting_payment', 'pending'], true)) {
                return;
            }
            $now = Clock::nowUtc();
            $db->insert('payments', [
                'public_id' => Str::publicId(), 'order_id' => $order['id'], 'provider' => 'free', 'amount_minor' => 0, 'currency' => $order['currency'],
                'status' => 'successful', 'idempotency_key' => Str::token(16), 'verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->fulfilment->fulfilPaidOrder($db, $fresh);
        });
    }

    public function verifyAndApply(array $payment, ?string $eventId = null, ?string $eventType = null, bool $verifyByCompanyReference = false): array
    {
        if (in_array($payment['status'], ['successful', 'refunded', 'partially_refunded'], true)) {
            return ['status' => 'successful', 'duplicate' => true];
        }
        $gateway = $this->gateway($payment['provider']);
        try {
            if ($payment['provider'] === 'dpo'
                && ($verifyByCompanyReference || trim((string) ($payment['provider_reference'] ?? '')) === '')
                && method_exists($gateway, 'verifyCompanyReference')) {
                $result = $gateway->verifyCompanyReference((string) $payment['public_id']);
            } else {
                $result = $gateway->verify((string) $payment['provider_reference']);
            }
        } catch (Throwable $e) {
            Logger::error('payment.verify', $e->getMessage(), ['provider' => $payment['provider'], 'payment' => $payment['public_id']], support_reference());
            return ['status' => 'pending', 'error' => true];
        }
        if ($verifyByCompanyReference && $payment['provider'] === 'dpo' && ($result['status'] ?? '') === 'successful'
            && !hash_equals((string) $payment['public_id'], (string) ($result['company_reference'] ?? ''))) {
            Logger::warning('payment.webhook', 'DPO server verification returned a different company reference', ['payment' => $payment['public_id']]);
            return ['status' => 'failed', 'verification_mismatch' => true];
        }
        return $this->apply((int) $payment['id'], $result, $eventId, $eventType);
    }

    public function apply(int $paymentId, array $result, ?string $eventId = null, ?string $eventType = null): array
    {
        return db()->transaction(function (Database $db) use ($paymentId, $result, $eventId, $eventType) {
            $payment = $db->one('SELECT * FROM payments WHERE id = ?', [$paymentId]);
            if (!$payment) {
                throw new RuntimeException('Payment not found.');
            }
            if ($eventId !== null && $eventId !== '') {
                $inserted = $db->execute(
                    'INSERT OR IGNORE INTO payment_events (payment_id, provider, provider_event_id, event_type, processing_status, received_at) VALUES (?,?,?,?,?,?)',
                    [$paymentId, $payment['provider'], $eventId, $eventType ?? 'unknown', 'received', Clock::nowUtc()]
                );
                if ($inserted === 0 && $db->value("SELECT processing_status FROM payment_events WHERE provider = ? AND provider_event_id = ?", [$payment['provider'], $eventId]) === 'processed') {
                    return ['status' => $payment['status'], 'duplicate' => true];
                }
            }
            if (in_array($payment['status'], ['successful', 'refunded', 'partially_refunded'], true)) {
                $this->markEvent($db, $payment, $eventId);
                return ['status' => 'successful', 'duplicate' => true];
            }
            $now = Clock::nowUtc();
            $status = $result['status'] ?? 'failed';
            if ($status === 'pending') {
                $db->update('payments', ['updated_at' => $now], 'id = ?', [$paymentId]);
                $reservationExpiry = Clock::plusMinutes(60);
                if ($payment['provider'] === 'dpo') {
                    $reservationExpiry = (new \DateTimeImmutable($payment['created_at'], new \DateTimeZone('UTC')))
                        ->modify('+60 minutes')->format('Y-m-d H:i:s');
                }
                $db->run(
                    "UPDATE course_enrollment_reservations SET expires_at = ? WHERE status = 'held' AND order_item_id IN (SELECT id FROM order_items WHERE order_id = ?)",
                    [$reservationExpiry, $payment['order_id']]
                );
                $this->markEvent($db, $payment, $eventId);
                return ['status' => 'pending'];
            }
            if ($status !== 'successful') {
                $new = $status === 'cancelled' ? 'cancelled' : 'failed';
                $db->update('payments', ['status' => $new, 'failure_reason' => mb_substr((string) ($result['reason'] ?? $new), 0, 250), 'updated_at' => $now], 'id = ?', [$paymentId]);
                $this->markEvent($db, $payment, $eventId);
                return ['status' => $new];
            }
            $order = $db->one('SELECT * FROM orders WHERE id = ?', [$payment['order_id']]);
            $amountOk = (int) ($result['amount_minor'] ?? -1) === (int) $payment['amount_minor']
                && strtoupper((string) ($result['currency'] ?? '')) === strtoupper($payment['currency'])
                && (int) $payment['amount_minor'] === (int) $order['total_minor']
                && strtoupper($payment['currency']) === strtoupper($order['currency']);
            if (!$amountOk) {
                $db->update('payments', ['status' => 'failed', 'failure_reason' => 'amount_or_currency_mismatch', 'updated_at' => $now], 'id = ?', [$paymentId]);
                Logger::warning('payment.mismatch', 'Verified payment did not match the order', [
                    'payment' => $payment['public_id'], 'expected' => $payment['amount_minor'] . ' ' . $payment['currency'],
                    'received' => ($result['amount_minor'] ?? '?') . ' ' . ($result['currency'] ?? '?'),
                ], support_reference());
                $this->markEvent($db, $payment, $eventId);
                return ['status' => 'failed', 'reason' => 'mismatch'];
            }
            $orderPayable = in_array($order['status'], ['awaiting_payment', 'pending'], true);
            $missingCourseSeat = $orderPayable && (bool) $db->value(
                "SELECT 1 FROM order_items i LEFT JOIN course_enrollment_reservations r ON r.order_item_id = i.id
                 WHERE i.order_id = ? AND i.item_type = 'course'
                   AND (r.id IS NULL OR r.status != 'held' OR r.expires_at <= ?) LIMIT 1",
                [$order['id'], $now]
            );
            if ($missingCourseSeat) {
                $this->orders->cancelUnpaid((int) $order['id'], 'Course seat reservation expired before payment confirmation', true);
                $db->update('payments', [
                    'status' => 'successful', 'verified_at' => $now,
                    'transaction_reference' => $result['transaction_reference'] ?? null,
                    'failure_reason' => 'course_seat_reservation_expired_manual_review', 'updated_at' => $now,
                ], 'id = ?', [$paymentId]);
                Logger::warning('payment.course_seat_review', 'Payment succeeded after its course seat reservation expired; manual review is required', [
                    'payment' => $payment['public_id'], 'order' => $order['order_number'],
                ], support_reference());
                $this->markEvent($db, $payment, $eventId);
                return ['status' => 'successful', 'order_id' => (int) $order['id'], 'review_required' => true];
            }
            $reviewReason = $orderPayable ? null : 'paid_order_not_payable_manual_review';
            $db->update('payments', [
                'status' => 'successful', 'verified_at' => $now, 'transaction_reference' => $result['transaction_reference'] ?? null, 'failure_reason' => $reviewReason, 'updated_at' => $now,
            ], 'id = ?', [$paymentId]);
            if ($orderPayable) {
                $this->fulfilment->fulfilPaidOrder($db, $order);
            } else {
                Logger::warning('payment.orphan', 'Verified payment received for an order that is not payable; manual review is required', ['payment' => $payment['public_id'], 'order' => $order['order_number'], 'order_status' => $order['status']], support_reference());
            }
            $this->markEvent($db, $payment, $eventId);
            return ['status' => 'successful', 'order_id' => (int) $order['id'], 'review_required' => !$orderPayable];
        });
    }

    private function markEvent(Database $db, array $payment, ?string $eventId): void
    {
        if ($eventId) {
            $db->run("UPDATE payment_events SET processing_status = 'processed', processed_at = ? WHERE provider = ? AND provider_event_id = ?", [Clock::nowUtc(), $payment['provider'], $eventId]);
        }
    }

    public function findByPublicId(string $publicId): ?array
    {
        return db()->one('SELECT * FROM payments WHERE public_id = ?', [$publicId]);
    }

    public function findByReference(string $provider, string $reference): ?array
    {
        return db()->one('SELECT * FROM payments WHERE provider = ? AND provider_reference = ?', [$provider, $reference]);
    }

    public function reconcilePending(): array
    {
        return $this->reconcileBatch(50, 0, ['dpo', 'demo']);
    }

    public function reconcileStalePending(int $limit = 25, int $minimumAgeMinutes = 5): array
    {
        return $this->reconcileBatch(max(1, min(100, $limit)), max(1, min(1440, $minimumAgeMinutes)), ['dpo']);
    }

    private function reconcileBatch(int $limit, int $minimumAgeMinutes, array $providers): array
    {
        $summary = ['checked' => 0, 'successful' => 0, 'failed' => 0, 'pending' => 0, 'errors' => 0];
        $worker = bin2hex(random_bytes(16));
        $ageCutoff = Clock::plusMinutes(-$minimumAgeMinutes);
        for ($i = 0; $i < $limit; $i++) {
            $payment = $this->claimPendingReconciliation($worker, $ageCutoff, $providers);
            if (!$payment) {
                break;
            }
            $summary['checked']++;
            $error = false;
            try {
                $result = $this->verifyAndApply($payment);
                $error = !empty($result['error']);
            } catch (Throwable $e) {
                $error = true;
                $result = ['status' => 'pending'];
                Logger::error('payment.reconcile', $e->getMessage(), ['payment' => $payment['public_id']], support_reference());
            }
            $status = (string) ($result['status'] ?? 'pending');
            $key = $status === 'successful' ? 'successful' : (in_array($status, ['failed', 'cancelled'], true) ? 'failed' : 'pending');
            $summary[$key]++;
            if ($error) {
                $summary['errors']++;
            }
            $delay = $status === 'pending' ? ($error ? 5 : 15) : 0;
            $this->releasePendingReconciliation((int) $payment['id'], $worker, $delay, $error ? 'provider_verification_error' : null);
        }
        return $summary;
    }

    private function claimPendingReconciliation(string $worker, string $ageCutoff, array $providers): ?array
    {
        return db()->transaction(function (Database $db) use ($worker, $ageCutoff, $providers): ?array {
            $now = Clock::nowUtc();
            $marks = implode(',', array_fill(0, count($providers), '?'));
            $payment = $db->one(
                "SELECT p.* FROM payments p
                 LEFT JOIN payment_reconciliation_locks l ON l.payment_id = p.id
                 WHERE (p.status = 'pending' OR (p.status = 'initiated' AND p.provider = 'dpo')) AND p.provider IN ({$marks}) AND p.created_at <= ?
                   AND (l.payment_id IS NULL
                     OR (l.locked_until IS NULL AND l.next_attempt_at <= ?)
                     OR (l.locked_until IS NOT NULL AND l.locked_until <= ?))
                 ORDER BY p.created_at, p.id LIMIT 1",
                array_merge($providers, [$ageCutoff, $now, $now])
            );
            if (!$payment) {
                return null;
            }
            $db->run(
                'INSERT INTO payment_reconciliation_locks (payment_id, worker_id, locked_until, next_attempt_at, attempts, last_attempt_at, last_error, updated_at)
                 VALUES (?,?,?,?,?,?,NULL,?)
                 ON CONFLICT(payment_id) DO UPDATE SET worker_id = excluded.worker_id, locked_until = excluded.locked_until,
                 attempts = payment_reconciliation_locks.attempts + 1, last_attempt_at = excluded.last_attempt_at,
                 last_error = NULL, updated_at = excluded.updated_at',
                [(int) $payment['id'], $worker, Clock::plusMinutes(5), Clock::plusMinutes(5), 1, $now, $now]
            );
            return $payment;
        });
    }

    private function releasePendingReconciliation(int $paymentId, string $worker, int $delayMinutes, ?string $error): void
    {
        $now = Clock::nowUtc();
        db()->update('payment_reconciliation_locks', [
            'worker_id' => null,
            'locked_until' => null,
            'next_attempt_at' => Clock::plusMinutes($delayMinutes),
            'last_error' => $error,
            'updated_at' => $now,
        ], 'payment_id = ? AND worker_id = ?', [$paymentId, $worker]);
    }
}
