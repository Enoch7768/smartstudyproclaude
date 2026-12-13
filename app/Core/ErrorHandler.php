<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use PDOException;
use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        set_error_handler(function (int $no, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $no)) {
                return false;
            }
            throw new ErrorException($message, 0, $no, $file, $line);
        });
        set_exception_handler(function (Throwable $e): void {
            $request = Application::instance()->has('request') ? Application::instance()->get('request') : Request::capture();
            self::render($e, $request)->send();
        });
        register_shutdown_function(function (): void {
            $error = error_get_last();
            if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                $ref = self::reference();
                Logger::error('app.fatal', $error['message'], ['file' => basename($error['file']), 'line' => $error['line']], $ref);
            }
        });
    }

    public static function reference(): string
    {
        return 'SSP-' . strtoupper(bin2hex(random_bytes(4)));
    }

    public static function render(Throwable $e, Request $request): Response
    {
        if ($e instanceof HttpException) {
            return self::page($e->status, $e->getMessage(), null, $request, $e->headers);
        }
        $reference = self::reference();
        $status = 500;
        $category = $e instanceof PDOException ? 'database' : 'application';
        Logger::error('app.exception', get_class($e) . ': ' . $e->getMessage(), [
            'category' => $category,
            'method' => $request->method,
            'path' => $request->path,
            'file' => basename($e->getFile()),
            'line' => $e->getLine(),
            'probable_cause' => self::probableCause($e),
            'trace' => array_slice(array_map(fn ($f) => basename((string) ($f['file'] ?? '?')) . ':' . ($f['line'] ?? '?') . ' ' . ($f['function'] ?? ''), $e->getTrace()), 0, 8),
        ], $reference);
        $debug = config('app.debug') === true && config('app.env') !== 'production';
        return self::page($status, 'Something went wrong on our side.', $reference, $request, [], $debug ? $e : null);
    }

    public static function probableCause(Throwable $e): string
    {
        $m = strtolower($e->getMessage());
        return match (true) {
            str_contains($m, 'database is locked') => 'SQLite write contention. Check for long-running write transactions or concurrent requests.',
            str_contains($m, 'no such table'), str_contains($m, 'no such column') => 'Database schema is behind the code. Run the migration tool.',
            str_contains($m, 'unable to open database'), str_contains($m, 'readonly database') => 'Database file or its directory is missing or not writable by the web server.',
            str_contains($m, 'constraint failed') => 'A database constraint rejected the write. Check for duplicate or missing related records.',
            str_contains($m, 'timed out'), str_contains($m, 'could not resolve host') => 'An external service did not respond in time or is unreachable.',
            str_contains($m, 'permission denied'), str_contains($m, 'failed to open stream') => 'Storage path permissions or a missing file.',
            str_contains($m, 'view not found') => 'A template file is missing.',
            default => 'Unclassified application error. Review the trace summary and recent changes.',
        };
    }

    public static function page(int $status, string $message, ?string $reference, Request $request, array $headers = [], ?Throwable $debug = null): Response
    {
        $titles = [
            400 => 'Bad request', 401 => 'Please sign in', 403 => 'Access denied', 404 => 'Page not found',
            405 => 'Method not allowed', 413 => 'Payload too large', 419 => 'Session expired', 422 => 'Check your input', 429 => 'Too many requests', 500 => 'Something went wrong',
        ];
        $descriptions = [
            403 => 'You do not have permission to view this page.',
            413 => 'This request is larger than the server accepts. Reduce the size and try again.',
            404 => 'The page you are looking for does not exist or is no longer available.',
            419 => 'Your form session expired. Go back, refresh the page and try again.',
            429 => 'You have made too many requests. Please wait a moment and try again.',
            500 => 'Something went wrong on our side. Please try again shortly.',
        ];
        $title = $titles[$status] ?? 'Error';
        $text = $descriptions[$status] ?? ($message !== '' ? $message : $title);
        if ($status === 429 && $message !== '') {
            $text = $message;
        }
        if ($request->expectsJson()) {
            $payload = ['success' => false, 'error' => ['code' => 'HTTP_' . $status, 'message' => $text]];
            if ($reference) {
                $payload['error']['support_reference'] = $reference;
            }
            $response = Response::json($payload, $status);
        } else {
            $data = ['status' => $status, 'title' => $title, 'text' => $text, 'reference' => $reference, 'debug' => $debug];
            try {
                $layout = $status >= 500 ? 'bare' : 'public';
                $html = View::render('errors/error', $data, $layout);
            } catch (Throwable) {
                $html = View::render('errors/error', $data, 'bare');
            }
            $response = Response::html($html, $status);
        }
        foreach ($headers as $name => $value) {
            $response->header($name, $value);
        }
        return $response;
    }
}
