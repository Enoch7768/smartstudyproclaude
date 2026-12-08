<?php

declare(strict_types=1);

use App\Core\Request;
use App\Core\Router;
use App\Core\Config;
use App\Core\Env;
use App\Core\Logger;
use App\Core\ErrorHandler;

T::group('Phase 1 routing: encoded path segments are decoded once');

$originalUri = $_SERVER['REQUEST_URI'] ?? null;
$originalMethod = $_SERVER['REQUEST_METHOD'] ?? null;
try {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/products/Chapter%252FTwo';
    $request = Request::capture();
    $router = new Router();
    $router->get('/products/{slug}', static fn () => null);
    [, $params] = $router->match($request);
    T::eq($request->path, '/products/Chapter%252FTwo', 'captured request paths retain percent encoding until route matching');
    T::eq($params['slug'], 'Chapter%2FTwo', 'a double-encoded separator is decoded only once');
    $_SERVER['REQUEST_URI'] = '/products/Science%20Projects';
    $request = Request::capture();
    [, $params] = $router->match($request);
    T::eq($params['slug'], 'Science Projects', 'ordinary encoded characters are decoded once for route parameters');
} finally {
    if ($originalUri === null) unset($_SERVER['REQUEST_URI']); else $_SERVER['REQUEST_URI'] = $originalUri;
    if ($originalMethod === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $originalMethod;
}


T::group('Phase 1 database foundation: failed commits restore transaction state');
$transactionDb = new App\Core\Database(':memory:');
$transactionDb->pdo()->exec('CREATE TABLE phase1_parents (id INTEGER PRIMARY KEY)');
$transactionDb->pdo()->exec('CREATE TABLE phase1_children (parent_id INTEGER, FOREIGN KEY(parent_id) REFERENCES phase1_parents(id) DEFERRABLE INITIALLY DEFERRED)');
$commitFailed = false;
try {
    $transactionDb->transaction(static function (App\Core\Database $db): void {
        $db->execute('INSERT INTO phase1_children (parent_id) VALUES (?)', [404]);
    });
} catch (PDOException) {
    $commitFailed = true;
}
T::ok($commitFailed, 'a deferred foreign-key violation is rejected when the transaction commits');
T::eq($transactionDb->inTransaction(), false, 'a failed commit resets the transaction nesting counter');
$transactionDb->transaction(static function (App\Core\Database $db): void {
    $db->execute('INSERT INTO phase1_parents (id) VALUES (?)', [1]);
    $db->execute('INSERT INTO phase1_children (parent_id) VALUES (?)', [1]);
});
T::eq((int) $transactionDb->value('SELECT COUNT(*) FROM phase1_children'), 1, 'a new transaction succeeds after a failed commit');


T::group('Phase 1 asset delivery: cache-busted paths stay within the public asset root');
$logoAsset = asset('images/smartstudypro-logo.png');
T::ok(str_starts_with($logoAsset, '/assets/images/smartstudypro-logo.png?v='), 'known public assets receive a file-versioned URL');
$unsafeAssetRejected = false;
try {
    asset('../.env');
} catch (InvalidArgumentException) {
    $unsafeAssetRejected = true;
}
T::ok($unsafeAssetRejected, 'parent-directory asset paths are rejected');
$encodedUnsafeAssetRejected = false;
try {
    asset('%2e%2e%2f.env');
} catch (InvalidArgumentException) {
    $encodedUnsafeAssetRejected = true;
}
T::ok($encodedUnsafeAssetRejected, 'percent-encoded traversal paths are rejected');
$assetHtaccess = file_get_contents(BASE_PATH . '/public/.htaccess');
T::contains($assetHtaccess, 'max-age=31536000, immutable', 'Apache caches file-versioned static assets for one year');
T::contains($assetHtaccess, 'X-Content-Type-Options "nosniff"', 'Apache static asset responses disable MIME sniffing');


T::group('Phase 1 storage configuration: private data cannot be placed under the public root');
$previousStoragePath = Env::get('STORAGE_PATH', 'storage');
Env::set('STORAGE_PATH', BASE_PATH . '/public/phase1-private-storage');
Config::flush();
$publicStorageRejected = false;
try {
    config('storage.path');
} catch (RuntimeException) {
    $publicStorageRejected = true;
}
T::ok($publicStorageRejected, 'storage configuration rejects a directory inside the public web root');
if (DIRECTORY_SEPARATOR === '/' && function_exists('symlink')) {
    $storageLink = BASE_PATH . '/public/phase1-storage-link';
    @unlink($storageLink);
    $linkCreated = symlink(sys_get_temp_dir(), $storageLink);
    T::ok($linkCreated, 'storage symlink regression fixture is created');
    if ($linkCreated) {
        Env::set('STORAGE_PATH', $storageLink);
        Config::flush();
        $symlinkStorageRejected = false;
        try {
            config('storage.path');
        } catch (RuntimeException) {
            $symlinkStorageRejected = true;
        }
        T::ok($symlinkStorageRejected, 'a public symlink cannot redirect private storage outside the public tree');
        unlink($storageLink);
    }
}
Env::set('STORAGE_PATH', BASE_PATH . '/private-storage');
Config::flush();
$projectStorageRejected = false;
try {
    config('storage.path');
} catch (RuntimeException) {
    $projectStorageRejected = true;
}
T::ok($projectStorageRejected, 'storage configuration rejects unprotected directories inside the project root');
Env::set('STORAGE_PATH', (string) $previousStoragePath);
Config::flush();
T::ok(!str_starts_with((string) config('storage.path'), realpath(BASE_PATH . '/public') . DIRECTORY_SEPARATOR), 'the configured storage directory resolves outside the public web root');


T::group('Phase 1 database configuration: SQLite files remain private');
$previousDatabasePath = Env::get('DB_PATH', 'storage/database/smartstudypro.sqlite');
Env::set('DB_PATH', BASE_PATH . '/public/phase1-database.sqlite');
Config::flush();
$publicDatabaseRejected = false;
try {
    config('database.path');
} catch (RuntimeException) {
    $publicDatabaseRejected = true;
}
T::ok($publicDatabaseRejected, 'database configuration rejects a SQLite file inside the public web root');
Env::set('DB_PATH', BASE_PATH . '/database-private.sqlite');
Config::flush();
$projectDatabaseRejected = false;
try {
    config('database.path');
} catch (RuntimeException) {
    $projectDatabaseRejected = true;
}
T::ok($projectDatabaseRejected, 'database configuration rejects unprotected files inside the project root');
Env::set('DB_PATH', ':memory:');
Config::flush();
T::eq(config('database.path'), ':memory:', 'the explicit in-memory database option remains supported for tests');
Env::set('DB_PATH', (string) $previousDatabasePath);
Config::flush();

$storageHtaccess = file_get_contents(BASE_PATH . '/storage/.htaccess');
T::contains($storageHtaccess, 'Require all denied', 'private storage has its own Apache access-deny rule');
T::contains(file_get_contents(BASE_PATH . '/.htaccess'), 'storage', 'project-root Apache rules also block direct storage access');


T::group('Phase 1 logging: structured records redact sensitive values');
$logPath = config('storage.path') . '/logs/app-' . gmdate('Y-m-d') . '.log';
$logBefore = is_file($logPath) ? filesize($logPath) : 0;
Logger::info('phase1.test', 'Structured logging regression', [
    'api_key' => 'phase1-secret-value',
    'profile' => ['password' => 'phase1-password-value'],
    'event' => 'asset-cache-check',
]);
clearstatcache(true, $logPath);
$logContents = (string) file_get_contents($logPath);
$logLines = array_values(array_filter(explode("\n", trim($logContents))));
$logRecord = json_decode((string) end($logLines), true);
T::eq($logRecord['level'] ?? null, 'info', 'structured log records preserve the severity');
T::eq($logRecord['context']['api_key'] ?? null, '[redacted]', 'sensitive top-level log context is redacted');
T::eq($logRecord['context']['profile']['password'] ?? null, '[redacted]', 'sensitive nested log context is redacted');
T::ok(filesize($logPath) > $logBefore, 'structured log records are appended to the private daily log file');
T::lacks(Logger::redactString('Bearer phase1-token-value'), 'phase1-token-value', 'bearer tokens are removed from free-form log messages');


T::group('Phase 1 responses: consistent JSON errors and content types');
$jsonRequest = Request::make('GET', '/api/missing', [], ['Accept' => 'application/json']);
$jsonError = ErrorHandler::page(404, 'Not found', null, $jsonRequest);
T::eq($jsonError->status, 404, 'JSON error responses preserve the HTTP status');
T::eq($jsonError->headers['Content-Type'] ?? '', 'application/json; charset=UTF-8', 'JSON error responses declare their content type');
$jsonErrorBody = json_decode($jsonError->body, true);
T::eq($jsonErrorBody['error']['code'] ?? null, 'HTTP_404', 'JSON errors use the stable HTTP error code');


T::group('Phase 1 errors: production responses do not expose exception details');
$previousEnvironment = Env::get('APP_ENV', 'local');
$previousDebug = Env::get('APP_DEBUG', true);
Env::set('APP_ENV', 'production');
Env::set('APP_DEBUG', 'true');
Config::flush();
$productionError = ErrorHandler::render(new RuntimeException('phase1-internal-error-marker'), Request::make('GET', '/private-error'));
T::eq($productionError->status, 500, 'unexpected production exceptions return HTTP 500');
T::lacks($productionError->body, 'phase1-internal-error-marker', 'production error pages never expose internal exception messages');
Env::set('APP_ENV', (string) $previousEnvironment);
Env::set('APP_DEBUG', is_bool($previousDebug) ? ($previousDebug ? 'true' : 'false') : (string) $previousDebug);
Config::flush();
