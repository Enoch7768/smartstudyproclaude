<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;

final class CertificateService
{
    public function issue(Database $db, int $enrollmentId): ?array
    {
        $existing = $db->one('SELECT * FROM certificates WHERE enrollment_id = ?', [$enrollmentId]);
        if ($existing) {
            return $existing;
        }
        $enrollment = $db->one("SELECT e.*, c.title AS course_title, u.name AS user_name FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN users u ON u.id = e.user_id WHERE e.id = ? AND e.status = 'completed'", [$enrollmentId]);
        if (!$enrollment) {
            return null;
        }
        do {
            $number = 'SSP-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(8)));
        } while ($db->value('SELECT 1 FROM certificates WHERE certificate_number = ?', [$number]));
        $now = Clock::nowUtc();
        $id = $db->insert('certificates', [
            'public_id' => Str::publicId(), 'user_id' => $enrollment['user_id'], 'course_id' => $enrollment['course_id'], 'enrollment_id' => $enrollmentId,
            'certificate_number' => $number, 'course_title_snapshot' => $enrollment['course_title'], 'student_name_snapshot' => $enrollment['user_name'],
            'issued_at' => $now, 'created_at' => $now,
        ]);
        (new NotificationService())->notify((int) $enrollment['user_id'], 'certificate', 'Your certificate is ready', 'You completed ' . $enrollment['course_title'] . '. View and print your certificate.', '/dashboard/certificates', true);
        return $db->one('SELECT * FROM certificates WHERE id = ?', [$id]);
    }

    public function forUser(int $userId): array
    {
        return db()->all('SELECT * FROM certificates WHERE user_id = ? ORDER BY issued_at DESC', [$userId]);
    }

    public function findForUser(string $publicId, int $userId): ?array
    {
        return db()->one('SELECT * FROM certificates WHERE public_id = ? AND user_id = ?', [$publicId, $userId]);
    }

    public function verify(string $number): ?array
    {
        $row = db()->one('SELECT certificate_number, course_title_snapshot, student_name_snapshot, issued_at, revoked_at FROM certificates WHERE certificate_number = ?', [strtoupper(trim($number))]);
        if (!$row) {
            return null;
        }
        return [
            'number' => $row['certificate_number'], 'course' => $row['course_title_snapshot'], 'holder' => Str::maskName($row['student_name_snapshot']),
            'issued_at' => $row['issued_at'], 'revoked' => $row['revoked_at'] !== null,
        ];
    }

    public function revoke(int $id): void
    {
        db()->update('certificates', ['revoked_at' => Clock::nowUtc()], 'id = ? AND revoked_at IS NULL', [$id]);
    }
}
