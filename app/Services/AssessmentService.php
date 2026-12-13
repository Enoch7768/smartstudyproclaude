<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class AssessmentService
{
    public function find(int $id): ?array
    {
        return db()->one('SELECT * FROM assessments WHERE id = ?', [$id]);
    }

    public function questionsForStudent(int $assessmentId): array
    {
        $rows = db()->all('SELECT id, question_type, question_text, options_json, points, position FROM assessment_questions WHERE assessment_id = ? ORDER BY position, id', [$assessmentId]);
        foreach ($rows as &$q) {
            $q['options'] = $this->options($q);
            unset($q['options_json']);
        }
        return $rows;
    }

    public function options(array $question): array
    {
        if ($question['question_type'] === 'true_false') {
            return [['id' => 'true', 'text' => 'True'], ['id' => 'false', 'text' => 'False']];
        }
        return json_decode((string) ($question['options_json'] ?? '[]'), true) ?: [];
    }

    public function attemptsUsed(int $assessmentId, int $userId): int
    {
        return (int) db()->value("SELECT COUNT(*) FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND status != 'in_progress'", [$assessmentId, $userId]);
    }

    public function bestAttempt(int $assessmentId, int $userId): ?array
    {
        return db()->one("SELECT * FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND status = 'graded' ORDER BY score DESC, id DESC LIMIT 1", [$assessmentId, $userId]);
    }

    public function inProgress(int $assessmentId, int $userId): ?array
    {
        return db()->one("SELECT * FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1", [$assessmentId, $userId]);
    }

    public function secondsLeft(array $assessment, array $attempt): ?int
    {
        if (!$assessment['time_limit_minutes']) {
            return null;
        }
        $end = (new DateTimeImmutable($attempt['started_at'], new DateTimeZone('UTC')))->getTimestamp() + ((int) $assessment['time_limit_minutes'] * 60);
        return max(0, $end - (new DateTimeImmutable(Clock::nowUtc(), new DateTimeZone('UTC')))->getTimestamp());
    }

    public function start(int $userId, array $assessment, ?int $enrollmentId): array
    {
        if (!$this->availableForStudents((int) $assessment['id'])) {
            throw new RuntimeException('This assessment is not available.');
        }
        if ($enrollmentId === null) {
            throw new RuntimeException('An active course enrollment is required.');
        }

        return db()->transaction(function (Database $db) use ($assessment, $userId, $enrollmentId): array {
            $now = Clock::nowUtc();
            $freshAssessment = $db->one("SELECT a.* FROM assessments a JOIN courses c ON c.id = a.course_id LEFT JOIN lessons l ON l.id = a.lesson_id WHERE a.id = ? AND a.status = 'published' AND c.status = 'published' AND (a.lesson_id IS NULL OR l.status = 'published')", [(int) $assessment['id']]);
            if (!$freshAssessment) {
                throw new RuntimeException('This assessment is not available.');
            }
            $enrollment = $db->one("SELECT id FROM enrollments WHERE id = ? AND user_id = ? AND course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)", [$enrollmentId, $userId, (int) $freshAssessment['course_id'], $now]);
            if (!$enrollment) {
                throw new RuntimeException('An active, unexpired course enrollment is required.');
            }

            $open = $db->one("SELECT * FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1", [(int) $freshAssessment['id'], $userId]);
            if ($open) {
                $openEnrollment = $db->one("SELECT id FROM enrollments WHERE id = ? AND user_id = ? AND course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)", [$open['enrollment_id'], $userId, (int) $freshAssessment['course_id'], $now]);
                $pastDeadline = !empty($freshAssessment['time_limit_minutes']) && $this->overGrace($freshAssessment, $open);
                if (!$openEnrollment || $pastDeadline) {
                    $db->update('assessment_attempts', [
                        'score' => 0,
                        'passed' => 0,
                        'status' => 'expired',
                        'submitted_at' => $now,
                        'graded_at' => $now,
                    ], 'id = ? AND status = ?', [$open['id'], 'in_progress']);
                } else {
                    return $open;
                }
            }

            $max = $freshAssessment['max_attempts'] ? (int) $freshAssessment['max_attempts'] : null;
            $used = (int) $db->value("SELECT COUNT(*) FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND status != 'in_progress'", [(int) $freshAssessment['id'], $userId]);
            if ($max !== null && $used >= $max) {
                throw new RuntimeException('You have used all ' . $max . ' attempts for this assessment.');
            }
            if (!$db->value('SELECT 1 FROM assessment_questions WHERE assessment_id = ?', [(int) $freshAssessment['id']])) {
                throw new RuntimeException('This assessment has no questions yet.');
            }
            $number = (int) $db->value('SELECT COALESCE(MAX(attempt_number),0) + 1 FROM assessment_attempts WHERE assessment_id = ? AND user_id = ?', [(int) $freshAssessment['id'], $userId]);
            $id = $db->insert('assessment_attempts', [
                'assessment_id' => $freshAssessment['id'],
                'user_id' => $userId,
                'enrollment_id' => $enrollmentId,
                'attempt_number' => $number,
                'status' => 'in_progress',
                'started_at' => $now,
            ]);
            return $db->one('SELECT * FROM assessment_attempts WHERE id = ?', [$id]);
        });
    }
    public function submit(array $attempt, array $answers): array
    {
        $assessment = $this->find((int) $attempt['assessment_id']);
        $late = !empty($assessment['time_limit_minutes']) && $this->overGrace($assessment, $attempt);
        return $this->grade($attempt, $answers, $late);
    }

    public function overGrace(array $assessment, array $attempt): bool
    {
        $end = (new DateTimeImmutable($attempt['started_at'], new DateTimeZone('UTC')))->getTimestamp() + ((int) $assessment['time_limit_minutes'] * 60) + 60;
        $now = (new DateTimeImmutable(Clock::nowUtc(), new DateTimeZone('UTC')))->getTimestamp();
        return $now > $end;
    }

    public function grade(array $attempt, array $answers, bool $expired = false): array
    {
        return db()->transaction(function (Database $db) use ($attempt, $answers, $expired) {
            $fresh = $db->one('SELECT * FROM assessment_attempts WHERE id = ?', [$attempt['id']]);
            if (!$fresh || $fresh['status'] !== 'in_progress') {
                return $fresh ?? [];
            }
            $assessment = $db->one('SELECT * FROM assessments WHERE id = ?', [$fresh['assessment_id']]);
            if (!$assessment) {
                return $fresh;
            }
            if (!empty($assessment['time_limit_minutes']) && $this->overGrace($assessment, $fresh)) {
                $expired = true;
            }
            $now = Clock::nowUtc();
            $enrollment = $fresh['enrollment_id'] ? $db->one(
                "SELECT id FROM enrollments WHERE id = ? AND user_id = ? AND course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)",
                [$fresh['enrollment_id'], $fresh['user_id'], $assessment['course_id'], $now]
            ) : null;
            if (!$enrollment) {
                $expired = true;
            }

            $questions = $db->all('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY position, id', [$assessment['id']]);
            $total = 0;
            $earned = 0;
            foreach ($questions as $q) {
                $total += (int) $q['points'];
                $given = $expired ? [] : ($answers[$q['id']] ?? []);
                $given = is_array($given) ? $given : ($given === '' ? [] : [$given]);
                $validIds = array_map('strval', array_column($this->options($q), 'id'));
                $given = array_values(array_unique(array_intersect(array_map('strval', $given), $validIds)));
                sort($given);
                $correct = array_map('strval', json_decode((string) $q['correct_answer_json'], true) ?: []);
                sort($correct);
                $isCorrect = !$expired && $given !== [] && $given === $correct;
                $points = $isCorrect ? (int) $q['points'] : 0;
                $earned += $points;
                $db->run(
                    'INSERT INTO assessment_answers (attempt_id, question_id, answer_json, awarded_points, is_correct, feedback, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?)
                     ON CONFLICT(attempt_id, question_id) DO UPDATE SET answer_json = excluded.answer_json, awarded_points = excluded.awarded_points, is_correct = excluded.is_correct, feedback = excluded.feedback, updated_at = excluded.updated_at',
                    [$fresh['id'], $q['id'], json_encode($given), $points, $isCorrect ? 1 : 0, $q['explanation'], $now, $now]
                );
            }
            $score = $expired || $total === 0 ? 0 : (int) round($earned * 100 / $total);
            $passed = !$expired && $score >= (int) $assessment['passing_score'] ? 1 : 0;
            $db->update('assessment_attempts', [
                'score' => $score, 'passed' => $passed, 'status' => $expired ? 'expired' : 'graded', 'submitted_at' => $now, 'graded_at' => $now,
            ], 'id = ?', [$fresh['id']]);
            if ($passed && $fresh['enrollment_id']) {
                $learning = new LearningService();
                if ($assessment['lesson_id']) {
                    $learning->completeLesson((int) $fresh['enrollment_id'], (int) $assessment['lesson_id']);
                } else {
                    $learning->recalc($db, (int) $fresh['enrollment_id']);
                }
            }
            (new NotificationService())->notify((int) $fresh['user_id'], 'assessment', $passed ? 'Assessment passed' : 'Assessment result', $assessment['title'] . ': you scored ' . $score . '%' . ($passed ? ' and passed.' : '. The pass mark is ' . $assessment['passing_score'] . '%.'), null);
            return $db->one('SELECT * FROM assessment_attempts WHERE id = ?', [$fresh['id']]);
        });
    }

    public function review(array $attempt): array
    {
        $assessment = $this->find((int) $attempt['assessment_id']);
        $reveal = (int) $attempt['passed'] === 1
            || ($assessment['max_attempts'] && $this->attemptsUsed((int) $assessment['id'], (int) $attempt['user_id']) >= (int) $assessment['max_attempts']);
        $rows = [];
        foreach (db()->all('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY position, id', [$assessment['id']]) as $q) {
            $answer = db()->one('SELECT * FROM assessment_answers WHERE attempt_id = ? AND question_id = ?', [$attempt['id'], $q['id']]);
            $options = $this->options($q);
            $given = json_decode((string) ($answer['answer_json'] ?? '[]'), true) ?: [];
            $correct = json_decode((string) $q['correct_answer_json'], true) ?: [];
            $rows[] = [
                'question' => $q['question_text'], 'options' => $options, 'given' => $given, 'is_correct' => (int) ($answer['is_correct'] ?? 0) === 1,
                'correct' => $reveal ? $correct : null, 'explanation' => $q['explanation'], 'points' => (int) $q['points'], 'awarded' => (int) ($answer['awarded_points'] ?? 0),
            ];
        }
        return ['assessment' => $assessment, 'rows' => $rows, 'revealed' => $reveal];
    }

    private function availableForStudents(int $assessmentId): bool
    {
        return (bool) db()->value("SELECT 1 FROM assessments a JOIN courses c ON c.id = a.course_id LEFT JOIN lessons l ON l.id = a.lesson_id
            WHERE a.id = ? AND a.status = 'published' AND c.status = 'published' AND (a.lesson_id IS NULL OR l.status = 'published')", [$assessmentId]);
    }

    public function attemptForUser(int $attemptId, int $userId): ?array
    {
        return db()->one("SELECT aa.* FROM assessment_attempts aa
            JOIN assessments a ON a.id = aa.assessment_id
            JOIN courses c ON c.id = a.course_id
            JOIN enrollments e ON e.id = aa.enrollment_id AND e.user_id = aa.user_id AND e.course_id = a.course_id
            LEFT JOIN lessons l ON l.id = a.lesson_id
            WHERE aa.id = ? AND aa.user_id = ? AND a.status = 'published' AND c.status = 'published'
              AND (a.lesson_id IS NULL OR l.status = 'published')
              AND (aa.status != 'in_progress' OR (e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)))", [$attemptId, $userId, Clock::nowUtc()]);
    }

    public function saveQuestion(int $assessmentId, ?int $questionId, array $data): void
    {
        if (db()->value('SELECT 1 FROM assessment_attempts WHERE assessment_id = ? LIMIT 1', [$assessmentId])) {
            throw new RuntimeException('Questions are locked because students have attempted this assessment. Create a new assessment to change its questions.');
        }
        $type = $data['question_type'];
        $options = [];
        $correct = [];
        if ($type === 'true_false') {
            $correct = [($data['tf_answer'] ?? 'true') === 'false' ? 'false' : 'true'];
        } else {
            foreach (array_values(array_filter(array_map('trim', explode("\n", (string) $data['options_text'])), fn ($l) => $l !== '')) as $i => $line) {
                $id = chr(97 + $i);
                $isCorrect = str_starts_with($line, '*');
                $options[] = ['id' => $id, 'text' => mb_substr(ltrim($line, '* '), 0, 300)];
                if ($isCorrect) {
                    $correct[] = $id;
                }
            }
            if (count($options) < 2 || count($options) > 8) {
                throw new RuntimeException('Provide between 2 and 8 answer options.');
            }
            if (!$correct) {
                throw new RuntimeException('Mark at least one option as correct by starting its line with *.');
            }
            if ($type === 'single_choice' && count($correct) !== 1) {
                throw new RuntimeException('A single-choice question must have exactly one correct option.');
            }
        }
        $now = Clock::nowUtc();
        $row = [
            'question_type' => $type, 'question_text' => $data['question_text'], 'options_json' => $type === 'true_false' ? null : json_encode($options, JSON_UNESCAPED_UNICODE),
            'correct_answer_json' => json_encode($correct), 'explanation' => $data['explanation'] ?: null, 'points' => max(1, (int) $data['points']), 'updated_at' => $now,
        ];
        db()->transaction(function (Database $db) use ($assessmentId, $questionId, $row, $now): void {
            if ($db->value('SELECT 1 FROM assessment_attempts WHERE assessment_id = ? LIMIT 1', [$assessmentId])) {
                throw new RuntimeException('Questions are locked because students have attempted this assessment. Create a new assessment to change its questions.');
            }
            if ($questionId) {
                $db->update('assessment_questions', $row, 'id = ? AND assessment_id = ?', [$questionId, $assessmentId]);
            } else {
                $row += ['assessment_id' => $assessmentId, 'position' => (int) $db->value('SELECT COALESCE(MAX(position),0)+1 FROM assessment_questions WHERE assessment_id = ?', [$assessmentId]), 'created_at' => $now];
                $db->insert('assessment_questions', $row);
            }
        });
    }

    public function deleteQuestion(int $assessmentId, int $questionId): void
    {
        db()->transaction(function (Database $db) use ($assessmentId, $questionId): void {
            if ($db->value('SELECT 1 FROM assessment_attempts WHERE assessment_id = ? LIMIT 1', [$assessmentId])) {
                throw new RuntimeException('Questions are locked because students have attempted this assessment. Create a new assessment to change its questions.');
            }
            $db->run('DELETE FROM assessment_questions WHERE id = ? AND assessment_id = ?', [$questionId, $assessmentId]);
        });
    }
    public function optionsText(array $question): string
    {
        $correct = json_decode((string) $question['correct_answer_json'], true) ?: [];
        $lines = [];
        foreach ($this->options($question) as $o) {
            $lines[] = (in_array($o['id'], $correct, true) ? '*' : '') . $o['text'];
        }
        return implode("\n", $lines);
    }
}
