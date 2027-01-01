<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\LearningService;
use App\Services\LiveSessionService;
use App\Services\MfaService;
use App\Services\NotificationService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Clock;
use RuntimeException;

final class DashboardController extends Controller
{
    public function index(Request $r): Response
    {
        $u = $this->user();
        $learning = new LearningService();
        $enrollments = $learning->enrollments((int) $u['id']);
        $active = array_values(array_filter($enrollments, fn ($e) => $e['status'] === 'active'));
        $continue = $active[0] ?? null;
        $sessions = array_slice(array_filter((new LiveSessionService())->forStudent((int) $u['id']), fn ($s) => $s['ends_at'] > Clock::nowUtc()), 0, 3);
        $days = $learning->activeDays((int) $u['id']);
        $week = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = (new \DateTimeImmutable(Clock::nowUtc(), new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone((string) config('app.timezone')))->modify("-{$i} days");
            $week[] = ['on' => isset($days[$d->format('Y-m-d')]), 'label' => $d->format('D')];
        }
        page_title('Overview');
        return $this->view('student/dashboard', [
            'user' => $u, 'continue' => $continue, 'enrollments' => array_slice($enrollments, 0, 4), 'sessions' => array_values($sessions),
            'streak' => $learning->streak((int) $u['id']), 'goal' => $learning->weeklyGoal((int) $u['id']), 'week' => $week,
            'achievements' => $learning->achievements((int) $u['id']), 'history' => $learning->history((int) $u['id'], 5),
            'certificates' => (int) db()->value('SELECT COUNT(*) FROM certificates WHERE user_id = ? AND revoked_at IS NULL', [$u['id']]),
            'pendingOrders' => db()->all("SELECT public_id, order_number, total_minor, currency FROM orders WHERE user_id = ? AND status = 'awaiting_payment' ORDER BY id DESC LIMIT 3", [$u['id']]),
        ], 'student');
    }

    public function courses(Request $r): Response
    {
        page_title('My courses');
        return $this->view('student/courses', ['enrollments' => (new LearningService())->enrollments((int) $this->user()['id'])], 'student');
    }

    public function bookmarks(Request $r): Response
    {
        page_title('Bookmarks');
        return $this->view('student/bookmarks', ['bookmarks' => (new LearningService())->bookmarks((int) $this->user()['id'])], 'student');
    }

    public function sessions(Request $r): Response
    {
        page_title('Live sessions');
        return $this->view('student/sessions', ['sessions' => (new LiveSessionService())->forStudent((int) $this->user()['id'])], 'student');
    }

    public function registerSession(Request $r, string $id): Response
    {
        try {
            (new LiveSessionService())->register((int) $this->user()['id'], (int) $id);
            flash('success', 'You are registered for this session.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/dashboard/sessions');
    }

    public function unregisterSession(Request $r, string $id): Response
    {
        (new LiveSessionService())->unregister((int) $this->user()['id'], (int) $id);
        flash('success', 'Your registration was cancelled.');
        return $this->redirect('/dashboard/sessions');
    }

    public function assessments(Request $r): Response
    {
        $u = $this->user();
        $rows = db()->all(
            "SELECT a.*, c.title AS course_title, c.slug AS course_slug FROM assessments a JOIN courses c ON c.id = a.course_id
             JOIN enrollments e ON e.course_id = c.id AND e.user_id = ? AND e.status IN ('active','completed') AND (e.expires_at IS NULL OR e.expires_at > ?)
             WHERE a.status = 'published' ORDER BY c.title, a.id",
            [$u['id'], Clock::nowUtc()]
        );
        $svc = new \App\Services\AssessmentService();
        foreach ($rows as &$a) {
            $a['best'] = $svc->bestAttempt((int) $a['id'], (int) $u['id']);
            $a['used'] = $svc->attemptsUsed((int) $a['id'], (int) $u['id']);
            $a['open'] = $svc->inProgress((int) $a['id'], (int) $u['id']);
        }
        page_title('Assessments');
        return $this->view('student/assessments', ['assessments' => $rows], 'student');
    }

    public function notifications(Request $r): Response
    {
        $svc = new NotificationService();
        page_title('Notifications');
        return $this->view('student/notifications', ['items' => $svc->recent((int) $this->user()['id'], 60)], 'student');
    }

    public function readNotification(Request $r, string $id): Response
    {
        $svc = new NotificationService();
        $n = db()->one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int) $id, $this->user()['id']]);
        $svc->markRead((int) $this->user()['id'], (int) $id);
        return $this->redirect($n && $n['action_url'] ? safe_next($n['action_url']) : '/dashboard/notifications');
    }

    public function readAllNotifications(Request $r): Response
    {
        (new NotificationService())->markAllRead((int) $this->user()['id']);
        return $this->redirect('/dashboard/notifications');
    }

    public function library(Request $r): Response
    {
        $u = $this->user();
        $rows = db()->all(
            "SELECT MAX(de.id) AS id, MAX(de.granted_at) AS granted_at, 'read' AS access_type,
                    p.name, p.slug, p.id AS pid,
                    (SELECT public_id FROM media_files m WHERE m.id = p.cover_media_id AND m.visibility = 'public') AS cover_public_id
             FROM digital_entitlements de JOIN products p ON p.id = de.product_id
             WHERE de.user_id = ? AND de.status = 'active' AND (de.expires_at IS NULL OR de.expires_at > ?)
             GROUP BY p.id ORDER BY MAX(de.granted_at) DESC",
            [$u['id'], Clock::nowUtc()]
        );
        foreach ($rows as &$row) {
            $row['files'] = array_values(array_filter((new \\App\\Services\\ProductService())->files((int) $row['pid']), fn ($f) => in_array($f['access_type'], ['read', 'both', 'download'], true)));
        }
        page_title('My library');
        return $this->view('student/library', ['items' => $rows], 'student');
    }

    public function orders(Request $r): Response
    {
        (new OrderService())->expireStale();
        $u = $this->user();
        $orders = db()->all('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$u['id']]);
        page_title('Orders');
        return $this->view('student/orders', ['orders' => $orders], 'student');
    }

    public function order(Request $r, string $id): Response
    {
        $svc = new OrderService();
        $order = $svc->findForUser($id, (int) $this->user()['id']);
        if (!$order) {
            $this->notFound();
        }
        $payments = new PaymentService();
        $items = $svc->items((int) $order['id']);
        $pendingPayment = (bool) db()->value("SELECT 1 FROM payments WHERE order_id = ? AND status IN ('initiated','pending')", [$order['id']]);
        page_title('Order ' . $order['order_number']);
        return $this->view('student/order', [
            'order' => $order, 'items' => $items,
            'payments' => db()->all('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC', [$order['id']]),
            'shipment' => db()->one('SELECT * FROM shipments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$order['id']]),
            'methods' => in_array($order['status'], ['awaiting_payment'], true) && !$pendingPayment ? $payments->available($order['currency']) : [],
            'reimbursements' => db()->all('SELECT * FROM reimbursements WHERE order_id = ? ORDER BY id DESC', [$order['id']]),
            'shipping' => $order['shipping_snapshot_json'] ? json_decode($order['shipping_snapshot_json'], true) : null,
            'pendingPayment' => $pendingPayment,
        ], 'student');
    }

    public function account(Request $r): Response
    {
        $u = $this->user();
        page_title('Account');
        \App\Core\View::set('scripts', ['js/mfa.js']);
        return $this->view('student/account', [
            'profile' => db()->one('SELECT * FROM user_profiles WHERE user_id = ?', [$u['id']]) ?? [],
            'prefs' => db()->one('SELECT * FROM notification_preferences WHERE user_id = ?', [$u['id']]) ?? ['email_enabled' => 1, 'in_app_enabled' => 1, 'marketing_enabled' => 0],
            'goal' => (new LearningService())->weeklyGoal((int) $u['id']),
            'factors' => (new MfaService(db(), session()))->factors((int) $u['id']),
        ], 'student');
    }

    public function updateProfile(Request $r): Response
    {
        $u = $this->user();
        $v = Validator::make($r->post, ['name' => 'required|min:2|max:100', 'phone' => 'nullable|phone', 'bio' => 'nullable|max:500', 'country' => 'nullable|max:80']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/dashboard/account');
        }
        $d = $v->data();
        db()->update('users', ['name' => $d['name'], 'phone' => $d['phone'], 'updated_at' => Clock::nowUtc()], 'id = ?', [$u['id']]);
        db()->update('user_profiles', ['bio' => $d['bio'], 'country' => $d['country'], 'updated_at' => Clock::nowUtc()], 'user_id = ?', [$u['id']]);
        flash('success', 'Profile updated.');
        return $this->redirect('/dashboard/account');
    }

    public function updatePassword(Request $r): Response
    {
        $u = $this->user();
        $v = Validator::make($r->post, ['current_password' => 'required', 'password' => 'required|min:8|max:200|confirmed']);
        $errors = $v->errors();
        $hash = (string) db()->value('SELECT password_hash FROM users WHERE id = ?', [$u['id']]);
        if (!isset($errors['current_password']) && !password_verify((string) $r->post('current_password'), $hash)) {
            $errors['current_password'] = 'Your current password is not correct.';
        }
        if (!$errors) {
            $mfa = new MfaService(db(), session());
            $factors = $mfa->factors((int) $u['id']);
            $code = (string) $r->post('code', '');
            if ($factors['totp'] && !$mfa->verify((int) $u['id'], $code)) {
                $errors['code'] = 'A valid authenticator or unused recovery code is required to change your password.';
            } elseif (!$factors['totp'] && count($factors['passkeys']) > 0) {
                $passkeyVerified = (int) session()->get('passkey_reauth_at', 0) >= time() - 300;
                if ($code !== '') {
                    $passkeyVerified = $mfa->verify((int) $u['id'], $code);
                }
                if (!$passkeyVerified) {
                    $errors['code'] = 'Verify a passkey or enter an unused recovery code to change your password.';
                }
            }
        }
        if ($errors) {
            return $this->fail($errors, [], '/dashboard/account');
        }
        session()->forget('passkey_reauth_at');
        db()->update('users', ['password_hash' => password_hash((string) $r->post('password'), PASSWORD_BCRYPT, ['cost' => 12]), 'updated_at' => Clock::nowUtc()], 'id = ?', [$u['id']]);
        auth()->revokeAllSessions((int) $u['id']);
        auth()->login(db()->one('SELECT * FROM users WHERE id = ?', [$u['id']]));
        AuditService::activity('auth.password_changed', 'user', (int) $u['id']);
        flash('success', 'Password changed. Other devices have been signed out.');
        return $this->redirect('/dashboard/account');
    }

    public function updatePreferences(Request $r): Response
    {
        $u = $this->user();
        db()->run(
            'INSERT INTO notification_preferences (user_id, email_enabled, in_app_enabled, marketing_enabled, updated_at) VALUES (?,?,?,?,?)
             ON CONFLICT(user_id) DO UPDATE SET email_enabled = excluded.email_enabled, in_app_enabled = excluded.in_app_enabled, marketing_enabled = excluded.marketing_enabled, updated_at = excluded.updated_at',
            [$u['id'], $r->post('email_enabled') === '1' ? 1 : 0, $r->post('in_app_enabled') === '1' ? 1 : 0, $r->post('marketing_enabled') === '1' ? 1 : 0, Clock::nowUtc()]
        );
        flash('success', 'Notification preferences saved.');
        return $this->redirect('/dashboard/account');
    }

    public function updateGoal(Request $r): Response
    {
        $v = Validator::make($r->post, ['weekly_lessons_target' => 'required|int|min:1|max:50']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/dashboard/account');
        }
        (new LearningService())->setGoal((int) $this->user()['id'], $v->data()['weekly_lessons_target']);
        flash('success', 'Weekly goal updated.');
        return $this->redirect('/dashboard/account');
    }
}
