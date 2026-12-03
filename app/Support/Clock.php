<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class Clock
{
    public static ?string $fixed = null;

    public static function nowUtc(): string
    {
        if (self::$fixed !== null) {
            return self::$fixed;
        }
        return gmdate('Y-m-d H:i:s');
    }

    public static function plusMinutes(int $minutes): string
    {
        $dt = new DateTimeImmutable(self::nowUtc(), new DateTimeZone('UTC'));
        return $dt->modify(($minutes >= 0 ? '+' : '') . $minutes . ' minutes')->format('Y-m-d H:i:s');
    }

    public static function today(): string
    {
        return substr(self::nowUtc(), 0, 10);
    }

    public static function toLocal(?string $utc, string $format = 'j M Y, H:i'): string
    {
        if ($utc === null || $utc === '') {
            return '';
        }
        try {
            $dt = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
            return $dt->setTimezone(new DateTimeZone((string) config('app.timezone', 'UTC')))->format($format);
        } catch (Throwable) {
            return $utc;
        }
    }

    public static function localToUtc(string $local): ?string
    {
        $local = trim($local);
        if ($local === '') {
            return null;
        }
        try {
            $dt = new DateTimeImmutable($local, new DateTimeZone((string) config('app.timezone', 'UTC')));
            return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    public static function utcToInput(?string $utc): string
    {
        return self::toLocal($utc, 'Y-m-d\TH:i');
    }
}
