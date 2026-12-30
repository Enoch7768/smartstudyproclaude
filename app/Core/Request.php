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

    private function remoteAddress(): string
    {
        $remote = (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
    }

    private function isTrustedProxy(string $address): bool
    {
        if (!config('app.trusted_proxy')) {
            return false;
        }
        $ranges = config('app.trusted_proxies', []);
        if (!is_array($ranges)) {
            return false;
        }
        foreach ($ranges as $range) {
            if ($this->matchesCidr($address, trim((string) $range))) {
                return true;
            }
        }
        return false;
    }

    private function matchesCidr(string $address, string $range): bool
    {
        if ($range === '') {
            return false;
        }
        $parts = explode('/', $range, 2);
        $network = inet_pton($parts[0]);
        $packedAddress = inet_pton($address);
        if ($network === false || $packedAddress === false || strlen($network) !== strlen($packedAddress)) {
            return false;
        }
        $maxBits = strlen($network) * 8;
        if (!isset($parts[1])) {
            return hash_equals($network, $packedAddress);
        }
        if (!ctype_digit($parts[1])) {
            return false;
        }
        $bits = (int) $parts[1];
        if ($bits < 1 || $bits > $maxBits) {
            return false;
        }
        $bytes = intdiv($bits, 8);
        $remaining = $bits % 8;
        if ($bytes > 0 && !hash_equals(substr($network, 0, $bytes), substr($packedAddress, 0, $bytes))) {
            return false;
        }
        if ($remaining === 0) {
            return true;
        }
        $mask = (0xff << (8 - $remaining)) & 0xff;
        return (ord($network[$bytes]) & $mask) === (ord($packedAddress[$bytes]) & $mask);
    }

    public function ip(): string
    {
        $remote = $this->remoteAddress();
        if (!config('app.trusted_proxy')) {
            return $remote;
        }
        $ranges = config('app.trusted_proxies', []);
        if (!is_array($ranges)) {
            $ranges = [];
        }
        if ($ranges !== []) {
            // A CIDR allowlist is configured, so only headers arriving from an
            // allowlisted proxy are trusted. Walk from the rightmost hop.
            if (!$this->isTrustedProxy($remote)) {
                return $remote;
            }
            $candidates = array_merge($this->forwardedChain(), [$remote]);
            for ($i = count($candidates) - 1; $i >= 0; $i--) {
                if (!$this->isTrustedProxy($candidates[$i])) {
                    return $candidates[$i];
                }
            }
            return $remote;
        }
        // No allowlist is configured, so the immediate remote hop is the single
        // trusted proxy and the rightmost value it appended to X-Forwarded-For
        // names the real client.
        $chain = $this->forwardedChain();
        return $chain === [] ? $remote : $chain[count($chain) - 1];
    }

    /**
     * Valid client IPs recorded in X-Forwarded-For, left to right; the last
     * entry is the value the nearest proxy appended.
     */
    private function forwardedChain(): array
    {
        $forwarded = $this->header('X-Forwarded-For');
        if (!$forwarded || strlen($forwarded) > 1024) {
            return [];
        }
        $tokens = explode(',', $forwarded);
        if (count($tokens) > 20) {
            return [];
        }
        $chain = [];
        foreach ($tokens as $token) {
            $ip = trim((string) $token);
            if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
                $chain[] = $ip;
            }
        }
        return $chain;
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

    public function json(int $maxBytes = 2097152): array
    {
        $maxBytes = max(1, $maxBytes);
        $body = $this->body($maxBytes);
        if (strlen($body) > $maxBytes) {
            throw new HttpException(413, 'The request body is too large.');
        }
        $data = json_decode($body, true);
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
        if (!empty($this->server['HTTPS']) && strtolower((string) $this->server['HTTPS']) !== 'off') {
            return true;
        }
        if (!$this->isTrustedProxy($this->remoteAddress())) {
            return false;
        }
        $forwarded = $this->header('X-Forwarded-Proto');
        if (!$forwarded || strlen($forwarded) > 128) {
            return false;
        }
        $parts = explode(',', $forwarded);
        return strtolower(trim((string) end($parts))) === 'https';
    }
}
