<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];
    private string $prefix = '';
    private array $middleware = [];

    public function get(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add(['GET', 'HEAD'], $path, $handler, $middleware);
    }

    public function post(string $path, mixed $handler, array $middleware = []): void
    {
        $this->add(['POST'], $path, $handler, $middleware);
    }

    public function group(array $options, callable $callback): void
    {
        $prefix = $this->prefix;
        $middleware = $this->middleware;
        $this->prefix .= $options['prefix'] ?? '';
        $this->middleware = array_merge($this->middleware, $options['middleware'] ?? []);
        $callback($this);
        $this->prefix = $prefix;
        $this->middleware = $middleware;
    }

    private function add(array $methods, string $path, mixed $handler, array $middleware): void
    {
        $full = '/' . trim($this->prefix . $path, '/');
        $names = [];
        $regex = preg_replace_callback('/\{(\w+)\}/', function (array $m) use (&$names): string {
            $names[] = $m[1];
            return '([^/]+)';
        }, $full);
        $this->routes[] = [
            'methods' => $methods,
            'pattern' => '#^' . $regex . '$#',
            'names' => $names,
            'handler' => $handler,
            'middleware' => array_merge($this->middleware, $middleware),
            'path' => $full,
        ];
    }

    public function match(Request $request): array
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $request->path, $matches)) {
                continue;
            }
            if (!in_array($request->method, $route['methods'], true)) {
                $allowed = array_merge($allowed, $route['methods']);
                continue;
            }
            array_shift($matches);
            $params = [];
            foreach ($route['names'] as $i => $name) {
                $params[$name] = rawurldecode($matches[$i]);
            }
            return [$route, $params];
        }
        if ($allowed) {
            throw new HttpException(405, 'Method not allowed', ['Allow' => implode(', ', array_unique($allowed))]);
        }
        throw new HttpException(404, 'Not found');
    }

    public function routes(): array
    {
        return $this->routes;
    }
}
