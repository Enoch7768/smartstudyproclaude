<?php

$path = \\App\\Core\\PrivatePath::resolve((string) env('DB_PATH', 'storage/database/smartstudypro.sqlite'), 'DB_PATH', true);

return [
    'path' => $path,
    'wal' => env('DB_WAL', false) === true,
    'busy_timeout' => 5000,
];
