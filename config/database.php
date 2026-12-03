<?php

$path = (string) env('DB_PATH', 'storage/database/smartstudypro.sqlite');
if ($path !== ':memory:' && !preg_match('#^(/|[A-Za-z]:[\\\\/])#', $path)) {
    $path = BASE_PATH . '/' . $path;
}

return [
    'path' => $path,
    'wal' => env('DB_WAL', false) === true,
    'busy_timeout' => 5000,
];
