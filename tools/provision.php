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
$failed = [];
foreach (['logs', 'sessions', 'uploads', 'backups', 'mail', 'published-pages', 'database'] as $d) {
    $p = config('storage.path') . '/' . $d;
    if (!is_dir($p) && !@mkdir($p, 0750, true) && !is_dir($p)) {
        $failed[] = $d;
    }
    $ok = is_dir($p) && is_writable($p);
    echo str_pad($d, 16) . ($ok ? 'writable' : 'NOT WRITABLE') . PHP_EOL;
    if (!$ok) {
        $failed[] = $d;
    }
}
if ($failed) {
    fwrite(STDERR, PHP_EOL . 'Provisioning cannot complete because these private storage directories are unavailable: ' . implode(', ', array_unique($failed)) . PHP_EOL);
    exit(1);
}
