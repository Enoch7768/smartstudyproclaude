<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\LiveSessionService;
use App\Support\Clock;
use RuntimeException;

final class SessionController extends Controller
{
    public function index(Request $r): Response
    {
        $rows = db()->all("SELECT ls.*, c.title AS course_title, (SELECT COUNT(*) FROM live_session_attendees a WHERE a.live_session_id = ls.id AND a.status IN ('registered','attended')) AS registered FROM live_sessions ls JOIN courses c ON c.id = ls.course_id ORDER BY ls.starts_at DESC LIMIT 200");
        page_title('Live sessions');
        return $this->view('admin/sessions', ['rows' => $rows], 'admin');
    }

    private function courses(): array
    {
        return db()->all("SELECT id, title FROM courses WHERE delivery_type != 'app' AND status != 'archived' ORDER BY title");
    }

    public function create(Request $r): Response
    {
        page_title('New session');
        return $this->view('admin/session-form', ['s' => null, 'courses' => $this->courses(), 'courseId' => (int) $r->query('course', 0)], 'admin');
    }

    public function edit(Request $r, string $id): Response
    {
        $s = db()->one('SELECT * FROM live_sessions WHERE id = ?', [(int) $id]);
        if (!$s) {
            $this->notFound();
        }
        $attendees = db()->all("SELECT u.id, u.name, u.email, a.status FROM enrollments e JOIN users u ON u.id = e.user_id LEFT JOIN live_session_attendees a ON a.user_id = u.id AND a.live_session_id = ? WHERE e.course_id = ? AND e.status IN ('active','completed') ORDER BY u.name", [$s['id'], $s['course_id']]);
        page_title('Edit session');
        return $this->view('admin/session-form', ['s' => $s, 'courses' => $this->courses(), 'courseId' => (int) $s['course_id'], 'attendees' => $attendees], 'admin');
    }

    public function save(Request $r, ?string $id = null): Response
    {
        $back = $id ? '/admin/sessions/' . $id : '/admin/sessions/new';
        $v = Validator::make($r->post, [
            'course_id' => 'required|int', 'title' => 'required|max:160', 'description' => 'nullable|max:1000', 'platform' => 'required|in:zoom,google_meet,physical,other',
            'meeting_url' => 'nullable|max:500', 'venue_name' => 'nullable|max:160', 'venue_address' => 'nullable|max:300', 'starts_local' => 'required|date', 'ends_local' => 'required|date', 'capacity' => 'nullable|int|min:1|max:100000',
        ]);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, $back);
        }
        $d = $v->data();
        if (!db()->value('SELECT 1 FROM courses WHERE id = ?', [$d['course_id']])) {
            return $this->fail(['course_id' => 'Choose a course.'], $r->post, $back);
        }
        try {
            $sid = (new LiveSessionService())->save($id ? (int) $id : null, $d, $r->post('auto_create') === '1');
        } catch (RuntimeException $e) {
            return $this->fail(['title' => $e->getMessage()], $r->post, $back);
        }
        AuditService::admin($id ? 'session.update' : 'session.create', 'live_session', $sid, null, ['title' => $d['title']]);
        flash('success', 'Session saved and enrolled students notified.');
        return $this->redirect('/admin/sessions/' . $sid);
    }

    public function store(Request $r): Response
    {
        return $this->save($r, null);
    }

    public function update(Request $r, string $id): Response
    {
        return $this->save($r, $id);
    }

    public function cancel(Request $r, string $id): Response
    {
        try {
            (new LiveSessionService())->cancel((int) $id);
            AuditService::admin('session.cancel', 'live_session', (int) $id);
            flash('success', 'Session cancelled and students notified.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/sessions');
    }

    public function attendance(Request $r, string $id): Response
    {
        try {
            (new LiveSessionService())->markAttendance((int) $id, (int) $r->post('user_id'), (string) $r->post('status'));
            flash('success', 'Attendance saved.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/sessions/' . $id);
    }
}
