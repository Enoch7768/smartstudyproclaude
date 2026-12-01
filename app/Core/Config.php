<?php

declare(strict_types=1);

namespace App\Core;

final class Config
{
    private static array $loaded = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        $parts = explode('.', $key);
        $file = array_shift($parts);
        if (!isset(self::$loaded[$file])) {
            $path = BASE_PATH . '/config/' . $file . '.php';
            self::$loaded[$file] = is_file($path) ? (require $path) : [];
        }
        $value = self::$loaded[$file];
        foreach ($parts as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }

    public static function flush(): void
    {
        self::$loaded = [];
    }
}
