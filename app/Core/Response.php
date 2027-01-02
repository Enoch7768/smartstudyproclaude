<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\EncryptedMediaStorage;

final class Response
{
    private const MAX_RANGE_BYTES = 1048576;

    public ?string $filePath = null;
    public ?array $range = null;
    public ?EncryptedMediaStorage $encryptedMedia = null;
    public ?string $encryptedPath = null;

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
        return new self('', $status, ['Location' => $to]);
    }

    public static function file(string $path, string $name, string $mime, bool $inline, ?Request $request = null): self
    {
        $encrypted = false;
        $probe = @fopen($path, 'rb');
        if ($probe) {
            $encrypted = fread($probe, 8) === 'SSPMED01';
            fclose($probe);
        }
        $storage = $encrypted ? new EncryptedMediaStorage() : null;
        $size = $encrypted ? $storage->plaintextSize($path) : (int) filesize($path);
        $response = new self('', 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . self::safeName($name) . '"',
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'X-Accel-Buffering' => 'no',
        ]);
        $response->filePath = $encrypted ? null : $path;
        $response->encryptedMedia = $storage;
        $response->encryptedPath = $encrypted ? $path : null;
        $start = 0;
        $end = $size - 1;
        $rangeHeader = $request?->header('Range');
        if ($rangeHeader !== null && trim($rangeHeader) !== '') {
            $rangeHeader = trim($rangeHeader);
            // Only one byte range is supported. Never silently turn a malformed
            // or multi-range request into a full-file 200 response.
            if ($size < 1 || !preg_match('/^bytes=(\\d*)-(\\d*)$/', $rangeHeader, $m) || ($m[1] === '' && $m[2] === '')) {
                $response->status = 416;
                $response->headers['Content-Range'] = 'bytes */' . $size;
                $response->headers['Content-Length'] = '0';
                $response->filePath = null;
                return $response;
            }
            if ($m[1] === '') {
                $suffixLength = (int) $m[2];
                if ($suffixLength < 1) {
                    $response->status = 416;
                    $response->headers['Content-Range'] = 'bytes */' . $size;
                    $response->headers['Content-Length'] = '0';
                    $response->filePath = null;
                    return $response;
                }
                $start = max(0, $size - $suffixLength);
            } else {
                $start = (int) $m[1];
                $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : $size - 1;
            }
            if ($start > $end || $start >= $size) {
                $response->status = 416;
                $response->headers['Content-Range'] = 'bytes */' . $size;
                $response->headers['Content-Length'] = '0';
                $response->filePath = null;
                return $response;
            }
            // Bound each HTTP response even when a client asks for bytes=0-.
            // Browsers can request subsequent ranges as playback or page rendering needs them.
            $window = preg_match('#^(video|audio)/#', $mime) ? self::MAX_RANGE_BYTES * 4 : self::MAX_RANGE_BYTES;
            $end = min($end, $start + $window - 1);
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
        $this->headers[$name] = $value;
        return $this;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value, true);
        }
        if (PHP_SAPI !== 'cli' && ($this->filePath !== null || $this->encryptedPath !== null)) {
            @set_time_limit(0);
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
        }
        if ($this->encryptedMedia !== null && $this->encryptedPath !== null && $this->range !== null) {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            [$start, $end] = $this->range;
            $this->encryptedMedia->streamRange($this->encryptedPath, $start, $end, fopen('php://output', 'wb'), PHP_SAPI !== 'cli');
            return;
        }
        if ($this->filePath !== null && $this->range !== null) {
            // Release the PHP session lock before a potentially long stream so
            // parallel range requests and normal navigation are not serialized.
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            $handle = fopen($this->filePath, 'rb');
            if ($handle !== false) {
                [$start, $end] = $this->range;
                fseek($handle, $start);
                $remaining = $end - $start + 1;
                while ($remaining > 0 && !feof($handle)) {
                    if (connection_aborted()) {
                        break;
                    }
                    $chunk = fread($handle, min(262144, $remaining));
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
