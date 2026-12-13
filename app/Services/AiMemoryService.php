<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;
use RuntimeException;

final class AiMemoryService
{
    private const TYPES = ['learning_preference', 'learning_goal', 'current_focus'];
    private const MAX_MEMORIES = 20;

    public function settings(int $userId): array
    {
        return db()->one('SELECT personalization_enabled, memory_enabled, consent_version, consented_at FROM ai_user_settings WHERE user_id = ?', [$userId])
            ?? ['personalization_enabled' => 0, 'memory_enabled' => 0, 'consent_version' => 1, 'consented_at' => null];
    }

    public function updateSettings(int $userId, bool $personalization, bool $memory): void
    {
        $now = Clock::nowUtc();
        db()->run(
            'INSERT INTO ai_user_settings (user_id, personalization_enabled, memory_enabled, consent_version, consented_at, created_at, updated_at)
             VALUES (?,?,?,?,?,?,?)
             ON CONFLICT(user_id) DO UPDATE SET personalization_enabled = excluded.personalization_enabled, memory_enabled = excluded.memory_enabled,
             consent_version = excluded.consent_version, consented_at = excluded.consented_at, updated_at = excluded.updated_at',
            [$userId, (int) $personalization, (int) $memory, 1, ($personalization || $memory) ? $now : null, $now, $now]
        );
    }

    public function memories(int $userId): array
    {
        return db()->all('SELECT id, memory_type, memory_text, created_at, updated_at FROM ai_user_memories WHERE user_id = ? ORDER BY updated_at DESC, id DESC', [$userId]);
    }

    public function save(int $userId, string $type, string $content): void
    {
        $content = $this->validate($type, $content);
        if ((int) db()->value('SELECT COUNT(*) FROM ai_user_memories WHERE user_id = ?', [$userId]) >= self::MAX_MEMORIES) {
            throw new RuntimeException('You can save up to 20 learning memories. Delete one before adding another.');
        }
        $now = Clock::nowUtc();
        db()->insert('ai_user_memories', ['user_id' => $userId, 'memory_type' => $type, 'memory_text' => $content, 'created_at' => $now, 'updated_at' => $now]);
    }

    public function update(int $userId, int $memoryId, string $type, string $content): void
    {
        $content = $this->validate($type, $content);
        db()->run(
            'UPDATE ai_user_memories SET memory_type = ?, memory_text = ?, updated_at = ? WHERE id = ? AND user_id = ?',
            [$type, $content, Clock::nowUtc(), $memoryId, $userId]
        );
    }

    private function validate(string $type, string $content): string
    {
        $content = trim(preg_replace('/\s+/u', ' ', $content) ?? '');
        if (!in_array($type, self::TYPES, true)) {
            throw new RuntimeException('Choose a valid memory type.');
        }
        if (mb_strlen($content) < 3 || mb_strlen($content) > 240) {
            throw new RuntimeException('A memory must be between 3 and 240 characters.');
        }
        return $content;
    }

    public function delete(int $userId, int $memoryId): void
    {
        db()->run('DELETE FROM ai_user_memories WHERE id = ? AND user_id = ?', [$memoryId, $userId]);
    }

    public function clear(int $userId): void
    {
        db()->run('DELETE FROM ai_user_memories WHERE user_id = ?', [$userId]);
    }

    public function promptContext(int $userId): string
    {
        $settings = $this->settings($userId);
        $lines = [];
        if ((int) $settings['personalization_enabled'] === 1) {
            $courses = db()->all(
                "SELECT c.title, c.category, c.delivery_type, COALESCE(cp.progress_percent, 0) AS progress_percent,
                        COALESCE(cp.completed_lessons, 0) AS completed_lessons, COALESCE(cp.total_lessons, 0) AS total_lessons,
                        COALESCE(cp.completed_sessions, 0) AS completed_sessions, COALESCE(cp.total_sessions, 0) AS total_sessions
                 FROM enrollments e JOIN courses c ON c.id = e.course_id
                 LEFT JOIN course_progress cp ON cp.enrollment_id = e.id
                 WHERE e.user_id = ? AND e.status IN ('active', 'completed') AND (e.expires_at IS NULL OR e.expires_at > ?)
                 ORDER BY COALESCE(cp.last_accessed_at, e.enrolled_at) DESC LIMIT 8",
                [$userId, Clock::nowUtc()]
            );
            foreach ($courses as $course) {
                $sessionOnly = in_array($course['delivery_type'], ['live_online', 'physical'], true) && (int) $course['total_lessons'] === 0;
                $progress = $sessionOnly ? (int) $course['completed_sessions'] . '/' . (int) $course['total_sessions'] . ' sessions attended' : (int) $course['completed_lessons'] . '/' . (int) $course['total_lessons'] . ' lessons';
                $lines[] = 'Enrolled course: ' . $course['title'] . '; category: ' . ($course['category'] ?: 'General')
                    . '; progress: ' . (int) $course['progress_percent'] . '% (' . $progress . ').';
            }
        }
        if ((int) $settings['memory_enabled'] === 1) {
            foreach ($this->memories($userId) as $memory) {
                $label = match ($memory['memory_type']) {
                    'learning_preference' => 'Learning preference',
                    'learning_goal' => 'Learning goal',
                    default => 'Current learning focus',
                };
                $lines[] = $label . ': ' . $memory['memory_text'];
            }
        }
        return $lines ? implode("\n", $lines) : '';
    }
}
