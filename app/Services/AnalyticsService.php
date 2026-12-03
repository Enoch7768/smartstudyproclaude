<?php

declare(strict_types=1);

namespace App\Services;

final class AnalyticsService
{
    public function overview(): array
    {
        $revenue = db()->all("SELECT currency, COALESCE(SUM(amount_minor),0) AS total FROM payments WHERE status IN ('successful','partially_refunded') AND provider != 'free' AND verified_at >= datetime('now','-30 days') GROUP BY currency");
        $reimbursed = db()->all("SELECT currency, COALESCE(SUM(amount_minor),0) AS total FROM reimbursements WHERE status = 'completed' AND completed_at >= datetime('now','-30 days') GROUP BY currency");
        return [
            'users' => (int) db()->value("SELECT COUNT(*) FROM users WHERE role = 'student'"),
            'active_students' => (int) db()->value("SELECT COUNT(DISTINCT user_id) FROM lesson_progress lp JOIN enrollments e ON e.id = lp.enrollment_id WHERE lp.updated_at >= datetime('now','-30 days')"),
            'courses_published' => (int) db()->value("SELECT COUNT(*) FROM courses WHERE status = 'published'"),
            'courses_total' => (int) db()->value('SELECT COUNT(*) FROM courses'),
            'products_published' => (int) db()->value("SELECT COUNT(*) FROM products WHERE status = 'published'"),
            'enrollments' => (int) db()->value("SELECT COUNT(*) FROM enrollments WHERE status IN ('active','completed')"),
            'enrollments_30d' => (int) db()->value("SELECT COUNT(*) FROM enrollments WHERE enrolled_at >= datetime('now','-30 days')"),
            'orders_30d' => (int) db()->value("SELECT COUNT(*) FROM orders WHERE created_at >= datetime('now','-30 days') AND status NOT IN ('awaiting_payment','pending','cancelled','failed')"),
            'revenue_30d' => $revenue,
            'reimbursed_30d' => $reimbursed,
            'awaiting_fulfilment' => (int) db()->value("SELECT COUNT(*) FROM shipments WHERE status IN ('pending','processing')"),
            'pending_payments' => (int) db()->value("SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
            'pending_reimbursements' => (int) db()->value("SELECT COUNT(*) FROM reimbursements WHERE status = 'pending'"),
            'low_stock' => db()->all('SELECT p.name, i.quantity_available - i.quantity_reserved AS free FROM product_inventory i JOIN products p ON p.id = i.product_id WHERE p.status = \'published\' AND i.quantity_available - i.quantity_reserved <= i.low_stock_threshold ORDER BY free LIMIT 5'),
            'recent_orders' => db()->all("SELECT o.public_id, o.order_number, o.status, o.total_minor, o.currency, o.created_at, u.name FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.id DESC LIMIT 6"),
            'upcoming_sessions' => db()->all("SELECT ls.*, c.title AS course_title FROM live_sessions ls JOIN courses c ON c.id = ls.course_id WHERE ls.status = 'scheduled' AND ls.starts_at > datetime('now') ORDER BY ls.starts_at LIMIT 5"),
            'recent_audit' => db()->all('SELECT a.action, a.entity_type, a.entity_id, a.created_at, u.name FROM admin_audit_logs a JOIN users u ON u.id = a.actor_user_id ORDER BY a.id DESC LIMIT 6'),
            'errors_24h' => (int) db()->value("SELECT COUNT(*) FROM system_logs WHERE level = 'error' AND created_at >= datetime('now','-1 day')"),
        ];
    }

    public function report(string $from, string $to, ?int $courseId = null): array
    {
        $to2 = $to . ' 23:59:59';
        $courseFilter = $courseId ? ' AND oi.item_type = \'course\' AND oi.item_id = ' . (int) $courseId : '';
        return [
            'sales' => db()->all(
                "SELECT oi.item_name_snapshot AS name, oi.item_kind_snapshot AS kind, oi.access_type, SUM(oi.quantity) AS units, SUM(oi.total_price_minor) AS revenue, oi.currency
                 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE o.status IN ('paid','processing','fulfilled','partially_refunded','refunded') AND o.created_at BETWEEN ? AND ?" . $courseFilter . '
                 GROUP BY oi.item_type, oi.item_id, oi.access_type, oi.currency ORDER BY revenue DESC',
                [$from . ' 00:00:00', $to2]
            ),
            'payment_summary' => db()->all('SELECT provider, status, currency, COUNT(*) AS n, SUM(amount_minor) AS total FROM payments WHERE created_at BETWEEN ? AND ? GROUP BY provider, status, currency ORDER BY provider, status', [$from . ' 00:00:00', $to2]),
            'enrollments' => db()->all(
                "SELECT c.title, COUNT(e.id) AS enrolled, SUM(CASE WHEN e.status = 'completed' THEN 1 ELSE 0 END) AS completed
                 FROM courses c LEFT JOIN enrollments e ON e.course_id = c.id AND e.enrolled_at BETWEEN ? AND ?" . ($courseId ? ' WHERE c.id = ' . (int) $courseId : '') . '
                 GROUP BY c.id ORDER BY enrolled DESC, c.title',
                [$from . ' 00:00:00', $to2]
            ),
            'fulfilment' => db()->all('SELECT status, COUNT(*) AS n FROM shipments WHERE created_at BETWEEN ? AND ? GROUP BY status', [$from . ' 00:00:00', $to2]),
            'assessments' => db()->all(
                "SELECT a.title, COUNT(t.id) AS attempts, ROUND(AVG(t.score), 1) AS avg_score, SUM(COALESCE(t.passed, 0)) AS passes
                 FROM assessments a LEFT JOIN assessment_attempts t ON t.assessment_id = a.id AND t.status = 'graded' AND t.submitted_at BETWEEN ? AND ?" . ($courseId ? ' WHERE a.course_id = ' . (int) $courseId : '') . '
                 GROUP BY a.id ORDER BY attempts DESC',
                [$from . ' 00:00:00', $to2]
            ),
        ];
    }
}
