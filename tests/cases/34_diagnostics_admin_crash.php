<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Application;
use App\Core\Kernel;
use App\Core\Request;

// Simulate the missing $navGroups variable in the admin layout
T::group('Diagnostics: Admin layout rendering');
T::fresh();
$user = make_user('admin@example.com', 'Admin', 'admin');
session()->set('user_id', $user);

// Requesting a page that triggers the admin layout
$response = Request::make('GET', '/admin');
$handler = function() use ($response) {
    return \App\Core\Kernel::handle($response);
};

// We want to verify that rendering the admin layout doesn't crash even if $navGroups is missing.
// We simulate this by rendering the view manually without passing $navGroups.

$crashDetected = false;
try {
    \App\Core\View::render('layouts/admin', ['content' => 'Test Content']);
} catch (\Throwable $e) {
    $crashDetected = true;
    echo "Crash detected: " . $e->getMessage() . "\n";
}

T::ok(!$crashDetected, 'Admin layout renders successfully even when navGroups is not provided');
