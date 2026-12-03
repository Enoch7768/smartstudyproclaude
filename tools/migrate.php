<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Core\Migrator;

$migrator = new Migrator(db(), BASE_PATH . '/database/migrations', config('storage.path') . '/backups');
$action = $argv[1] ?? 'run';
if ($action === 'status') {
    $applied = $migrator->applied();
    foreach ($migrator->files() as $f) {
        $v = basename($f, '.sql');
        echo (in_array($v, $applied, true) ? '[x] ' : '[ ] ') . $v . PHP_EOL;
    }
    exit(0);
}
$done = $migrator->run();
echo $done ? 'Applied: ' . implode(', ', $done) . PHP_EOL : 'Nothing to migrate.' . PHP_EOL;
