<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\CourseService;
use App\Services\LearningService;
use App\Services\MediaService;
use RuntimeException;

final class LearnController extends Controller
{
    private function context(string $slug): array
    {
        $courses = new CourseService();
        $user = $this->user();
        $course = $courses->findBySlug($slug, $user['role'] !== 'admin');
        if (!$course) {
            $this->notFound();
        }
        $enrollment = $courses->activeEnrollment((int) $user['id'], (int) $course['id']);
        return [$course, $enrollment, $courses, $user];
    }

    public function course(Request $r, string $slug): Response
    {
        [$course, $enrollment, $courses, $user] = $this->context($slug);
        $lessons = $courses->lessonsFlat((int) $course['id']);
        if (!$enrollment && $user['role'] !== 'admin') {
            flash('info', 'Enrol in this course to start learning.');
            return $this->redirect('/courses/' . $course['slug']);
        }
        if (!$lessons) {
            flash('info', in_array($course['delivery_type'], ['live_online', 'physical'], true) ? 'This course runs in live or in-person sessions. See your sessions below.' : 'Lessons for this course are not published yet.');
            return $this->redirect($enrollment ? '/dashboard/sessions' : '/courses/' . $course['slug']);
        }
        $learning = new LearningService();
        $next = $enrollment ? $learning->nextLesson((int) $enrollment['id'], $lessons) : $lessons[0];
        return $this->redirect('/learn/' . $course['slug'] . '/' . $next['slug']);
    }

    public function lesson(Request $r, string $slug, string $lessonSlug): Response
    {
        [$course, $enrollment, $courses, $user] = $this->context($slug);
        $lessons = $courses->lessonsFlat((int) $course['id']);
        $index = null;
        foreach ($lessons as $i => $l) {
            if ($l['slug'] === $lessonSlug) {
                $index = $i;
                break;
            }
        }
        if ($index === null) {
            $this->notFound();
        }
        $lesson = $lessons[$index];
        $learning = new LearningService();
        if (!$learning->canAccessLesson($user, $course, $lesson, $enrollment)) {
            flash('info', 'Enrol in this course to open this lesson.');
            return $this->redirect('/courses/' . $course['slug']);
        }
        $progress = [];
        $percent = 0;
        if ($enrollment) {
            $learning->start((int) $enrollment['id'], (int) $lesson['id']);
            $progress = $learning->progressMap((int) $enrollment['id']);
            $percent = (int) (db()->value('SELECT progress_percent FROM course_progress WHERE enrollment_id = ?', [$enrollment['id']]) ?? 0);
        }
        $assessment = $lesson['content_type'] === 'assessment' && $lesson['assessment_id'] ? (new \App\Services\AssessmentService())->find((int) $lesson['assessment_id']) : null;
        $media = $lesson['media_id'] ? (new MediaService())->find((int) $lesson['media_id']) : null;
        page_title($lesson['title'] . ' · ' . $course['title']);
        \App\Core\View::set('scripts', ['js/lesson-ai.js']);
        \App\Core\View::set('noindex', true);
        \App\Core\View::set('description', null);
        return $this->view('learn/lesson', [
            'course' => $course, 'lesson' => $lesson, 'enrollment' => $enrollment, 'curriculum' => $courses->curriculum((int) $course['id']),
            'progress' => $progress, 'percent' => $percent, 'prev' => $lessons[$index - 1] ?? null, 'next' => $lessons[$index + 1] ?? null,
            'bookmarked' => in_array((int) $lesson['id'], $learning->bookmarkedIds((int) $user['id']), true),
            'done' => ($progress[(int) $lesson['id']] ?? '') === 'completed', 'assessment' => $assessment, 'media' => $media,
            'canTrack' => $enrollment !== null,
        ], 'learn');
    }

    public function complete(Request $r, string $slug, string $lessonSlug): Response
    {
        [$course, $enrollment, $courses, $user] = $this->context($slug);
        $lesson = db()->one("SELECT l.* FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.slug = ? AND l.status = 'published'", [$course['id'], $lessonSlug]);
        if (!$enrollment || !$lesson) {
            $this->forbidden();
        }
        $back = '/learn/' . $course['slug'] . '/' . $lesson['slug'];
        if ($lesson['content_type'] === 'assessment') {
            flash('info', 'Pass the assessment to complete this lesson.');
            return $this->redirect($back);
        }
        $learning = new LearningService();
        if ($r->post('undo') === '1') {
            $learning->uncompleteLesson((int) $enrollment['id'], (int) $lesson['id']);
            flash('info', 'Lesson marked as not complete.');
            return $this->redirect($back);
        }
        $res = $learning->completeLesson((int) $enrollment['id'], (int) $lesson['id']);
        if (empty($res['ok'])) {
            $this->notFound();
        }
        if (!empty($res['certificate'])) {
            flash('success', 'Course complete! Your certificate is ready.');
            return $this->redirect('/dashboard/certificates');
        }
        flash('success', 'Lesson complete. ' . (int) ($res['percent'] ?? 0) . '% of the course done.');
        $lessons = $courses->lessonsFlat((int) $course['id']);
        foreach ($lessons as $i => $l) {
            if ((int) $l['id'] === (int) $lesson['id'] && isset($lessons[$i + 1]) && $r->post('go_next') === '1') {
                return $this->redirect('/learn/' . $course['slug'] . '/' . $lessons[$i + 1]['slug']);
            }
        }
        return $this->redirect($back);
    }

    public function bookmark(Request $r, string $slug, string $lessonSlug): Response
    {
        [$course, $enrollment, $courses, $user] = $this->context($slug);
        $lesson = db()->one('SELECT l.* FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.slug = ?', [$course['id'], $lessonSlug]);
        if (!$enrollment || !$lesson) {
            $this->forbidden();
        }
        $on = (new LearningService())->toggleBookmark((int) $user['id'], (int) $lesson['id']);
        flash('success', $on ? 'Bookmarked.' : 'Bookmark removed.');
        return $this->redirect('/learn/' . $course['slug'] . '/' . $lesson['slug']);
    }

    public function media(Request $r, string $slug, string $lessonSlug): Response
    {
        [$course, $enrollment, $courses, $user] = $this->context($slug);
        $lesson = db()->one("SELECT l.* FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.slug = ? AND l.status = 'published'", [$course['id'], $lessonSlug]);
        if (!$lesson || !$lesson['media_id'] || !(new LearningService())->canAccessLesson($user, $course, $lesson, $enrollment)) {
            $this->notFound();
        }
        $svc = new MediaService();
        $media = $svc->find((int) $lesson['media_id']);
        if (!$media || !MediaService::allowsFetch($r, $media)) {
            $this->notFound();
        }
        $expectedCategories = match ($lesson['content_type']) {
            'video' => ['videos'], 'audio' => ['audio'], 'image' => ['images'],
            'document', 'resource' => ['documents', 'images'], default => [],
        };
        if (!$expectedCategories || !in_array($media['media_category'], $expectedCategories, true)) {
            $this->notFound();
        }
        // Course materials are never sent as attachments. The route itself
        // remains behind authentication and lesson/enrollment authorization.
        try {
            $path = $svc->path($media);
        } catch (RuntimeException) {
            $this->notFound();
        }
        if (!in_array($media['extension'], ['pdf', 'mp4', 'm4v', 'mov', 'webm', 'avi', 'mkv', 'mpeg', 'mpg', '3gp', 'ogv', 'mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac', 'wma', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'avif', 'tif', 'tiff', 'heic', 'heif', 'txt', 'md', 'csv'], true)) {
            $this->notFound();
        }
        $response = Response::file($path, $media['original_name'], $media['mime_type'], true, $r);
        $response->headers['Cache-Control'] = 'private, no-store, no-cache, must-revalidate, max-age=0';
        $response->headers['Pragma'] = 'no-cache';
        $response->headers['X-Robots-Tag'] = 'noindex, nofollow, noarchive';
        $response->headers['Cross-Origin-Resource-Policy'] = 'same-origin';
        $response->headers['X-Content-Type-Options'] = 'nosniff';
        $response->headers['Referrer-Policy'] = 'same-origin';
        return $response;
    }
}
