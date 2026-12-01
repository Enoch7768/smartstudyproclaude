<?php

declare(strict_types=1);

require __DIR__ . '/harness.php';

$only = $argv[1] ?? null;
$files = glob(__DIR__ . '/cases/*.php');
sort($files);
foreach ($files as $file) {
    if ($only && !str_contains(basename($file), $only)) {
        continue;
    }
    require $file;
}
echo "\n----------------------------------------\n";
echo 'Passed: ' . T::$pass . '   Failed: ' . T::$fail . "\n";
foreach (T::$failures as $f) {
    echo "  - {$f}\n";
}
exec('rm -rf ' . escapeshellarg(T::$tmp));
exit(T::$fail > 0 ? 1 : 0);
