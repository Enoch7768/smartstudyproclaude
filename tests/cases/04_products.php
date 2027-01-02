<?php

use App\Services\CartService;
use App\Services\MediaService;
use App\Services\PaymentService;
use App\Services\ReimbursementService;
use App\Services\OrderService;
use App\Services\ProductService;
use App\Services\StorefrontLayoutService;
use App\Support\Clock;

function buy_all(Client $c, string $provider = 'demo', array $extra = []): void
{
    $c->post('/checkout', $extra + ['billing_name' => 'B', 'billing_email' => 'buyer@example.com', 'provider' => $provider]);
    if (str_contains($c->loc(), '/payments/demo/')) {
        $ref = basename($c->loc());
        $c->get($c->loc());
        $c->post('/payments/demo/' . $ref, ['outcome' => 'successful']);
        $c->follow();
    }
}

$ship = ['ship_name' => 'R', 'ship_phone' => '+256700000000', 'ship_line1' => 'Plot 1', 'ship_city' => 'Kampala', 'ship_country' => 'Uganda'];

// Media format registry covers common image, video, audio and office document containers.
foreach (['gif' => 'images', 'avif' => 'images', 'heic' => 'images', 'mov' => 'videos', 'mkv' => 'videos', 'avi' => 'videos', 'wav' => 'audio', 'flac' => 'audio', 'm4a' => 'audio', 'doc' => 'documents', 'odt' => 'documents', 'xls' => 'documents', 'ppt' => 'documents', 'csv' => 'documents', '7z' => 'documents'] as $extension => $category) {
    T::eq(config('storage.categories')[$extension] ?? null, $category, $extension . ' media format is accepted in the correct category');
}

T::group('Cart merge: preserve incompatible currencies');
T::fresh();
$userId = make_user('merge-user@example.com', 'Merge User');
$userProduct = make_product('UGX Merge Item', 'digital', ['read' => 5000], 'UGX');
$guestProduct = make_product('USD Guest Item', 'digital', ['read' => 700], 'USD');
$now = date('Y-m-d H:i:s');
$userCartId = db()->insert('carts', ['user_id' => $userId, 'session_key_hash' => null, 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
$guestKey = 'guest-cart-currency-test';
$guestCartId = db()->insert('carts', ['user_id' => null, 'session_key_hash' => hash('sha256', $guestKey), 'status' => 'active', 'created_at' => $now, 'updated_at' => $now]);
db()->insert('cart_items', ['cart_id' => $userCartId, 'item_type' => 'product', 'item_id' => $userProduct, 'access_type' => 'read', 'quantity' => 1, 'created_at' => $now, 'updated_at' => $now]);
db()->insert('cart_items', ['cart_id' => $guestCartId, 'item_type' => 'product', 'item_id' => $guestProduct, 'access_type' => 'read', 'quantity' => 1, 'created_at' => $now, 'updated_at' => $now]);
$mergeClient = new Client();
$mergeClient->login('merge-user@example.com');
(new CartService())->mergeGuestCart($guestKey, $userId);
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE cart_id = ?', [$userCartId]), 1, 'different-currency guest items are not merged into the account cart');
T::eq(db()->value('SELECT status FROM carts WHERE id = ?', [$guestCartId]), 'active', 'guest cart remains available rather than being discarded');
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE cart_id = ?', [$guestCartId]), 1, 'guest cart items remain intact');

T::group('Physical products: stock, delivery, fulfilment');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$uid = make_user('buyer@example.com', 'Buyer');
$c = new Client();
$c->login('buyer@example.com');
$book = make_product('Printed Guide', 'physical', ['standard' => 30000], 'UGX', 5, 5000);
$c->post('/cart/add', ['item_type' => 'product', 'item_id' => $book, 'quantity' => 3]);
$c->get('/cart');
T::contains($c->body(), 'UGX 90,000', 'quantity multiplies the server price');
T::contains($c->body(), 'UGX 5,000', 'delivery fee shown');
$c->post('/cart/add', ['item_type' => 'product', 'item_id' => $book, 'quantity' => 9]);
T::contains($c->flashText(), 'left in stock', 'cannot add more than the stock');
$c->post('/checkout', ['billing_name' => 'B', 'billing_email' => 'buyer@example.com', 'provider' => 'demo']);
$c->follow();
T::eq((int) db()->value('SELECT COUNT(*) FROM orders'), 0, 'physical items require delivery details');
buy_all($c, 'demo', $ship);
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
T::eq((int) $order['total_minor'], 95000, 'total includes delivery');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$book]), 0, 'after payment the reservation is converted');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$book]), 2, 'stock decremented once on payment');
T::eq((int) db()->value('SELECT COUNT(*) FROM shipments WHERE order_id = ?', [$order['id']]), 1, 'shipment created for physical items');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$order['id']]), 'processing', 'order is processing until shipped');
T::eq((int) db()->value('SELECT COUNT(*) FROM inventory_movements WHERE order_id = ? AND movement_type = ?', [$order['id'], 'sale']), 1, 'sale movement logged');

$admin = new Client();
$admin->login('boss@example.com');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'processing']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'processing', 'pending shipment can enter preparation');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'pending']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'processing', 'shipment cannot move backwards to pending');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'dispatched']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'processing', 'dispatch without tracking is refused');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'dispatched', 'tracking_number' => 'TRK1', 'carrier' => 'Post']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'dispatched', 'prepared shipment can be dispatched with tracking');
T::ok((bool) db()->value('SELECT shipped_at FROM shipments WHERE order_id = ?', [$order['id']]), 'dispatch timestamp is recorded');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'processing']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'dispatched', 'dispatched shipment cannot move backwards');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'cancelled']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'dispatched', 'dispatched shipment cannot be cancelled in transit');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'delivered']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'delivered', 'dispatched shipment can be delivered');
T::ok((bool) db()->value('SELECT delivered_at FROM shipments WHERE order_id = ?', [$order['id']]), 'delivery timestamp is recorded');
$admin->post('/admin/orders/' . $order['public_id'] . '/shipment', ['status' => 'cancelled', 'tracking_number' => 'CHANGED']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$order['id']]), 'delivered', 'delivered shipment is terminal');
T::eq(db()->value('SELECT tracking_number FROM shipments WHERE order_id = ?', [$order['id']]), 'TRK1', 'closed shipment metadata cannot be rewritten');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$order['id']]), 'fulfilled', 'delivery completes the order');
$c->get('/dashboard/orders/' . $order['public_id']);
T::contains($c->body(), 'TRK1', 'student sees tracking');

T::group('Physical products: shipment cancellation is terminal');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
make_user('cancel-buyer@example.com', 'Buyer');
$cancelBuyer = new Client();
$cancelBuyer->login('cancel-buyer@example.com');
$cancelProduct = make_product('Cancellation Test Book', 'physical', ['standard' => 12000], 'UGX', 3, 0);
$cancelBuyer->post('/cart/add', ['item_type' => 'product', 'item_id' => $cancelProduct]);
buy_all($cancelBuyer, 'demo', $ship);
$cancelOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$cancelAdmin = new Client();
$cancelAdmin->login('boss@example.com');
$cancelAdmin->post('/admin/orders/' . $cancelOrder['public_id'] . '/shipment', ['status' => 'cancelled']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$cancelOrder['id']]), 'cancelled', 'pending shipment can be cancelled');
T::eq(db()->value('SELECT fulfillment_status FROM order_items WHERE order_id = ?', [$cancelOrder['id']]), 'cancelled', 'shipment cancellation closes its order items');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$cancelProduct]), 3, 'cancelling an undispatched shipment restores its sold stock');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$cancelProduct]), 0, 'shipment cancellation does not recreate a checkout reservation');
T::eq((int) db()->value("SELECT quantity_change FROM inventory_movements WHERE order_id = ? AND movement_type = 'return'", [$cancelOrder['id']]), 1, 'shipment cancellation records one positive return movement');
$cancelAdmin->post('/admin/orders/' . $cancelOrder['public_id'] . '/shipment', ['status' => 'cancelled']);
T::eq((int) db()->value("SELECT COUNT(*) FROM inventory_movements WHERE order_id = ? AND movement_type = 'return'", [$cancelOrder['id']]), 1, 'repeated cancellation cannot restore the same stock twice');
$cancelAdmin->post('/admin/orders/' . $cancelOrder['public_id'] . '/shipment', ['status' => 'pending']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$cancelOrder['id']]), 'cancelled', 'cancelled shipment cannot be reopened');
$cancelAdmin->post('/admin/orders/' . $cancelOrder['public_id'] . '/shipment', ['status' => 'delivered']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$cancelOrder['id']]), 'cancelled', 'cancelled shipment cannot be marked delivered');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$cancelOrder['id']]), 'cancelled', 'cancelling every physical item closes the paid order without marking it fulfilled');
T::eq(db()->value('SELECT status FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$cancelOrder['id']]), 'successful', 'shipment cancellation does not misrepresent the payment as refunded');

$processingCancelProduct = make_product('Processing Cancellation Book', 'physical', ['standard' => 14000], 'UGX', 2, 0);
$cancelBuyer->post('/cart/add', ['item_type' => 'product', 'item_id' => $processingCancelProduct]);
buy_all($cancelBuyer, 'demo', $ship);
$processingCancelOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$cancelAdmin->post('/admin/orders/' . $processingCancelOrder['public_id'] . '/shipment', ['status' => 'processing']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$processingCancelOrder['id']]), 'processing', 'pending shipment enters preparation before cancellation');
$cancelAdmin->post('/admin/orders/' . $processingCancelOrder['public_id'] . '/shipment', ['status' => 'cancelled']);
T::eq(db()->value('SELECT status FROM shipments WHERE order_id = ?', [$processingCancelOrder['id']]), 'cancelled', 'prepared shipment may be cancelled before dispatch');
T::eq(db()->value('SELECT fulfillment_status FROM order_items WHERE order_id = ?', [$processingCancelOrder['id']]), 'cancelled', 'prepared shipment cancellation closes the linked order item');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$processingCancelProduct]), 2, 'cancelling a prepared but undispatched shipment restores stock');
T::eq((int) db()->value("SELECT quantity_change FROM inventory_movements WHERE order_id = ? AND movement_type = 'return'", [$processingCancelOrder['id']]), 1, 'prepared shipment cancellation records its return movement');
$cancelAdmin->post('/admin/orders/' . $processingCancelOrder['public_id'] . '/shipment', ['status' => 'delivered']);
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$processingCancelOrder['id']]), 'cancelled', 'cancelling the only prepared shipment closes the paid order as cancelled');
T::eq(db()->value('SELECT status FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$processingCancelOrder['id']]), 'successful', 'prepared shipment cancellation does not imply a payment refund');
$remainingCourse = make_course('Mixed Order Online Course', 'app', 18000);
$remainingPhysical = make_product('Mixed Order Physical Workbook', 'physical', ['standard' => 9000], 'UGX', 2, 0);
$cancelBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $remainingCourse]);
$cancelBuyer->post('/cart/add', ['item_type' => 'product', 'item_id' => $remainingPhysical]);
buy_all($cancelBuyer, 'demo', $ship);
$mixedOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$mixedOrder['id']]), 'processing', 'mixed course and physical order starts in processing');
$cancelAdmin->post('/admin/orders/' . $mixedOrder['public_id'] . '/shipment', ['status' => 'cancelled']);
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$mixedOrder['id']]), 'fulfilled', 'cancelling the only physical shipment closes remaining non-shippable paid items as fulfilled');
T::eq(db()->value('SELECT status FROM enrollments WHERE user_id = ? AND course_id = ?', [db()->value('SELECT user_id FROM orders WHERE id = ?', [$mixedOrder['id']]), $remainingCourse]), 'active', 'shipment cancellation does not revoke a paid course enrollment');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$remainingPhysical]), 2, 'mixed-order shipment cancellation restores physical stock');
T::eq(db()->value('SELECT status FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$mixedOrder['id']]), 'successful', 'mixed-order shipment cancellation leaves payment state truthful');
$supportPhysical = make_product('Mixed Order Support Delivery Item', 'physical', ['standard' => 7000], 'UGX', 2, 0);
$cancelBuyer->post('/cart/add', ['item_type' => 'product', 'item_id' => $supportPhysical]);
buy_all($cancelBuyer, 'demo', $ship);
$supportMixedOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
db()->insert('order_items', [
    'order_id' => $supportMixedOrder['id'], 'item_type' => 'product', 'item_id' => $supportPhysical,
    'item_name_snapshot' => 'Academic support service', 'item_kind_snapshot' => 'support:service',
    'access_type' => null, 'quantity' => 1, 'unit_price_minor' => 0, 'total_price_minor' => 0,
    'delivery_minor' => 0, 'currency' => 'UGX', 'fulfillment_status' => 'not_applicable',
    'created_at' => Clock::nowUtc(),
]);
$cancelAdmin->post('/admin/orders/' . $supportMixedOrder['public_id'] . '/shipment', ['status' => 'cancelled']);
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$supportMixedOrder['id']]), 'paid', 'shipment cancellation leaves an ongoing academic support service paid rather than falsely fulfilled');

T::group('Physical products: reservation, contention, cancellation');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$a = make_user('a@example.com');
$b = make_user('b@example.com');
$ca = new Client();
$ca->login('a@example.com');
$cb = new Client();
$cb->login('b@example.com');
$last = make_product('Last Copy', 'physical', ['standard' => 10000], 'UGX', 1, 0);
$ca->post('/cart/add', ['item_type' => 'product', 'item_id' => $last]);
$cb->post('/cart/add', ['item_type' => 'product', 'item_id' => $last]);
$ca->post('/checkout', $ship + ['billing_name' => 'A', 'billing_email' => 'a@example.com', 'provider' => 'demo']);
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$last]), 1, 'checkout reserves stock');
$cb->post('/checkout', $ship + ['billing_name' => 'B', 'billing_email' => 'b@example.com', 'provider' => 'demo']);
$cb->follow();
T::eq((int) db()->value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$b]), 0, 'second buyer cannot oversell the last unit');
T::contains($cb->body(), 'stock', 'second buyer is told about stock');
$orderA = db()->one('SELECT * FROM orders WHERE user_id = ?', [$a]);
$ca->post('/orders/' . $orderA['public_id'] . '/cancel');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$last]), 0, 'cancelling releases the reservation');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$orderA['id']]), 'cancelled', 'order cancelled');
$cb->get('/cart');
$cb->post('/checkout', $ship + ['billing_name' => 'B', 'billing_email' => 'b@example.com', 'provider' => 'demo']);
T::eq((int) db()->value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$b]), 1, 'released stock can be bought by the next buyer');
db()->run("UPDATE orders SET created_at = datetime('now', '-3 hours') WHERE user_id = ?", [$b]);
db()->run("UPDATE payments SET status = 'initiated', updated_at = datetime('now')");
T::eq((new OrderService())->expireStale(), 0, 'a recent in-flight payment initialization protects an old order from expiry');
db()->run("UPDATE payments SET status = 'pending', updated_at = datetime('now', '-3 hours')");
T::eq((new OrderService())->expireStale(), 1, 'stale unpaid orders expire');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$last]), 0, 'expiry releases held stock');
$checks = (int) db()->value('SELECT COUNT(*) FROM product_inventory WHERE quantity_reserved > quantity_available OR quantity_reserved < 0 OR quantity_available < 0');
T::eq($checks, 0, 'inventory invariants hold');

T::group('Digital products: read vs download entitlements');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$uid = make_user('reader@example.com');
make_user('stranger@example.com');
$pid = make_product('Study Guide', 'digital', ['read' => 5000, 'download' => 12000]);
$pricingService = new ProductService();
$legacyDownloadOnly = make_product('Legacy download-only notes', 'digital', ['download' => 7000]);
T::eq((int) $pricingService->find($legacyDownloadOnly)['read_minor'], 7000, 'legacy download-only product pricing is converted to online-reading pricing');
$mixedCurrencyRejected = false;
try { $pricingService->savePrice($pid, 'download', 15000, 'USD'); } catch (RuntimeException) { $mixedCurrencyRejected = true; }
T::ok($mixedCurrencyRejected, 'digital access prices cannot mix currencies');
T::eq((string) db()->value("SELECT currency FROM product_pricing WHERE product_id = ? AND access_type = 'download' AND is_active = 1", [$pid]), 'UGX', 'rejected mixed-currency update preserves the active download price');
$media = new MediaService();
$tmp = T::$tmp . '/guide.pdf';
pdf_file($tmp);
$m = $media->storeFromPath($tmp, 'guide.pdf', 'private', 1);
db()->insert('product_files', ['product_id' => $pid, 'media_file_id' => $m['id'], 'access_type' => 'both', 'created_at' => App\Support\Clock::nowUtc()]);
$fileId = (int) db()->value('SELECT id FROM product_files WHERE product_id = ?', [$pid]);
$slug = db()->value('SELECT slug FROM products WHERE id = ?', [$pid]);
$c = new Client();
$c->login('reader@example.com');
T::eq($c->get("/dashboard/library/{$slug}/file/{$fileId}")->status, 403, 'no entitlement, no file');
T::eq($c->get("/dashboard/library/{$slug}/download/{$fileId}")->status, 404, 'download endpoint is not registered');
$c->post('/cart/add', ['item_type' => 'product', 'item_id' => $pid, 'access_type' => 'read']);
buy_all($c);
T::eq((int) db()->value("SELECT COUNT(*) FROM digital_entitlements WHERE user_id = ? AND access_type = 'read' AND status = 'active'", [$uid]), 1, 'read entitlement granted after payment');
T::eq((int) db()->value("SELECT COUNT(*) FROM digital_entitlements WHERE access_type = 'download'"), 0, 'buying read access does not grant download');
$r = $c->get("/dashboard/library/{$slug}/file/{$fileId}");
T::eq($r->status, 200, 'reader can stream the file');
T::contains($r->headers['Content-Disposition'], 'inline', 'read access is served inline');
T::contains($r->headers['Cache-Control'] ?? '', 'no-store', 'read-only product streams are never cached');
$inlineAttempt = $c->get("/dashboard/library/{$slug}/file/{$fileId}?download=1");
T::contains($inlineAttempt->headers['Content-Disposition'] ?? '', 'inline', 'read entitlement cannot turn the stream route into a download');
T::eq($c->get("/dashboard/library/{$slug}/download/{$fileId}")->status, 404, 'read-only buyer cannot access a download endpoint');
T::eq($c->get("/dashboard/library/{$slug}/read")->status, 200, 'reader page renders');
$c->post('/cart/add', ['item_type' => 'product', 'item_id' => $pid, 'access_type' => 'read']);
$c->follow();
T::contains($c->body(), 'already have', 'cannot buy the same access twice');
$c->post('/cart/add', ['item_type' => 'product', 'item_id' => $pid, 'access_type' => 'download']);
$c->follow();
T::contains($c->body(), 'downloads are disabled', 'server rejects attempts to purchase a digital download');
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE cart_id = (SELECT id FROM carts WHERE user_id = ? AND status = \'active\' ORDER BY id DESC LIMIT 1) AND item_type = \'product\' AND item_id = ? AND access_type = \'download\'', [$uid, $pid]), 0, 'rejected digital download is not added to the cart');
T::eq((int) db()->value("SELECT COUNT(*) FROM digital_entitlements WHERE user_id = ? AND access_type = 'download'", [$uid]), 0, 'download-only entitlements are not created');
T::eq($c->get("/dashboard/library/{$slug}/download/{$fileId}")->status, 404, 'download route is unavailable even after a forged purchase attempt');
T::eq($c->get("/dashboard/library/{$slug}/read")->status, 200, 'online reader remains available after download purchase is rejected');
$legacyUid = make_user('legacy-reader@example.com');
$legacyOrderItemId = (int) db()->value("SELECT order_item_id FROM digital_entitlements WHERE user_id = ? AND product_id = ? AND access_type = 'read'", [$uid, $pid]);
db()->insert('digital_entitlements', ['user_id' => $legacyUid, 'product_id' => $pid, 'order_item_id' => $legacyOrderItemId, 'access_type' => 'download', 'status' => 'active', 'granted_at' => App\Support\Clock::nowUtc(), 'expires_at' => null]);
$legacyReader = new Client();
$legacyReader->login('legacy-reader@example.com');
T::eq($legacyReader->get("/dashboard/library/{$slug}/read")->status, 200, 'legacy download entitlement is migrated to browser-only reader access');
T::eq($legacyReader->get("/dashboard/library/{$slug}/file/{$fileId}")->status, 200, 'legacy download entitlement can stream supported media inline');
$legacyReader->get('/products/' . $slug);
T::contains($legacyReader->body(), 'You have this', 'legacy download buyer is shown existing online reading ownership');
$s = new Client();
$s->login('stranger@example.com');
T::eq($s->get("/dashboard/library/{$slug}/file/{$fileId}")->status, 403, 'other users cannot stream it');
T::eq((new Client())->get('/media/' . $m['public_id'])->status, 404, 'private media is not served from the public route');
$rng = $c->request('GET', "/dashboard/library/{$slug}/file/{$fileId}", [], ['Range' => 'bytes=0-9']);
T::eq($rng->status, 206, 'range requests are honoured');
$removeRejected = false;
try {
    (new ProductService())->removeFile($pid, $fileId);
} catch (RuntimeException $e) {
    $removeRejected = str_contains($e->getMessage(), 'last file');
}
T::ok($removeRejected, 'cannot remove the last file backing active read access');
$readMedia = $media->storeFromPath($tmp, 'guide-read.pdf', 'private', 1);
$readFileId = db()->insert('product_files', ['product_id' => $pid, 'media_file_id' => $readMedia['id'], 'access_type' => 'read', 'created_at' => App\Support\Clock::nowUtc()]);
$downloadMedia = $media->storeFromPath($tmp, 'guide-download.pdf', 'private', 1);
$downloadFileId = db()->insert('product_files', ['product_id' => $pid, 'media_file_id' => $downloadMedia['id'], 'access_type' => 'download', 'created_at' => App\Support\Clock::nowUtc()]);
T::eq((int) (new ProductService())->removeFile($pid, $fileId), (int) $m['id'], 'a redundant combined file can be removed when separate replacements exist');
$deletePurchasedRejected = false;
try {
    (new ProductService())->delete($pid);
} catch (RuntimeException $e) {
    $deletePurchasedRejected = str_contains($e->getMessage(), 'has been ordered');
}
T::ok($deletePurchasedRejected, 'a product with existing orders and entitlements cannot be deleted');
T::ok((bool) db()->value('SELECT 1 FROM products WHERE id = ?', [$pid]), 'blocked product deletion preserves the purchased product');
T::eq($c->get("/dashboard/library/{$slug}/file/{$readFileId}")->status, 200, 'existing read entitlement remains usable through the replacement file');
T::eq($c->get("/dashboard/library/{$slug}/download/{$downloadFileId}")->status, 404, 'legacy download URLs are no longer available after replacement');
db()->update('products', ['status' => 'archived'], 'id = ?', [$pid]);
$lastReadRejected = false;
try {
    (new ProductService())->removeFile($pid, $readFileId);
} catch (RuntimeException $e) {
    $lastReadRejected = str_contains($e->getMessage(), 'last file');
}
T::ok($lastReadRejected, 'archiving a product does not permit removal of the last file for active entitlements');



T::group('Digital product publishing revalidates files transactionally');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$publishDigitalId = make_product('Publishable Digital Notes', 'digital', ['read' => 4000, 'download' => 8000]);
db()->update('products', ['status' => 'draft', 'description' => 'A digital study resource.'], 'id = ?', [$publishDigitalId]);
$publishDigital = new ProductService();
$publishRejected = false;
try {
    $publishDigital->setStatus($publishDigitalId, 'published');
} catch (RuntimeException $e) {
    $publishRejected = str_contains($e->getMessage(), 'Attach a file');
}
T::ok($publishRejected, 'digital product cannot publish without required files');
T::eq(db()->value('SELECT status FROM products WHERE id = ?', [$publishDigitalId]), 'draft', 'failed publish validation leaves the product in draft');
$publishPath = T::$tmp . '/publish-notes.pdf';
pdf_file($publishPath);
$publishMedia = (new MediaService())->storeFromPath($publishPath, 'publish-notes.pdf', 'private', 1);
db()->insert('product_files', ['product_id' => $publishDigitalId, 'media_file_id' => $publishMedia['id'], 'access_type' => 'both', 'created_at' => App\Support\Clock::nowUtc()]);
$publishDigital->setStatus($publishDigitalId, 'published');
T::eq(db()->value('SELECT status FROM products WHERE id = ?', [$publishDigitalId]), 'published', 'product publishes after the required file is attached');

T::group('Commerce: unpurchased product deletion clears carts atomically');
T::fresh();
make_user('delete-admin@example.com', 'Delete Admin', 'admin');
$deleteBuyerId = make_user('delete-buyer@example.com', 'Delete Buyer');
$deleteBuyer = new Client();
$deleteBuyer->login('delete-buyer@example.com');
$deleteProductId = make_product('Unpurchased Cart Product', 'physical', ['standard' => 9000], 'UGX', 4);
$deleteBuyer->post('/cart/add', ['item_type' => 'product', 'item_id' => $deleteProductId]);
T::eq((int) db()->value("SELECT COUNT(*) FROM cart_items WHERE item_type = 'product' AND item_id = ?", [$deleteProductId]), 1, 'product exists in a customer cart before deletion');
(new ProductService())->delete($deleteProductId);
T::eq((int) db()->value('SELECT COUNT(*) FROM products WHERE id = ?', [$deleteProductId]), 0, 'unowned product can be deleted');
T::eq((int) db()->value("SELECT COUNT(*) FROM cart_items WHERE item_type = 'product' AND item_id = ?", [$deleteProductId]), 0, 'deleting an unpurchased product also removes stale cart lines');

T::group('Storefront product detail layout');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$productLayoutId = make_product('Template Book', 'physical', ['standard' => 18000], 'UGX', 5, 0);
db()->update('products', ['status' => 'published', 'description' => 'A useful study resource.'], 'id = ?', [$productLayoutId]);
$productLayoutSlug = (string) db()->value('SELECT slug FROM products WHERE id = ?', [$productLayoutId]);
$relatedLayoutId = make_product('Companion Notes', 'physical', ['standard' => 12000], 'UGX', 4, 0);
db()->update('products', ['status' => 'published', 'category' => 'Study Guides'], 'id = ?', [$relatedLayoutId]);
db()->update('products', ['category' => 'Study Guides'], 'id = ?', [$productLayoutId]);
$storefrontLayouts = new StorefrontLayoutService();
$storefrontCopy = $storefrontLayouts->copy();
$storefrontCopy['product_related_heading'] = 'More study resources';
$storefrontLayouts->saveCopy($storefrontCopy);
$storefrontLayouts->save('product', ['description', 'gallery', 'purchase', 'related'], ['description', 'gallery', 'purchase', 'related']);
$storefrontClient = new Client();
$storefrontClient->get('/products/' . $productLayoutSlug);
$productPageHtml = $storefrontClient->body();
$descriptionPosition = strpos($productPageHtml, 'ssp-product-description');
$galleryPosition = strpos($productPageHtml, 'ssp-product-cover');
$purchasePosition = strpos($productPageHtml, 'ssp-purchase-card');
$relatedPosition = strpos($productPageHtml, 'ssp-product-related');
T::ok($descriptionPosition !== false && $galleryPosition !== false && $purchasePosition !== false && $relatedPosition !== false, 'product template renders its configured commerce sections');
T::ok($descriptionPosition < $galleryPosition && $galleryPosition < $purchasePosition && $purchasePosition < $relatedPosition, 'product detail sections follow the configured order');
T::contains($productPageHtml, 'Companion Notes', 'related products are selected from the same subject');
T::contains($productPageHtml, 'More study resources', 'product detail page renders the editable related-resources heading');
$storefrontCopy['course_description_heading'] = 'Course details that matter';
$storefrontLayouts->saveCopy($storefrontCopy);
$courseLayoutId = make_course('Editable course detail', 'app', 12000);
$courseLayoutSlug = (string) db()->value('SELECT slug FROM courses WHERE id = ?', [$courseLayoutId]);
$courseLayoutClient = new Client();
$courseLayoutClient->get('/courses/' . $courseLayoutSlug);
T::contains($courseLayoutClient->body(), 'Course details that matter', 'course detail page renders the editable course overview heading');
T::contains($productPageHtml, 'Add to cart', 'custom storefront layout retains the working purchase action');
$purchaseLocked = false;
try {
    $storefrontLayouts->save('product', ['gallery', 'description', 'purchase', 'related'], ['gallery', 'description', 'related']);
} catch (RuntimeException $e) {
    $purchaseLocked = true;
}
T::ok($purchaseLocked, 'storefront layout cannot hide the purchase panel');

T::group('Media upload field normalization');
$multiFiles = App\Core\Request::make('POST', '/admin/media', [], [], ['files' => ['name' => ['one.png', 'two.png', 'empty.png'], 'type' => ['image/png', 'image/png', ''], 'tmp_name' => ['/tmp/one.png', '/tmp/two.png', ''], 'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], 'size' => [100, 200, 0]]])->fileList('files');
T::eq(count($multiFiles), 2, 'multiple upload fields normalize successful files and skip empty slots');
T::eq($multiFiles[1]['name'], 'two.png', 'multiple upload normalization preserves each filename');
$singleFiles = App\Core\Request::make('POST', '/admin/media', [], [], ['file' => ['name' => 'one.png', 'type' => 'image/png', 'tmp_name' => '/tmp/one.png', 'error' => UPLOAD_ERR_OK, 'size' => 100]])->fileList('file');
T::eq(count($singleFiles), 1, 'single upload fields remain supported');
T::group('Media upload safety');
T::fresh();
$media = new MediaService();
$dir = T::$tmp;
file_put_contents("$dir/shell.php", '<?php echo 1;');
file_put_contents("$dir/fake.png", 'this is not an image');
file_put_contents("$dir/ok.png", tiny_png());
file_put_contents("$dir/fake.pdf", "<?php system('id');");
file_put_contents("$dir/empty.txt", '');
$try = function (string $path, string $name, ?array $cats = null) use ($media) {
    try {
        $media->storeFromPath($path, $name, 'public', null, null, $cats);
        return 'accepted';
    } catch (RuntimeException $e) {
        return 'rejected';
    }
};
T::eq($try("$dir/shell.php", 'shell.php'), 'rejected', '.php upload rejected');
T::eq($try("$dir/shell.php", 'shell.png'), 'rejected', 'PHP code renamed to .png rejected by content check');
T::eq($try("$dir/fake.png", 'x.png'), 'rejected', 'non-image with image extension rejected');
T::eq($try("$dir/fake.pdf", 'x.pdf'), 'rejected', 'script posing as PDF rejected');
T::eq($try("$dir/ok.png", 'pic.png'), 'accepted', 'genuine PNG accepted');
T::eq($try("$dir/ok.png", 'pic.phtml'), 'rejected', '.phtml rejected');
T::eq($try("$dir/ok.png", 'pic.png.php'), 'rejected', 'double extension ending in .php rejected');
T::eq($try("$dir/empty.txt", 'e.txt'), 'rejected', 'empty file rejected');
T::eq($try("$dir/ok.png", 'pic.png', ['documents']), 'rejected', 'category restrictions enforced');
$row = db()->one('SELECT * FROM media_files ORDER BY id DESC LIMIT 1');
T::ok(!str_contains($row['stored_name'], 'pic'), 'stored name is random, not user supplied');
T::ok(str_starts_with($media->path($row), realpath(T::$tmp . '/storage')), 'files live in the private storage directory');
$beforeOrphans = glob(config('storage.path') . '/uploads/images/*') ?: [];
$failedInsert = false;
try {
    $media->storeFromPath("$dir/ok.png", 'orphan-check.png', 'public', 999999);
} catch (Throwable) {
    $failedInsert = true;
}
$afterOrphans = glob(config('storage.path') . '/uploads/images/*') ?: [];
T::ok($failedInsert, 'invalid media ownership is rejected by the database');
T::eq(count($afterOrphans), count($beforeOrphans), 'failed media record inserts remove the copied file');
$bad = ['id' => 0, 'storage_path' => '../../etc/passwd'];
$blocked = false;
try {
    $media->path($bad);
} catch (RuntimeException $e) {
    $blocked = true;
}
T::ok($blocked, 'path traversal in storage_path is blocked');
$r = (new Client())->get('/media/' . $row['public_id']);
T::eq($r->status, 200, 'public images are served');
T::eq($r->headers['Content-Type'], 'image/png', 'content type comes from the validated type');
make_user('media-admin@example.com', 'Media Admin', 'admin');
$mediaAdmin = new Client();
$mediaAdmin->login('media-admin@example.com');
$mediaAdmin->get('/admin/media?category=images&q=pic&sort=name');
T::contains($mediaAdmin->body(), 'ssp-admin-media-grid', 'image library uses visual thumbnail cards');
T::contains($mediaAdmin->body(), 'name', 'media library offers name-based sorting');
T::contains($mediaAdmin->body(), 'Sort by', 'media library exposes explicit sort controls');
T::contains($mediaAdmin->body(), 'assets', 'media library displays the asset count');
T::contains($mediaAdmin->body(), 'Save description', 'image library exposes alt-text management');
$mediaAdmin->post('/admin/media/' . $row['id'] . '/alt', ['alt_text' => 'A small blue study icon']);
T::eq(db()->value('SELECT alt_text FROM media_files WHERE id = ?', [$row['id']]), 'A small blue study icon', 'administrator can update image alt text');
$mediaAdmin->get('/admin/media?category=images&q=blue+study');
T::contains($mediaAdmin->body(), 'pic.png', 'media search matches image descriptions');
$mediaSearch = $mediaAdmin->get('/admin/media/search?q=blue+study');
T::eq($mediaSearch->status, 200, 'CMS image picker search endpoint is administrator accessible');
$mediaSearchData = json_decode($mediaSearch->body, true);
T::eq($mediaSearchData['items'][0]['public_id'] ?? '', $row['public_id'], 'image picker search returns matching public media references');
$privateSearch = $mediaAdmin->get('/admin/media/search?category=documents&visibility=private');
T::eq($privateSearch->status, 200, 'shared media picker can browse private document assets');
$privateSearchData = json_decode($privateSearch->body, true);
T::ok(is_array($privateSearchData['items'] ?? null), 'shared media picker returns structured private library results');
T::eq($mediaSearchData['total'] ?? 0, 1, 'image picker search reports total matching images');
$mediaAdmin->post('/admin/media/' . $row['id'] . '/alt', ['alt_text' => str_repeat('x', 161)]);
T::eq(db()->value('SELECT alt_text FROM media_files WHERE id = ?', [$row['id']]), 'A small blue study icon', 'overlong alt text is rejected');
$mediaAdmin->get('/admin/media?category=images');
T::contains($mediaAdmin->body(), 'Replace image', 'image library supports safe file replacement');
$oldPublicId = $row['public_id'];
$oldPath = $media->path($row);
file_put_contents("$dir/replacement.png", tiny_png());
$replaced = $media->replaceFromPath((int) $row['id'], "$dir/replacement.png", 'replacement.png', 1);
T::eq($replaced['public_id'], $oldPublicId, 'media replacement preserves the stable public identifier');
T::eq($replaced['original_name'], 'replacement.png', 'media replacement updates the display filename');
T::eq($replaced['mime_type'], 'image/png', 'media replacement revalidates the new file content');
T::ok(is_file($media->path($replaced)), 'media replacement stores the new file safely');
T::ok(!is_file($oldPath), 'media replacement removes the superseded private storage object');
$wrongCategoryReplace = false;
file_put_contents("$dir/replacement.pdf", "%PDF-1.4\n");
try { $media->replaceFromPath((int) $row['id'], "$dir/replacement.pdf", 'replacement.pdf', 1); } catch (RuntimeException $e) { $wrongCategoryReplace = true; }
T::ok($wrongCategoryReplace, 'media replacement cannot change the existing asset category');

T::group('Reimbursements');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$uid = make_user('buyer@example.com');
$c = new Client();
$c->login('buyer@example.com');
$course = make_course('Online Course', 'app', 40000);
$phys = make_product('Workbook', 'physical', ['standard' => 10000], 'UGX', 5, 0);
$c->post('/cart/add', ['item_type' => 'course', 'item_id' => $course]);
$c->post('/cart/add', ['item_type' => 'product', 'item_id' => $phys]);
buy_all($c, 'demo', $ship);
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$courseItem = db()->one("SELECT * FROM order_items WHERE order_id = ? AND item_type = 'course'", [$order['id']]);
$physItem = db()->one("SELECT * FROM order_items WHERE order_id = ? AND item_type = 'product'", [$order['id']]);
$svc = new ReimbursementService();
T::ok($svc->eligibility((int) $courseItem['id'])['eligible'], 'paid online course is eligible');
$e = $svc->eligibility((int) $physItem['id']);
T::ok(!$e['eligible'] && str_contains($e['reason'], 'Physical'), 'physical products are excluded');
$admin = new Client();
$admin->login('boss@example.com');
$admin->post('/admin/orders/' . $order['public_id'] . '/reimbursements', ['order_item_id' => $physItem['id'], 'amount' => '100', 'reason' => 'Try physical']);
T::eq((int) db()->value('SELECT COUNT(*) FROM reimbursements'), 0, 'cannot create a reimbursement for a physical item via the UI');
$admin->post('/admin/orders/' . $order['public_id'] . '/reimbursements', ['order_item_id' => $courseItem['id'], 'amount' => '50000', 'reason' => 'Too much']);
T::eq((int) db()->value('SELECT COUNT(*) FROM reimbursements'), 0, 'amount above the paid price rejected');
$admin->post('/admin/orders/' . $order['public_id'] . '/reimbursements', ['order_item_id' => $courseItem['id'], 'amount' => '30000', 'reason' => 'Partial request']);
T::eq((int) db()->value('SELECT COUNT(*) FROM reimbursements'), 1, 'valid partial reimbursement recorded');
T::eq($svc->eligibility((int) $courseItem['id'])['remaining'], 10000, 'remaining amount accounts for open requests');
$admin->post('/admin/orders/' . $order['public_id'] . '/reimbursements', ['order_item_id' => $courseItem['id'], 'amount' => '20000', 'reason' => 'Second request']);
T::eq((int) db()->value('SELECT COUNT(*) FROM reimbursements'), 1, 'cumulative reimbursements cannot exceed the paid amount');
$rid = (int) db()->value('SELECT id FROM reimbursements');
$admin->post("/admin/reimbursements/{$rid}/transition", ['to' => 'paid', 'payout_method' => 'dpo', 'payout_reference' => 'DPO-REF-123']);
T::eq(db()->value('SELECT status FROM reimbursements WHERE id = ?', [$rid]), 'pending', 'cannot skip approval');
$admin->post("/admin/reimbursements/{$rid}/transition", ['to' => 'approved']);
$admin->post("/admin/reimbursements/{$rid}/transition", ['to' => 'paid', 'payout_method' => 'dpo', 'payout_reference' => 'DPO-REF-123']);
T::eq(db()->value('SELECT status FROM reimbursements WHERE id = ?', [$rid]), 'approved', 'approved request cannot be marked paid without explicit payout confirmation');
T::eq(db()->value('SELECT paid_at FROM reimbursements WHERE id = ?', [$rid]), null, 'missing payout confirmation cannot create a paid timestamp');
$admin->post("/admin/reimbursements/{$rid}/transition", ['to' => 'paid', 'payout_method' => 'dpo', 'payout_reference' => 'DPO-REF-123', 'payout_note' => 'Refund confirmed in DPO dashboard', 'payout_confirmed' => '1']);
T::eq(db()->value('SELECT status FROM reimbursements WHERE id = ?', [$rid]), 'paid', 'approved request becomes paid only with payout evidence');
T::eq(db()->value('SELECT payout_method FROM reimbursements WHERE id = ?', [$rid]), 'dpo', 'payout method is stored');
T::eq(db()->value('SELECT payout_reference FROM reimbursements WHERE id = ?', [$rid]), 'DPO-REF-123', 'payout reference is stored');
T::ok((bool) db()->value('SELECT paid_at FROM reimbursements WHERE id = ?', [$rid]), 'payout timestamp is recorded');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = 'Reimbursement paid'", [$uid]), 1, 'student is notified only after evidenced payout');
T::ok((int) db()->value("SELECT COUNT(*) FROM admin_audit_logs WHERE action LIKE 'reimbursement.%'")  >= 3, 'reimbursement actions are audited');
$student = new Client();
$student->login('buyer@example.com');
$student->get('/dashboard/orders/' . $order['public_id']);
T::contains($student->body(), 'Paid', 'student order displays the evidenced paid reimbursement state');
T::eq($student->post("/admin/reimbursements/{$rid}/transition", ['to' => 'rejected'])->status, 403, 'students cannot change reimbursements');
$admin->get('/admin/reimbursements?status=paid');
T::contains($admin->body(), 'DPO-REF-123', 'administrator can inspect the payout reference');
T::contains($admin->body(), 'Payout evidence', 'administrator reimbursement list labels payout evidence');
