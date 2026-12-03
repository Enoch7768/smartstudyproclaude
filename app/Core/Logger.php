<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    private const SENSITIVE = '/pass|token|secret|key|authorization|cookie|session|card|csrf|signature|credential/i';

    public static function info(string $category, string $message, array $context = []): void
    {
        self::log('info', $category, $message, $context);
    }

    public static function warning(string $category, string $message, array $context = []): void
    {
        self::log('warning', $category, $message, $context);
    }

    public static function error(string $category, string $message, array $context = [], ?string $reference = null): void
    {
        self::log('error', $category, $message, $context, $reference);
    }

    public static function log(string $level, string $category, string $message, array $context = [], ?string $reference = null): void
    {
        $context = self::redact($context);
        $message = self::redactString($message);
        $line = json_encode([
            'ts' => gmdate('c'),
            'level' => $level,
            'category' => $category,
            'message' => $message,
            'ref' => $reference,
            'context' => $context,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        try {
            $dir = (string) config('storage.path') . '/logs';
            if (!is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            file_put_contents($dir . '/app-' . gmdate('Y-m-d') . '.log', $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (Throwable) {
        }
        if (in_array($level, ['warning', 'error', 'critical'], true)) {
            try {
                if (Application::instance()->has('db')) {
                    db()->insert('system_logs', [
                        'level' => $level,
                        'category' => $category,
                        'message' => mb_substr($message, 0, 1000),
                        'support_reference' => $reference,
                        'context_json' => json_encode($context, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
                        'created_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                }
            } catch (Throwable) {
            }
        }
    }

    public static function redact(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE, $key)) {
                $out[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $out[$key] = self::redact($value);
            } elseif (is_string($value)) {
                $out[$key] = self::redactString($value);
            } else {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    public static function redactString(string $value): string
    {
        $value = preg_replace('/(Bearer\s+)[A-Za-z0-9._\-]+/i', '$1[redacted]', $value) ?? $value;
        $value = preg_replace('/(api[_-]?key|secret|token|password)(["\']?\s*[:=]\s*["\']?)[^\s"\',&]+/i', '$1$2[redacted]', $value) ?? $value;
        $base = defined('BASE_PATH') ? BASE_PATH : null;
        if ($base) {
            $value = str_replace($base, '[app]', $value);
        }
        return $value;
    }
}
