<?php

use App\Services\LearningService;
use App\Support\Clock;

T::group('Learning activity: suspended enrollments do not inflate student metrics');
T::fresh();
Clock::$fixed = '2026-12-11 12:00:00';
$userId = make_user('activity-integrity@example.com', 'Activity Integrity Student');
$activeCourse = make_course('Active learning activity', 'app', 0, 'UGX', 'published', 2);
$activeEnrollment = enrol_user($userId, $activeCourse);
$activeLesson = (int) db()->value('SELECT id FROM lessons WHERE section_id = (SELECT id FROM course_sections WHERE course_id = ?)', [$activeCourse]);
db()->insert('lesson_progress', [
    'enrollment_id' => $activeEnrollment,
    'lesson_id' => $activeLesson,
    'status' => 'completed',
    'started_at' => Clock::plusMinutes(-30),
    'completed_at' => Clock::plusMinutes(-20),
    'updated_at' => Clock::plusMinutes(-20),
]);
$suspendedCourse = make_course('Suspended learning activity', 'app', 0, 'UGX', 'published', 2);
$suspendedEnrollment = enrol_user($userId, $suspendedCourse);
$suspendedLesson = (int) db()->value('SELECT id FROM lessons WHERE section_id = (SELECT id FROM course_sections WHERE course_id = ?)', [$suspendedCourse]);
db()->insert('lesson_progress', [
    'enrollment_id' => $suspendedEnrollment,
    'lesson_id' => $suspendedLesson,
    'status' => 'completed',
    'started_at' => Clock::plusMinutes(-40),
    'completed_at' => Clock::plusMinutes(-25),
    'updated_at' => Clock::plusMinutes(-25),
]);
db()->update('enrollments', ['status' => 'suspended', 'updated_at' => Clock::nowUtc()], 'id = ?', [$suspendedEnrollment]);
$learning = new LearningService();
$history = $learning->history($userId, 20);
T::eq(count($history), 1, 'learning history only includes accessible active or completed enrollments');
T::eq($history[0]['course_title'], 'Active learning activity', 'suspended course activity is excluded from learning history');
T::eq($learning->weeklyGoal($userId)['done'], 1, 'weekly goal counts completed lessons only from accessible enrollments');
T::eq(count($learning->activeDays($userId)), 1, 'activity calendar excludes suspended enrollment activity');
T::eq($learning->achievements($userId)[1]['hint'], 'Complete ten lessons (1/10)', 'lesson achievement count excludes suspended enrollment activity');

$suspendedOnlyUser = make_user('suspended-only@example.com', 'Suspended Only Student');
$suspendedOnlyCourse = make_course('Suspended only activity', 'app', 0, 'UGX', 'published', 1);
$suspendedOnlyEnrollment = enrol_user($suspendedOnlyUser, $suspendedOnlyCourse);
$suspendedOnlyLesson = (int) db()->value('SELECT id FROM lessons WHERE section_id = (SELECT id FROM course_sections WHERE course_id = ?)', [$suspendedOnlyCourse]);
db()->insert('lesson_progress', [
    'enrollment_id' => $suspendedOnlyEnrollment,
    'lesson_id' => $suspendedOnlyLesson,
    'status' => 'completed',
    'started_at' => Clock::plusMinutes(-15),
    'completed_at' => Clock::plusMinutes(-10),
    'updated_at' => Clock::plusMinutes(-10),
]);
db()->update('enrollments', ['status' => 'suspended', 'updated_at' => Clock::nowUtc()], 'id = ?', [$suspendedOnlyEnrollment]);
T::eq($learning->history($suspendedOnlyUser), [], 'suspended-only student has no accessible learning history');
T::eq($learning->weeklyGoal($suspendedOnlyUser)['done'], 0, 'suspended-only student receives no weekly goal credit');
T::eq($learning->streak($suspendedOnlyUser), 0, 'suspended-only student receives no active-day streak credit');
T::eq($learning->achievements($suspendedOnlyUser)[0]['earned'], false, 'suspended-only student does not earn lesson achievements from inaccessible activity');
Clock::$fixed = null;
