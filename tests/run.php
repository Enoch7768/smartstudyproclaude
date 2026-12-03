<?php

declare(strict_types=1);

require __DIR__ . '/harness.php';

$only = $argv[1] ?? null;
$files = glob(__DIR__ . '/cases/*.php');
sort($files);
$error = null;

try {
    foreach ($files as $file) {
        if ($only && !str_contains(basename($file), $only)) {
            continue;
        }
        require $file;
    }
} catch (Throwable $e) {
    $error = $e;
    fwrite(STDERR, "\nTest execution stopped: " . $e::class . ': ' . $e->getMessage() . "\n");
    fwrite(STDERR, $e->getFile() . ':' . $e->getLine() . "\n");
}

echo "\n----------------------------------------\n";
echo 'Passed: ' . T::$pass . '   Failed: ' . T::$fail . "\n";
foreach (T::$failures as $f) {
    echo "  - {$f}\n";
}

T::cleanup();

exit($error !== null || T::$fail > 0 ? 1 : 0);
