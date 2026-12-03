<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Support\Clock;
use App\Support\Str;

$email = 'cms-browser@example.com';
if (!db()->value('SELECT id FROM users WHERE email = ?', [$email])) {
    $now = Clock::nowUtc();
    $id = db()->insert('users', [
        'public_id' => Str::publicId(),
        'name' => 'CMS Browser QA',
        'email' => $email,
        'password_hash' => password_hash('test-password-123', PASSWORD_DEFAULT),
        'role' => 'admin',
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    db()->insert('user_profiles', ['user_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
    db()->insert('notification_preferences', ['user_id' => $id, 'updated_at' => $now]);
}
if (!db()->value('SELECT id FROM products WHERE slug = ?', ['browser-preview-resource'])) {
    $now = Clock::nowUtc();
    $productId = db()->insert('products', [
        'public_id' => Str::publicId(),
        'name' => 'Browser Preview Resource',
        'slug' => 'browser-preview-resource',
        'short_description' => 'A seeded item for storefront preview acceptance.',
        'description' => 'A sample physical resource used only by automated browser acceptance.',
        'category' => 'QA',
        'product_type' => 'physical',
        'status' => 'published',
        'created_at' => $now,
        'updated_at' => $now,
        'published_at' => $now,
    ]);
    db()->insert('product_pricing', [
        'product_id' => $productId,
        'access_type' => 'standard',
        'price_minor' => 25000,
        'currency' => 'UGX',
        'is_active' => 1,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    db()->insert('product_inventory', [
        'product_id' => $productId,
        'quantity_available' => 10,
        'quantity_reserved' => 0,
        'low_stock_threshold' => 2,
        'updated_at' => $now,
    ]);
}
echo "Browser acceptance administrator and storefront fixture ready.\n";
