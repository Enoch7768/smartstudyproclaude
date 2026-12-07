<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AssessmentService;
use App\Services\AuditService;
use App\Support\Clock;
use RuntimeException;

final class AssessmentController extends Controller
{
    private const RULES = [
        'title' => 'required|max:160', 'instructions' => 'nullable|max:3000', 'passing_score' => 'required|int|min:0|max:100',
        'time_limit_minutes' => 'nullable|int|min:1|max:600', 'max_attempts' => 'nullable|int|min:1|max:50',
    ];

    public function store(Request $r, string $courseId): Response
    {
        $course = db()->one('SELECT id FROM courses WHERE id = ?', [(int) $courseId]);
        $v = Validator::make($r->post, self::RULES);
        if (!$course || $v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/courses/' . $courseId . '?tab=assessments');
        }
        $d = $v->data();
        $now = Clock::nowUtc();
        $id = db()->insert('assessments', ['course_id' => $course['id'], 'title' => $d['title'], 'instructions' => $d['instructions'], 'passing_score' => $d['passing_score'], 'time_limit_minutes' => $d['time_limit_minutes'], 'max_attempts' => $d['max_attempts'], 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now]);
        AuditService::admin('assessment.create', 'assessment', $id, null, ['title' => $d['title']]);
        flash('success', 'Assessment created. Add questions next.');
        return $this->redirect('/admin/assessments/' . $id);
    }

    public function edit(Request $r, string $id): Response
    {
        $a = db()->one('SELECT a.*, c.title AS course_title FROM assessments a JOIN courses c ON c.id = a.course_id WHERE a.id = ?', [(int) $id]);
        if (!$a) {
            $this->notFound();
        }
        $svc = new AssessmentService();
        $questions = db()->all('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY position, id', [$a['id']]);
        $editing = $r->query('question') ? db()->one('SELECT * FROM assessment_questions WHERE id = ? AND assessment_id = ?', [(int) $r->query('question'), $a['id']]) : null;
        page_title('Assessment: ' . $a['title']);
        return $this->view('admin/assessment', ['a' => $a, 'questions' => $questions, 'editing' => $editing, 'svc' => $svc, 'attempts' => (int) db()->value('SELECT COUNT(*) FROM assessment_attempts WHERE assessment_id = ?', [$a['id']])], 'admin');
    }

    public function update(Request $r, string $id): Response
    {
        $a = db()->one('SELECT * FROM assessments WHERE id = ?', [(int) $id]);
        $v = Validator::make($r->post, self::RULES);
        if (!$a || $v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/assessments/' . $id);
        }
        $d = $v->data();
        try {
            db()->transaction(function (Database $db) use ($a, $d): void {
                if ($db->value('SELECT 1 FROM assessment_attempts WHERE assessment_id = ? LIMIT 1', [$a['id']])) {
                    $before = [(int) $a['passing_score'], $a['time_limit_minutes'] === null ? null : (int) $a['time_limit_minutes'], $a['max_attempts'] === null ? null : (int) $a['max_attempts']];
                    $after = [(int) $d['passing_score'], $d['time_limit_minutes'] === null ? null : (int) $d['time_limit_minutes'], $d['max_attempts'] === null ? null : (int) $d['max_attempts']];
                    if ($before !== $after) throw new RuntimeException('Scoring rules are locked after students begin. Create a new assessment to change them.');
                }
                $db->update('assessments', ['title' => $d['title'], 'instructions' => $d['instructions'], 'passing_score' => $d['passing_score'], 'time_limit_minutes' => $d['time_limit_minutes'], 'max_attempts' => $d['max_attempts'], 'updated_at' => Clock::nowUtc()], 'id = ?', [$a['id']]);
            });
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/assessments/' . $id);
        }
        AuditService::admin('assessment.update', 'assessment', (int) $a['id']);
        flash('success', 'Assessment saved.');
        return $this->redirect('/admin/assessments/' . $id);
    }
    public function status(Request $r, string $id): Response
    {
        $a = db()->one('SELECT * FROM assessments WHERE id = ?', [(int) $id]);
        $to = (string) $r->post('status');
        if (!$a || !in_array($to, ['draft', 'published', 'archived'], true)) {
            $this->notFound();
        }
        if ($to === 'published' && !db()->value('SELECT 1 FROM assessment_questions WHERE assessment_id = ?', [$a['id']])) {
            flash('error', 'Add at least one question before publishing.');
            return $this->redirect('/admin/assessments/' . $id);
        }
        db()->update('assessments', ['status' => $to, 'updated_at' => Clock::nowUtc()], 'id = ?', [$a['id']]);
        AuditService::admin('assessment.' . $to, 'assessment', (int) $a['id']);
        flash('success', 'Assessment is now ' . $to . '.');
        return $this->redirect('/admin/assessments/' . $id);
    }

    public function saveQuestion(Request $r, string $id): Response
    {
        $a = db()->one('SELECT * FROM assessments WHERE id = ?', [(int) $id]);
        if (!$a) {
            $this->notFound();
        }
        $qid = $r->post('question_id') ? (int) $r->post('question_id') : null;
        $v = Validator::make($r->post, ['question_type' => 'required|in:single_choice,multiple_choice,true_false', 'question_text' => 'required|max:1000', 'points' => 'required|int|min:1|max:100', 'explanation' => 'nullable|max:1000', 'options_text' => 'nullable|max:3000', 'tf_answer' => 'nullable|in:true,false']);
        $to = '/admin/assessments/' . $id . ($qid ? '?question=' . $qid : '');
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, $to);
        }
        try {
            (new AssessmentService())->saveQuestion((int) $a['id'], $qid, $v->data());
        } catch (RuntimeException $e) {
            return $this->fail(['options_text' => $e->getMessage()], $r->post, $to);
        }
        AuditService::admin('assessment.question', 'assessment', (int) $a['id']);
        flash('success', 'Question saved.');
        return $this->redirect('/admin/assessments/' . $id);
    }

    public function deleteQuestion(Request $r, string $id, string $qid): Response
    {
        try {
            (new AssessmentService())->deleteQuestion((int) $id, (int) $qid);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/assessments/' . $id);
        }
        flash('success', 'Question deleted.');
        return $this->redirect('/admin/assessments/' . $id);
    }

    public function delete(Request $r, string $id): Response
    {
        $a = db()->one('SELECT * FROM assessments WHERE id = ?', [(int) $id]);
        if (!$a) {
            $this->notFound();
        }
        if (db()->value('SELECT 1 FROM assessment_attempts WHERE assessment_id = ?', [$a['id']])) {
            flash('error', 'Students have attempted this assessment. Archive it instead of deleting.');
            return $this->redirect('/admin/assessments/' . $id);
        }
        db()->run('UPDATE lessons SET assessment_id = NULL, status = \'draft\' WHERE assessment_id = ?', [$a['id']]);
        db()->run('DELETE FROM assessments WHERE id = ?', [$a['id']]);
        AuditService::admin('assessment.delete', 'assessment', (int) $a['id']);
        flash('success', 'Assessment deleted.');
        return $this->redirect('/admin/courses/' . $a['course_id'] . '?tab=assessments');
    }
}
