<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class ReimbursementService
{
    public const ELIGIBLE_KINDS = ['course:app', 'course:live_online'];
    public const PAYOUT_METHODS = ['dpo', 'bank_transfer', 'mobile_money', 'other'];

    public function eligibility(int $orderItemId): array
    {
        $item = db()->one('SELECT oi.*, o.status AS order_status, o.user_id FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE oi.id = ?', [$orderItemId]);
        if (!$item) {
            return ['eligible' => false, 'reason' => 'Order item not found.', 'remaining' => 0];
        }
        if (!in_array($item['item_kind_snapshot'], self::ELIGIBLE_KINDS, true)) {
            $reason = str_starts_with($item['item_kind_snapshot'], 'product:physical')
                ? 'Physical product purchases are not part of the online-activity reimbursement workflow.'
                : 'Only online learning activities are eligible for reimbursement.';
            return ['eligible' => false, 'reason' => $reason, 'remaining' => 0, 'item' => $item];
        }
        if (!in_array($item['order_status'], ['paid', 'processing', 'fulfilled', 'partially_refunded'], true)) {
            return ['eligible' => false, 'reason' => 'The order has no verified payment.', 'remaining' => 0, 'item' => $item];
        }
        $payment = db()->one("SELECT * FROM payments WHERE order_id = ? AND status IN ('successful','partially_refunded') AND provider != 'free' ORDER BY id DESC LIMIT 1", [$item['order_id']]);
        if (!$payment || (int) $item['total_price_minor'] <= 0) {
            return ['eligible' => false, 'reason' => 'There is no paid amount to reimburse.', 'remaining' => 0, 'item' => $item];
        }
        $used = (int) db()->value("SELECT COALESCE(SUM(amount_minor),0) FROM reimbursements WHERE order_item_id = ? AND status NOT IN ('rejected')", [$orderItemId]);
        $remaining = (int) $item['total_price_minor'] - $used;
        if ($remaining <= 0) {
            return ['eligible' => false, 'reason' => 'This item has already been fully reimbursed or reserved for reimbursement.', 'remaining' => 0, 'item' => $item];
        }
        return ['eligible' => true, 'remaining' => $remaining, 'item' => $item, 'payment' => $payment];
    }

    public function create(int $orderItemId, int $amountMinor, string $reason): int
    {
        return (int) db()->transaction(function (Database $db) use ($orderItemId, $amountMinor, $reason) {
            $e = $this->eligibility($orderItemId);
            if (!$e['eligible']) {
                throw new RuntimeException($e['reason']);
            }
            if ($amountMinor <= 0 || $amountMinor > $e['remaining']) {
                throw new RuntimeException('The amount must be greater than zero and no more than the remaining ' . money($e['remaining'], $e['item']['currency']) . '.');
            }
            $now = Clock::nowUtc();
            $id = $db->insert('reimbursements', [
                'public_id' => Str::publicId(), 'order_id' => $e['item']['order_id'], 'order_item_id' => $orderItemId, 'user_id' => $e['item']['user_id'],
                'payment_id' => $e['payment']['id'], 'amount_minor' => $amountMinor, 'currency' => $e['item']['currency'], 'reason' => $reason,
                'status' => 'pending', 'created_at' => $now, 'updated_at' => $now,
            ]);
            AuditService::admin('reimbursement.create', 'reimbursement', $id, null, ['order_item_id' => $orderItemId, 'amount_minor' => $amountMinor]);
            return $id;
        });
    }

    public function transition(int $id, string $to, array $payout = []): void
    {
        $allowed = ['pending' => ['approved', 'rejected'], 'approved' => ['paid', 'rejected']];
        db()->transaction(function (Database $db) use ($id, $to, $allowed, $payout) {
            $r = $db->one('SELECT * FROM reimbursements WHERE id = ?', [$id]);
            if (!$r || !in_array($to, $allowed[$r['status']] ?? [], true)) {
                throw new RuntimeException('That change is not allowed for this reimbursement.');
            }
            $now = Clock::nowUtc();
            $data = ['status' => $to, 'updated_at' => $now];
            $after = ['status' => $to];
            if ($to === 'paid') {
                $method = trim((string) ($payout['payout_method'] ?? ''));
                $reference = trim((string) ($payout['payout_reference'] ?? ''));
                $note = trim((string) ($payout['payout_note'] ?? ''));
                if (!in_array($method, self::PAYOUT_METHODS, true)) {
                    throw new RuntimeException('Select the method used to send the repayment.');
                }
                if (strlen($reference) < 3 || strlen($reference) > 120 || preg_match('/[\x00-\x1F\x7F]/', $reference)) {
                    throw new RuntimeException('Enter a valid payout transaction or reference number (3–120 characters).');
                }
                if (strlen($note) > 500) {
                    throw new RuntimeException('The payout note cannot exceed 500 characters.');
                }
                if (($payout['payout_confirmed'] ?? '') !== '1') {
                    throw new RuntimeException('Confirm that the repayment has actually been sent and the reference verified.');
                }
                $actor = auth()->id();
                if ($actor === null) {
                    throw new RuntimeException('An authenticated administrator is required to record a payout.');
                }
                $data += [
                    'payout_method' => $method,
                    'payout_reference' => $reference,
                    'payout_note' => $note !== '' ? $note : null,
                    'paid_at' => $now,
                    'paid_by_user_id' => $actor,
                    'completed_at' => $now,
                ];
                $after += ['payout_method' => $method, 'payout_reference' => $reference, 'paid_by_user_id' => $actor];
            } else {
                $data['reviewed_at'] = $now;
            }
            $db->update('reimbursements', $data, 'id = ?', [$id]);
            AuditService::admin('reimbursement.' . $to, 'reimbursement', $id, ['status' => $r['status']], $after);
            if ($to === 'paid') {
                (new NotificationService())->notify(
                    (int) $r['user_id'],
                    'payment',
                    'Reimbursement paid',
                    'A repayment of ' . money((int) $r['amount_minor'], $r['currency']) . ' has been recorded as paid.',
                    '/dashboard/orders',
                    true,
                    'reimbursement:' . $id . ':paid'
                );
            }
        });
    }
}
