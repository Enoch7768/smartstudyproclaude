<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\CourseService;
use App\Services\MediaService;
use App\Support\Clock;
use App\Support\Money;
use App\Support\Str;
use RuntimeException;

final class CourseController extends Controller
{
    private const RULES = [
        'title' => 'required|min:3|max:160', 'short_description' => 'required|max:300', 'description' => 'nullable|max:20000', 'learning_outcomes' => 'nullable|max:3000',
        'requirements' => 'nullable|max:3000', 'category' => 'nullable|max:80', 'course_level' => 'nullable|in:beginner,intermediate,advanced,all',
        'delivery_type' => 'required|in:app,live_online,physical,hybrid', 'cover_media_id' => 'nullable|int', 'duration_minutes' => 'nullable|int|min:0|max:100000', 'enrollment_limit' => 'nullable|int|min:1|max:100000',
    ];

    public function index(Request $r): Response
    {
        $q = trim((string) $r->query('q', ''));
        $status = (string) $r->query('status', '');
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = "(c.title LIKE ? ESCAPE '\\')";
            $params[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if (in_array($status, ['draft', 'published', 'archived'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        $rows = db()->all(
            'SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN (\'active\',\'completed\')) AS students,
             (SELECT COUNT(*) FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = c.id) AS lessons,
             (SELECT price_minor FROM course_pricing WHERE course_id = c.id AND is_active = 1) AS price_minor, (SELECT currency FROM course_pricing WHERE course_id = c.id AND is_active = 1) AS currency
             FROM courses c' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY c.updated_at DESC',
            $params
        );
        page_title('Courses');
        return $this->view('admin/courses', ['rows' => $rows, 'q' => $q, 'status' => $status], 'admin');
    }

    public function create(Request $r): Response
    {
        page_title('New course');
        return $this->view('admin/course-new', [], 'admin');
    }

    public function store(Request $r): Response
    {
        $v = Validator::make($r->post, self::RULES);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/courses/new');
        }
        $d = $v->data();
        $courses = new CourseService();
        $now = Clock::nowUtc();
        $id = db()->insert('courses', [
            'public_id' => Str::publicId(), 'title' => $d['title'], 'slug' => $courses->uniqueSlug($d['title']), 'short_description' => $d['short_description'], 'description' => $d['description'],
            'learning_outcomes' => $d['learning_outcomes'], 'requirements' => $d['requirements'], 'category' => $d['category'], 'course_level' => $d['course_level'],
            'delivery_type' => $d['delivery_type'], 'duration_minutes' => $d['duration_minutes'], 'enrollment_limit' => $d['enrollment_limit'], 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now,
        ]);
        AuditService::admin('course.create', 'course', $id, null, ['title' => $d['title']]);
        flash('success', 'Course created as a draft. Add pricing and lessons next.');
        return $this->redirect('/admin/courses/' . $id . '?tab=pricing');
    }

    public function edit(Request $r, string $id): Response
    {
        $svc = new CourseService();
        $course = $svc->find((int) $id);
        if (!$course) {
            $this->notFound();
        }
        $tab = in_array($r->query('tab'), ['details', 'pricing', 'curriculum', 'assessments', 'sessions', 'students'], true) ? $r->query('tab') : 'details';
        $data = ['course' => $course, 'tab' => $tab, 'problems' => $svc->publishProblems((int) $course['id']), 'coverMedia' => db()->all("SELECT id, original_name FROM media_files WHERE visibility = 'public' AND media_category = 'images' ORDER BY CASE WHEN id = " . (int) ($course['cover_media_id'] ?? 0) . " THEN 0 ELSE 1 END, id DESC LIMIT 300")];
        if ($tab === 'curriculum') {
            $data['curriculum'] = $svc->curriculum((int) $course['id'], false);
        } elseif ($tab === 'assessments') {
            $data['assessments'] = db()->all('SELECT a.*, (SELECT COUNT(*) FROM assessment_questions q WHERE q.assessment_id = a.id) AS questions FROM assessments a WHERE a.course_id = ? ORDER BY a.id', [$course['id']]);
        } elseif ($tab === 'sessions') {
            $data['sessions'] = db()->all('SELECT * FROM live_sessions WHERE course_id = ? ORDER BY starts_at DESC', [$course['id']]);
        } elseif ($tab === 'students') {
            $data['students'] = db()->all('SELECT e.*, u.name, u.email, COALESCE(cp.progress_percent, 0) AS pct FROM enrollments e JOIN users u ON u.id = e.user_id LEFT JOIN course_progress cp ON cp.enrollment_id = e.id WHERE e.course_id = ? ORDER BY e.id DESC', [$course['id']]);
        }
        page_title('Edit ' . $course['title']);
        return $this->view('admin/course-edit', $data, 'admin');
    }

    public function update(Request $r, string $id): Response
    {
        $course = db()->one('SELECT * FROM courses WHERE id = ?', [(int) $id]);
        if (!$course) {
            $this->notFound();
        }
        $v = Validator::make($r->post, self::RULES);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/courses/' . $id);
        }
        $d = $v->data();
        $cover = $d['cover_media_id'] === null ? null : (int) $d['cover_media_id'];
        if ($cover !== null && !db()->value("SELECT 1 FROM media_files WHERE id = ? AND visibility = 'public' AND media_category = 'images'", [$cover])) {
            return $this->fail(['cover_media_id' => 'Choose an image from the public media library.'], $r->post, '/admin/courses/' . $id);
        }
        $currentSeats = (int) db()->value("SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND status IN ('active','completed')", [$course['id']])
            + (int) db()->value("SELECT COUNT(*) FROM course_enrollment_reservations WHERE course_id = ? AND status = 'held' AND expires_at > ?", [$course['id'], Clock::nowUtc()]);
        if ($d['enrollment_limit'] !== null && (int) $d['enrollment_limit'] < $currentSeats) {
            return $this->fail(['enrollment_limit' => 'The limit cannot be lower than the number of enrolled students and currently reserved seats (' . $currentSeats . ').'], $r->post, '/admin/courses/' . $id);
        }
        db()->update('courses', [
            'title' => $d['title'], 'short_description' => $d['short_description'], 'description' => $d['description'], 'learning_outcomes' => $d['learning_outcomes'], 'requirements' => $d['requirements'],
            'category' => $d['category'], 'course_level' => $d['course_level'], 'delivery_type' => $d['delivery_type'], 'duration_minutes' => $d['duration_minutes'], 'enrollment_limit' => $d['enrollment_limit'], 'cover_media_id' => $cover, 'updated_at' => Clock::nowUtc(),
        ], 'id = ?', [$course['id']]);
        AuditService::admin('course.update', 'course', (int) $course['id'], ['title' => $course['title']], ['title' => $d['title']]);
        flash('success', 'Course saved.');
        return $this->redirect('/admin/courses/' . $id);
    }

    public function pricing(Request $r, string $id): Response
    {
        $course = db()->one('SELECT * FROM courses WHERE id = ?', [(int) $id]);
        if (!$course) {
            $this->notFound();
        }
        $v = Validator::make($r->post, [
            'currency' => 'required|in:' . implode(',', Money::supported()), 'price' => 'required|numeric|min:0', 'sale_price' => 'nullable|numeric|min:0',
            'valid_from' => 'nullable|date', 'valid_until' => 'nullable|date', 'delivery_fee' => 'nullable|numeric|min:0',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/courses/' . $id . '?tab=pricing');
        }
        $d = $v->data();
        $price = Money::toMinor($d['price'], $d['currency']);
        $sale = $d['sale_price'] !== null ? Money::toMinor($d['sale_price'], $d['currency']) : null;
        if ($sale !== null && $sale > $price) {
            return $this->fail(['sale_price' => 'The sale price cannot be higher than the regular price.'], $r->post, '/admin/courses/' . $id . '?tab=pricing');
        }
        $from = $d['valid_from'] ? Clock::localToUtc($d['valid_from']) : null;
        $until = $d['valid_until'] ? Clock::localToUtc($d['valid_until'] . ' 23:59:59') : null;
        $deliveryFee = $d['delivery_fee'] !== null ? Money::toMinor($d['delivery_fee'], $d['currency']) : 0;
        if ($from && $until && $until < $from) {
            return $this->fail(['valid_until' => 'The end date must be after the start date.'], $r->post, '/admin/courses/' . $id . '?tab=pricing');
        }
        if (!in_array($course['delivery_type'], ['physical', 'hybrid'], true) && $deliveryFee > 0) {
            return $this->fail(['delivery_fee' => 'Delivery fees apply only to in-person or hybrid courses.'], $r->post, '/admin/courses/' . $id . '?tab=pricing');
        }
        (new CourseService())->savePricing((int) $course['id'], $price, $d['currency'], $sale, $from, $until, $deliveryFee);
        AuditService::admin('course.pricing', 'course', (int) $course['id'], null, ['price_minor' => $price, 'currency' => $d['currency'], 'sale_minor' => $sale, 'delivery_fee_minor' => $deliveryFee]);
        flash('success', 'Pricing saved.');
        return $this->redirect('/admin/courses/' . $id . '?tab=pricing');
    }

    public function status(Request $r, string $id): Response
    {
        $course = db()->one('SELECT * FROM courses WHERE id = ?', [(int) $id]);
        if (!$course) {
            $this->notFound();
        }
        $to = (string) $r->post('status');
        if (!in_array($to, ['published', 'draft', 'archived'], true)) {
            $this->forbidden();
        }
        if ($to === 'published') {
            $problems = (new CourseService())->publishProblems((int) $course['id']);
            if ($problems) {
                flash('error', 'Cannot publish yet: ' . implode(' ', $problems));
                return $this->redirect('/admin/courses/' . $id);
            }
        }
        $data = ['status' => $to, 'updated_at' => Clock::nowUtc()];
        if ($to === 'published' && !$course['published_at']) {
            $data['published_at'] = Clock::nowUtc();
        }
        db()->update('courses', $data, 'id = ?', [$course['id']]);
        AuditService::admin('course.' . $to, 'course', (int) $course['id'], ['status' => $course['status']], ['status' => $to]);
        flash('success', 'Course is now ' . $to . '.');
        return $this->redirect('/admin/courses/' . $id);
    }

    public function delete(Request $r, string $id): Response
    {
        $course = db()->one('SELECT * FROM courses WHERE id = ?', [(int) $id]);
        if (!$course) {
            $this->notFound();
        }
        $used = db()->value('SELECT 1 FROM enrollments WHERE course_id = ?', [$course['id']]) || db()->value("SELECT 1 FROM order_items WHERE item_type = 'course' AND item_id = ?", [$course['id']]);
        if ($used) {
            flash('error', 'This course has enrolments or orders, so it cannot be deleted. Archive it instead.');
            return $this->redirect('/admin/courses/' . $id);
        }
        db()->run('DELETE FROM courses WHERE id = ?', [$course['id']]);
        AuditService::admin('course.delete', 'course', (int) $course['id'], ['title' => $course['title']]);
        flash('success', 'Course deleted.');
        return $this->redirect('/admin/courses');
    }

    public function addSection(Request $r, string $id): Response
    {
        $course = db()->one('SELECT id FROM courses WHERE id = ?', [(int) $id]);
        $v = Validator::make($r->post, ['title' => 'required|max:160', 'description' => 'nullable|max:500']);
        if (!$course || $v->fails()) {
            flash('error', 'Enter a section title.');
            return $this->redirect('/admin/courses/' . $id . '?tab=curriculum');
        }
        $now = Clock::nowUtc();
        db()->insert('course_sections', ['course_id' => $course['id'], 'title' => $v->data()['title'], 'description' => $v->data()['description'], 'position' => (int) db()->value('SELECT COALESCE(MAX(position),0)+1 FROM course_sections WHERE course_id = ?', [$course['id']]), 'created_at' => $now, 'updated_at' => $now]);
        flash('success', 'Section added.');
        return $this->redirect('/admin/courses/' . $id . '?tab=curriculum');
    }

    public function updateSection(Request $r, string $id): Response
    {
        $s = db()->one('SELECT * FROM course_sections WHERE id = ?', [(int) $id]);
        if (!$s) {
            $this->notFound();
        }
        $v = Validator::make($r->post, ['title' => 'required|max:160']);
        if (!$v->fails()) {
            db()->update('course_sections', ['title' => $v->data()['title'], 'updated_at' => Clock::nowUtc()], 'id = ?', [$s['id']]);
            flash('success', 'Section renamed.');
        }
        return $this->redirect('/admin/courses/' . $s['course_id'] . '?tab=curriculum');
    }

    public function deleteSection(Request $r, string $id): Response
    {
        $s = db()->one('SELECT * FROM course_sections WHERE id = ?', [(int) $id]);
        if (!$s) {
            $this->notFound();
        }
        db()->run('DELETE FROM course_sections WHERE id = ?', [$s['id']]);
        flash('success', 'Section deleted.');
        return $this->redirect('/admin/courses/' . $s['course_id'] . '?tab=curriculum');
    }

    public function moveSection(Request $r, string $id): Response
    {
        $s = db()->one('SELECT * FROM course_sections WHERE id = ?', [(int) $id]);
        if (!$s) {
            $this->notFound();
        }
        $this->move('course_sections', 'course_id', (int) $s['course_id'], (int) $s['id'], (string) $r->post('dir'));
        return $this->redirect('/admin/courses/' . $s['course_id'] . '?tab=curriculum');
    }

    public function moveLesson(Request $r, string $id): Response
    {
        $l = db()->one('SELECT l.*, s.course_id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE l.id = ?', [(int) $id]);
        if (!$l) {
            $this->notFound();
        }
        $this->move('lessons', 'section_id', (int) $l['section_id'], (int) $l['id'], (string) $r->post('dir'));
        return $this->redirect('/admin/courses/' . $l['course_id'] . '?tab=curriculum');
    }

    private function move(string $table, string $parentCol, int $parentId, int $id, string $dir): void
    {
        $ids = array_map('intval', array_column(db()->all("SELECT id FROM {$table} WHERE {$parentCol} = ? ORDER BY position, id", [$parentId]), 'id'));
        $i = array_search($id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        db()->transaction(function (Database $db) use ($ids, $table) {
            foreach ($ids as $pos => $rid) {
                $db->run("UPDATE {$table} SET position = ? WHERE id = ?", [$pos, $rid]);
            }
        });
    }

    public function newLesson(Request $r, string $sectionId): Response
    {
        $s = db()->one('SELECT s.*, c.title AS course_title FROM course_sections s JOIN courses c ON c.id = s.course_id WHERE s.id = ?', [(int) $sectionId]);
        if (!$s) {
            $this->notFound();
        }
        page_title('New lesson');
        return $this->view('admin/lesson-form', ['section' => $s, 'lesson' => null, 'assessments' => $this->assessmentsFor((int) $s['course_id']), 'media' => null, 'mediaOptions' => db()->all("SELECT id, original_name, media_category FROM media_files WHERE visibility = 'private' AND media_category IN ('videos','audio','images','documents') ORDER BY id DESC LIMIT 500")], 'admin');
    }

    public function storeLesson(Request $r, string $sectionId): Response
    {
        $s = db()->one('SELECT * FROM course_sections WHERE id = ?', [(int) $sectionId]);
        if (!$s) {
            $this->notFound();
        }
        return $this->saveLesson($r, $s, null);
    }

    public function editLesson(Request $r, string $id): Response
    {
        $l = db()->one('SELECT * FROM lessons WHERE id = ?', [(int) $id]);
        if (!$l) {
            $this->notFound();
        }
        $s = db()->one('SELECT s.*, c.title AS course_title FROM course_sections s JOIN courses c ON c.id = s.course_id WHERE s.id = ?', [$l['section_id']]);
        page_title('Edit lesson');
        return $this->view('admin/lesson-form', ['section' => $s, 'lesson' => $l, 'assessments' => $this->assessmentsFor((int) $s['course_id']), 'media' => $l['media_id'] ? (new MediaService())->find((int) $l['media_id']) : null, 'mediaOptions' => db()->all("SELECT id, original_name, media_category FROM media_files WHERE visibility = 'private' AND media_category IN ('videos','audio','images','documents') ORDER BY CASE WHEN id = " . (int) ($l['media_id'] ?? 0) . " THEN 0 ELSE 1 END, id DESC LIMIT 500")], 'admin');
    }

    public function updateLesson(Request $r, string $id): Response
    {
        $l = db()->one('SELECT * FROM lessons WHERE id = ?', [(int) $id]);
        if (!$l) {
            $this->notFound();
        }
        $s = db()->one('SELECT * FROM course_sections WHERE id = ?', [$l['section_id']]);
        return $this->saveLesson($r, $s, $l);
    }

    private function assessmentsFor(int $courseId): array
    {
        return db()->all('SELECT id, title, lesson_id FROM assessments WHERE course_id = ? ORDER BY title', [$courseId]);
    }

    private function saveLesson(Request $r, array $section, ?array $lesson): Response
    {
        $back = $lesson ? '/admin/lessons/' . $lesson['id'] : '/admin/sections/' . $section['id'] . '/lessons/new';
        $v = Validator::make($r->post, [
            'title' => 'required|max:160', 'content_type' => 'required|in:text,video,document,image,audio,resource,assessment', 'content' => 'nullable|max:60000',
            'duration_minutes' => 'nullable|int|min:0|max:10000', 'status' => 'required|in:draft,published', 'assessment_id' => 'nullable|int', 'media_id' => 'nullable|int',
        ]);
        $errors = $v->errors();
        $d = $v->data();
        $type = $d['content_type'] ?? 'text';
        $mediaId = $d['media_id'] === null ? null : (int) $d['media_id'];
        if (!$errors) {
            $allowed = match ($type) { 'video' => ['videos'], 'audio' => ['audio'], 'image' => ['images'], 'document', 'resource' => ['documents', 'images'], default => [] };
            if ($mediaId !== null && (!$allowed || !db()->value("SELECT 1 FROM media_files WHERE id = ? AND visibility = 'private' AND media_category IN (" . implode(',', array_fill(0, count($allowed), '?')) . ")", array_merge([$mediaId], $allowed)))) {
                $errors['media_id'] = 'Choose a private library file that matches this lesson type.';
            }
            if ($allowed && !$mediaId && $d['status'] === 'published') {
                $errors['media_id'] = 'Choose a file from the media library before publishing this lesson.';
            }
            if ($type === 'assessment') {
                if (!$d['assessment_id'] || !db()->value('SELECT 1 FROM assessments WHERE id = ? AND course_id = ?', [$d['assessment_id'], $section['course_id']])) {
                    $errors['assessment_id'] = 'Choose an assessment from this course.';
                }
            }
            if ($type === 'text' && trim((string) $d['content']) === '' && $d['status'] === 'published') {
                $errors['content'] = 'Add some content before publishing.';
            }
        }
        if ($errors) {
            return $this->fail($errors, $r->post, $back);
        }
        $now = Clock::nowUtc();
        $row = [
            'title' => $d['title'], 'content_type' => $type, 'content' => $d['content'], 'media_id' => in_array($type, ['video', 'audio', 'image', 'document', 'resource'], true) ? $mediaId : null,
            'assessment_id' => $type === 'assessment' ? $d['assessment_id'] : null, 'duration_minutes' => $d['duration_minutes'], 'is_preview' => $r->post('is_preview') === '1' ? 1 : 0,
            'status' => $d['status'], 'updated_at' => $now,
        ];
        if ($lesson) {
            db()->update('lessons', $row, 'id = ?', [$lesson['id']]);
            $lessonId = (int) $lesson['id'];
        } else {
            $slug = Str::slug($d['title']);
            $base = $slug;
            $i = 2;
            while (db()->value('SELECT 1 FROM lessons WHERE section_id = ? AND slug = ?', [$section['id'], $slug])) {
                $slug = $base . '-' . $i++;
            }
            $lessonId = db()->insert('lessons', $row + ['section_id' => $section['id'], 'slug' => $slug, 'position' => (int) db()->value('SELECT COALESCE(MAX(position),0)+1 FROM lessons WHERE section_id = ?', [$section['id']]), 'created_at' => $now]);
        }
        db()->run('UPDATE assessments SET lesson_id = NULL WHERE lesson_id = ?', [$lessonId]);
        if ($type === 'assessment') {
            db()->run('UPDATE assessments SET lesson_id = ? WHERE id = ?', [$lessonId, $d['assessment_id']]);
        }
        $this->refreshTotals((int) $section['course_id']);
        AuditService::admin($lesson ? 'lesson.update' : 'lesson.create', 'lesson', $lessonId, null, ['title' => $d['title'], 'type' => $type]);
        flash('success', 'Lesson saved.');
        return $this->redirect('/admin/courses/' . $section['course_id'] . '?tab=curriculum');
    }

    public function deleteLesson(Request $r, string $id): Response
    {
        $l = db()->one('SELECT l.*, s.course_id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE l.id = ?', [(int) $id]);
        if (!$l) {
            $this->notFound();
        }
        db()->run('DELETE FROM lessons WHERE id = ?', [$l['id']]);
        $this->refreshTotals((int) $l['course_id']);
        AuditService::admin('lesson.delete', 'lesson', (int) $l['id'], ['title' => $l['title']]);
        flash('success', 'Lesson deleted.');
        return $this->redirect('/admin/courses/' . $l['course_id'] . '?tab=curriculum');
    }

    private function refreshTotals(int $courseId): void
    {
        foreach (db()->all("SELECT id FROM enrollments WHERE course_id = ? AND status IN ('active','completed')", [$courseId]) as $e) {
            (new \App\Services\LearningService())->recalc(db(), (int) $e['id']);
        }
    }

    public function enrol(Request $r, string $id): Response
    {
        $v = Validator::make($r->post, ['email' => 'required|email']);
        $course = db()->one('SELECT * FROM courses WHERE id = ?', [(int) $id]);
        $user = $v->fails() ? null : db()->one("SELECT * FROM users WHERE email = ? AND role = 'student'", [strtolower($v->data()['email'])]);
        if (!$course || !$user) {
            flash('error', 'No student account found with that email.');
            return $this->redirect('/admin/courses/' . $id . '?tab=students');
        }
        try {
            db()->transaction(fn (Database $db) => (new \App\Services\FulfilmentService())->enrol($db, (int) $user['id'], (int) $course['id'], null, $course['title']));
        } catch (\PDOException $e) {
            flash('error', str_contains($e->getMessage(), 'course is full') ? 'This course has reached its enrollment limit.' : 'The student could not be enrolled. Check the existing enrollment and try again.');
            return $this->redirect('/admin/courses/' . $id . '?tab=students');
        }
        AuditService::admin('enrollment.manual', 'course', (int) $course['id'], null, ['user_id' => $user['id']]);
        flash('success', $user['name'] . ' was enrolled.');
        return $this->redirect('/admin/courses/' . $id . '?tab=students');
    }

    public function enrollmentStatus(Request $r, string $id): Response
    {
        $e = db()->one('SELECT * FROM enrollments WHERE id = ?', [(int) $id]);
        $to = (string) $r->post('status');
        if (!$e || !in_array($to, ['active', 'suspended', 'cancelled'], true)) {
            $this->notFound();
        }
        try {
            db()->update('enrollments', ['status' => $to, 'updated_at' => Clock::nowUtc()], 'id = ?', [$e['id']]);
        } catch (\PDOException) {
            flash('error', 'The student already has an open enrolment for this course.');
            return $this->redirect('/admin/courses/' . $e['course_id'] . '?tab=students');
        }
        AuditService::admin('enrollment.' . $to, 'enrollment', (int) $e['id'], ['status' => $e['status']], ['status' => $to]);
        flash('success', 'Enrolment updated.');
        return $this->redirect('/admin/courses/' . $e['course_id'] . '?tab=students');
    }
}
