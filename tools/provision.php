<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Migrator;
use Database\Seeds\BaseSeeder;

$migrator = new Migrator(db(), BASE_PATH . '/database/migrations', config('storage.path') . '/backups');
$done = $migrator->run();
echo $done ? 'Migrations applied: ' . count($done) . PHP_EOL : 'Database is up to date.' . PHP_EOL;
$pages = BaseSeeder::run();
echo $pages ? 'Seeded pages and settings: ' . implode(', ', $pages) . PHP_EOL : 'Base content already present.' . PHP_EOL;
foreach (['logs', 'sessions', 'uploads', 'backups', 'mail', 'published-pages', 'database'] as $d) {
    $p = config('storage.path') . '/' . $d;
    echo str_pad($d, 10) . (is_dir($p) && is_writable($p) ? 'writable' : 'NOT WRITABLE') . PHP_EOL;
}
