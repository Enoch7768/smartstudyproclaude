<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;

final class SettingsService
{
    private static ?array $cache = null;

    public const DEFAULTS = [
        'site_tagline' => ['Learn at your pace. Build real skills.', 'string', 1],
        'contact_email' => ['hello@smartstudypro.local', 'string', 1],
        'contact_phone' => ['', 'string', 1],
        'contact_address' => ['', 'string', 1],
        'currency' => ['UGX', 'string', 1],
        'ai_daily_token_limit' => ['', 'int', 0],
        'nav_main' => ['[{"label":"Courses","url":"/courses"},{"label":"Products","url":"/products"},{"label":"Learning formats","url":"/learning-formats"},{"label":"About","url":"/about"},{"label":"Contact","url":"/contact"}]', 'json', 1],
        'nav_footer' => ['[{"label":"FAQ","url":"/faq"},{"label":"Privacy policy","url":"/privacy"},{"label":"Terms and conditions","url":"/terms"},{"label":"Contact","url":"/contact"}]', 'json', 1],
    ];

    public static function flush(): void
    {
        self::$cache = null;
    }

    private static function load(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (db()->all('SELECT setting_key, setting_value, value_type FROM site_settings') as $row) {
                self::$cache[$row['setting_key']] = [$row['setting_value'], $row['value_type']];
            }
        }
        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::load();
        if (isset($all[$key])) {
            return self::cast($all[$key][0], $all[$key][1]);
        }
        if (isset(self::DEFAULTS[$key])) {
            return self::cast(self::DEFAULTS[$key][0], self::DEFAULTS[$key][1]);
        }
        return $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $type = self::DEFAULTS[$key][1] ?? 'string';
        $public = self::DEFAULTS[$key][2] ?? 0;
        $stored = $type === 'json' ? (is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) : (string) $value;
        db()->run(
            'INSERT INTO site_settings (setting_key, setting_value, value_type, is_public, updated_at) VALUES (?, ?, ?, ?, ?)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at',
            [$key, $stored, $type, $public, Clock::nowUtc()]
        );
        self::flush();
    }

    private static function cast(?string $value, string $type): mixed
    {
        return match ($type) {
            'int' => $value === null || $value === '' ? null : (int) $value,
            'bool' => $value === '1' || $value === 'true',
            'json' => json_decode((string) $value, true) ?: [],
            default => $value,
        };
    }

    public static function nav(string $key): array
    {
        $items = self::get($key, []);
        return is_array($items) ? array_values(array_filter($items, fn ($i) => isset($i['label'], $i['url']))) : [];
    }

    public static function validNavUrl(string $url): bool
    {
        return (bool) preg_match('#^(/(?!/)[A-Za-z0-9\-._~/?=&%\#]*|https://[^\s"\'<>]+)$#', $url);
    }
}
