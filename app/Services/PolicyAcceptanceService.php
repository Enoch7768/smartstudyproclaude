<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Support\Clock;

final class PolicyAcceptanceService
{
    public const TERMS_VERSION = '2026-12-10.1';
    public const PRIVACY_NOTICE_VERSION = '2026-12-10.1';

    public static function record(Database $db, int $userId, string $source = 'registration'): void
    {
        $now = Clock::nowUtc();
        foreach ([
            ['terms', self::TERMS_VERSION],
            ['privacy_notice', self::PRIVACY_NOTICE_VERSION],
        ] as [$type, $version]) {
            $db->run(
                'INSERT OR IGNORE INTO user_policy_acceptances (user_id, policy_type, policy_version, accepted_at, source) VALUES (?, ?, ?, ?, ?)',
                [$userId, $type, $version, $now, $source]
            );
        }
    }

    public static function recordForUser(int $userId, string $source = 'registration'): void
    {
        self::record(db(), $userId, $source);
    }
}
