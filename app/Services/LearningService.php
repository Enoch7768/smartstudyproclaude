<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use DateTimeImmutable;
use DateTimeZone;

final class LearningService
{
    public function __construct(private CourseService $courses = new CourseService())
    {
    }

    public function enrollments(int $userId): array
    {
        return db()->all(
            "SELECT e.*, c.title, c.slug, c.delivery_type, c.category, c.cover_media_id, c.id AS course_id_ref,
                    COALESCE(cp.progress_percent, 0) AS progress_percent, COALESCE(cp.completed_lessons, 0) AS completed_lessons, COALESCE(cp.total_lessons, 0) AS total_lessons,
                    COALESCE(cp.completed_sessions, 0) AS completed_sessions, COALESCE(cp.total_sessions, 0) AS total_sessions,
                    cp.last_lesson_id, cp.last_accessed_at,
                    (SELECT public_id FROM media_files m WHERE m.id = c.cover_media_id AND m.visibility = 'public') AS cover_public_id
             FROM enrollments e JOIN courses c ON c.id = e.course_id LEFT JOIN course_progress cp ON cp.enrollment_id = e.id
             WHERE e.user_id = ? AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?) ORDER BY COALESCE(cp.last_accessed_at, e.enrolled_at) DESC",
            [$userId, Clock::nowUtc()]
        );
    }

    public function canAccessLesson(?array $user, array $course, array $lesson, ?array $enrollment): bool
    {
        if ($user && $user['role'] === 'admin') {
            return true;
        }
        if (($course['status'] ?? '') !== 'published' || ($lesson['status'] ?? '') !== 'published') {
            return false;
        }
        if ($enrollment) {
            return in_array($enrollment['status'] ?? '', ['active', 'completed'], true)
                && (empty($enrollment['expires_at']) || $enrollment['expires_at'] > Clock::nowUtc());
        }
        return $user !== null && (int) $lesson['is_preview'] === 1;
    }

    public function start(int $enrollmentId, int $lessonId): void
    {
        db()->transaction(function (Database $db) use ($enrollmentId, $lessonId): void {
            $now = Clock::nowUtc();
            $enrollment = $db->one("SELECT e.id, e.course_id FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.id = ? AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?) AND c.status = 'published'", [$enrollmentId, $now]);
            if (!$enrollment || !$db->value("SELECT 1 FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE l.id = ? AND s.course_id = ? AND l.status = 'published'", [$lessonId, $enrollment['course_id']])) {
                throw new \RuntimeException('This lesson is not available to the enrollment.');
            }
            $db->run(
                "INSERT INTO lesson_progress (enrollment_id, lesson_id, status, started_at, updated_at) VALUES (?,?, 'started', ?, ?) ON CONFLICT(enrollment_id, lesson_id) DO UPDATE SET updated_at = excluded.updated_at",
                [$enrollmentId, $lessonId, $now, $now]
            );
            $db->run(
                'INSERT INTO course_progress (enrollment_id, last_lesson_id, last_accessed_at, updated_at) VALUES (?,?,?,?) ON CONFLICT(enrollment_id) DO UPDATE SET last_lesson_id = excluded.last_lesson_id, last_accessed_at = excluded.last_accessed_at, updated_at = excluded.updated_at',
                [$enrollmentId, $lessonId, $now, $now]
            );
        });
    }

    public function completeLesson(int $enrollmentId, int $lessonId): array
    {
        return db()->transaction(function (Database $db) use ($enrollmentId, $lessonId) {
            $enrollment = $db->one("SELECT e.* FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.id = ? AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?) AND c.status = 'published'", [$enrollmentId, Clock::nowUtc()]);
            $valid = $enrollment && $db->value("SELECT 1 FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE l.id = ? AND s.course_id = ? AND l.status = 'published'", [$lessonId, $enrollment['course_id']]);
            if (!$valid) {
                return ['ok' => false];
            }
            $now = Clock::nowUtc();
            $db->run(
                "INSERT INTO lesson_progress (enrollment_id, lesson_id, status, started_at, completed_at, updated_at) VALUES (?,?, 'completed', ?, ?, ?)
                 ON CONFLICT(enrollment_id, lesson_id) DO UPDATE SET status = 'completed', completed_at = COALESCE(lesson_progress.completed_at, excluded.completed_at), updated_at = excluded.updated_at",
                [$enrollmentId, $lessonId, $now, $now, $now]
            );
            return ['ok' => true] + $this->recalc($db, $enrollmentId);
        });
    }

    public function uncompleteLesson(int $enrollmentId, int $lessonId): void
    {
        db()->transaction(function (Database $db) use ($enrollmentId, $lessonId) {
            $lesson = $db->one("SELECT l.content_type FROM lessons l JOIN course_sections s ON s.id = l.section_id JOIN courses c ON c.id = s.course_id
                JOIN enrollments e ON e.course_id = c.id WHERE l.id = ? AND l.status = 'published' AND c.status = 'published'
                  AND e.id = ? AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)", [$lessonId, $enrollmentId, Clock::nowUtc()]);
            if (!$lesson || $lesson['content_type'] === 'assessment') {
                return;
            }
            $db->run("UPDATE lesson_progress SET status = 'started', completed_at = NULL, updated_at = ? WHERE enrollment_id = ? AND lesson_id = ?", [Clock::nowUtc(), $enrollmentId, $lessonId]);
            $this->recalc($db, $enrollmentId);
        });
    }

    public function recalc(Database $db, int $enrollmentId): array
    {
        $enrollment = $db->one('SELECT * FROM enrollments WHERE id = ?', [$enrollmentId]);
        if (!$enrollment) {
            return ['percent' => 0, 'done' => 0, 'total' => 0, 'completed' => false, 'certificate' => null];
        }
        $now = Clock::nowUtc();
        $validActive = $enrollment['status'] === 'active' && (empty($enrollment['expires_at']) || $enrollment['expires_at'] > $now);
        $validCompleted = $enrollment['status'] === 'completed' && !empty($enrollment['completed_at'])
            && (empty($enrollment['expires_at']) || $enrollment['completed_at'] <= $enrollment['expires_at']);
        if (!$validActive && !$validCompleted) {
            $progress = $db->one('SELECT completed_lessons, total_lessons, progress_percent FROM course_progress WHERE enrollment_id = ?', [$enrollmentId]) ?? [];
            return [
                'percent' => (int) ($progress['progress_percent'] ?? 0),
                'done' => (int) ($progress['completed_lessons'] ?? 0),
                'total' => (int) ($progress['total_lessons'] ?? 0),
                'completed' => false,
                'certificate' => null,
            ];
        }
        $courseId = (int) $enrollment['course_id'];
        $course = $db->one('SELECT delivery_type FROM courses WHERE id = ?', [$courseId]);
        $total = (int) $db->value("SELECT COUNT(*) FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.status = 'published'", [$courseId]);
        $done = (int) $db->value(
            "SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id JOIN course_sections s ON s.id = l.section_id
             WHERE lp.enrollment_id = ? AND lp.status = 'completed' AND lp.completed_at IS NOT NULL
               AND (? IS NULL OR lp.completed_at <= ?) AND s.course_id = ? AND l.status = 'published'",
            [$enrollmentId, $enrollment['expires_at'], $enrollment['expires_at'], $courseId]
        );
        $sessionOnly = $total === 0 && $course && in_array($course['delivery_type'], ['live_online', 'physical'], true);
        $totalSessions = $sessionOnly ? (int) $db->value("SELECT COUNT(*) FROM live_sessions WHERE course_id = ? AND status != 'cancelled'", [$courseId]) : 0;
        $doneSessions = $sessionOnly ? (int) $db->value(
            "SELECT COUNT(*) FROM live_sessions ls
             WHERE ls.course_id = ? AND ls.status != 'cancelled' AND ls.ends_at <= ?
               AND EXISTS (
                   SELECT 1 FROM live_session_attendees a
                   WHERE a.live_session_id = ls.id AND a.user_id = ? AND a.status = 'attended'
                     AND a.attended_at IS NOT NULL AND a.attended_at <= ?
                     AND (? IS NULL OR a.attended_at <= ?)
               )",
            [$courseId, $now, $enrollment['user_id'], $now, $enrollment['expires_at'], $enrollment['expires_at']]
        ) : 0;
        $percent = $total > 0 ? (int) floor($done * 100 / $total) : ($totalSessions > 0 ? (int) floor($doneSessions * 100 / $totalSessions) : 0);
        $db->run(
            'INSERT INTO course_progress (enrollment_id, completed_lessons, total_lessons, completed_sessions, total_sessions, progress_percent, updated_at) VALUES (?,?,?,?,?,?,?)
             ON CONFLICT(enrollment_id) DO UPDATE SET completed_lessons = excluded.completed_lessons, total_lessons = excluded.total_lessons,
             completed_sessions = excluded.completed_sessions, total_sessions = excluded.total_sessions, progress_percent = excluded.progress_percent, updated_at = excluded.updated_at',
            [$enrollmentId, $done, $total, $doneSessions, $totalSessions, $percent, $now]
        );
        $complete = $this->completionMet($db, $enrollment, $total, $done);
        $certificate = null;
        if ($complete && $enrollment['status'] === 'active') {
            $db->update('enrollments', ['status' => 'completed', 'completed_at' => $now, 'updated_at' => $now], 'id = ?', [$enrollmentId]);
            $certificate = (new CertificateService())->issue($db, $enrollmentId);
        } elseif (!$complete && $enrollment['status'] === 'completed') {
            $db->update('enrollments', ['status' => 'active', 'completed_at' => null, 'updated_at' => $now], 'id = ?', [$enrollmentId]);
        }
        return ['percent' => $percent, 'done' => $done, 'total' => $total, 'completed' => $complete, 'certificate' => $certificate];
    }

    private function completionMet(Database $db, array $enrollment, int $totalLessons, int $doneLessons): bool
    {
        $course = $db->one('SELECT delivery_type FROM courses WHERE id = ?', [$enrollment['course_id']]);
        if (!$course) {
            return false;
        }
        if ($totalLessons === 0) {
            if (!in_array($course['delivery_type'], ['live_online', 'physical'], true)) {
                return false;
            }
            $requiredSessions = (int) $db->value("SELECT COUNT(*) FROM live_sessions WHERE course_id = ? AND status != 'cancelled'", [$enrollment['course_id']]);
            $attendedSessions = (int) $db->value(
                "SELECT COUNT(*) FROM live_sessions ls
                 WHERE ls.course_id = ? AND ls.status != 'cancelled' AND ls.ends_at <= ?
                   AND EXISTS (
                       SELECT 1 FROM live_session_attendees a
                       WHERE a.live_session_id = ls.id AND a.user_id = ? AND a.status = 'attended'
                         AND a.attended_at IS NOT NULL AND a.attended_at <= ?
                         AND (? IS NULL OR a.attended_at <= ?)
                   )",
                [$enrollment['course_id'], Clock::nowUtc(), $enrollment['user_id'], Clock::nowUtc(), $enrollment['expires_at'], $enrollment['expires_at']]
            );
            if ($requiredSessions < 1 || $attendedSessions < $requiredSessions) {
                return false;
            }
        } elseif ($doneLessons < $totalLessons) {
            return false;
        }
        $required = $db->all("SELECT id FROM assessments WHERE course_id = ? AND status = 'published'", [$enrollment['course_id']]);
        foreach ($required as $a) {
            $passed = $db->value("SELECT 1 FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND enrollment_id = ? AND status = 'graded' AND passed = 1 AND (? IS NULL OR graded_at <= ?)", [$a['id'], $enrollment['user_id'], $enrollment['id'], $enrollment['expires_at'], $enrollment['expires_at']]);
            if (!$passed) {
                return false;
            }
        }
        return true;
    }

    public function progressMap(int $enrollmentId): array
    {
        $map = [];
        foreach (db()->all("SELECT lp.lesson_id, lp.status FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id WHERE lp.enrollment_id = ? AND l.status = 'published'", [$enrollmentId]) as $row) {
            $map[(int) $row['lesson_id']] = $row['status'];
        }
        return $map;
    }

    public function nextLesson(int $enrollmentId, array $lessons): ?array
    {
        $map = $this->progressMap($enrollmentId);
        foreach ($lessons as $lesson) {
            if (($map[(int) $lesson['id']] ?? '') !== 'completed') {
                return $lesson;
            }
        }
        return $lessons[0] ?? null;
    }

    public function toggleBookmark(int $userId, int $lessonId): bool
    {
        $available = db()->value("SELECT 1 FROM lessons l JOIN course_sections s ON s.id = l.section_id JOIN courses c ON c.id = s.course_id
            WHERE l.id = ? AND l.status = 'published' AND c.status = 'published'
              AND (l.is_preview = 1 OR EXISTS (SELECT 1 FROM enrollments e WHERE e.user_id = ? AND e.course_id = c.id AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)))",
            [$lessonId, $userId, Clock::nowUtc()]
        );
        if (!$available) {
            throw new \RuntimeException('This lesson is not available to bookmark.');
        }
        $existing = db()->one('SELECT id FROM bookmarks WHERE user_id = ? AND lesson_id = ?', [$userId, $lessonId]);
        if ($existing) {
            db()->run('DELETE FROM bookmarks WHERE id = ?', [$existing['id']]);
            return false;
        }
        db()->insert('bookmarks', ['user_id' => $userId, 'lesson_id' => $lessonId, 'created_at' => Clock::nowUtc()]);
        return true;
    }

    public function bookmarkedIds(int $userId): array
    {
        return array_map('intval', array_column(db()->all('SELECT lesson_id FROM bookmarks WHERE user_id = ? AND lesson_id IS NOT NULL', [$userId]), 'lesson_id'));
    }

    public function bookmarks(int $userId): array
    {
        return db()->all(
            "SELECT b.id, b.created_at, b.note, l.title AS lesson_title, l.slug AS lesson_slug, c.title AS course_title, c.slug AS course_slug
             FROM bookmarks b JOIN lessons l ON l.id = b.lesson_id JOIN course_sections s ON s.id = l.section_id JOIN courses c ON c.id = s.course_id
             JOIN enrollments e ON e.course_id = c.id AND e.user_id = b.user_id AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)
             WHERE b.user_id = ? AND l.status = 'published' AND c.status = 'published' ORDER BY b.id DESC",
            [Clock::nowUtc(), $userId]
        );
    }

    public function history(int $userId, int $limit = 10): array
    {
        return db()->all(
            "SELECT lp.status, lp.updated_at, lp.completed_at, l.title AS lesson_title, l.slug AS lesson_slug, c.title AS course_title, c.slug AS course_slug
             FROM lesson_progress lp JOIN enrollments e ON e.id = lp.enrollment_id JOIN lessons l ON l.id = lp.lesson_id JOIN courses c ON c.id = e.course_id
             WHERE e.user_id = ? AND e.status IN ('active','completed') AND l.status = 'published' AND c.status = 'published' AND (e.expires_at IS NULL OR e.expires_at > ?) ORDER BY lp.updated_at DESC LIMIT ?",
            [$userId, Clock::nowUtc(), $limit]
        );
    }

    public function activeDays(int $userId): array
    {
        $tz = new DateTimeZone((string) config('app.timezone', 'UTC'));
        $days = [];
        foreach (db()->all("SELECT lp.updated_at FROM lesson_progress lp JOIN enrollments e ON e.id = lp.enrollment_id JOIN lessons l ON l.id = lp.lesson_id JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? AND e.status IN ('active','completed') AND l.status = 'published' AND c.status = 'published' AND (e.expires_at IS NULL OR e.expires_at > ?) AND lp.updated_at > ?", [$userId, Clock::nowUtc(), Clock::plusMinutes(-120 * 24 * 60)]) as $row) {
            $days[(new DateTimeImmutable($row['updated_at'], new DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d')] = true;
        }
        return $days;
    }

    public function streak(int $userId): int
    {
        $days = $this->activeDays($userId);
        $tz = new DateTimeZone((string) config('app.timezone', 'UTC'));
        $cursor = new DateTimeImmutable(Clock::nowUtc(), new DateTimeZone('UTC'));
        $cursor = $cursor->setTimezone($tz);
        if (!isset($days[$cursor->format('Y-m-d')])) {
            $cursor = $cursor->modify('-1 day');
        }
        $streak = 0;
        while (isset($days[$cursor->format('Y-m-d')])) {
            $streak++;
            $cursor = $cursor->modify('-1 day');
        }
        return $streak;
    }

    public function weeklyGoal(int $userId): array
    {
        $target = (int) (db()->value('SELECT weekly_lessons_target FROM learning_goals WHERE user_id = ?', [$userId]) ?? 3);
        $done = (int) db()->value(
            "SELECT COUNT(*) FROM lesson_progress lp JOIN enrollments e ON e.id = lp.enrollment_id JOIN lessons l ON l.id = lp.lesson_id JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? AND e.status IN ('active','completed') AND l.status = 'published' AND c.status = 'published' AND (e.expires_at IS NULL OR e.expires_at > ?) AND lp.status = 'completed' AND lp.completed_at > ?",
            [$userId, Clock::nowUtc(), Clock::plusMinutes(-7 * 24 * 60)]
        );
        return ['target' => $target, 'done' => $done, 'percent' => min(100, (int) floor($done * 100 / max(1, $target)))];
    }

    public function setGoal(int $userId, int $target): void
    {
        db()->run(
            'INSERT INTO learning_goals (user_id, weekly_lessons_target, updated_at) VALUES (?,?,?) ON CONFLICT(user_id) DO UPDATE SET weekly_lessons_target = excluded.weekly_lessons_target, updated_at = excluded.updated_at',
            [$userId, $target, Clock::nowUtc()]
        );
    }

    public function achievements(int $userId): array
    {
        $lessons = (int) db()->value("SELECT COUNT(*) FROM lesson_progress lp JOIN enrollments e ON e.id = lp.enrollment_id JOIN lessons l ON l.id = lp.lesson_id JOIN courses c ON c.id = e.course_id WHERE e.user_id = ? AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?) AND l.status = 'published' AND c.status = 'published' AND lp.status = 'completed'", [$userId, Clock::nowUtc()]);
        $courses = (int) db()->value("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND status = 'completed'", [$userId]);
        $passed = (int) db()->value('SELECT COUNT(*) FROM assessment_attempts WHERE user_id = ? AND passed = 1', [$userId]);
        $streak = $this->streak($userId);
        return [
            ['title' => 'First lesson done', 'earned' => $lessons >= 1, 'hint' => 'Complete one lesson'],
            ['title' => 'Ten lessons', 'earned' => $lessons >= 10, 'hint' => 'Complete ten lessons (' . min($lessons, 10) . '/10)'],
            ['title' => 'Quiz passed', 'earned' => $passed >= 1, 'hint' => 'Pass an assessment'],
            ['title' => 'Course finished', 'earned' => $courses >= 1, 'hint' => 'Complete a whole course'],
            ['title' => 'Three-day streak', 'earned' => $streak >= 3, 'hint' => 'Learn three days in a row'],
        ];
    }
}
