<?php

use App\Integrations\Payments\DemoGateway;

T::group('Inventory: quantity and reservation integrity');
T::fresh();
$inventoryProduct = make_product('Inventory Guard Product', 'physical', ['standard' => 12000], 'UGX', 10);
$inventoryRow = db()->one('SELECT * FROM product_inventory WHERE product_id = ?', [$inventoryProduct]);
$inventoryOrder = db()->insert('orders', [
    'public_id' => bin2hex(random_bytes(12)), 'order_number' => 'INV-GUARD-1', 'user_id' => make_user('inventory-guard@example.com'),
    'status' => 'awaiting_payment', 'currency' => 'UGX', 'subtotal_minor' => 12000, 'delivery_minor' => 0,
    'discount_minor' => 0, 'tax_minor' => 0, 'total_minor' => 12000, 'created_at' => \App\Support\Clock::nowUtc(),
    'updated_at' => \App\Support\Clock::nowUtc(),
]);
$inventoryService = new App\Services\InventoryService();
$invalidInventoryCalls = [
    fn() => $inventoryService->reserve(db(), $inventoryProduct, -1, $inventoryOrder),
    fn() => $inventoryService->reserve(db(), $inventoryProduct, 0, $inventoryOrder),
    fn() => $inventoryService->release(db(), $inventoryProduct, -1, $inventoryOrder, 'invalid'),
    fn() => $inventoryService->sell(db(), $inventoryProduct, -1, $inventoryOrder),
    fn() => $inventoryService->returnToStock(db(), $inventoryProduct, -1, $inventoryOrder, 'invalid'),
];
foreach ($invalidInventoryCalls as $invalidCall) {
    $rejected = false;
    try {
        $invalidCall();
    } catch (RuntimeException) {
        $rejected = true;
    }
    T::ok($rejected, 'inventory mutations reject zero or negative quantities');
}
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), (int) $inventoryRow['quantity_available'], 'invalid inventory mutations do not change available stock');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), (int) $inventoryRow['quantity_reserved'], 'invalid inventory mutations do not change reserved stock');
$missingReleaseRejected = false;
try {
    $inventoryService->release(db(), $inventoryProduct, 1, $inventoryOrder, 'missing reservation');
} catch (RuntimeException) {
    $missingReleaseRejected = true;
}
T::ok($missingReleaseRejected, 'releasing more stock than reserved is rejected');
T::eq((int) db()->value('SELECT COUNT(*) FROM inventory_movements WHERE order_id = ?', [$inventoryOrder]), 0, 'rejected inventory mutations do not create audit movements');

$secondInventoryOrder = db()->insert('orders', [
    'public_id' => bin2hex(random_bytes(12)), 'order_number' => 'INV-GUARD-2', 'user_id' => make_user('inventory-guard-two@example.com'),
    'status' => 'awaiting_payment', 'currency' => 'UGX', 'subtotal_minor' => 12000, 'delivery_minor' => 0,
    'discount_minor' => 0, 'tax_minor' => 0, 'total_minor' => 12000, 'created_at' => \App\Support\Clock::nowUtc(),
    'updated_at' => \App\Support\Clock::nowUtc(),
]);
$inventoryService->reserve(db(), $inventoryProduct, 1, $inventoryOrder);
$inventoryService->reserve(db(), $inventoryProduct, 1, $secondInventoryOrder);
$crossOrderReleaseRejected = false;
try {
    $inventoryService->release(db(), $inventoryProduct, 2, $inventoryOrder, 'cross-order over-release');
} catch (RuntimeException) {
    $crossOrderReleaseRejected = true;
}
T::ok($crossOrderReleaseRejected, 'an order cannot release stock reserved by another order');
$crossOrderSaleRejected = false;
try {
    $inventoryService->sell(db(), $inventoryProduct, 2, $inventoryOrder);
} catch (RuntimeException) {
    $crossOrderSaleRejected = true;
}
T::ok($crossOrderSaleRejected, 'an order cannot sell stock reserved by another order');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), 2, 'cross-order sale rejection preserves both reservations');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), 10, 'cross-order sale rejection preserves available stock');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), 2, 'cross-order release rejection preserves both orders reservations');
$inventoryService->release(db(), $inventoryProduct, 1, $inventoryOrder, 'first order cancellation');
$inventoryService->release(db(), $inventoryProduct, 1, $secondInventoryOrder, 'second order cancellation');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), 0, 'each order can release only its own reservation');
$inventoryService->reserve(db(), $inventoryProduct, 2, $secondInventoryOrder);
$inventoryService->sell(db(), $inventoryProduct, 2, $secondInventoryOrder);
$inventoryService->returnToStock(db(), $inventoryProduct, 2, $secondInventoryOrder, 'test return');
$duplicateReturnRejected = false;
try {
    $inventoryService->returnToStock(db(), $inventoryProduct, 2, $secondInventoryOrder, 'duplicate test return');
} catch (RuntimeException) {
    $duplicateReturnRejected = true;
}
T::ok($duplicateReturnRejected, 'an order cannot return more stock than it previously sold');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$inventoryProduct]), 10, 'duplicate return rejection preserves the correct available stock');
T::eq((int) db()->value("SELECT COUNT(*) FROM inventory_movements WHERE order_id = ? AND movement_type = 'return'", [$secondInventoryOrder]), 1, 'only one return movement is recorded for the sold quantity');


T::group('Commerce: in-person course delivery fees');
T::fresh();
make_user('course-fee-admin@example.com', 'Course Fee Admin', 'admin');
$feeBuyerId = make_user('course-fee-buyer@example.com', 'Course Fee Buyer');
$feeCourseId = make_course('In-person Delivery Course', 'physical', 25000);
$feeAdmin = new Client();
$feeAdmin->login('course-fee-admin@example.com');
$feeAdmin->post('/admin/courses/' . $feeCourseId . '/pricing', [
    'currency' => 'UGX', 'price' => '25000', 'delivery_fee' => '5000',
]);
T::eq((int) db()->value('SELECT delivery_fee_minor FROM course_pricing WHERE course_id = ? AND is_active = 1', [$feeCourseId]), 5000, 'admin pricing saves the in-person delivery fee in minor units');
$feeBuyer = new Client();
$feeBuyer->login('course-fee-buyer@example.com');
$feeSlug = db()->value('SELECT slug FROM courses WHERE id = ?', [$feeCourseId]);
T::eq($feeBuyer->get('/courses/' . $feeSlug)->status, 200, 'in-person course detail page renders');
T::contains($feeBuyer->body(), 'UGX 5,000', 'public course details disclose the delivery fee');
$feeBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $feeCourseId]);
$feeCart = new \\App\\Services\\CartService();
$feeLines = $feeCart->lines();
$feeTotals = $feeCart->totals($feeLines);
T::eq((int) $feeLines[0]['delivery_minor'], 5000, 'cart line includes the server-side course delivery fee');
T::eq($feeTotals['delivery_minor'], 5000, 'cart totals include the in-person delivery fee');
T::eq($feeTotals['total_minor'], 30000, 'cart total reconciles course price and delivery');
T::eq($feeTotals['has_physical'], true, 'in-person course checkout requires delivery details');
$feeBuyer->post('/checkout', ['billing_name' => 'Course Fee Buyer', 'billing_email' => 'course-fee-buyer@example.com', 'provider' => 'demo']);
T::eq((int) db()->value('SELECT COUNT(*) FROM orders'), 0, 'checkout cannot place an in-person course order without delivery details');
$feeBuyer->post('/checkout', [
    'billing_name' => 'Course Fee Buyer', 'billing_email' => 'course-fee-buyer@example.com', 'provider' => 'demo',
    'ship_name' => 'Course Fee Buyer', 'ship_phone' => '+256700000000', 'ship_line1' => 'Plot 10',
    'ship_city' => 'Kampala', 'ship_country' => 'Uganda',
]);
$feeOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$feeItem = db()->one('SELECT * FROM order_items WHERE order_id = ?', [$feeOrder['id']]);
T::eq((int) $feeOrder['subtotal_minor'], 25000, 'course subtotal remains the course price');
T::eq((int) $feeOrder['delivery_minor'], 5000, 'order snapshots the course delivery fee');
T::eq((int) $feeOrder['total_minor'], 30000, 'payable order total includes the delivery fee');
T::eq((int) $feeItem['delivery_minor'], 5000, 'order item keeps an immutable delivery fee snapshot');
$feeShipping = json_decode((string) $feeOrder['shipping_snapshot_json'], true);
T::eq($feeShipping['city'], 'Kampala', 'in-person course delivery address is snapshotted with the order');
T::eq((int) db()->value('SELECT COUNT(*) FROM shipments WHERE order_id = ?', [$feeOrder['id']]), 0, 'in-person course delivery fees do not incorrectly create product shipments');


use App\Integrations\Payments\DpoGateway;
use App\Core\Config;
use App\Core\Env;
use App\Services\CartService;
use App\Services\PaymentService;
use App\Services\OrderService;
use App\Services\ReimbursementService;

function shop(): array
{
    T::fresh();
    make_user('boss@example.com', 'Boss', 'admin');
    $uid = make_user('buyer@example.com', 'Buyer One');
    $c = new Client();
    $c->login('buyer@example.com');
    return [$c, $uid];
}

function pay_demo(Client $c, string $outcome = 'successful'): void
{
    $loc = $c->loc();
    $ref = basename($loc);
    $c->get($loc);
    $c->post('/payments/demo/' . $ref, ['outcome' => $outcome]);
    $c->follow();
}

T::group('Commerce: guest cart merge preserves duplicate quantities');
T::fresh();
$mergeUserId = make_user('merge-cart@example.com', 'Merge Cart Buyer');
$mergeProductId = make_product('Merge Cart Guide', 'physical', ['standard' => 12000], 'UGX', 20);
$now = \App\Support\Clock::nowUtc();
$guestKey = bin2hex(random_bytes(24));
$guestCartId = db()->insert('carts', [
    'user_id' => null,
    'session_key_hash' => hash('sha256', $guestKey),
    'status' => 'active',
    'created_at' => $now,
    'updated_at' => $now,
]);
$userCartId = db()->insert('carts', [
    'user_id' => $mergeUserId,
    'session_key_hash' => null,
    'status' => 'active',
    'created_at' => $now,
    'updated_at' => $now,
]);
foreach ([[$userCartId, 3], [$guestCartId, 2]] as [$cartId, $quantity]) {
    db()->insert('cart_items', [
        'cart_id' => $cartId,
        'item_type' => 'product',
        'item_id' => $mergeProductId,
        'access_type' => 'standard',
        'quantity' => $quantity,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}
(new CartService())->mergeGuestCart($guestKey, $mergeUserId);
T::eq((int) db()->value('SELECT quantity FROM cart_items WHERE cart_id = ? AND item_id = ?', [$userCartId, $mergeProductId]), 5, 'guest and signed-in duplicate product quantities are combined');
T::eq(db()->value('SELECT status FROM carts WHERE id = ?', [$guestCartId]), 'abandoned', 'merged guest cart is closed after transfer');
T::eq((int) db()->value("SELECT COUNT(*) FROM carts WHERE user_id = ? AND status = 'active'", [$mergeUserId]), 1, 'merge leaves one active signed-in cart');

T::group('Commerce: cart creation and line mutations are serialized');
T::fresh();
$cartBuyerId = make_user('cart-lock@example.com', 'Cart Lock Buyer');
$cartBuyer = new Client();
$cartBuyer->login('cart-lock@example.com');
$cartProductId = make_product('Cart Lock Guide', 'physical', ['standard' => 12000], 'UGX', 20);
$cartService = new CartService();
$cartService->add('product', $cartProductId, 'standard', 2);
$cartService->add('product', $cartProductId, 'standard', 3);
$activeCart = $cartService->cart(false);
T::eq((int) db()->value("SELECT COUNT(*) FROM carts WHERE user_id = ? AND status = 'active'", [$cartBuyerId]), 1, 'repeated cart access keeps one active cart');
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE cart_id = ? AND item_id = ?', [$activeCart['id'], $cartProductId]), 1, 'repeated add requests keep one product line');
T::eq((int) db()->value('SELECT quantity FROM cart_items WHERE cart_id = ? AND item_id = ?', [$activeCart['id'], $cartProductId]), 5, 'serialized product additions preserve the combined quantity');
$cartLineId = (int) db()->value('SELECT id FROM cart_items WHERE cart_id = ? AND item_id = ?', [$activeCart['id'], $cartProductId]);
$cartService->update($cartLineId, 4);
T::eq((int) db()->value('SELECT quantity FROM cart_items WHERE id = ?', [$cartLineId]), 4, 'cart quantity updates are committed inside the active-cart transaction');
$cartService->remove($cartLineId);
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE id = ?', [$cartLineId]), 0, 'cart line removal is committed inside the active-cart transaction');

$cartCourseId = make_course('Single Cart Course', 'app', 25000);
$cartService->add('course', $cartCourseId, null, 1);
$cartService->add('course', $cartCourseId, null, 1);
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE cart_id = ? AND item_type = ? AND item_id = ?', [$activeCart['id'], 'course', $cartCourseId]), 1, 'repeated course additions do not create duplicate nullable-access lines');

T::group('Commerce: free course');
[$c, $uid] = shop();
$free = make_course('Free Course', 'app', 0);
$slug = db()->value('SELECT slug FROM courses WHERE id = ?', [$free]);
$c->post('/cart/add', ['item_type' => 'course', 'item_id' => $free]);
T::eq($c->loc(), '/cart', 'adding a course goes to the cart');
$c->post('/checkout', ['billing_name' => 'Buyer One', 'billing_email' => 'buyer@example.com']);
T::contains($c->loc(), '/dashboard/orders/', 'free checkout completes without a payment provider');
T::eq((int) db()->value("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ? AND status = 'active'", [$uid, $free]), 1, 'free enrolment created');
T::eq(db()->value('SELECT status FROM orders ORDER BY id DESC LIMIT 1'), 'paid', 'free order marked paid');
T::eq((int) db()->value("SELECT COUNT(*) FROM payments WHERE provider = 'free' AND amount_minor = 0 AND status = 'successful'"), 1, 'zero-amount payment record kept for audit');
$c->post('/cart/add', ['item_type' => 'course', 'item_id' => $free]);
$c->follow();
T::contains($c->body(), 'already enrolled', 'cannot buy a course you already own');

T::group('Commerce: paid course through the demo gateway');
[$c, $uid] = shop();
$course = make_course('Paid Course', 'app', 50000);
$c->post('/cart/add', ['item_type' => 'course', 'item_id' => $course, 'price' => '1', 'unit_minor' => '1']);
$c->get('/cart');
T::contains($c->body(), 'UGX 50,000', 'cart shows the server-side price (client price fields ignored)');
$c->post('/checkout', ['billing_name' => 'Buyer', 'billing_email' => 'buyer@example.com', 'provider' => 'demo']);
T::contains($c->loc(), '/payments/demo/', 'checkout redirects to the provider page');
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
T::eq($order['status'], 'awaiting_payment', 'order awaits payment');
$orderCountBeforeReplay = (int) db()->value('SELECT COUNT(*) FROM orders');
$replayRejected = false;
try {
    (new OrderService())->createFromCart($uid, null, ['name' => 'Buyer', 'email' => 'buyer@example.com']);
} catch (RuntimeException $e) {
    $replayRejected = true;
}
T::ok($replayRejected, 'a converted cart cannot be checked out again');
T::eq((int) db()->value('SELECT COUNT(*) FROM orders'), $orderCountBeforeReplay, 'replaying checkout does not create a second order');
$duplicateBlocked = false;
try {
    (new PaymentService())->initiate($order, 'demo');
} catch (RuntimeException $e) {
    $duplicateBlocked = str_contains($e->getMessage(), 'already in progress');
}
T::ok($duplicateBlocked, 'a second payment cannot be started while the first is pending');
T::eq((int) db()->value('SELECT COUNT(*) FROM payments WHERE order_id = ?', [$order['id']]), 1, 'duplicate payment attempt does not create another provider transaction');
T::eq((int) $order['total_minor'], 50000, 'order total equals server price');
T::eq((int) $order['total_minor'], (int) $order['subtotal_minor'] + (int) $order['delivery_minor'] + (int) $order['tax_minor'] - (int) $order['discount_minor'], 'order totals reconcile');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$uid]), 0, 'no access before payment is verified');
$loc = $c->loc();
$ref = basename($loc);
$c->get($loc);
$c->post('/payments/demo/' . $ref, ['outcome' => 'successful']);
T::contains($c->loc(), '/payments/return/', 'provider returns the student to us');
$c->follow();
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$uid]), 1, 'enrolment is created after server-side verification');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$order['id']]), 'paid', 'order becomes paid');
$payment = db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
T::eq($payment['status'], 'successful', 'payment successful');
T::ok(!empty($payment['verified_at']) && !empty($payment['transaction_reference']), 'verification time and provider reference recorded');
$c->get('/payments/return/' . $payment['public_id']);
$c->get('/payments/return/' . $payment['public_id']);
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$uid]), 1, 'replaying the return URL does not duplicate enrolments');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE type = 'payment'"), 1, 'only one payment notification');
T::eq((int) db()->value('SELECT COUNT(*) FROM notification_outbox WHERE dedupe_key = ?', ['order:' . $order['id'] . ':payment-received']), 1, 'payment confirmation email is queued once despite repeated returns');

$other = new Client();
make_user('other@example.com');
$other->login('other@example.com');
T::eq($other->get('/payments/return/' . $payment['public_id'])->status, 404, "another user cannot touch someone else's payment");
T::eq($other->get('/dashboard/orders/' . $order['public_id'])->status, 404, "another user cannot open someone else's order");

T::group('Commerce: declined, cancelled and tampered payments');
[$c, $uid] = shop();
$course = make_course('Decline Course', 'app', 20000);
$c->post('/cart/add', ['item_type' => 'course', 'item_id' => $course]);
$c->post('/checkout', ['billing_name' => 'B', 'billing_email' => 'buyer@example.com', 'provider' => 'demo']);
pay_demo($c, 'failed');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments'), 0, 'declined payment grants nothing');
T::eq(db()->value('SELECT status FROM payments ORDER BY id DESC LIMIT 1'), 'failed', 'payment marked failed');
T::eq(db()->value('SELECT status FROM orders ORDER BY id DESC LIMIT 1'), 'awaiting_payment', 'order stays payable for a retry');

$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$svc = new PaymentService();
$init = $svc->initiate($order, 'demo');
$p = $init['payment'];
$res = $svc->apply((int) $p['id'], ['status' => 'successful', 'amount_minor' => 1, 'currency' => 'UGX', 'transaction_reference' => 'X']);
T::eq($res['status'], 'failed', 'a payment for the wrong amount is rejected');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments'), 0, 'amount mismatch grants nothing');
$init = $svc->initiate($order, 'demo');
$res = $svc->apply((int) $init['payment']['id'], ['status' => 'successful', 'amount_minor' => 20000, 'currency' => 'USD', 'transaction_reference' => 'X']);
T::eq($res['status'], 'failed', 'a payment in the wrong currency is rejected');
$init = $svc->initiate($order, 'demo');
$pendingEvent = $svc->apply((int) $init['payment']['id'], ['status' => 'pending'], 'evt-pending-1', 'PAYMENT.PENDING');
T::eq($pendingEvent['status'], 'pending', 'provider pending event remains pending');
$pendingEventReplay = $svc->apply((int) $init['payment']['id'], ['status' => 'pending'], 'evt-pending-1', 'PAYMENT.PENDING');
T::ok(!empty($pendingEventReplay['duplicate']), 'the same provider pending event is processed only once');
T::eq(db()->value("SELECT processing_status FROM payment_events WHERE provider = 'demo' AND provider_event_id = ?", ['evt-pending-1']), 'processed', 'pending provider events are marked processed for idempotent replay');
$ok = $svc->apply((int) $init['payment']['id'], ['status' => 'successful', 'amount_minor' => 20000, 'currency' => 'UGX', 'transaction_reference' => 'OK1'], 'evt-1', 'PAYMENT.OK');
T::eq($ok['status'], 'successful', 'a matching verified payment succeeds');
$again = $svc->apply((int) $init['payment']['id'], ['status' => 'successful', 'amount_minor' => 20000, 'currency' => 'UGX', 'transaction_reference' => 'OK1'], 'evt-1', 'PAYMENT.OK');
T::ok(!empty($again['duplicate']), 'the same provider event is processed only once');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments'), 1, 'still exactly one enrolment after duplicate events');
$refused = false;
try {
    $svc->initiate(db()->one('SELECT * FROM orders WHERE id = ?', [$order['id']]), 'demo');
} catch (Throwable $e) {
    $refused = true;
}
T::ok($refused, 'a paid order cannot be paid again');


T::group('Commerce: late verified payment on a cancelled order');
[$c, $uid] = shop();
$course = make_course('Late Payment Course', 'app', 30000);
$c->post('/cart/add', ['item_type' => 'course', 'item_id' => $course]);
$c->post('/checkout', ['billing_name' => 'Buyer', 'billing_email' => 'buyer@example.com', 'provider' => 'demo']);
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$payment = db()->one('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$order['id']]);
T::ok((new OrderService())->cancelUnpaid((int) $order['id']), 'unpaid order can be cancelled while payment is unresolved');
$late = (new PaymentService())->apply((int) $payment['id'], [
    'status' => 'successful',
    'amount_minor' => 30000,
    'currency' => 'UGX',
    'transaction_reference' => 'LATE-OK',
]);
T::eq($late['status'], 'successful', 'a provider-confirmed late payment is recorded accurately');
T::ok(!empty($late['review_required']), 'late payment is flagged for manual review');
T::eq(db()->value('SELECT failure_reason FROM payments WHERE id = ?', [$payment['id']]), 'paid_order_not_payable_manual_review', 'manual review reason is persisted');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$order['id']]), 'cancelled', 'cancelled order is not silently reopened');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$uid]), 0, 'late payment does not silently grant course access');


T::group('DPO push payment callback validation');
$dpo = new DpoGateway();
$validDpoCallback = '<?xml version="1.0" encoding="utf-8"?><API3G><Result>000</Result><TransactionToken>token-123</TransactionToken><TransactionRef>payment-public-id</TransactionRef><TransactionApproval>approval-456</TransactionApproval><FraudAlert>000</FraudAlert></API3G>';
$parsedDpo = $dpo->processWebhook([], $validDpoCallback);
T::eq($parsedDpo['valid'], true, 'a structurally valid successful DPO callback is accepted for server verification');
T::eq($parsedDpo['provider_reference'], 'token-123', 'DPO transaction token is extracted');
T::eq($parsedDpo['company_reference'], 'payment-public-id', 'DPO company reference is extracted for payment ownership matching');
T::eq($parsedDpo['event_type'], 'pushPayments', 'DPO push callback event is classified');
T::ok(str_starts_with($parsedDpo['event_id'], 'dpo-'), 'DPO callback receives a deterministic idempotency reference');
$otherPaymentCallback = str_replace('<TransactionRef>payment-public-id</TransactionRef>', '<TransactionRef>another-payment-id</TransactionRef>', $validDpoCallback);
T::ok($dpo->processWebhook([], $parsedDpo['valid'] ? $otherPaymentCallback : '')['event_id'] !== $parsedDpo['event_id'], 'DPO replay identifiers are scoped to both transaction token and merchant reference');
$badDpoResult = str_replace('<Result>000</Result>', '<Result>900</Result>', $validDpoCallback);
T::eq($dpo->processWebhook([], $badDpoResult)['valid'], false, 'unpaid DPO callbacks are rejected');
$badDpoFraud = str_replace('<FraudAlert>000</FraudAlert>', '<FraudAlert>006</FraudAlert>', $validDpoCallback);
T::eq($dpo->processWebhook([], $badDpoFraud)['valid'], true, 'callback metadata is not treated as authoritative; verifyToken performs the fraud assessment');
$missingDpoReference = str_replace('<TransactionRef>payment-public-id</TransactionRef>', '', $validDpoCallback);
T::eq($dpo->processWebhook([], $missingDpoReference)['valid'], false, 'DPO callbacks without a company reference are rejected');
T::eq($dpo->processWebhook([], '<API3G><Result>000</API3G>')['valid'], false, 'malformed DPO callback XML is rejected');
T::eq($dpo->processWebhook([], str_repeat('x', 16385))['valid'], false, 'oversized DPO callback bodies are rejected');
T::eq($dpo->processWebhook([], '<!DOCTYPE API3G [<!ENTITY x "boom">]><API3G><Result>000</Result><TransactionToken>token</TransactionToken><TransactionRef>ref</TransactionRef></API3G>')['valid'], false, 'DPO callback documents containing a DTD or entity declaration are rejected');
T::eq($dpo->processWebhook([], '<Other><Result>000</Result><TransactionToken>token</TransactionToken><TransactionRef>ref</TransactionRef></Other>')['valid'], false, 'DPO callback XML must use the API3G root element');

T::group('DPO webhook request hardening');
T::fresh();
$webhookClient = new Client();
$webhookClient->ip = '198.51.100.41';
$wrongType = $webhookClient->post('/payments/webhook/dpo', [], ['Content-Type' => 'application/json']);
T::eq($wrongType->status, 415, 'DPO webhook rejects a non-XML content type');
$tooLarge = $webhookClient->post('/payments/webhook/dpo', [], ['Content-Length' => '16385']);
T::eq($tooLarge->status, 413, 'DPO webhook rejects an oversized declared body before reading it');
$webhookClient->ip = '198.51.100.42';
$lastWebhook = null;
for ($i = 0; $i < 30; $i++) {
    $lastWebhook = $webhookClient->post('/payments/webhook/dpo');
}
T::eq($lastWebhook->status, 400, 'well-formed route requests reach callback validation within the rate window');
$throttled = $webhookClient->post('/payments/webhook/dpo');
T::eq($throttled->status, 429, 'DPO webhook has an endpoint-specific per-IP rate limit');
T::contains($throttled->body, '<Response>ERROR</Response>', 'throttled DPO callbacks receive an XML protocol response');
T::ok(isset($throttled->headers['Retry-After']), 'throttled DPO callbacks receive a retry-after hint');

T::group('Commerce: expired enrollment renewal');
[$c, $uid] = shop();
$renewalCourse = make_course('Renewal Course', 'app', 0);
$oldEnrollment = (new App\Services\FulfilmentService())->enrol(db(), $uid, $renewalCourse, null, 'Renewal Course');
db()->update('enrollments', ['expires_at' => App\Support\Clock::plusMinutes(-1)], 'id = ?', [$oldEnrollment]);
$newEnrollment = (new App\Services\FulfilmentService())->enrol(db(), $uid, $renewalCourse, null, 'Renewal Course');
T::ok($newEnrollment !== $oldEnrollment, 'a repurchase creates a fresh enrollment after the previous access expires');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$oldEnrollment]), 'expired', 'the expired enrollment is closed before renewal');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$newEnrollment]), 'active', 'the renewed enrollment grants active access');
T::eq((int) (new App\Services\CourseService())->activeEnrollment($uid, $renewalCourse)['id'], $newEnrollment, 'the new enrollment is the one used for course access');
T::group('Commerce: suspended enrollments cannot be bypassed by repurchase');
[$c, $suspendedUser] = shop();
$suspendedCourse = make_course('Suspended Course', 'app', 0);
$suspendedEnrollment = (new App\Services\FulfilmentService())->enrol(db(), $suspendedUser, $suspendedCourse, null, 'Suspended Course');
db()->update('enrollments', ['status' => 'suspended'], 'id = ?', [$suspendedEnrollment]);
$suspendedBlocked = false;
try {
    (new App\Services\FulfilmentService())->enrol(db(), $suspendedUser, $suspendedCourse, null, 'Suspended Course');
} catch (RuntimeException) {
    $suspendedBlocked = true;
}
T::ok($suspendedBlocked, 'a suspended enrollment cannot be bypassed by creating another enrollment');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$suspendedEnrollment]), 'suspended', 'the administrative suspension remains in force');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ?', [$suspendedUser, $suspendedCourse]), 1, 'repurchase does not create a second enrollment while suspended');
