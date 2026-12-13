<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Integrations\Meetings\GoogleMeetClient;
use App\Integrations\Meetings\ZoomClient;
use App\Support\Clock;
use RuntimeException;
use Throwable;

final class LiveSessionService
{
    public const PLATFORMS = ['zoom' => 'Zoom', 'google_meet' => 'Google Meet', 'physical' => 'In person', 'other' => 'Other online'];

    public static function validMeetingUrl(string $platform, string $url): bool
    {
        if (!preg_match('#^https://[^\s"\'<>]+$#', $url)) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return match ($platform) {
            'zoom' => $host === 'zoom.us' || str_ends_with($host, '.zoom.us'),
            'google_meet' => $host === 'meet.google.com',
            default => true,
        };
    }

    public function save(?int $id, array $data, bool $autoCreate): int
    {
        $platform = (string) ($data['platform'] ?? '');
        if (!isset(self::PLATFORMS[$platform])) {
            throw new RuntimeException('Choose a supported session format.');
        }
        $courseId = (int) ($data['course_id'] ?? 0);
        $course = $courseId > 0 ? db()->one("SELECT id, delivery_type, status FROM courses WHERE id = ?", [$courseId]) : null;
        if (!$course || $course['delivery_type'] === 'app' || $course['status'] === 'archived') {
            throw new RuntimeException('Choose an available course that supports live or in-person sessions.');
        }
        $start = Clock::localToUtc((string) ($data['starts_local'] ?? ''));
        $end = Clock::localToUtc((string) ($data['ends_local'] ?? ''));
        if (!$start || !$end || $end <= $start) {
            throw new RuntimeException('The end time must be after the start time.');
        }
        $rawCapacity = $data['capacity'] ?? null;
        $capacity = $rawCapacity !== null && $rawCapacity !== '' ? (int) $rawCapacity : null;
        if ($capacity !== null && ($capacity < 1 || $capacity > 100000)) {
            throw new RuntimeException('Session capacity must be between one and 100,000, or left blank for unlimited places.');
        }
        $currentSession = null;
        if ($id) {
            $currentSession = db()->one('SELECT * FROM live_sessions WHERE id = ?', [$id]);
            if (!$currentSession) {
                throw new RuntimeException('This session no longer exists. Refresh the page and try again.');
            }
            $attending = (int) db()->value("SELECT COUNT(*) FROM live_session_attendees WHERE live_session_id = ? AND status IN ('registered','attended')", [$id]);
            if ($capacity !== null && $capacity < $attending) {
                throw new RuntimeException('Capacity cannot be lower than the ' . $attending . ' students already registered or marked present.');
            }
            if ((int) $currentSession['course_id'] !== (int) $data['course_id'] && $attending > 0) {
                throw new RuntimeException('A session with registered students cannot be moved to another course.');
            }
        }
        $url = trim((string) ($data['meeting_url'] ?? ''));
        $externalId = null;
        if ($currentSession && !empty($currentSession['external_meeting_id']) && in_array($currentSession['platform'], ['zoom', 'google_meet'], true)) {
            $meetingChanged = $platform !== $currentSession['platform']
                || (int) $courseId !== (int) $currentSession['course_id']
                || trim((string) ($data['title'] ?? '')) !== (string) $currentSession['title']
                || $start !== (string) $currentSession['starts_at']
                || $end !== (string) $currentSession['ends_at'];
            if ($meetingChanged) {
                throw new RuntimeException('This session is linked to a provider-managed meeting. Cancel it and create a new session to change its course, title or time.');
            }
            if ($url !== '' && $url !== (string) $currentSession['meeting_url']) {
                throw new RuntimeException('A provider-managed meeting link cannot be replaced in place. Cancel and create a new session instead.');
            }
            $url = (string) $currentSession['meeting_url'];
            $externalId = (string) $currentSession['external_meeting_id'];
        }
        if ($platform === 'physical') {
            if (trim((string) $data['venue_name']) === '') {
                throw new RuntimeException('Enter the venue name for an in-person session.');
            }
            $url = '';
        } elseif ($autoCreate && $url === '' && in_array($platform, ['zoom', 'google_meet'], true)) {
            try {
                if ($platform === 'zoom') {
                    $zoom = new ZoomClient();
                    if (!$zoom->configured()) {
                        throw new RuntimeException('Zoom is not configured. Paste a meeting link instead.');
                    }
                    $m = $zoom->createMeeting((string) $data['title'], $start, (int) ((strtotime($end) - strtotime($start)) / 60));
                } else {
                    $meet = new GoogleMeetClient();
                    if (!$meet->configured()) {
                        throw new RuntimeException('Google Meet is not configured. Paste a meeting link instead.');
                    }
                    $m = $meet->createMeeting((string) $data['title'], $start, $end);
                }
                $url = $m['url'];
                $externalId = $m['id'];
            } catch (RuntimeException $e) {
                throw $e;
            } catch (Throwable $e) {
                throw new RuntimeException('The meeting service could not be reached. Paste a meeting link instead.');
            }
        }
        if ($platform !== 'physical') {
            if ($url === '') {
                throw new RuntimeException('Add the meeting link.');
            }
            if (!self::validMeetingUrl($platform, $url)) {
                throw new RuntimeException('That meeting link does not look right for ' . self::PLATFORMS[$platform] . '. Use the full https:// link.');
            }
        }
        $now = Clock::nowUtc();
        $row = [
            'course_id' => $courseId, 'title' => trim((string) ($data['title'] ?? '')), 'description' => trim((string) ($data['description'] ?? '')) ?: null, 'platform' => $platform,
            'meeting_url' => $url === '' ? null : $url, 'venue_name' => $data['venue_name'] ?: null, 'venue_address' => $data['venue_address'] ?: null,
            'starts_at' => $start, 'ends_at' => $end, 'timezone' => (string) config('app.timezone'), 'capacity' => $capacity,
            'updated_at' => $now,
        ];
        if ($externalId) {
            $row['external_meeting_id'] = $externalId;
        }
        if ($id) {
            db()->transaction(function (Database $db) use ($id, $row): void {
                $current = $db->one('SELECT course_id FROM live_sessions WHERE id = ?', [$id]);
                if (!$current) {
                    throw new RuntimeException('This session no longer exists. Refresh the page and try again.');
                }
                $attending = (int) $db->value("SELECT COUNT(*) FROM live_session_attendees WHERE live_session_id = ? AND status IN ('registered','attended')", [$id]);
                if ($row['capacity'] !== null && (int) $row['capacity'] < $attending) {
                    throw new RuntimeException('Capacity cannot be lower than the ' . $attending . ' students already registered or marked present.');
                }
                if ((int) $current['course_id'] !== (int) $row['course_id'] && $attending > 0) {
                    throw new RuntimeException('A session with registered students cannot be moved to another course.');
                }
                $db->update('live_sessions', $row, 'id = ?', [$id]);
            });
            $this->notifyEnrolled((int) $row['course_id'], 'Session updated', $row['title'] . ' now runs ' . local_time($start) . '.');
            return $id;
        }
        $row += ['status' => 'scheduled', 'created_at' => $now];
        $newId = db()->insert('live_sessions', $row);
        $this->notifyEnrolled((int) $row['course_id'], 'New session scheduled', $row['title'] . ' is scheduled for ' . local_time($start) . '.');
        return $newId;
    }

    public function cancel(int $id): void
    {
        $s = db()->one('SELECT * FROM live_sessions WHERE id = ?', [$id]);
        if (!$s || $s['status'] === 'cancelled') {
            return;
        }
        if (!empty($s['external_meeting_id'])) {
            if ($s['platform'] === 'zoom') {
                (new ZoomClient())->cancelMeeting((string) $s['external_meeting_id']);
            } elseif ($s['platform'] === 'google_meet') {
                (new GoogleMeetClient())->cancelMeeting((string) $s['external_meeting_id']);
            }
        }
        $changed = db()->update('live_sessions', ['status' => 'cancelled', 'updated_at' => Clock::nowUtc()], 'id = ? AND status != ?', [$id, 'cancelled']);
        if ($changed === 1) {
            $this->notifyEnrolled((int) $s['course_id'], 'Session cancelled', $s['title'] . ' on ' . local_time($s['starts_at']) . ' has been cancelled.');
        }
    }

    private function notifyEnrolled(int $courseId, string $title, string $message): void
    {
        $notes = new NotificationService();
        foreach (db()->all("SELECT user_id FROM enrollments WHERE course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)", [$courseId, Clock::nowUtc()]) as $row) {
            $notes->notify((int) $row['user_id'], 'session', $title, $message, '/dashboard/sessions');
        }
    }

    public function forStudent(int $userId): array
    {
        $rows = db()->all(
            "SELECT ls.*, c.title AS course_title, c.slug AS course_slug,
                    (SELECT status FROM live_session_attendees a WHERE a.live_session_id = ls.id AND a.user_id = :u) AS my_status,
                    (SELECT COUNT(*) FROM live_session_attendees a WHERE a.live_session_id = ls.id AND a.status IN ('registered','attended')) AS taken
             FROM live_sessions ls JOIN courses c ON c.id = ls.course_id
             WHERE ls.course_id IN (SELECT course_id FROM enrollments WHERE user_id = :u AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > :enrollment_now)) AND ls.status != 'cancelled' AND ls.ends_at > :session_cutoff
             ORDER BY ls.starts_at",
            [':u' => $userId, ':enrollment_now' => Clock::nowUtc(), ':session_cutoff' => Clock::plusMinutes(-24 * 60)]
        );
        foreach ($rows as &$r) {
            $r['can_see_link'] = in_array($r['my_status'], ['registered', 'attended'], true) && $r['platform'] !== 'physical' && !empty($r['meeting_url']);
            if (!$r['can_see_link']) {
                $r['meeting_url'] = null;
            }
        }
        return $rows;
    }

    public function register(int $userId, int $sessionId): void
    {
        db()->transaction(function (Database $db) use ($userId, $sessionId) {
            $s = $db->one("SELECT * FROM live_sessions WHERE id = ? AND status = 'scheduled'", [$sessionId]);
            if (!$s || $s['ends_at'] <= Clock::nowUtc()) {
                throw new RuntimeException('This session is not open for registration.');
            }
            if (!$db->value("SELECT 1 FROM enrollments WHERE user_id = ? AND course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)", [$userId, $s['course_id'], Clock::nowUtc()])) {
                throw new RuntimeException('Enrol in the course to register for its sessions.');
            }
            $existing = $db->one('SELECT * FROM live_session_attendees WHERE live_session_id = ? AND user_id = ?', [$sessionId, $userId]);
            if ($existing && in_array($existing['status'], ['registered', 'attended'], true)) {
                return;
            }
            if ($s['capacity'] !== null) {
                $taken = (int) $db->value("SELECT COUNT(*) FROM live_session_attendees WHERE live_session_id = ? AND status IN ('registered','attended')", [$sessionId]);
                if ($taken >= (int) $s['capacity']) {
                    throw new RuntimeException('This session is full.');
                }
            }
            if ($existing) {
                $db->update('live_session_attendees', ['status' => 'registered', 'registered_at' => Clock::nowUtc()], 'id = ?', [$existing['id']]);
            } else {
                $db->insert('live_session_attendees', ['live_session_id' => $sessionId, 'user_id' => $userId, 'status' => 'registered', 'registered_at' => Clock::nowUtc()]);
            }
        });
    }

    public function unregister(int $userId, int $sessionId): void
    {
        db()->run("UPDATE live_session_attendees SET status = 'cancelled' WHERE live_session_id = ? AND user_id = ? AND status = 'registered'", [$sessionId, $userId]);
    }

    public function markAttendance(int $sessionId, int $userId, string $status): void
    {
        if (!in_array($status, ['attended', 'absent'], true)) {
            throw new RuntimeException('Invalid attendance status.');
        }
        db()->transaction(function (Database $db) use ($sessionId, $userId, $status): void {
            $session = $db->one("SELECT * FROM live_sessions WHERE id = ? AND status != 'cancelled'", [$sessionId]);
            $now = Clock::nowUtc();
            $enrollment = $session ? $db->one(
                "SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)",
                [$userId, $session['course_id'], $now]
            ) : null;
            if (!$session || !$enrollment) {
                throw new RuntimeException('That student is not enrolled in this course.');
            }
            $existing = $db->one('SELECT * FROM live_session_attendees WHERE live_session_id = ? AND user_id = ?', [$sessionId, $userId]);
            if ($existing && $existing['status'] !== $status && $db->value("SELECT 1 FROM certificates WHERE enrollment_id = ? AND revoked_at IS NULL", [$enrollment['id']])) {
                throw new RuntimeException('Attendance is locked after certificate issue. Revoke the certificate before correcting this record.');
            }
            $db->run(
                'INSERT INTO live_session_attendees (live_session_id, user_id, status, registered_at, attended_at) VALUES (?,?,?,?,?)
                 ON CONFLICT(live_session_id, user_id) DO UPDATE SET status = excluded.status, attended_at = excluded.attended_at',
                [$sessionId, $userId, $status, $now, $status === 'attended' ? $now : null]
            );
            (new LearningService())->recalc($db, (int) $enrollment['id']);
        });
    }
}
