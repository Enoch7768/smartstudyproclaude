<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use DateTimeImmutable;
use DateTimeZone;

final class NotificationReminderService
{
    public function dispatch(): array
    {
        $now = Clock::nowUtc();
        $summary = ['session_24h' => 0, 'session_1h' => 0, 'learning' => 0];
        $sessions24 = db()->all(
            "SELECT ls.id, ls.title, ls.starts_at, ls.timezone, c.title AS course_title, a.user_id
             FROM live_sessions ls
             JOIN courses c ON c.id = ls.course_id
             JOIN live_session_attendees a ON a.live_session_id = ls.id AND a.status = 'registered'
             JOIN enrollments e ON e.user_id = a.user_id AND e.course_id = ls.course_id AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)
             WHERE ls.status = 'scheduled'
               AND ls.starts_at > datetime(?, '+23 hours')
               AND ls.starts_at <= datetime(?, '+24 hours')
             ORDER BY ls.starts_at",
            [$now, $now, $now]
        );
        foreach ($sessions24 as $session) {
            $time = $this->sessionTime($session['starts_at'], $session['timezone']);
            if ($this->notifyOnce(
                (int) $session['user_id'],
                'session:' . (int) $session['id'] . ':' . hash('sha256', $session['starts_at']) . ':24h',
                'session',
                'Tomorrow: ' . $session['title'],
                'Your ' . $session['course_title'] . ' session starts tomorrow at ' . $time . '. Open My Sessions for the details.',
                '/dashboard/sessions'
            )) {
                $summary['session_24h']++;
            }
        }
        $sessions1 = db()->all(
            "SELECT ls.id, ls.title, ls.starts_at, ls.timezone, c.title AS course_title, a.user_id
             FROM live_sessions ls
             JOIN courses c ON c.id = ls.course_id
             JOIN live_session_attendees a ON a.live_session_id = ls.id AND a.status = 'registered'
             JOIN enrollments e ON e.user_id = a.user_id AND e.course_id = ls.course_id AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)
             WHERE ls.status = 'scheduled'
               AND ls.starts_at > datetime(?, '+30 minutes')
               AND ls.starts_at <= datetime(?, '+60 minutes')
             ORDER BY ls.starts_at",
            [$now, $now, $now]
        );
        foreach ($sessions1 as $session) {
            $time = $this->sessionTime($session['starts_at'], $session['timezone']);
            if ($this->notifyOnce(
                (int) $session['user_id'],
                'session:' . (int) $session['id'] . ':' . hash('sha256', $session['starts_at']) . ':1h',
                'session',
                'Starting soon: ' . $session['title'],
                'Your ' . $session['course_title'] . ' session starts at ' . $time . '. Open My Sessions to join.',
                '/dashboard/sessions'
            )) {
                $summary['session_1h']++;
            }
        }
        $week = (new DateTimeImmutable($now, new DateTimeZone('UTC')))->format('o-W');
        $inactive = db()->all(
            "SELECT e.user_id, c.title AS course_title
             FROM enrollments e
             JOIN courses c ON c.id = e.course_id
             LEFT JOIN course_progress cp ON cp.enrollment_id = e.id
             WHERE e.status = 'active'
               AND (e.expires_at IS NULL OR e.expires_at > ?)
               AND COALESCE(cp.last_accessed_at, e.enrolled_at) <= datetime(?, '-7 days')
             ORDER BY COALESCE(cp.last_accessed_at, e.enrolled_at), e.id
             LIMIT 500",
            [$now, $now]
        );
        $seen = [];
        foreach ($inactive as $row) {
            $userId = (int) $row['user_id'];
            if (isset($seen[$userId])) {
                continue;
            }
            $seen[$userId] = true;
            if ($this->notifyOnce(
                $userId,
                'learning:' . $week,
                'learning',
                'Ready to pick up where you left off?',
                'It has been a little while since you studied ' . $row['course_title'] . '. A short lesson is a good way to get moving again.',
                '/dashboard/courses'
            )) {
                $summary['learning']++;
            }
        }
        return $summary;
    }

    private function notifyOnce(int $userId, string $key, string $type, string $title, string $message, string $url): bool
    {
        return (bool) db()->transaction(function (Database $db) use ($userId, $key, $type, $title, $message, $url) {
            $db->run(
                'INSERT OR IGNORE INTO notification_reminder_dispatches (user_id, reminder_key, created_at) VALUES (?,?,?)',
                [$userId, $key, Clock::nowUtc()]
            );
            if ((int) $db->value('SELECT changes()') === 0) {
                return false;
            }
            $preferences = $db->one('SELECT in_app_enabled FROM notification_preferences WHERE user_id = ?', [$userId]);
            if ($type === 'session' || (int) ($preferences['in_app_enabled'] ?? 1) === 1) {
                $db->insert('notifications', [
                    'user_id' => $userId,
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'action_url' => $url,
                    'created_at' => Clock::nowUtc(),
                ]);
            }
            return true;
        });
    }

    private function sessionTime(string $utc, string $timezone): string
    {
        try {
            return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
                ->setTimezone(new DateTimeZone($timezone))
                ->format('D j M, H:i T');
        } catch (\Throwable) {
            return Clock::toLocal($utc, 'D j M, H:i');
        }
    }
}
