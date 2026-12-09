<?php

declare(strict_types=1);

namespace App\Core;

final class Env
{
    private static array $file = [];
    private static array $overrides = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
                $decoded = json_decode($value, true);
                $value = json_last_error() === JSON_ERROR_NONE && is_string($decoded) ? $decoded : substr($value, 1, -1);
            } elseif (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'") {
                $value = substr($value, 1, -1);
            } else {
                $hash = strpos($value, ' #');
                if ($hash !== false) {
                    $value = rtrim(substr($value, 0, $hash));
                }
            }
            self::$file[$key] = $value;
        }
    }

    public static function set(string $key, ?string $value): void
    {
        self::$overrides[$key] = $value;
    }

    public static function reset(): void
    {
        self::$file = [];
        self::$overrides = [];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$overrides)) {
            return self::cast(self::$overrides[$key]);
        }
        $os = getenv($key);
        if ($os !== false) {
            return self::cast($os);
        }
        if (array_key_exists($key, self::$file)) {
            return self::cast(self::$file[$key]);
        }
        return $default;
    }

    private static function cast(?string $value): mixed
    {
        if ($value === null) {
            return null;
        }
        return match (strtolower($value)) {
            'true' => true,
            'false' => false,
            'null' => null,
            default => $value,
        };
    }
}
