<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\InvalidArgumentException;

final class Response
{
    public ?string $filePath = null;
    public ?array $range = null;

    public function __construct(public string $body = '', public int $status = 200, public array $headers = [])
    {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function text(string $body, int $status = 200, string $type = 'text/plain'): self
    {
        return new self($body, $status, ['Content-Type' => $type . '; charset=UTF-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public static function redirect(string $to, int $status = 302): self
    {
        self::assertNoControlBytes('The redirect target', $to);
        return new self('', $status, ['Location' => $to]);
    }

    private static function assertNoControlBytes(string $context, string ...$values): void
    {
        foreach ($values as $value) {
            if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
                throw new InvalidArgumentException($context . ' must not contain newline or control characters.');
            }
        }
    }

    public static function file(string $path, string $name, string $mime, bool $inline, ?Request $request = null): self
    {
        $size = (int) filesize($path);
        $response = new self('', 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . self::safeName($name) . '"',
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->filePath = $path;
        $start = 0;
        $end = $size - 1;
        $rangeHeader = $request?->header('Range');
        if ($rangeHeader && preg_match('/^bytes=(\d*)-(\d*)$/', trim($rangeHeader), $m) && $size > 0) {
            if ($m[1] === '' && $m[2] !== '') {
                $start = max(0, $size - (int) $m[2]);
            } elseif ($m[1] !== '') {
                $start = (int) $m[1];
                $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : $size - 1;
            }
            if ($start > $end || $start >= $size) {
                $response->status = 416;
                $response->headers['Content-Range'] = 'bytes */' . $size;
                $response->filePath = null;
                return $response;
            }
            $response->status = 206;
            $response->headers['Content-Range'] = 'bytes ' . $start . '-' . $end . '/' . $size;
        }
        $response->range = [$start, $end];
        $response->headers['Content-Length'] = (string) ($size === 0 ? 0 : $end - $start + 1);
        return $response;
    }

    public static function safeName(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', $name) ?? 'file';
        return $name === '' ? 'file' : $name;
    }

    public function header(string $name, string $value): self
    {
        self::assertNoControlBytes('The header name', $name);
        self::assertNoControlBytes('The header value', $value);
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value, true);
        }
        if ($this->filePath !== null && $this->range !== null) {
            $handle = fopen($this->filePath, 'rb');
            if ($handle !== false) {
                [$start, $end] = $this->range;
                fseek($handle, $start);
                $remaining = $end - $start + 1;
                while ($remaining > 0 && !feof($handle)) {
                    $chunk = fread($handle, min(8192, $remaining));
                    if ($chunk === false) {
                        break;
                    }
                    echo $chunk;
                    $remaining -= strlen($chunk);
                    flush();
                }
                fclose($handle);
            }
            return;
        }
        echo $this->body;
    }
}
