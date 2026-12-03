<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use RuntimeException;

final class Application
{
    private static ?Application $instance = null;
    private array $services = [];
    private array $resolved = [];

    public static function instance(): Application
    {
        return self::$instance ??= new self();
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function set(string $key, mixed $value): void
    {
        unset($this->resolved[$key]);
        $this->services[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->services);
    }

    public function get(string $key): mixed
    {
        if (!array_key_exists($key, $this->services)) {
            throw new RuntimeException('Service not registered: ' . $key);
        }
        if (array_key_exists($key, $this->resolved)) {
            return $this->resolved[$key];
        }
        $service = $this->services[$key];
        if ($service instanceof Closure) {
            $service = $service();
            $this->resolved[$key] = $service;
        }
        return $service;
    }
}
