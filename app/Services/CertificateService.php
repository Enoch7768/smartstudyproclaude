<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class CertificateService
{
    public function issue(Database $db, int $enrollmentId): ?array
    {
        $existing = $db->one('SELECT * FROM certificates WHERE enrollment_id = ?', [$enrollmentId]);
        if ($existing) {
            return $existing;
        }
        $enrollment = $db->one("SELECT e.*, c.title AS course_title, c.delivery_type AS course_delivery_type, u.name AS user_name FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN users u ON u.id = e.user_id WHERE e.id = ? AND e.status = 'completed' AND e.completed_at IS NOT NULL AND (e.expires_at IS NULL OR e.completed_at <= e.expires_at)", [$enrollmentId]);
        if (!$enrollment) {
            return null;
        }
        $totalLessons = (int) $db->value(
            "SELECT COUNT(*) FROM lessons l JOIN course_sections s ON s.id = l.section_id
             WHERE s.course_id = ? AND l.status = 'published'",
            [$enrollment['course_id']]
        );
        $completedLessons = (int) $db->value(
            "SELECT COUNT(*) FROM lesson_progress lp
             JOIN lessons l ON l.id = lp.lesson_id
             JOIN course_sections s ON s.id = l.section_id
             WHERE lp.enrollment_id = ? AND lp.status = 'completed' AND lp.completed_at IS NOT NULL
               AND (? IS NULL OR lp.completed_at <= ?)
               AND s.course_id = ? AND l.status = 'published'",
            [$enrollmentId, $enrollment['expires_at'], $enrollment['expires_at'], $enrollment['course_id']]
        );
        if ($totalLessons === 0) {
            if (!in_array($enrollment['course_delivery_type'], ['live_online', 'physical'], true)) {
                return null;
            }
            $sessions = $db->all("SELECT id, ends_at FROM live_sessions WHERE course_id = ? AND status != 'cancelled' ORDER BY id", [$enrollment['course_id']]);
            if (!$sessions) {
                return null;
            }
            foreach ($sessions as $session) {
                if ($session['ends_at'] > $enrollment['completed_at'] || !$db->value(
                    "SELECT 1 FROM live_session_attendees WHERE live_session_id = ? AND user_id = ? AND status = 'attended'
                       AND attended_at IS NOT NULL AND attended_at <= ?
                       AND (? IS NULL OR attended_at <= ?)",
                    [$session['id'], $enrollment['user_id'], $enrollment['completed_at'], $enrollment['expires_at'], $enrollment['expires_at']]
                )) {
                    return null;
                }
            }
        } elseif ($completedLessons < $totalLessons) {
            return null;
        }
        foreach ($db->all("SELECT id FROM assessments WHERE course_id = ? AND status = 'published'", [$enrollment['course_id']]) as $assessment) {
            if (!$db->value(
                "SELECT 1 FROM assessment_attempts WHERE assessment_id = ? AND user_id = ? AND enrollment_id = ? AND status = 'graded' AND passed = 1
                   AND (? IS NULL OR graded_at <= ?)",
                [$assessment['id'], $enrollment['user_id'], $enrollmentId, $enrollment['expires_at'], $enrollment['expires_at']]
            )) {
                return null;
            }
        }
        $keys = $this->signingMaterial();
        do {
            $number = 'SSP-' . gmdate('Y') . '-' . strtoupper(bin2hex(random_bytes(8)));
        } while ($db->value('SELECT 1 FROM certificates WHERE certificate_number = ?', [$number]));
        $now = Clock::nowUtc();
        $payload = $this->payload($number, $enrollment['user_name'], $enrollment['course_title'], $now);
        $payloadJson = $this->encodePayload($payload);
        $signature = base64_encode(sodium_crypto_sign_detached($payloadJson, $keys['secret']));
        $id = $db->insert('certificates', [
            'public_id' => Str::publicId(), 'user_id' => $enrollment['user_id'], 'course_id' => $enrollment['course_id'], 'enrollment_id' => $enrollmentId,
            'certificate_number' => $number, 'course_title_snapshot' => $enrollment['course_title'], 'student_name_snapshot' => $enrollment['user_name'],
            'issued_at' => $now, 'signature_payload' => $payloadJson, 'signature' => $signature, 'signature_key_id' => $keys['key_id'], 'created_at' => $now,
        ]);
        (new NotificationService())->notify((int) $enrollment['user_id'], 'certificate', 'Your certificate is ready', 'You completed ' . $enrollment['course_title'] . '. View and print your certificate.', '/dashboard/certificates', true, 'certificate:' . $id . ':issued');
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
        $row = db()->one('SELECT certificate_number, course_title_snapshot, student_name_snapshot, issued_at, revoked_at, signature_payload, signature, signature_key_id FROM certificates WHERE certificate_number = ?', [strtoupper(trim($number))]);
        if (!$row) return null;
        $signaturePresent = !empty($row['signature_payload']) && !empty($row['signature']) && !empty($row['signature_key_id']);
        $verificationAvailable = !$signaturePresent || (function_exists('sodium_crypto_sign_verify_detached') && defined('SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES') && defined('SODIUM_CRYPTO_SIGN_BYTES'));
        $signatureValid = null;
        if ($signaturePresent && $verificationAvailable) {
            $keyring = config('certificate.public_keys', []);
            $public = is_array($keyring) ? base64_decode((string) ($keyring[$row['signature_key_id']] ?? ''), true) : false;
            $signature = base64_decode($row['signature'], true);
            $expected = $this->encodePayload($this->payload($row['certificate_number'], $row['student_name_snapshot'], $row['course_title_snapshot'], $row['issued_at']));
            $signatureValid = is_string($public)
                && strlen($public) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
                && is_string($signature)
                && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES
                && hash_equals($expected, $row['signature_payload'])
                && sodium_crypto_sign_verify_detached($signature, $row['signature_payload'], $public);
        }
        return [
            'number' => $row['certificate_number'],
            'course' => $row['course_title_snapshot'],
            'holder' => Str::maskName($row['student_name_snapshot']),
            'issued_at' => $row['issued_at'],
            'revoked' => $row['revoked_at'] !== null,
            'signature_valid' => $signatureValid,
            'signature_verification_available' => $verificationAvailable,
            'signature_key_id' => $row['signature_key_id'],
        ];
    }
    public function revoke(int $id): void
    {
        db()->update('certificates', ['revoked_at' => Clock::nowUtc()], 'id = ? AND revoked_at IS NULL', [$id]);
    }

    private function signingMaterial(): array
    {
        if (!function_exists('sodium_crypto_sign_detached')) {
            throw new RuntimeException('The PHP Sodium extension is required to issue signed certificates.');
        }
        $keyId = (string) config('certificate.key_id', '');
        $secret = base64_decode((string) config('certificate.secret_key', ''), true);
        $keyring = config('certificate.public_keys', []);
        $trusted = is_array($keyring) ? base64_decode((string) ($keyring[$keyId] ?? ''), true) : false;
        if ($keyId === '' || !is_string($secret) || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES || !is_string($trusted) || strlen($trusted) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new RuntimeException('Certificate signing is not configured. Set the Ed25519 signing key and trusted public-key registry before issuing certificates.');
        }
        $derived = sodium_crypto_sign_publickey_from_secretkey($secret);
        if (!hash_equals($trusted, $derived)) {
            throw new RuntimeException('The certificate signing secret does not match its trusted public key.');
        }
        return ['key_id' => $keyId, 'secret' => $secret];
    }

    private function payload(string $number, string $holder, string $course, string $issuedAt): array
    {
        return [
            'credential_version' => 1,
            'issuer' => 'SmartStudyPro',
            'certificate_number' => $number,
            'recipient' => $holder,
            'course' => $course,
            'issued_at' => $issuedAt,
        ];
    }

    private function encodePayload(array $payload): string
    {
        return json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
