<?php

declare(strict_types=1);

if (PHP_SAPI === 'cli-server') {
    $uriPath = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $publicRoot = realpath(__DIR__);
    $staticPath = $uriPath !== '/' && !str_contains($uriPath, "\0") ? realpath(__DIR__ . $uriPath) : false;
    if ($publicRoot && $staticPath && is_file($staticPath) && $staticPath !== __FILE__ && str_starts_with($staticPath, $publicRoot . DIRECTORY_SEPARATOR)) {
        return false;
    }
}

require dirname(__DIR__) . '/bootstrap/installer.php';
if (ssp_install_request()) {
    return;
}

require dirname(__DIR__) . '/bootstrap/app.php';

App\Core\Kernel::run();
