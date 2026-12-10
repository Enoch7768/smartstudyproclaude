<?php

use App\Integrations\Payments\DemoGateway;
use App\Integrations\Payments\DpoGateway;
use App\Integrations\Payments\PayPalGateway;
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
$badDpoResult = str_replace('<Result>000</Result>', '<Result>900</Result>', $validDpoCallback);
T::eq($dpo->processWebhook([], $badDpoResult)['valid'], false, 'unpaid DPO callbacks are rejected');
$badDpoFraud = str_replace('<FraudAlert>000</FraudAlert>', '<FraudAlert>006</FraudAlert>', $validDpoCallback);
T::eq($dpo->processWebhook([], $badDpoFraud)['valid'], true, 'callback metadata is not treated as authoritative; verifyToken performs the fraud assessment');
$missingDpoReference = str_replace('<TransactionRef>payment-public-id</TransactionRef>', '', $validDpoCallback);
T::eq($dpo->processWebhook([], $missingDpoReference)['valid'], false, 'DPO callbacks without a company reference are rejected');
T::eq($dpo->processWebhook([], '<API3G><Result>000</API3G>')['valid'], false, 'malformed DPO callback XML is rejected');
T::eq($dpo->processWebhook([], str_repeat('x', 16385))['valid'], false, 'oversized DPO callback bodies are rejected');

T::group('PayPal ambiguous capture responses remain recoverable');
$paypalError = new ReflectionMethod(PayPalGateway::class, 'captureErrorResult');
$paypalError->setAccessible(true);
foreach ([0, 408, 425, 429, 500, 502, 503] as $status) {
    T::eq($paypalError->invoke(new PayPalGateway(), $status)['status'], 'pending', 'transient PayPal capture response ' . $status . ' stays pending for reconciliation');
}
foreach ([400, 401, 403, 422] as $status) {
    T::eq($paypalError->invoke(new PayPalGateway(), $status)['status'], 'failed', 'definitive PayPal capture rejection ' . $status . ' is not treated as a successful payment');
}

T::group('PayPal production mode and capture state normalization');
$originalMode = (string) config('payments.paypal.mode', 'sandbox');
$paypalGateway = new PayPalGateway();
$baseMethod = new ReflectionMethod($paypalGateway, 'base');
$baseMethod->setAccessible(true);
Env::set('PAYPAL_MODE', 'production');
Config::flush();
T::eq($baseMethod->invoke($paypalGateway), 'https://api-m.paypal.com', 'documented production mode selects the live PayPal API');
Env::set('PAYPAL_MODE', 'live');
Config::flush();
T::eq($baseMethod->invoke(new PayPalGateway()), 'https://api-m.paypal.com', 'live mode selects the live PayPal API');
Env::set('PAYPAL_MODE', 'sandbox');
Config::flush();
T::eq($baseMethod->invoke(new PayPalGateway()), 'https://api-m.sandbox.paypal.com', 'sandbox mode selects the sandbox PayPal API');
Env::set('PAYPAL_MODE', 'invalid');
Config::flush();
$invalidModeRejected = false;
try {
    $baseMethod->invoke(new PayPalGateway());
} catch (ReflectionException $e) {
    throw $e;
} catch (Throwable) {
    $invalidModeRejected = true;
}
T::ok($invalidModeRejected, 'invalid PayPal mode cannot silently route live credentials to sandbox');
Env::set('PAYPAL_MODE', $originalMode);
Config::flush();
$captureMethod = new ReflectionMethod($paypalGateway, 'captureResult');
$captureMethod->setAccessible(true);
$completedCapture = ['status' => 'COMPLETED', 'id' => 'CAP-1', 'amount' => ['currency_code' => 'USD', 'value' => '12.34']];
T::eq($captureMethod->invoke($paypalGateway, ['purchase_units' => [['payments' => ['captures' => [$completedCapture]]]]])['status'], 'successful', 'completed PayPal capture is successful');
$pendingCapture = $completedCapture;
$pendingCapture['status'] = 'PENDING';
T::eq($captureMethod->invoke(new PayPalGateway(), ['purchase_units' => [['payments' => ['captures' => [$pendingCapture]]]]])['status'], 'pending', 'pending PayPal capture is not fulfilled');
$deniedCapture = $completedCapture;
$deniedCapture['status'] = 'DENIED';
T::eq($captureMethod->invoke(new PayPalGateway(), ['purchase_units' => [['payments' => ['captures' => [$deniedCapture]]]]])['status'], 'failed', 'denied PayPal capture is failed rather than left pending');
$declinedCapture = $completedCapture;
$declinedCapture['status'] = 'DECLINED';
T::eq($captureMethod->invoke(new PayPalGateway(), ['purchase_units' => [['payments' => ['captures' => [$declinedCapture]]]]])['status'], 'failed', 'declined PayPal capture is failed rather than left pending');
$missingCaptureId = $completedCapture;
unset($missingCaptureId['id']);
T::eq($captureMethod->invoke(new PayPalGateway(), ['purchase_units' => [['payments' => ['captures' => [$missingCaptureId]]]]])['status'], 'failed', 'capture without a transaction reference is never accepted as paid');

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
