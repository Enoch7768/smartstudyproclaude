<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private array $local = [];
    private array $store;
    private array $flashNow = [];
    private bool $started = false;

    public function __construct(private array $options = [])
    {
        $this->store = &$this->local;
        if (isset($options['store']) && is_array($options['store'])) {
            $this->store = &$options['store'];
            $this->options['store'] = &$options['store'];
        }
    }

    public function start(): void
    {
        if ($this->started) {
            return;
        }
        if (($this->options['driver'] ?? 'php') === 'php' && session_status() === PHP_SESSION_NONE) {
            $path = (string) config('storage.path') . '/sessions';
            if (!is_dir($path)) {
                mkdir($path, 0750, true);
            }
            session_save_path($path);
            session_name('ssp_session');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            ini_set('session.gc_maxlifetime', (string) (((int) config('app.session.absolute_hours', 12)) * 3600));
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => str_starts_with((string) config('app.url'), 'https://'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
            $this->store = &$_SESSION;
        }
        $this->started = true;
        $this->flashNow = $this->store['_flash_next'] ?? [];
        unset($this->store['_flash_next']);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->store[$key] ?? $default;
    }

    public function put(string $key, mixed $value): void
    {
        $this->store[$key] = $value;
    }

    public function has(string $key): bool
    {
        return isset($this->store[$key]);
    }

    public function forget(string $key): void
    {
        unset($this->store[$key]);
    }

    public function flash(string $key, mixed $value): void
    {
        $this->store['_flash_next'][$key] = $value;
    }

    public function flashPush(string $key, mixed $value): void
    {
        $this->store['_flash_next'][$key][] = $value;
    }

    public function flashed(string $key, mixed $default = null): mixed
    {
        return $this->flashNow[$key] ?? $default;
    }

    public function reflash(): void
    {
        foreach ($this->flashNow as $key => $value) {
            $this->store['_flash_next'][$key] = $value;
        }
    }

    public function regenerate(): void
    {
        if (($this->options['driver'] ?? 'php') === 'php' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function destroy(): void
    {
        $this->store = [];
        if (($this->options['driver'] ?? 'php') === 'php' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            $_SESSION = [];
        }
        $this->flashNow = [];
    }

    public function close(): void
    {
        if (($this->options['driver'] ?? 'php') === 'php' && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}
