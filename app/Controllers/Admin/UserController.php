<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\CertificateService;
use App\Support\Clock;

final class UserController extends Controller
{
    public function index(Request $r): Response
    {
        $q = trim((string) $r->query('q', ''));
        $status = (string) $r->query('status', '');
        $where = ["u.role = 'student'"];
        $params = [];
        if ($q !== '') {
            $where[] = "(u.name LIKE ? ESCAPE '\\' OR u.email LIKE ? ESCAPE '\\')";
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        if (in_array($status, ['active', 'suspended'], true)) {
            $where[] = 'u.status = ?';
            $params[] = $status;
        }
        $rows = db()->all("SELECT u.*, (SELECT COUNT(*) FROM enrollments e WHERE e.user_id = u.id AND e.status IN ('active','completed')) AS courses, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id AND o.status IN ('paid','processing','fulfilled')) AS orders FROM users u WHERE " . implode(' AND ', $where) . ' ORDER BY u.id DESC LIMIT 200', $params);
        page_title('Students');
        return $this->view('admin/users', ['rows' => $rows, 'q' => $q, 'status' => $status], 'admin');
    }

    public function show(Request $r, string $id): Response
    {
        $u = db()->one('SELECT * FROM users WHERE public_id = ?', [$id]);
        if (!$u) {
            $this->notFound();
        }
        page_title($u['name']);
        return $this->view('admin/user', [
            'u' => $u,
            'enrollments' => db()->all('SELECT e.*, c.title, COALESCE(cp.progress_percent,0) AS pct FROM enrollments e JOIN courses c ON c.id = e.course_id LEFT JOIN course_progress cp ON cp.enrollment_id = e.id WHERE e.user_id = ? ORDER BY e.id DESC', [$u['id']]),
            'orders' => db()->all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$u['id']]),
            'certificates' => db()->all('SELECT * FROM certificates WHERE user_id = ? ORDER BY id DESC', [$u['id']]),
        ], 'admin');
    }

    public function status(Request $r, string $id): Response
    {
        $u = db()->one('SELECT * FROM users WHERE public_id = ?', [$id]);
        $to = (string) $r->post('status');
        if (!$u || !in_array($to, ['active', 'suspended'], true)) {
            $this->notFound();
        }
        if ($u['role'] === 'admin') {
            flash('error', 'The administrator account cannot be suspended.');
            return $this->redirect('/admin/users/' . $id);
        }
        db()->update('users', ['status' => $to, 'updated_at' => Clock::nowUtc()], 'id = ?', [$u['id']]);
        if ($to === 'suspended') {
            auth()->revokeAllSessions((int) $u['id']);
        }
        AuditService::admin('user.' . $to, 'user', (int) $u['id'], ['status' => $u['status']], ['status' => $to]);
        flash('success', 'Account ' . ($to === 'suspended' ? 'suspended and signed out everywhere.' : 'reactivated.'));
        return $this->redirect('/admin/users/' . $id);
    }

    public function revokeCertificate(Request $r, string $id): Response
    {
        $c = db()->one('SELECT * FROM certificates WHERE id = ?', [(int) $id]);
        if (!$c) {
            $this->notFound();
        }
        (new CertificateService())->revoke((int) $c['id']);
        AuditService::admin('certificate.revoke', 'certificate', (int) $c['id']);
        flash('success', 'Certificate revoked. Public verification now shows it as revoked.');
        $pid = db()->value('SELECT public_id FROM users WHERE id = ?', [$c['user_id']]);
        return $this->redirect('/admin/users/' . $pid);
    }
}
