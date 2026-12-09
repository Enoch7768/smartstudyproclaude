<?php

declare(strict_types=1);

namespace App\Support;

final class Str
{
    public static function slug(string $value, int $max = 80): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        $ascii = function_exists('iconv') ? @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
        if ($ascii !== false && $ascii !== '') {
            $value = $ascii;
        }
        $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
        $value = trim($value, '-');
        $value = substr($value, 0, $max);
        $value = trim($value, '-');
        return $value === '' ? 'item' : $value;
    }

    public static function publicId(): string
    {
        return bin2hex(random_bytes(10));
    }

    public static function token(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function excerpt(string $text, int $length = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $length - 1)) . '…';
    }

    public static function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $out === '' ? '?' : $out;
    }

    public static function maskName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if (count($parts) < 2) {
            return ($parts[0] ?? '') === '' ? 'Student' : mb_substr($parts[0], 0, 1) . '.';
        }
        return $parts[0] . ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.';
    }

    public static function hue(string|int $seed): int
    {
        return abs(crc32((string) $seed)) % 360;
    }
}
