<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    private const EXPONENTS = ['UGX' => 0, 'KES' => 2, 'TZS' => 2, 'USD' => 2, 'EUR' => 2, 'GBP' => 2];
    private const SYMBOLS = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'];

    public static function exponent(string $currency): int
    {
        return self::EXPONENTS[strtoupper($currency)] ?? 2;
    }

    public static function supported(): array
    {
        return array_keys(self::EXPONENTS);
    }

    public static function format(int $minor, string $currency): string
    {
        $currency = strtoupper($currency);
        $exp = self::exponent($currency);
        $number = number_format($minor / (10 ** $exp), $exp, '.', ',');
        $symbol = self::SYMBOLS[$currency] ?? null;
        return $symbol !== null ? $symbol . $number : $currency . ' ' . $number;
    }

    public static function toMinor(string|int|float $amount, string $currency): int
    {
        $exp = self::exponent($currency);
        $clean = preg_replace('/[^0-9.\-]/', '', str_replace(',', '', (string) $amount)) ?? '0';
        if ($clean === '' || $clean === '-' || $clean === '.') {
            return 0;
        }
        return (int) round(((float) $clean) * (10 ** $exp));
    }

    public static function toDecimal(int $minor, string $currency): string
    {
        $exp = self::exponent($currency);
        return number_format($minor / (10 ** $exp), $exp, '.', '');
    }

    public static function toInput(?int $minor, string $currency): string
    {
        return $minor === null ? '' : self::toDecimal($minor, $currency);
    }
}
