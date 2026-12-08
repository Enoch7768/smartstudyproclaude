<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;

final class NotificationService
{
    public function notify(int $userId, string $type, string $title, string $message, ?string $actionUrl = null, bool $email = false, ?string $dedupeKey = null): void
    {
        $prefs = db()->one('SELECT in_app_enabled, email_enabled FROM notification_preferences WHERE user_id = ?', [$userId]) ?? ['in_app_enabled' => 1, 'email_enabled' => 1];
        $transactional = in_array($type, ['payment', 'enrollment', 'order', 'certificate', 'session', 'assessment', 'account', 'support'], true);
        if ((int) $prefs['in_app_enabled'] === 1 || $transactional) {
            db()->insert('notifications', [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'action_url' => $actionUrl,
                'created_at' => Clock::nowUtc(),
            ]);
        }
        if ($email && (int) $prefs['email_enabled'] === 1) {
            $user = db()->one('SELECT email, name FROM users WHERE id = ?', [$userId]);
            if ($user) {
                $link = $actionUrl ? "\n\n" . abs_url($actionUrl) : '';
                $key = $dedupeKey ?? 'notification:' . bin2hex(random_bytes(24));
                (new NotificationOutboxService())->enqueue($userId, $user['email'], $user['name'], $title, "Hello {$user['name']},\n\n{$message}{$link}", $key);
            }
        }
    }

    public function unreadCount(int $userId): int
    {
        return (int) db()->value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public function recent(int $userId, int $limit = 50, int $offset = 0): array
    {
        return db()->all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$userId, $limit, $offset]);
    }

    public function markRead(int $userId, int $id): void
    {
        db()->run('UPDATE notifications SET read_at = ? WHERE id = ? AND user_id = ? AND read_at IS NULL', [Clock::nowUtc(), $id, $userId]);
    }

    public function markAllRead(int $userId): void
    {
        db()->run('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL', [Clock::nowUtc(), $userId]);
    }
}
