<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $attributes = [];

    public function __construct(
        public string $method,
        public string $path,
        public array $query = [],
        public array $post = [],
        public array $files = [],
        public array $server = [],
        public array $cookies = [],
        public ?string $rawBody = null
    ) {
    }

    public static function capture(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = (string) parse_url($uri, PHP_URL_PATH);
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            self::normalizePath($path),
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
            $_COOKIE,
            null
        );
    }

    public static function make(string $method, string $uri, array $post = [], array $headers = [], array $files = [], string $ip = '127.0.0.1'): self
    {
        $parts = parse_url($uri);
        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $server = ['REMOTE_ADDR' => $ip, 'REQUEST_METHOD' => strtoupper($method)];
        foreach ($headers as $name => $value) {
            $server['HTTP_' . strtoupper(str_replace('-', '_', $name))] = $value;
        }
        return new self(strtoupper($method), self::normalizePath($parts['path'] ?? '/'), $query, $post, $files, $server);
    }

    private static function normalizePath(string $path): string
    {
        $path = '/' . trim(preg_replace('#/+#', '/', $path) ?? '/', '/');
        return $path === '' ? '/' : $path;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $this->query[$key] ?? $default;
    }

    public function post(string $key, mixed $default = null): mixed
    {
        return $this->post[$key] ?? $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->post + $this->query;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $this->server[$key] ?? $default;
    }

    public function ip(): string
    {
        if (config('app.trusted_proxy')) {
            $forwarded = $this->header('X-Forwarded-For');
            if ($forwarded) {
                return trim(explode(',', $forwarded)[0]);
            }
        }
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function userAgent(): string
    {
        return substr((string) ($this->server['HTTP_USER_AGENT'] ?? ''), 0, 200);
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isJson(): bool
    {
        return str_contains(strtolower((string) ($this->server['CONTENT_TYPE'] ?? $this->server['HTTP_CONTENT_TYPE'] ?? '')), 'application/json');
    }

    public function expectsJson(): bool
    {
        return $this->isJson()
            || str_contains((string) $this->header('Accept'), 'application/json')
            || strtolower((string) $this->header('X-Requested-With')) === 'xmlhttprequest'
            || str_starts_with($this->path, '/api/');
    }

    public function body(?int $maxBytes = null): string
    {
        if ($this->rawBody !== null) {
            return $this->rawBody;
        }
        $length = $maxBytes === null ? null : max(0, $maxBytes) + 1;
        return $this->rawBody = (string) file_get_contents('php://input', false, null, 0, $length);
    }

    public function json(): array
    {
        $data = json_decode($this->body(), true);
        return is_array($data) ? $data : [];
    }

    public function fileList(string $key): array
    {
        $input = $this->files[$key] ?? null;
        if (!is_array($input) || !isset($input['error'])) {
            return [];
        }
        if (!is_array($input['error'])) {
            return ($input['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$input];
        }
        $files = [];
        foreach ($input['error'] as $index => $error) {
            if ((int) $error === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $input['name'][$index] ?? '',
                'type' => $input['type'][$index] ?? '',
                'tmp_name' => $input['tmp_name'][$index] ?? '',
                'error' => (int) $error,
                'size' => (int) ($input['size'][$index] ?? 0),
            ];
        }
        return $files;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
            return null;
        }
        return $file['error'] === UPLOAD_ERR_NO_FILE ? null : $file;
    }

    public function set(string $key, mixed $value): void
    {
        $this->attributes[$key] = $value;
    }

    public function attr(string $key, mixed $default = null): mixed
    {
        return $this->attributes[$key] ?? $default;
    }

    public function isSecure(): bool
    {
        return (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off')
            || (config('app.trusted_proxy') && $this->header('X-Forwarded-Proto') === 'https');
    }
}
