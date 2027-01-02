<?php

declare(strict_types=1);

namespace App\Services;

final class Mp4FastStart
{
    public function rewrite(string $source): ?string
    {
        $size = (int) @filesize($source);
        $in = @fopen($source, 'rb');
        if (!$in) {
            return null;
        }
        try {
            $mdat = null;
            $moov = null;
            $offset = 0;
            while ($offset + 8 <= $size) {
                fseek($in, $offset);
                $head = (string) fread($in, 16);
                $length = unpack('N', $head)[1];
                $type = substr($head, 4, 4);
                if ($length === 1 && strlen($head) === 16) {
                    $length = unpack('J', substr($head, 8))[1];
                } elseif ($length === 0) {
                    $length = $size - $offset;
                }
                if ($length < 8 || $offset + $length > $size || $type === 'moof') {
                    return null;
                }
                if ($type === 'mdat') {
                    $mdat ??= $offset;
                }
                if ($type === 'moov') {
                    $moov = [$offset, $length];
                }
                $offset += $length;
            }
            if ($mdat === null || $moov === null || $moov[0] < $mdat || $moov[1] > 67108864) {
                return null;
            }
            fseek($in, $moov[0]);
            $atom = (string) stream_get_contents($in, $moov[1]);
            if (unpack('N', $atom)[1] !== $moov[1] || !$this->shift($atom, 8, $moov[1], $moov[1], $mdat, $moov[0])) {
                return null;
            }
            $target = tempnam(sys_get_temp_dir(), 'sspfs');
            $out = $target ? fopen($target, 'wb') : false;
            if (!$out) {
                return null;
            }
            rewind($in);
            $copied = stream_copy_to_stream($in, $out, $mdat);
            $copied += fwrite($out, $atom);
            fseek($in, $mdat);
            $copied += stream_copy_to_stream($in, $out, $moov[0] - $mdat);
            fseek($in, $moov[0] + $moov[1]);
            $copied += stream_copy_to_stream($in, $out);
            fclose($out);
            if ($copied !== $size) {
                @unlink($target);
                return null;
            }
            return $target;
        } finally {
            fclose($in);
        }
    }

    private function shift(string &$atom, int $from, int $to, int $delta, int $low, int $high): bool
    {
        while ($from + 8 <= $to) {
            $length = unpack('N', substr($atom, $from, 4))[1];
            $type = substr($atom, $from + 4, 4);
            if ($length < 8 || $from + $length > $to || $type === 'cmov') {
                return false;
            }
            if (in_array($type, ['trak', 'mdia', 'minf', 'stbl'], true)) {
                if (!$this->shift($atom, $from + 8, $from + $length, $delta, $low, $high)) {
                    return false;
                }
            } elseif ($type === 'stco' || $type === 'co64') {
                $width = $type === 'stco' ? 4 : 8;
                $format = $type === 'stco' ? 'N' : 'J';
                $count = unpack('N', substr($atom, $from + 12, 4))[1];
                if (16 + $count * $width > $length) {
                    return false;
                }
                for ($i = 0, $at = $from + 16; $i < $count; $i++, $at += $width) {
                    $value = unpack($format, substr($atom, $at, $width))[1];
                    if ($value >= $low && $value < $high) {
                        $value += $delta;
                        if ($width === 4 && $value > 4294967295) {
                            return false;
                        }
                        $packed = pack($format, $value);
                        for ($b = 0; $b < $width; $b++) {
                            $atom[$at + $b] = $packed[$b];
                        }
                    }
                }
            }
            $from += $length;
        }
        return true;
    }
}
