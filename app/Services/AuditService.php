<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Support\Clock;

final class AuditService
{
    public static function admin(string $action, string $entityType, ?int $entityId, mixed $before = null, mixed $after = null): void
    {
        $actor = auth()->id();
        if ($actor === null) {
            return;
        }
        db()->insert('admin_audit_logs', [
            'actor_user_id' => $actor,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => $before === null ? null : json_encode(Logger::redact((array) $before), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'after_json' => $after === null ? null : json_encode(Logger::redact((array) $after), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => Clock::nowUtc(),
        ]);
    }

    public static function activity(string $event, ?string $entityType = null, ?int $entityId = null, array $meta = [], ?int $userId = null): void
    {
        $ip = app()->has('request') ? app('request')->ip() : '';
        db()->insert('activity_logs', [
            'user_id' => $userId ?? auth()->id(),
            'event_type' => $event,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'metadata_json' => $meta ? json_encode(Logger::redact($meta), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'ip_hash' => $ip === '' ? null : substr(hash('sha256', $ip . '|' . config('app.url')), 0, 32),
            'created_at' => Clock::nowUtc(),
        ]);
    }
}
