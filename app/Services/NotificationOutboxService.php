<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use RuntimeException;
use Throwable;

final class NotificationOutboxService
{
    private const MAX_ATTEMPTS = 5;
    private const RETRY_MINUTES = [1, 5, 15, 60, 360];

    public function enqueue(int $userId, string $email, string $name, string $subject, string $body, string $dedupeKey): bool
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $dedupeKey === '') {
            return false;
        }
        $now = Clock::nowUtc();
        return db()->execute(
            'INSERT OR IGNORE INTO notification_outbox (dedupe_key, user_id, recipient_email, recipient_name, subject, body, status, attempts, next_attempt_at, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [$dedupeKey, $userId, strtolower($email), $name, $subject, $body, 'pending', 0, $now, $now, $now]
        ) === 1;
    }

    public function dispatch(int $limit = 25): array
    {
        if (db()->inTransaction()) {
            throw new RuntimeException('Notification outbox dispatch must run after the business transaction commits.');
        }
        $limit = max(1, min(100, $limit));
        $summary = ['processed' => 0, 'sent' => 0, 'retried' => 0, 'failed' => 0];
        $worker = bin2hex(random_bytes(16));
        for ($i = 0; $i < $limit; $i++) {
            $item = $this->claim($worker);
            if (!$item) {
                break;
            }
            $summary['processed']++;
            $sent = false;
            try {
                $sent = app('mailer')->send($item['recipient_email'], $item['subject'], $item['body']);
            } catch (Throwable) {
                $sent = false;
            }
            $now = Clock::nowUtc();
            if ($sent) {
                db()->update('notification_outbox', [
                    'status' => 'sent', 'sent_at' => $now, 'locked_by' => null, 'locked_until' => null,
                    'last_error' => null, 'updated_at' => $now,
                ], 'id = ? AND status = ? AND locked_by = ?', [$item['id'], 'processing', $worker]);
                $summary['sent']++;
                continue;
            }
            $attempts = (int) $item['attempts'];
            $terminal = $attempts >= self::MAX_ATTEMPTS;
            $retryAt = Clock::plusMinutes(self::RETRY_MINUTES[min($attempts - 1, count(self::RETRY_MINUTES) - 1)]);
            db()->update('notification_outbox', [
                'status' => $terminal ? 'failed' : 'retry',
                'next_attempt_at' => $retryAt,
                'locked_by' => null,
                'locked_until' => null,
                'last_error' => 'mail_transport_failed',
                'updated_at' => $now,
            ], 'id = ? AND status = ? AND locked_by = ?', [$item['id'], 'processing', $worker]);
            $summary[$terminal ? 'failed' : 'retried']++;
        }
        return $summary;
    }

    public function retryFailed(int $id): bool
    {
        $now = Clock::nowUtc();
        return db()->execute(
            "UPDATE notification_outbox
             SET status = 'pending', attempts = 0, next_attempt_at = ?, locked_by = NULL, locked_until = NULL,
                 last_error = NULL, updated_at = ?
             WHERE id = ? AND status = 'failed'",
            [$now, $now, $id]
        ) === 1;
    }

    private function claim(string $worker): ?array
    {
        return db()->transaction(function (Database $db) use ($worker): ?array {
            $now = Clock::nowUtc();
            $db->run(
                "UPDATE notification_outbox SET status = 'failed', locked_by = NULL, locked_until = NULL, last_error = 'worker_lease_expired_after_max_attempts', updated_at = ?
                 WHERE status = 'processing' AND attempts >= ? AND locked_until <= ?",
                [$now, self::MAX_ATTEMPTS, $now]
            );
            $item = $db->one(
                "SELECT * FROM notification_outbox
                 WHERE (status IN ('pending','retry') AND attempts < ? AND next_attempt_at <= ?)
                    OR (status = 'processing' AND attempts < ? AND locked_until <= ?)
                 ORDER BY id LIMIT 1",
                [self::MAX_ATTEMPTS, $now, self::MAX_ATTEMPTS, $now]
            );
            if (!$item) {
                return null;
            }
            $changed = $db->execute(
                "UPDATE notification_outbox
                 SET status = 'processing', attempts = attempts + 1, locked_by = ?, locked_until = ?, updated_at = ?
                 WHERE id = ? AND ((status IN ('pending','retry') AND next_attempt_at <= ?)
                     OR (status = 'processing' AND locked_until <= ?))",
                [$worker, Clock::plusMinutes(5), $now, $item['id'], $now, $now]
            );
            if ($changed !== 1) {
                return null;
            }
            $item['attempts'] = (int) $item['attempts'] + 1;
            return $item;
        });
    }
}
