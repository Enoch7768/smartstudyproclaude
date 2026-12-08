<?php

use App\Support\Clock;
use App\Services\FulfilmentService;
use App\Services\NotificationReminderService;

T::group('Scheduled notifications: learning and live-session reminders');
T::fresh();
Clock::$fixed = '2026-12-03 12:00:00';
$studentId = make_user('reminders@example.com', 'Reminder Student');
$liveCourse = make_course('Reminder Live Course', 'live_online', 30000, 'UGX', 'published', 0);
db()->transaction(fn ($db) => (new FulfilmentService())->enrol($db, $studentId, $liveCourse, null, 'Reminder test'));
$createSession = function (string $title, string $starts, string $ends, string $status = 'scheduled') use ($liveCourse): int {
    return db()->insert('live_sessions', [
        'course_id' => $liveCourse,
        'title' => $title,
        'platform' => 'google_meet',
        'meeting_url' => 'https://meet.google.com/abc-defg-hij',
        'starts_at' => $starts,
        'ends_at' => $ends,
        'timezone' => 'Africa/Kampala',
        'status' => $status,
        'created_at' => Clock::nowUtc(),
        'updated_at' => Clock::nowUtc(),
    ]);
};
$tomorrowSession = $createSession('Tomorrow session', Clock::plusMinutes(1410), Clock::plusMinutes(1470));
$soonSession = $createSession('Soon session', Clock::plusMinutes(45), Clock::plusMinutes(105));
$cancelledSession = $createSession('Cancelled session', Clock::plusMinutes(1415), Clock::plusMinutes(1475), 'cancelled');
foreach ([$tomorrowSession, $soonSession, $cancelledSession] as $sessionId) {
    db()->insert('live_session_attendees', ['live_session_id' => $sessionId, 'user_id' => $studentId, 'status' => 'registered', 'registered_at' => Clock::nowUtc()]);
}
$staleCourse = make_course('Course to Resume', 'app', 0, 'UGX', 'published', 0);
db()->transaction(fn ($db) => (new FulfilmentService())->enrol($db, $studentId, $staleCourse, null, 'Reminder test'));
$staleEnrollment = db()->one('SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?', [$studentId, $staleCourse]);
db()->update('enrollments', ['enrolled_at' => '2026-11-25 12:00:00'], 'id = ?', [$staleEnrollment['id']]);
$expiredStudentId = make_user('expired-reminders@example.com', 'Expired Reminder Student');
db()->transaction(fn ($db) => (new FulfilmentService())->enrol($db, $expiredStudentId, $liveCourse, null, 'Expired reminder test'));
db()->update('enrollments', ['expires_at' => Clock::plusMinutes(-1)], 'user_id = ? AND course_id = ?', [$expiredStudentId, $liveCourse]);
foreach ([$tomorrowSession, $soonSession] as $sessionId) {
    db()->insert('live_session_attendees', ['live_session_id' => $sessionId, 'user_id' => $expiredStudentId, 'status' => 'registered', 'registered_at' => Clock::nowUtc()]);
}
$expiredLearningCourse = make_course('Expired course to resume', 'app', 0, 'UGX', 'published', 0);
db()->transaction(fn ($db) => (new FulfilmentService())->enrol($db, $expiredStudentId, $expiredLearningCourse, null, 'Expired learning reminder test'));
db()->update('enrollments', ['expires_at' => Clock::plusMinutes(-1), 'enrolled_at' => '2026-11-25 12:00:00'], 'user_id = ? AND course_id = ?', [$expiredStudentId, $expiredLearningCourse]);
$reminders = new NotificationReminderService();
$firstRun = $reminders->dispatch();
T::eq($firstRun['session_24h'], 1, 'registered students receive one reminder about a session tomorrow');
T::eq($firstRun['session_1h'], 1, 'registered students receive one reminder about a session starting soon');
T::eq($firstRun['learning'], 1, 'inactive students receive a weekly learning reminder');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'session'", [$studentId]), 2, 'both session reminders are recorded');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'learning'", [$studentId]), 1, 'learning reminder is recorded');
T::lacks((string) db()->value("SELECT message FROM notifications WHERE user_id = ? AND type = 'session' LIMIT 1", [$studentId]), 'meet.google.com', 'session reminders do not expose private meeting URLs');
$secondRun = $reminders->dispatch();
T::eq($secondRun, ['session_24h' => 0, 'session_1h' => 0, 'learning' => 0], 'repeated scheduler runs do not send duplicate reminders');
T::eq((int) db()->value('SELECT COUNT(*) FROM notification_reminder_dispatches WHERE user_id = ?', [$studentId]), 3, 'dispatch records make every reminder idempotent');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type IN ('session','learning')", [$expiredStudentId]), 0, 'expired enrollments receive no learning or live-session reminders');
T::eq((int) db()->value('SELECT COUNT(*) FROM notification_reminder_dispatches WHERE user_id = ?', [$expiredStudentId]), 0, 'expired enrollments do not consume reminder dispatch records');
Clock::$fixed = null;
