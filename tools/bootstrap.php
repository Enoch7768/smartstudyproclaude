<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/bootstrap/app.php';
require_once dirname(__DIR__) . '/database/seeds/BaseSeeder.php';
spl_autoload_register(function (string $c): void {
    if (str_starts_with($c, 'Database\\Seeds\\')) {
        require_once dirname(__DIR__) . '/database/seeds/' . substr($c, 16) . '.php';
    }
});

App\Core\Kernel::build();
