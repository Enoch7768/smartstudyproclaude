<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class QrCodeService
{
    private const VERSION = 7;
    private const SIZE = 45;
    private const DATA_CODEWORDS = 156;
    private const ECC_CODEWORDS = 20;

    public function dataUri(string $value): string
    {
        $bytes = array_values(unpack('C*', $value) ?: []);
        if (count($bytes) > 154) {
            throw new RuntimeException('The authenticator account label is too long to encode safely.');
        }
        $bits = [];
        $this->appendBits($bits, 4, 4);
        $this->appendBits($bits, count($bytes), 8);
        foreach ($bytes as $byte) {
            $this->appendBits($bits, $byte, 8);
        }
        $capacity = self::DATA_CODEWORDS * 8;
        $this->appendBits($bits, 0, min(4, $capacity - count($bits)));
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        $data = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $data[] = $byte;
        }
        for ($pad = 0; count($data) < self::DATA_CODEWORDS; $pad++) {
            $data[] = $pad % 2 === 0 ? 0xEC : 0x11;
        }
        $codewords = $this->addErrorCorrection($data);
        $matrix = $this->buildMatrix($codewords);
        return 'data:image/svg+xml;base64,' . base64_encode($this->svg($matrix));
    }

    private function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    private function addErrorCorrection(array $data): array
    {
        $divisor = $this->rsDivisor(self::ECC_CODEWORDS);
        $blocks = [array_slice($data, 0, 78), array_slice($data, 78, 78)];
        $ecc = array_map(fn(array $block): array => $this->rsRemainder($block, $divisor), $blocks);
        $result = [];
        for ($i = 0; $i < 78; $i++) {
            foreach ($blocks as $block) {
                $result[] = $block[$i];
            }
        }
        for ($i = 0; $i < self::ECC_CODEWORDS; $i++) {
            foreach ($ecc as $block) {
                $result[] = $block[$i];
            }
        }
        return $result;
    }

    private function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = $this->gfMultiply($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = $this->gfMultiply($root, 2);
        }
        return $result;
    }

    private function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ $result[0];
            array_shift($result);
            $result[] = 0;
            foreach ($result as $i => $value) {
                $result[$i] = $value ^ $this->gfMultiply($divisor[$i], $factor);
            }
        }
        return $result;
    }

    private function gfMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    }

    private function buildMatrix(array $codewords): array
    {
        $size = self::SIZE;
        $matrix = array_fill(0, $size, array_fill(0, $size, null));
        $function = array_fill(0, $size, array_fill(0, $size, false));
        $set = static function (int $x, int $y, bool $dark) use (&$matrix, &$function, $size): void {
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                $matrix[$y][$x] = $dark;
                $function[$y][$x] = true;
            }
        };
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $distance = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $distance !== 2 && $distance !== 4);
                }
            }
        }
        foreach ([6, 22, 38] as $cy) {
            foreach ([6, 22, 38] as $cx) {
                if (($cx === 6 && $cy === 6) || ($cx === 6 && $cy === 38) || ($cx === 38 && $cy === 6)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        for ($i = 8; $i < $size - 8; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        $versionBits = (self::VERSION << 12) | $this->bchRemainder(self::VERSION << 12, 0x1F25);
        for ($i = 0; $i < 18; $i++) {
            $bit = (($versionBits >> $i) & 1) !== 0;
            $a = $size - 11 + ($i % 3);
            $b = intdiv($i, 3);
            $set($a, $b, $bit);
            $set($b, $a, $bit);
        }
        $this->drawFormat($matrix, $function, 0);
        $bitIndex = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right--;
            }
            for ($vertical = 0; $vertical < $size; $vertical++) {
                $upward = (($right + 1) & 2) === 0;
                $y = $upward ? $size - 1 - $vertical : $vertical;
                for ($offset = 0; $offset < 2; $offset++) {
                    $x = $right - $offset;
                    if ($function[$y][$x]) {
                        continue;
                    }
                    $byte = $codewords[intdiv($bitIndex, 8)] ?? 0;
                    $dark = (($byte >> (7 - ($bitIndex % 8))) & 1) !== 0;
                    if ($this->mask(0, $x, $y)) {
                        $dark = !$dark;
                    }
                    $matrix[$y][$x] = $dark;
                    $bitIndex++;
                }
            }
        }
        return $matrix;
    }

    private function drawFormat(array &$matrix, array &$function, int $mask): void
    {
        $size = self::SIZE;
        $data = (1 << 3) | $mask;
        $bits = (($data << 10) | $this->bchRemainder($data << 10, 0x537)) ^ 0x5412;
        $set = static function (int $x, int $y, bool $dark) use (&$matrix, &$function, $size): void {
            $matrix[$y][$x] = $dark;
            $function[$y][$x] = true;
        };
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, (($bits >> $i) & 1) !== 0);
        }
        $set(8, 7, (($bits >> 6) & 1) !== 0);
        $set(8, 8, (($bits >> 7) & 1) !== 0);
        $set(7, 8, (($bits >> 8) & 1) !== 0);
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, (($bits >> $i) & 1) !== 0);
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, (($bits >> $i) & 1) !== 0);
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, (($bits >> $i) & 1) !== 0);
        }
        $set(8, $size - 8, true);
    }

    private function bchRemainder(int $value, int $polynomial): int
    {
        $degree = 31 - $this->leadingZeros($polynomial);
        while ($value !== 0 && (31 - $this->leadingZeros($value)) >= $degree) {
            $shift = (31 - $this->leadingZeros($value)) - $degree;
            $value ^= $polynomial << $shift;
        }
        return $value;
    }

    private function leadingZeros(int $value): int
    {
        if ($value === 0) {
            return 32;
        }
        $count = 0;
        for ($bit = 31; $bit >= 0 && (($value >> $bit) & 1) === 0; $bit--) {
            $count++;
        }
        return $count;
    }

    private function mask(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2 === 0,
            1 => $y % 2 === 0,
            2 => $x % 3 === 0,
            3 => ($x + $y) % 3 === 0,
            4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
            5 => (($x * $y) % 2) + (($x * $y) % 3) === 0,
            6 => ((($x * $y) % 2) + (($x * $y) % 3)) % 2 === 0,
            default => ((($x + $y) % 2) + (($x * $y) % 3)) % 2 === 0,
        };
    }

    private function svg(array $matrix): string
    {
        $size = count($matrix);
        $quiet = 4;
        $view = $size + ($quiet * 2);
        $paths = [];
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $paths[] = 'M' . ($x + $quiet) . ' ' . ($y + $quiet) . 'h1v1h-1z';
                }
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $view . ' ' . $view . '" role="img" aria-label="Authenticator setup QR code" shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/><path d="' . implode('', $paths) . '" fill="#111"/></svg>';
    }
}
