<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;
use App\Support\Str;
use RuntimeException;

final class SupportDeskService
{
    public const STATUSES = ['submitted', 'needs_information', 'quoted', 'awaiting_payment', 'in_progress', 'ready_for_review', 'completed', 'closed'];
    public const CATEGORIES = ['homework_help', 'science_project', 'academic_guidance'];
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];
    public const TRANSITIONS = [
        'submitted' => ['needs_information', 'quoted', 'in_progress', 'closed'],
        'needs_information' => ['submitted', 'quoted', 'closed'],
        'quoted' => ['submitted', 'awaiting_payment', 'closed'],
        'awaiting_payment' => ['submitted', 'in_progress'],
        'in_progress' => ['needs_information', 'ready_for_review', 'completed', 'closed'],
        'ready_for_review' => ['needs_information', 'in_progress', 'completed', 'closed'],
        'completed' => ['closed'],
        'closed' => ['submitted'],
    ];

    public const ADMIN_TRANSITIONS = [
        'submitted' => ['needs_information', 'in_progress', 'closed'],
        'needs_information' => ['submitted', 'closed'],
        'quoted' => ['submitted', 'closed'],
        'awaiting_payment' => [],
        'in_progress' => ['needs_information', 'ready_for_review', 'completed', 'closed'],
        'ready_for_review' => ['needs_information', 'in_progress', 'completed', 'closed'],
        'completed' => ['closed'],
        'closed' => ['submitted'],
    ];

    public static function allowedTransitions(string $status): array
    {
        return self::ADMIN_TRANSITIONS[$status] ?? [];
    }

    public static function assertTransition(string $from, string $to): void
    {
        if ($from === $to) {
            return;
        }
        if (!in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            throw new RuntimeException('Support requests cannot move from ' . str_replace('_', ' ', $from) . ' to ' . str_replace('_', ' ', $to) . '. Reopen closed requests explicitly before resuming work.');
        }
    }

    public function studentRequests(int $userId): array
    {
        return db()->all(
            "SELECT r.*,
                (SELECT COUNT(*) FROM support_messages m WHERE m.request_id = r.id AND m.visibility = 'student') AS message_count,
                (SELECT MAX(created_at) FROM support_messages m WHERE m.request_id = r.id AND m.visibility = 'student') AS last_message_at,
                (SELECT COUNT(*) FROM support_quotes q WHERE q.request_id = r.id AND q.status = 'sent') AS open_quotes
             FROM support_requests r WHERE r.user_id = ? ORDER BY r.updated_at DESC, r.id DESC",
            [$userId]
        );
    }

    public function adminRequests(string $status = '', string $query = '', string $priority = ''): array
    {
        $where = [];
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'r.status = ?';
            $params[] = $status;
        }
        if (in_array($priority, self::PRIORITIES, true)) {
            $where[] = 'r.priority = ?';
            $params[] = $priority;
        }
        if ($query !== '') {
            $where[] = "(r.public_id LIKE ? ESCAPE '\\' OR r.title LIKE ? ESCAPE '\\' OR r.subject_area LIKE ? ESCAPE '\\' OR u.name LIKE ? ESCAPE '\\' OR u.email LIKE ?)";
            $needle = '%' . addcslashes($query, '%_\\') . '%';
            array_push($params, $needle, $needle, $needle, $needle, $needle);
        }
        return db()->all(
            "SELECT r.*, u.name AS student_name, u.email AS student_email,
                (SELECT COUNT(*) FROM support_messages m WHERE m.request_id = r.id AND m.visibility = 'student') AS message_count
             FROM support_requests r JOIN users u ON u.id = r.user_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY CASE r.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END, r.updated_at DESC LIMIT 250",
            $params
        );
    }

    public function findForStudent(string $publicId, int $userId): ?array
    {
        return db()->one('SELECT * FROM support_requests WHERE public_id = ? AND user_id = ?', [$publicId, $userId]);
    }

    public function findForAdmin(string $publicId): ?array
    {
        return db()->one(
            'SELECT r.*, u.name AS student_name, u.email AS student_email, u.phone AS student_phone
             FROM support_requests r JOIN users u ON u.id = r.user_id WHERE r.public_id = ?',
            [$publicId]
        );
    }

    public function messages(int $requestId, bool $includeInternal = false): array
    {
        return db()->all(
            'SELECT m.*, COALESCE(u.name, CASE m.sender_role WHEN \'admin\' THEN \'SmartStudyPro team\' ELSE \'Account unavailable\' END) AS sender_name
             FROM support_messages m LEFT JOIN users u ON u.id = m.sender_user_id
             WHERE m.request_id = ?' . ($includeInternal ? '' : " AND m.visibility = 'student'") . ' ORDER BY m.id',
            [$requestId]
        );
    }

    public function history(int $requestId, bool $includeNotes = false): array
    {
        return db()->all(
            'SELECT h.id, h.request_id, h.actor_user_id, h.from_status, h.to_status, ' . ($includeNotes ? 'h.note' : 'NULL AS note') . ', h.created_at, COALESCE(u.name, \'System\') AS actor_name
             FROM support_status_history h LEFT JOIN users u ON u.id = h.actor_user_id
             WHERE h.request_id = ? ORDER BY h.id',
            [$requestId]
        );
    }

    public function attachments(int $requestId, bool $includeInternal = false): array
    {
        return db()->all(
            'SELECT a.*, m.public_id AS media_public_id, m.original_name, m.mime_type, m.extension, m.size_bytes
             FROM support_attachments a JOIN media_files m ON m.id = a.media_file_id
             WHERE a.request_id = ?' . ($includeInternal ? '' : ' AND a.visible_to_student = 1') . ' ORDER BY a.id',
            [$requestId]
        );
    }

    public function attachmentForStudent(string $publicId, int $attachmentId, int $userId): ?array
    {
        return db()->one(
            "SELECT a.*, m.*, r.id AS support_request_id FROM support_attachments a
             JOIN support_requests r ON r.id = a.request_id
             JOIN media_files m ON m.id = a.media_file_id
             WHERE r.public_id = ? AND r.user_id = ? AND a.id = ? AND a.visible_to_student = 1 AND m.visibility = 'private'",
            [$publicId, $userId, $attachmentId]
        );
    }

    public function attachmentForAdmin(string $publicId, int $attachmentId): ?array
    {
        return db()->one(
            "SELECT a.*, m.*, r.id AS support_request_id FROM support_attachments a
             JOIN support_requests r ON r.id = a.request_id
             JOIN media_files m ON m.id = a.media_file_id
             WHERE r.public_id = ? AND a.id = ? AND m.visibility = 'private'",
            [$publicId, $attachmentId]
        );
    }

    public function quotes(int $requestId): array
    {
        return db()->all('SELECT q.*, o.public_id AS order_public_id, o.order_number FROM support_quotes q LEFT JOIN orders o ON o.id = q.order_id WHERE q.request_id = ? ORDER BY q.id DESC', [$requestId]);
    }

    public function createRequest(int $userId, array $data, array $mediaIds = []): array
    {
        if (!in_array($data['category'] ?? '', self::CATEGORIES, true)) {
            throw new RuntimeException('Choose a valid support type.');
        }
        return db()->transaction(function (Database $db) use ($userId, $data, $mediaIds): array {
            if (!$db->value("SELECT 1 FROM users WHERE id = ? AND role = 'student' AND status = 'active'", [$userId])) {
                throw new RuntimeException('Only an active student account can open a support request.');
            }
            $now = Clock::nowUtc();
            $id = $db->insert('support_requests', [
                'public_id' => Str::publicId(),
                'user_id' => $userId,
                'category' => $data['category'],
                'subject_area' => $data['subject_area'],
                'academic_level' => $data['academic_level'],
                'title' => $data['title'],
                'description' => $data['description'],
                'deadline_at' => $data['deadline_at'] ?: null,
                'status' => 'submitted',
                'priority' => 'normal',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $request = $db->one('SELECT * FROM support_requests WHERE id = ?', [$id]);
            $db->insert('support_status_history', [
                'request_id' => $id, 'actor_user_id' => $userId, 'from_status' => null,
                'to_status' => 'submitted', 'note' => 'Request submitted', 'created_at' => $now,
            ]);
            $this->attachMedia($db, $id, null, $userId, $mediaIds, true);
            $adminIds = $db->all("SELECT id FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id");
            $notifications = new NotificationService();
            foreach ($adminIds as $admin) {
                $notifications->notify((int) $admin['id'], 'support', 'New academic support request', $data['title'], '/admin/support/' . $request['public_id'], true, 'support:' . $id . ':created:admin:' . (int) $admin['id']);
            }
            AuditService::activity('support.request_created', 'support_request', $id, ['category' => $data['category']], $userId);
            return $request;
        });
    }

    public function reply(int $requestId, int $actorId, string $role, string $body, array $mediaIds = [], bool $internal = false): void
    {
        if (!in_array($role, ['student', 'admin'], true) || ($internal && $role !== 'admin')) {
            throw new RuntimeException('This message cannot be sent.');
        }
        $body = trim($body);
        if ($body === '' && !$mediaIds) {
            throw new RuntimeException('Write a message or attach a file.');
        }
        if (mb_strlen($body) > 5000) {
            throw new RuntimeException('Messages must be 5,000 characters or fewer.');
        }
        db()->transaction(function (Database $db) use ($requestId, $actorId, $role, $body, $mediaIds, $internal): void {
            $request = $db->one('SELECT * FROM support_requests WHERE id = ?', [$requestId]);
            if (!$request || $request['status'] === 'closed') {
                throw new RuntimeException('This request is closed.');
            }
            if (($role === 'student' && (int) $request['user_id'] !== $actorId)
                || ($role === 'admin' && !$db->value("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND status = 'active'", [$actorId]))) {
                throw new RuntimeException('You cannot reply to this request.');
            }
            $now = Clock::nowUtc();
            $messageId = $db->insert('support_messages', [
                'request_id' => $requestId,
                'sender_user_id' => $actorId,
                'sender_role' => $role,
                'visibility' => $internal ? 'internal' : 'student',
                'body' => $body,
                'created_at' => $now,
            ]);
            $this->attachMedia($db, $requestId, $messageId, $actorId, $mediaIds, !$internal);
            if ($role === 'student' && $request['status'] === 'needs_information') {
                $this->changeStatusWithin($db, $request, 'submitted', $actorId, 'Student replied with requested information');
            } else {
                $db->update('support_requests', ['updated_at' => $now], 'id = ?', [$requestId]);
            }
            if (!$internal) {
                if ($role === 'student') {
                    $adminIds = $db->all("SELECT id FROM users WHERE role = 'admin' AND status = 'active' ORDER BY id");
                    $notifications = new NotificationService();
                    foreach ($adminIds as $admin) {
                        $notifications->notify((int) $admin['id'], 'support', 'Student replied to a request', $request['title'], '/admin/support/' . $request['public_id'], true, 'support-message:' . $messageId . ':admin:' . (int) $admin['id']);
                    }
                } else {
                    (new NotificationService())->notify((int) $request['user_id'], 'support', 'A reply from SmartStudyPro', $request['title'], '/dashboard/support/' . $request['public_id'], true, 'support-message:' . $messageId);
                }
            }
            AuditService::activity('support.message_sent', 'support_request', $requestId, ['visibility' => $internal ? 'internal' : 'student', 'sender_role' => $role], $actorId);
        });
    }

    public function setStatus(string $publicId, int $actorId, string $status, string $note = ''): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new RuntimeException('Choose a valid status.');
        }
        db()->transaction(function (Database $db) use ($publicId, $actorId, $status, $note): void {
            if (!$db->value("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND status = 'active'", [$actorId])) {
                throw new RuntimeException('Administrator access is required.');
            }
            $request = $db->one('SELECT * FROM support_requests WHERE public_id = ?', [$publicId]);
            if (!$request) {
                throw new RuntimeException('Support request not found.');
            }
            if ($request['status'] === $status) {
                return;
            }
            if (!in_array($status, self::allowedTransitions((string) $request['status']), true)) {
                throw new RuntimeException('This status change must follow the request workflow. Complete the quote or payment action before changing this status.');
            }
            $this->changeStatusWithin($db, $request, $status, $actorId, $note);
            (new NotificationService())->notify((int) $request['user_id'], 'support', 'Your support request was updated', $note !== '' ? $note : str_replace('_', ' ', ucfirst($status)), '/dashboard/support/' . $publicId, true, 'support-status:' . $request['id'] . ':' . $status . ':' . Clock::nowUtc());
            AuditService::admin('support.status', 'support_request', (int) $request['id'], ['status' => $request['status']], ['status' => $status, 'note' => $note]);
        });
    }

    public function setPriority(string $publicId, int $actorId, string $priority): void
    {
        if (!in_array($priority, self::PRIORITIES, true)) {
            throw new RuntimeException('Choose a valid priority.');
        }
        if (!db()->value("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND status = 'active'", [$actorId])) {
            throw new RuntimeException('Administrator access is required.');
        }
        $request = db()->one('SELECT * FROM support_requests WHERE public_id = ?', [$publicId]);
        if (!$request) {
            throw new RuntimeException('Support request not found.');
        }
        db()->update('support_requests', ['priority' => $priority, 'updated_at' => Clock::nowUtc()], 'id = ?', [$request['id']]);
        AuditService::admin('support.priority', 'support_request', (int) $request['id'], ['priority' => $request['priority']], ['priority' => $priority]);
    }

    public function createQuote(string $publicId, int $adminId, int $amountMinor, string $currency, string $description, ?string $expiresAt = null): int
    {
        if ($amountMinor < 1 || !preg_match('/^[A-Z]{3}$/', strtoupper($currency)) || trim($description) === '' || mb_strlen($description) > 1000 || ($expiresAt !== null && $expiresAt <= Clock::nowUtc())) {
            throw new RuntimeException('Enter a valid quote amount, currency and description.');
        }
        return db()->transaction(function (Database $db) use ($publicId, $adminId, $amountMinor, $currency, $description, $expiresAt): int {
            if (!$db->value("SELECT 1 FROM users WHERE id = ? AND role = 'admin' AND status = 'active'", [$adminId])) {
                throw new RuntimeException('Administrator access is required.');
            }
            $request = $db->one('SELECT * FROM support_requests WHERE public_id = ?', [$publicId]);
            if (!$request || !in_array($request['status'], ['submitted', 'needs_information', 'quoted'], true)) {
                throw new RuntimeException('This request cannot receive a quote in its current status.');
            }
            $now = Clock::nowUtc();
            $db->run("UPDATE support_quotes SET status = 'expired', updated_at = ? WHERE request_id = ? AND status = 'sent' AND expires_at IS NOT NULL AND expires_at <= ?", [$now, $request['id'], $now]);
            if ($db->value("SELECT 1 FROM support_quotes WHERE request_id = ? AND status = 'sent'", [$request['id']])) {
                throw new RuntimeException('There is already an open quote for this request.');
            }
            $quoteId = $db->insert('support_quotes', [
                'request_id' => $request['id'], 'created_by' => $adminId, 'amount_minor' => $amountMinor,
                'currency' => strtoupper($currency), 'description' => trim($description), 'status' => 'sent',
                'expires_at' => $expiresAt, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($request['status'] !== 'quoted') {
                $this->changeStatusWithin($db, $request, 'quoted', $adminId, 'A quote was sent to the student');
            }
            (new NotificationService())->notify((int) $request['user_id'], 'support', 'Your support quote is ready', $request['title'], '/dashboard/support/' . $publicId, true, 'support-quote:' . $quoteId);
            AuditService::admin('support.quote_sent', 'support_quote', $quoteId, null, ['amount_minor' => $amountMinor, 'currency' => strtoupper($currency)]);
            return $quoteId;
        });
    }

    public function decideQuote(string $publicId, int $quoteId, int $userId, string $decision): ?array
    {
        if (!in_array($decision, ['accept', 'decline'], true)) {
            throw new RuntimeException('Choose accept or decline.');
        }
        $result = db()->transaction(function (Database $db) use ($publicId, $quoteId, $userId, $decision): ?array {
            $request = $db->one('SELECT * FROM support_requests WHERE public_id = ? AND user_id = ?', [$publicId, $userId]);
            $quote = $request ? $db->one("SELECT * FROM support_quotes WHERE id = ? AND request_id = ? AND status = 'sent'", [$quoteId, $request['id']]) : null;
            if (!$request || !$quote) {
                throw new RuntimeException('This quote is no longer available.');
            }
            if ($quote['expires_at'] && $quote['expires_at'] <= Clock::nowUtc()) {
                $db->update('support_quotes', ['status' => 'expired', 'updated_at' => Clock::nowUtc()], 'id = ?', [$quoteId]);
                return ['_expired' => true];
            }
            if ($decision === 'decline') {
                $db->update('support_quotes', ['status' => 'declined', 'updated_at' => Clock::nowUtc()], 'id = ?', [$quoteId]);
                $this->changeStatusWithin($db, $request, 'submitted', $userId, 'Student declined the quote');
                AuditService::activity('support.quote_declined', 'support_quote', $quoteId, [], $userId);
                $adminId = $db->value("SELECT id FROM users WHERE role = 'admin' AND status = 'active' LIMIT 1");
                if ($adminId) {
                    (new NotificationService())->notify((int) $adminId, 'support', 'Student declined a quote', $request['title'], '/admin/support/' . $publicId, true, 'support-quote-declined:' . $quoteId);
                }
                return null;
            }
            $order = (new OrderService())->createFromSupportQuote($quoteId, $userId);
            AuditService::activity('support.quote_accepted', 'support_quote', $quoteId, ['order' => $order['order_number']], $userId);
            return $order;
        });
        if (!empty($result['_expired'])) {
            throw new RuntimeException('This quote has expired. Send us a message if you would like a new quote.');
        }
        return $result;
    }

    public function markQuotePaid(Database $db, int $quoteId): void
    {
        $quote = $db->one('SELECT * FROM support_quotes WHERE id = ?', [$quoteId]);
        if (!$quote || $quote['status'] === 'paid') {
            return;
        }
        $db->update('support_quotes', ['status' => 'paid', 'updated_at' => Clock::nowUtc()], 'id = ?', [$quoteId]);
        $request = $db->one('SELECT * FROM support_requests WHERE id = ?', [$quote['request_id']]);
        if ($request && $request['status'] === 'awaiting_payment') {
            $this->changeStatusWithin($db, $request, 'in_progress', null, 'Payment confirmed; work can begin');
        }
    }

    private function changeStatusWithin(Database $db, array $request, string $status, ?int $actorId, string $note): void
    {
        self::assertTransition((string) $request['status'], $status);
        $now = Clock::nowUtc();
        if ($status === 'closed' || ($request['status'] === 'quoted' && $status === 'submitted')) {
            $db->run("UPDATE support_quotes SET status = 'cancelled', updated_at = ? WHERE request_id = ? AND status = 'sent'", [$now, $request['id']]);
        }
        $db->update('support_requests', [
            'status' => $status,
            'updated_at' => $now,
            'closed_at' => $status === 'closed' ? $now : null,
        ], 'id = ?', [$request['id']]);
        $db->insert('support_status_history', [
            'request_id' => $request['id'], 'actor_user_id' => $actorId,
            'from_status' => $request['status'], 'to_status' => $status,
            'note' => $note !== '' ? mb_substr($note, 0, 500) : null, 'created_at' => $now,
        ]);
    }

    private function attachMedia(Database $db, int $requestId, ?int $messageId, int $userId, array $mediaIds, bool $visible): void
    {
        foreach (array_values(array_unique(array_map('intval', $mediaIds))) as $mediaId) {
            $media = $db->one("SELECT id FROM media_files WHERE id = ? AND uploaded_by = ? AND visibility = 'private' AND media_category IN ('documents','images')", [$mediaId, $userId]);
            if (!$media) {
                throw new RuntimeException('One of the attached files is unavailable.');
            }
            $db->insert('support_attachments', [
                'request_id' => $requestId, 'message_id' => $messageId, 'media_file_id' => $mediaId,
                'uploaded_by' => $userId, 'visible_to_student' => $visible ? 1 : 0, 'created_at' => Clock::nowUtc(),
            ]);
        }
    }
}
