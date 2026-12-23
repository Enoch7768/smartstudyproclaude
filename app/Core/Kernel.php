<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\DeveloperMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\SessionMiddleware;
use App\Middleware\ThrottleMiddleware;
use App\Services\Auth;
use Throwable;

final class Kernel
{
    private static bool $booted = false;

    private const MIDDLEWARE = [
        'session' => SessionMiddleware::class,
        'csrf' => CsrfMiddleware::class,
        'auth' => AuthMiddleware::class,
        'admin' => AdminMiddleware::class,
        'developer' => DeveloperMiddleware::class,
        'throttle' => ThrottleMiddleware::class,
    ];

    public static function boot(string $basePath): void
    {
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', $basePath);
        }
        if (!self::$booted) {
            spl_autoload_register(function (string $class): void {
                if (str_starts_with($class, 'App\\')) {
                    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
                    if (is_file($file)) {
                        require $file;
                    }
                }
            });
            require_once BASE_PATH . '/app/Support/helpers.php';
            require_once BASE_PATH . '/app/Support/view_helpers.php';
            self::$booted = true;
        }
        Env::load(BASE_PATH . '/.env');
    }

    public static function build(array $options = []): Application
    {
        Application::reset();
        Config::flush();
        $app = Application::instance();
        date_default_timezone_set((string) config('app.timezone', 'UTC'));
        $app->set('db', fn () => new Database((string) config('database.path'), [
            'wal' => config('database.wal'),
            'busy_timeout' => config('database.busy_timeout'),
        ]));
        $sessionOptions = $options['session'] ?? ['driver' => 'php'];
        $app->set('session', fn () => new Session($sessionOptions));
        $app->set('auth', fn () => new Auth(db(), session(), app('rate')));
        $app->set('rate', fn () => new RateLimiter(db()));
        $app->set('mailer', fn () => new Mailer());
        $app->set('router', function () {
            $router = new Router();
            foreach (['auth', 'student', 'admin', 'developer', 'web'] as $file) {
                $path = BASE_PATH . '/routes/' . $file . '.php';
                if (is_file($path)) {
                    (require $path)($router);
                }
            }
            return $router;
        });
        return $app;
    }

    public static function handle(Request $request): Response
    {
        $app = Application::instance();
        $app->set('request', $request);
        View::reset();
        $requestId = 'REQ-' . strtoupper(bin2hex(random_bytes(5)));
        $request->set('request_id', $requestId);
        $started = hrtime(true);
        $routePath = '[unmatched]';
        try {
            [$route, $params] = app('router')->match($request);
            $routePath = $route['path'];
            $stack = array_merge(['session', 'csrf'], $route['middleware']);
            $core = fn (Request $req): Response => self::dispatch($route['handler'], $req, $params);
            $pipeline = array_reduce(
                array_reverse($stack),
                fn (callable $next, string $spec) => fn (Request $req): Response => self::runMiddleware($spec, $req, $next),
                $core
            );
            $response = $pipeline($request);
        } catch (Throwable $e) {
            try {
                if (!session()->has('_csrf')) {
                    session()->start();
                }
            } catch (Throwable) {
            }
            $response = ErrorHandler::render($e, $request);
        }
        $response = SecurityHeadersMiddleware::apply($response, $request);
        $response->header('X-Request-ID', $requestId);
        $durationMs = (int) round((hrtime(true) - $started) / 1000000);
        try {
            (new RequestSummaryService())->record($request, $routePath, $response, $durationMs);
        } catch (Throwable $e) {
            Logger::warning('diagnostics.request_summary', 'Request summary could not be recorded', ['error' => $e->getMessage()]);
        }
        $elapsedMs = (hrtime(true) - $started) / 1000000;
        $response->header('Server-Timing', 'app;dur=' . number_format($elapsedMs, 1, '.', ''));
        return $response;
    }

    private static function runMiddleware(string $spec, Request $request, callable $next): Response
    {
        [$name, $argString] = array_pad(explode(':', $spec, 2), 2, '');
        $class = self::MIDDLEWARE[$name] ?? null;
        if ($class === null) {
            throw new \RuntimeException('Unknown middleware: ' . $name);
        }
        return (new $class())->handle($request, $next, $argString === '' ? [] : explode(',', $argString));
    }

    private static function dispatch(mixed $handler, Request $request, array $params): Response
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $result = (new $class())->$method($request, ...array_values($params));
        } else {
            $result = $handler($request, ...array_values($params));
        }
        if ($result instanceof Response) {
            return $result;
        }
        if (is_array($result)) {
            return Response::json($result);
        }
        return Response::html((string) $result);
    }

    public static function run(): void
    {
        ErrorHandler::register();
        self::build();
        $request = Request::capture();
        $response = self::handle($request);
        $response->send();
        try {
            if (Application::instance()->has('session')) {
                session()->close();
            }
        } catch (Throwable) {
        }
    }
}
