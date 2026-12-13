<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AssessmentService;
use App\Services\CourseService;
use RuntimeException;

final class AssessmentController extends Controller
{
    public function start(Request $r, string $id): Response
    {
        $svc = new AssessmentService();
        $assessment = $svc->find((int) $id);
        $user = $this->user();
        if (!$assessment) {
            $this->notFound();
        }
        $enrollment = (new CourseService())->activeEnrollment((int) $user['id'], (int) $assessment['course_id']);
        if (!$enrollment) {
            $this->forbidden();
        }
        try {
            $attempt = $svc->start((int) $user['id'], $assessment, (int) $enrollment['id']);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/dashboard/assessments');
        }
        return $this->redirect('/dashboard/attempts/' . $attempt['id']);
    }

    public function attempt(Request $r, string $id): Response
    {
        $svc = new AssessmentService();
        $attempt = $svc->attemptForUser((int) $id, (int) $this->user()['id']);
        if (!$attempt) {
            $this->notFound();
        }
        if ($attempt['status'] !== 'in_progress') {
            return $this->redirect('/dashboard/attempts/' . $attempt['id'] . '/result');
        }
        $assessment = $svc->find((int) $attempt['assessment_id']);
        $left = $svc->secondsLeft($assessment, $attempt);
        if ($left === 0 && $assessment['time_limit_minutes'] && $svc->overGrace($assessment, $attempt)) {
            $svc->grade($attempt, [], true);
            flash('warning', 'Time ran out before the assessment was submitted.');
            return $this->redirect('/dashboard/attempts/' . $attempt['id'] . '/result');
        }
        page_title($assessment['title']);
        \App\Core\View::set('noindex', true);
        \App\Core\View::set('scripts', ['js/assessment.js']);
        return $this->view('student/attempt', ['assessment' => $assessment, 'attempt' => $attempt, 'questions' => $svc->questionsForStudent((int) $assessment['id']), 'secondsLeft' => $left], 'student');
    }

    public function submit(Request $r, string $id): Response
    {
        $svc = new AssessmentService();
        $attempt = $svc->attemptForUser((int) $id, (int) $this->user()['id']);
        if (!$attempt) {
            $this->notFound();
        }
        if ($attempt['status'] === 'in_progress') {
            $answers = [];
            foreach ((array) ($r->post['q'] ?? []) as $qid => $value) {
                $answers[(int) $qid] = $value;
            }
            $svc->submit($attempt, $answers);
        }
        return $this->redirect('/dashboard/attempts/' . $attempt['id'] . '/result');
    }

    public function result(Request $r, string $id): Response
    {
        $svc = new AssessmentService();
        $attempt = $svc->attemptForUser((int) $id, (int) $this->user()['id']);
        if (!$attempt || $attempt['status'] === 'in_progress') {
            $this->notFound();
        }
        $review = $svc->review($attempt);
        $assessment = $review['assessment'];
        $course = db()->one('SELECT title, slug FROM courses WHERE id = ?', [$assessment['course_id']]);
        $left = $assessment['max_attempts'] ? max(0, (int) $assessment['max_attempts'] - $svc->attemptsUsed((int) $assessment['id'], (int) $attempt['user_id'])) : null;
        page_title('Assessment result');
        return $this->view('student/result', ['attempt' => $attempt, 'review' => $review, 'assessment' => $assessment, 'course' => $course, 'attemptsLeft' => $left], 'student');
    }
}
