<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Config;
use App\Core\Database;
use App\Core\Env;
use App\Core\InvalidArgumentException;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\Auth;
use App\Support\Clock;
use App\Support\Markup;
use App\Support\Money;

function app(?string $key = null): mixed
{
    $app = Application::instance();
    return $key === null ? $app : $app->get($key);
}

function env(string $key, mixed $default = null): mixed
{
    return Env::get($key, $default);
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function db(): Database
{
    return app('db');
}

function session(): Session
{
    return app('session');
}

function auth(): Auth
{
    return app('auth');
}

function current_user(): ?array
{
    return auth()->user();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return '/' . ltrim($path, '/');
}

function abs_url(string $path = '/'): string
{
    return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $path = str_replace('\\', '/', ltrim($path, '/'));
    $decoded = rawurldecode($path);
    if ($path === '' || str_contains($decoded, chr(0)) || preg_match('#(^|/)\\.{1,2}(/|$)|[\\x00-\\x1F\\x7F]#', $decoded)) {
        throw new \\InvalidArgumentException('Asset paths must stay inside the public assets directory.');
    }
    $root = realpath(BASE_PATH . '/public/assets');
    $file = realpath(BASE_PATH . '/public/assets/' . $path);
    $version = $root && $file && is_file($file) && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
        ? (string) filemtime($file)
        : '1';
    return '/assets/' . $path . '?v=' . $version;
}

function redirect(string $to, int $status = 302): Response
{
    return Response::redirect($to, $status);
}

function abort(int $status, string $message = ''): never
{
    throw new App\Core\HttpException($status, $message);
}

function csrf_token(): string
{
    $token = session()->get('_csrf');
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        session()->put('_csrf', $token);
    }
    return $token;
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function flash(string $type, string $message): void
{
    session()->flashPush('messages', ['type' => $type, 'message' => $message]);
}

function flash_messages(): array
{
    return session()->flashed('messages', []);
}

function old(string $key, mixed $default = ''): mixed
{
    $old = session()->flashed('old', []);
    return $old[$key] ?? $default;
}

function errors(): array
{
    return session()->flashed('errors', []);
}

function field_error(string $key): ?string
{
    return errors()[$key] ?? null;
}

function money(int $minor, ?string $currency = null): string
{
    return Money::format($minor, $currency ?? (string) config('app.currency'));
}

function local_time(?string $utc, string $format = 'j M Y, H:i'): string
{
    return Clock::toLocal($utc, $format);
}

function markup(?string $text): string
{
    return Markup::render($text);
}

function page_title(?string $set = null): string
{
    if ($set !== null) {
        View::set('title', $set);
    }
    return (string) View::get('title', '');
}

function view_partial(string $template, array $data = []): string
{
    return View::partial($template, $data);
}

function component(string $name, array $data = []): void
{
    echo View::partial('components/' . $name, $data);
}

function is_active(string $path, bool $exact = false): string
{
    $current = app()->has('request') ? app('request')->path : '/';
    $match = $exact ? $current === $path : ($path === '/' ? $current === '/' : str_starts_with($current, $path));
    return $match ? ' aria-current="page" class="is-active"' : '';
}

function support_reference(): string
{
    return App\Core\ErrorHandler::reference();
}
