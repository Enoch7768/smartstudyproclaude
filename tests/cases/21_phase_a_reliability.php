<?php

use App\Services\NotificationOutboxService;
use App\Services\NotificationService;
use App\Support\Clock;
use App\Services\PaymentService;
use App\Services\OrderService;
use App\Integrations\Payments\PaymentGatewayInterface;
use App\Services\BackupService;
use App\Services\MediaService;
use App\Services\EncryptedMediaStorage;

final class FakeOutboxMailer
{
    public int $sent = 0;
    public bool $result = true;

    public function send(string $to, string $subject, string $body): bool
    {
        $this->sent++;
        return $this->result;
    }
}

T::group('Phase A: transactional notification outbox');
T::fresh();
$userId = make_user('outbox@example.com', 'Outbox Student');
$fakeMailer = new FakeOutboxMailer();
app()->set('mailer', fn () => $fakeMailer);
$notes = new NotificationService();
db()->transaction(function () use ($notes, $userId): void {
    $notes->notify($userId, 'payment', 'Payment received', 'Order SSP-100 is confirmed.', '/dashboard/orders/ssp-100', true, 'order:100:payment-received');
    T::eq((int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE dedupe_key = 'order:100:payment-received' AND status = 'pending'"), 1, 'email is durably queued inside the business transaction');
});
T::eq($fakeMailer->sent, 0, 'SMTP is not called while the business transaction is open');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'payment'", [$userId]), 1, 'in-app payment notification remains immediate and transactional');
$notes->notify($userId, 'payment', 'Payment received', 'Order SSP-100 is confirmed.', '/dashboard/orders/ssp-100', true, 'order:100:payment-received');
T::eq((int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE dedupe_key = 'order:100:payment-received'"), 1, 'stable business event key prevents duplicate queue entries');
$dispatch = (new NotificationOutboxService())->dispatch(10);
T::eq($dispatch, ['processed' => 1, 'sent' => 1, 'retried' => 0, 'failed' => 0], 'worker sends queued email after commit');
T::eq($fakeMailer->sent, 1, 'mailer is invoked exactly once for a successful dispatch');
T::eq(db()->value('SELECT status FROM notification_outbox WHERE dedupe_key = ?', ['order:100:payment-received']), 'sent', 'successful delivery is recorded');

T::group('Phase A: outbox retry and crash recovery');
T::fresh();
Clock::$fixed = '2026-12-03 12:00:00';
$userId = make_user('retry@example.com', 'Retry Student');
$fakeMailer = new FakeOutboxMailer();
$fakeMailer->result = false;
app()->set('mailer', fn () => $fakeMailer);
(new NotificationService())->notify($userId, 'order', 'Order update', 'Your order is on its way.', null, true, 'shipment:5:dispatched');
$retry = (new NotificationOutboxService())->dispatch(1);
T::eq($retry, ['processed' => 1, 'sent' => 0, 'retried' => 1, 'failed' => 0], 'temporary mail failure is scheduled for retry');
T::eq((int) db()->value('SELECT attempts FROM notification_outbox'), 1, 'attempt count is incremented when claimed');
T::eq(db()->value('SELECT status FROM notification_outbox'), 'retry', 'temporary failure does not discard the message');
T::eq((int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE next_attempt_at > ?", [Clock::nowUtc()]), 1, 'retry is not immediately eligible');
Clock::$fixed = '2026-12-03 12:01:00';
$fakeMailer->result = true;
$recovered = (new NotificationOutboxService())->dispatch(1);
T::eq($recovered['sent'], 1, 'retry succeeds when the mail transport recovers');
T::eq((int) db()->value('SELECT attempts FROM notification_outbox'), 2, 'retry history is retained');
Clock::$fixed = null;

T::group('Phase A: dispatch safety');
T::fresh();
$userId = make_user('locked@example.com', 'Locked Student');
$fakeMailer = new FakeOutboxMailer();
app()->set('mailer', fn () => $fakeMailer);
(new NotificationService())->notify($userId, 'account', 'Account notice', 'A security update.', null, true, 'account:security-update');
$blocked = false;
try {
    db()->transaction(fn () => (new NotificationOutboxService())->dispatch(1));
} catch (RuntimeException $e) {
    $blocked = str_contains($e->getMessage(), 'after the business transaction commits');
}
T::ok($blocked, 'outbox worker refuses to send inside an open database transaction');
db()->run("UPDATE notification_outbox SET status = 'processing', locked_by = 'crashed-worker', locked_until = ? WHERE id = 1", [Clock::plusMinutes(-1)]);
$recovered = (new NotificationOutboxService())->dispatch(1);
T::eq($recovered['sent'], 1, 'expired worker lease is recovered after a process crash');


final class FakeReconciliationGateway implements PaymentGatewayInterface
{
    public array $outcomes = [];
    public array $calls = [];
    public array $companyReferenceOutcomes = [];
    public array $companyReferenceCalls = [];
    public bool $throwOnInitialize = false;
    public ?\Closure $onInitialize = null;

    public function name(): string { return 'dpo'; }
    public function label(): string { return 'Fake DPO'; }
    public function configured(): bool { return true; }
    public function supportsCurrency(string $currency): bool { return true; }
    public function initialize(array $payment): array
    {
        if ($this->onInitialize !== null) {
            ($this->onInitialize)($payment);
        }
        if ($this->throwOnInitialize) {
            throw new RuntimeException('simulated DPO response timeout');
        }
        return ['redirect_url' => '/fake-dpo', 'provider_reference' => 'fake-dpo-token'];
    }
    public function verify(string $reference): array
    {
        $this->calls[] = $reference;
        $outcome = $this->outcomes[$reference] ?? ['status' => 'pending'];
        if ($outcome === 'throw') {
            throw new RuntimeException('simulated provider timeout');
        }
        return $outcome;
    }
    public function verifyCompanyReference(string $reference): array
    {
        $this->companyReferenceCalls[] = $reference;
        return $this->companyReferenceOutcomes[$reference] ?? ['status' => 'pending'];
    }
    public function processWebhook(array $headers, string $body): array { return []; }
}

T::group('Phase 2: DPO callbacks racing payment initialization');
T::fresh();
$raceBuyerId = make_user('dpo-race@example.com', 'DPO Race Buyer');
$raceBuyer = new Client();
$raceBuyer->login('dpo-race@example.com');
$makeRaceOrder = function (string $title) use ($raceBuyer): array {
    $courseId = make_course($title, 'app', 27000);
    $raceBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
    $raceBuyer->post('/checkout', ['billing_name' => 'DPO Race Buyer', 'billing_email' => 'dpo-race@example.com', 'provider' => 'demo']);
    $order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
    db()->update('payments', ['status' => 'failed', 'failure_reason' => 'test_replaced_by_dpo'], 'order_id = ?', [$order['id']]);
    return $order;
};
$raceOrder = $makeRaceOrder('DPO callback before initialize returns');
$raceGateway = new FakeReconciliationGateway();
$racePayments = new PaymentService(gateways: ['dpo' => $raceGateway]);
$raceGateway->onInitialize = function (array $payment) use ($racePayments): void {
    $racePayments->apply((int) $payment['id'], [
        'status' => 'successful',
        'amount_minor' => (int) $payment['amount_minor'],
        'currency' => $payment['currency'],
        'transaction_reference' => 'DPO-CALLBACK-FIRST',
    ], 'race-success-event', 'pushPayments');
};
$raceInit = $racePayments->initiate($raceOrder, 'dpo');
T::eq($raceInit['payment']['status'], 'successful', 'a late initialize response cannot downgrade a callback-confirmed payment');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$raceInit['payment']['id']]), 'successful', 'successful callback state survives the initialization response');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$raceOrder['id']]), 'paid', 'callback-first race fulfils the order');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$raceBuyerId]), 1, 'callback-first race grants exactly one enrollment');

$timeoutRaceOrder = $makeRaceOrder('DPO callback before initialize timeout');
$raceGateway->throwOnInitialize = true;
$raceGateway->onInitialize = function (array $payment) use ($racePayments): void {
    $racePayments->apply((int) $payment['id'], [
        'status' => 'successful',
        'amount_minor' => (int) $payment['amount_minor'],
        'currency' => $payment['currency'],
        'transaction_reference' => 'DPO-CALLBACK-BEFORE-TIMEOUT',
    ], 'race-timeout-event', 'pushPayments');
};
$timeoutRace = $racePayments->initiate($timeoutRaceOrder, 'dpo');
T::eq($timeoutRace['payment']['status'], 'successful', 'an initialization timeout after a verified callback returns the terminal payment');
T::eq(db()->value('SELECT failure_reason FROM payments WHERE id = ?', [$timeoutRace['payment']['id']]), null, 'a late timeout does not replace the verified payment outcome with an unknown status');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$timeoutRaceOrder['id']]), 'paid', 'callback-confirmed order remains paid after initialization timeout');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$raceBuyerId]), 2, 'timeout race grants only the second intended enrollment');

T::group('Phase A: recover ambiguous DPO initialization by company reference');
T::fresh();
Clock::$fixed = '2026-12-10 12:00:00';
$buyerId = make_user('dpo-timeout@example.com', 'DPO Timeout Buyer');
$buyer = new Client();
$buyer->login('dpo-timeout@example.com');
$courseId = make_course('DPO timeout recovery course', 'app', 25000);
$buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
$buyer->post('/checkout', ['billing_name' => 'DPO Timeout Buyer', 'billing_email' => 'dpo-timeout@example.com', 'provider' => 'demo']);
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
db()->update('payments', ['status' => 'failed', 'failure_reason' => 'test_replaced_by_dpo'], 'order_id = ?', [$order['id']]);
$timeoutGateway = new FakeReconciliationGateway();
$timeoutGateway->throwOnInitialize = true;
$timeoutPayments = new PaymentService(gateways: ['dpo' => $timeoutGateway]);
$timeoutThrown = false;
try {
    $timeoutPayments->initiate($order, 'dpo');
} catch (RuntimeException $e) {
    $timeoutThrown = str_contains($e->getMessage(), 'Do not pay again');
}
T::ok($timeoutThrown, 'DPO initialization timeout tells the buyer not to retry immediately');
$uncertainPayment = db()->one("SELECT * FROM payments WHERE order_id = ? AND provider = 'dpo' ORDER BY id DESC LIMIT 1", [$order['id']]);
T::eq($uncertainPayment['status'], 'initiated', 'ambiguous DPO response is not falsely recorded as failed');
T::eq($uncertainPayment['failure_reason'], 'initialization_outcome_unknown', 'ambiguous DPO response is flagged for recovery');
$duplicateDpoBlocked = false;
try {
    $timeoutPayments->initiate($order, 'dpo');
} catch (RuntimeException $e) {
    $duplicateDpoBlocked = str_contains($e->getMessage(), 'already in progress');
}
T::ok($duplicateDpoBlocked, 'uncertain DPO initialization blocks a duplicate payment attempt');
$buyer->get('/dashboard/orders/' . $order['public_id']);
T::contains($buyer->body(), 'checking the payment with DPO', 'customer order page explains the unresolved DPO outcome');
T::lacks($buyer->body(), 'Pay now', 'customer cannot start another payment from the order page');
T::lacks($buyer->body(), 'Cancel order', 'customer cannot release the order while DPO confirmation is unresolved');
$buyer->post('/orders/' . $order['public_id'] . '/cancel');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$order['id']]), 'awaiting_payment', 'server also blocks cancellation while DPO outcome is unknown');
db()->update('orders', ['created_at' => Clock::plusMinutes(-120)], 'id = ?', [$order['id']]);
T::eq((new OrderService())->expireStale(), 0, 'order expiry preserves an unresolved DPO initialization while its provider token is within the sixty-minute PTL');
$timeoutGateway->companyReferenceOutcomes[$uncertainPayment['public_id']] = [
    'status' => 'successful',
    'amount_minor' => (int) $uncertainPayment['amount_minor'],
    'currency' => $uncertainPayment['currency'],
    'transaction_reference' => 'DPO-RECOVERED-1',
];
db()->update('payments', ['created_at' => Clock::plusMinutes(-10)], 'id = ?', [$uncertainPayment['id']]);
$recoveredDpo = $timeoutPayments->reconcileStalePending(10, 5);
T::eq($recoveredDpo['checked'], 1, 'scheduled reconciliation includes uncertain DPO initializations');
T::eq($recoveredDpo['successful'], 1, 'DPO transaction is recovered through its merchant company reference');
T::eq($timeoutGateway->companyReferenceCalls, [$uncertainPayment['public_id']], 'recovery looks up the original stable company reference');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$uncertainPayment['id']]), 'successful', 'recovered DPO payment is recorded successful');
T::eq(db()->value('SELECT transaction_reference FROM payments WHERE id = ?', [$uncertainPayment['id']]), 'DPO-RECOVERED-1', 'provider transaction reference is retained after recovery');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$order['id']]), 'paid', 'verified recovered payment fulfils the original order exactly once');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ?', [$buyerId]), 1, 'verified recovery grants the course enrollment');
Clock::$fixed = null;

T::group('Phase 2: active DPO payments protect order reservations');
T::fresh();
$flightBuyerId = make_user('dpo-flight@example.com', 'DPO Flight Buyer');
$flightBuyer = new Client();
$flightBuyer->login('dpo-flight@example.com');
$flightCourse = make_course('DPO in-flight cancellation protection', 'app', 22000);
$flightBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $flightCourse]);
$flightBuyer->post('/checkout', ['billing_name' => 'DPO Flight Buyer', 'billing_email' => 'dpo-flight@example.com', 'provider' => 'demo']);
$flightOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$flightPayment = db()->one('SELECT * FROM payments WHERE order_id = ?', [$flightOrder['id']]);
db()->update('payments', ['provider' => 'dpo', 'status' => 'pending', 'provider_reference' => 'DPO-FLIGHT-1'], 'id = ?', [$flightPayment['id']]);
$flightPayment = db()->one('SELECT * FROM payments WHERE id = ?', [$flightPayment['id']]);
T::eq((new OrderService())->cancelUnpaid((int) $flightOrder['id']), false, 'a known in-flight DPO transaction cannot be cancelled by a customer or administrator');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$flightOrder['id']]), 'awaiting_payment', 'blocked cancellation preserves the payable order');
T::eq(db()->value('SELECT status FROM course_enrollment_reservations WHERE order_item_id = (SELECT id FROM order_items WHERE order_id = ?)', [$flightOrder['id']]), 'held', 'blocked cancellation preserves the reserved course seat');
$flightGateway = new FakeReconciliationGateway();
$flightGateway->outcomes['DPO-FLIGHT-1'] = [
    'status' => 'successful',
    'amount_minor' => (int) $flightPayment['amount_minor'],
    'currency' => $flightPayment['currency'],
    'transaction_reference' => 'DPO-FLIGHT-SETTLED',
];
$flightResult = (new PaymentService(gateways: ['dpo' => $flightGateway]))->verifyAndApply($flightPayment);
T::eq($flightResult['status'], 'successful', 'the protected order can still be fulfilled after provider confirmation');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$flightOrder['id']]), 'paid', 'confirmed in-flight payment fulfils the original order');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ?', [$flightBuyerId, $flightCourse]), 1, 'confirmed payment grants exactly one enrollment');

$staleCourse = make_course('Expired DPO reservation cleanup', 'app', 23000);
$flightBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $staleCourse]);
$flightBuyer->post('/checkout', ['billing_name' => 'DPO Flight Buyer', 'billing_email' => 'dpo-flight@example.com', 'provider' => 'demo']);
$staleOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$stalePayment = db()->one('SELECT * FROM payments WHERE order_id = ?', [$staleOrder['id']]);
db()->update('payments', ['provider' => 'dpo', 'status' => 'pending', 'provider_reference' => 'DPO-STALE-1', 'created_at' => Clock::plusMinutes(-120), 'updated_at' => Clock::plusMinutes(-40)], 'id = ?', [$stalePayment['id']]);
db()->update('orders', ['created_at' => Clock::plusMinutes(-120)], 'id = ?', [$staleOrder['id']]);
T::eq((new OrderService())->expireStale(), 1, 'a DPO payment is expired after its original PTL even if recent reconciliation updated its status timestamp');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$staleOrder['id']]), 'cancelled', 'expired unpaid DPO order is closed after its grace period');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$stalePayment['id']]), 'cancelled', 'expired DPO payment attempt is closed with its order');

T::group('Phase 4: ambiguous DPO initialization expires after its provider PTL');
T::fresh();
$expiredBuyerId = make_user('dpo-unknown-expired@example.com', 'Expired DPO Buyer');
$expiredBuyer = new Client();
$expiredBuyer->login('dpo-unknown-expired@example.com');
$expiredCourse = make_course('Expired uncertain DPO course', 'app', 24000);
$expiredBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $expiredCourse]);
$expiredBuyer->post('/checkout', ['billing_name' => 'Expired DPO Buyer', 'billing_email' => 'dpo-unknown-expired@example.com', 'provider' => 'demo']);
$expiredOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$expiredPayment = db()->one('SELECT * FROM payments WHERE order_id = ?', [$expiredOrder['id']]);
db()->update('payments', [
    'provider' => 'dpo', 'status' => 'initiated', 'failure_reason' => 'initialization_outcome_unknown',
    'created_at' => Clock::plusMinutes(-120), 'updated_at' => Clock::nowUtc(),
], 'id = ?', [$expiredPayment['id']]);
db()->update('orders', ['created_at' => Clock::plusMinutes(-120)], 'id = ?', [$expiredOrder['id']]);
T::eq((new OrderService())->expireStale(), 1, 'an ambiguous DPO initialization is not retained indefinitely after the provider payment time limit');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$expiredOrder['id']]), 'cancelled', 'expired ambiguous DPO order is closed');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$expiredPayment['id']]), 'cancelled', 'expired ambiguous DPO payment is closed for manual reconciliation if needed');
T::eq(db()->value('SELECT status FROM course_enrollment_reservations WHERE order_item_id = (SELECT id FROM order_items WHERE order_id = ?)', [$expiredOrder['id']]), 'released', 'expired ambiguous DPO checkout releases its course seat');


T::group('Phase A: scheduled payment reconciliation leases');
T::fresh();
$buyerId = make_user('reconcile@example.com', 'Reconcile Buyer');
$buyer = new Client();
$buyer->login('reconcile@example.com');
$createPending = function (string $title) use ($buyer): array {
    $courseId = make_course($title, 'app', 25000);
    $buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
    $buyer->post('/checkout', ['billing_name' => 'Reconcile Buyer', 'billing_email' => 'reconcile@example.com', 'provider' => 'demo']);
    return db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
};
$oldPayment = $createPending('Old pending payment');
$freshPayment = $createPending('Recently created payment');
db()->update('payments', ['provider' => 'dpo', 'created_at' => '2026-12-03 10:00:00'], 'id = ?', [$oldPayment['id']]);
db()->update('payments', ['provider' => 'demo', 'created_at' => Clock::nowUtc()], 'id = ?', [$freshPayment['id']]);
$fakeGateway = new FakeReconciliationGateway();
$fakeGateway->outcomes[$oldPayment['provider_reference']] = ['status' => 'pending'];
$reconciler = new PaymentService(gateways: ['dpo' => $fakeGateway]);
$firstBatch = $reconciler->reconcileStalePending(10, 5);
T::eq($firstBatch['checked'], 1, 'scheduled reconciliation only selects payments older than the configured age');
T::eq($firstBatch['pending'], 1, 'provider-pending result remains pending');
T::eq(count($fakeGateway->calls), 1, 'fresh pending payment is not queried prematurely');
$secondBatch = $reconciler->reconcileStalePending(10, 5);
T::eq($secondBatch['checked'], 0, 'retry backoff prevents every cron run from rechecking the same pending payment');
T::eq((int) db()->value('SELECT attempts FROM payment_reconciliation_locks WHERE payment_id = ?', [$oldPayment['id']]), 1, 'reconciliation attempt is recorded');
db()->update('payment_reconciliation_locks', ['worker_id' => 'crashed-worker', 'locked_until' => Clock::plusMinutes(-1)], 'payment_id = ?', [$oldPayment['id']]);
$fakeGateway->outcomes[$oldPayment['provider_reference']] = ['status' => 'successful', 'amount_minor' => (int) $oldPayment['amount_minor'], 'currency' => $oldPayment['currency'], 'transaction_reference' => 'FAKE-RECONCILED'];
$recoveredBatch = $reconciler->reconcileStalePending(10, 5);
T::eq($recoveredBatch['successful'], 1, 'expired reconciliation lease is recovered and verified again');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$oldPayment['id']]), 'successful', 'verified payment state is persisted');
T::eq($reconciler->reconcileStalePending(10, 5)['checked'], 0, 'successful payment is excluded from future scheduled batches');

T::group('Phase A: reconciliation isolates provider errors');
T::fresh();
make_user('reconcile-errors@example.com', 'Reconcile Errors');
$buyer = new Client();
$buyer->login('reconcile-errors@example.com');
$badPayment = (function () use ($buyer): array {
    $courseId = make_course('Provider timeout payment', 'app', 25000);
    $buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
    $buyer->post('/checkout', ['billing_name' => 'Buyer', 'billing_email' => 'reconcile-errors@example.com', 'provider' => 'demo']);
    return db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
})();
$goodPayment = (function () use ($buyer): array {
    $courseId = make_course('Independent payment', 'app', 26000);
    $buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
    $buyer->post('/checkout', ['billing_name' => 'Buyer', 'billing_email' => 'reconcile-errors@example.com', 'provider' => 'demo']);
    return db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
})();
foreach ([$badPayment, $goodPayment] as $payment) {
    db()->update('payments', ['provider' => 'dpo', 'created_at' => '2026-12-03 10:00:00'], 'id = ?', [$payment['id']]);
}
$fakeGateway = new FakeReconciliationGateway();
$fakeGateway->outcomes[$badPayment['provider_reference']] = 'throw';
$fakeGateway->outcomes[$goodPayment['provider_reference']] = ['status' => 'failed', 'reason' => 'declined'];
$reconciler = new PaymentService(gateways: ['dpo' => $fakeGateway]);
$batch = $reconciler->reconcileStalePending(10, 5);
T::eq($batch['checked'], 2, 'a provider exception does not abort the rest of the batch');
T::eq($batch['errors'], 1, 'provider exception is counted for operational monitoring');
T::eq($batch['failed'], 1, 'the next payment is still reconciled after an exception');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$goodPayment['id']]), 'failed', 'independent provider result is persisted');
T::eq(db()->value('SELECT last_error FROM payment_reconciliation_locks WHERE payment_id = ?', [$badPayment['id']]), 'provider_verification_error', 'provider failure is recorded without storing raw response data');


T::group('Phase A: complete backup verification and staged restore');
T::fresh();
$sourceFile = T::$tmp . '/source-note.txt';
file_put_contents($sourceFile, 'Private course handout for backup verification.');
$media = (new MediaService())->storeFromPath($sourceFile, 'course-note.txt', 'private', null);
$publishedDir = config('storage.path') . '/published-pages';
$publicPublishedDir = BASE_PATH . '/public/assets/published-pages';
$publicPublishedDirCreated = !is_dir($publicPublishedDir);
if ($publicPublishedDirCreated) {
    mkdir($publicPublishedDir, 0750, true);
}
$publicCssName = 'phase-a-backup-test-' . bin2hex(random_bytes(4)) . '.css';
$publicCssPath = $publicPublishedDir . '/' . $publicCssName;
file_put_contents($publicCssPath, '.phase-a-test{display:block}');
if (!is_dir($publishedDir)) {
    mkdir($publishedDir, 0750, true);
}
file_put_contents($publishedDir . '/page-fragment.html', '<main>Published page snapshot</main>');
$backupService = new BackupService();
$created = $backupService->create(3);
T::ok(is_dir($created['path']), 'backup is created as a private backup-set directory');
T::ok($created['files'] >= 4, 'backup manifest includes database, uploaded media, private artifacts and published builder CSS');
$verified = $backupService->verify($created['path']);
T::eq($verified['files'], $created['files'], 'backup verifies its complete file inventory and checksums');
$restoreTarget = T::$tmp . '/restored-smartstudypro';
$restored = $backupService->restore($created['path'], $restoreTarget);
T::eq($restored['files'], $created['files'], 'restore stages every manifest file outside the live application');
$restoredMediaPath = $restoreTarget . '/' . $media['storage_path'];
$restoredMediaStream = tmpfile();
(new EncryptedMediaStorage())->streamRange($restoredMediaPath, 0, (int) $media['size_bytes'] - 1, $restoredMediaStream);
rewind($restoredMediaStream);
T::eq(stream_get_contents($restoredMediaStream), 'Private course handout for backup verification.', 'restored encrypted upload decrypts byte-for-byte with the separately held key');
fclose($restoredMediaStream);
T::eq(file_get_contents($restoreTarget . '/published-pages/page-fragment.html'), '<main>Published page snapshot</main>', 'private published-page artifact is restored');
T::eq(file_get_contents($restoreTarget . '/public-assets/published-pages/' . $publicCssName), '.phase-a-test{display:block}', 'published builder CSS is restored with the backup set');
unlink($publicCssPath);
if ($publicPublishedDirCreated && count(scandir($publicPublishedDir)) === 2) {
    rmdir($publicPublishedDir);
}
$restoredPdo = new PDO('sqlite:' . $restoreTarget . '/database/smartstudypro.sqlite');
T::eq((string) $restoredPdo->query('PRAGMA integrity_check')->fetchColumn(), 'ok', 'restored SQLite database passes integrity_check');
T::eq((int) $restoredPdo->query('SELECT COUNT(*) FROM media_files')->fetchColumn(), 1, 'restored database retains media metadata');
$unsafeTargetRejected = false;
try {
    $backupService->restore($created['path'], BASE_PATH . '/storage/restore-must-not-touch-live');
} catch (RuntimeException $e) {
    $unsafeTargetRejected = str_contains($e->getMessage(), 'outside the application directory');
}
T::ok($unsafeTargetRejected, 'restore refuses to overwrite or stage inside the live application directory');
$unexpected = $created['path'] . '/unexpected.txt';
file_put_contents($unexpected, 'not part of the manifest');
$inventoryRejected = false;
try {
    $backupService->verify($created['path']);
} catch (RuntimeException $e) {
    $inventoryRejected = str_contains($e->getMessage(), 'unexpected file path') || str_contains($e->getMessage(), 'inventory does not match');
}
T::ok($inventoryRejected, 'backup verification rejects unmanifested files');
unlink($unexpected);
$tampered = $created['path'] . '/' . $media['storage_path'];
file_put_contents($tampered, 'tampered');
$checksumRejected = false;
try {
    $backupService->verify($created['path']);
} catch (RuntimeException $e) {
    $checksumRejected = str_contains($e->getMessage(), 'checksum or size mismatch');
}
T::ok($checksumRejected, 'backup verification rejects a changed uploaded file');


T::group('Phase A: outbox retries terminate after the configured limit');
T::fresh();
Clock::$fixed = '2026-12-03 12:00:00';
$userId = make_user('terminal@example.com', 'Terminal Failure Student');
$fakeMailer = new FakeOutboxMailer();
$fakeMailer->result = false;
app()->set('mailer', fn () => $fakeMailer);
(new NotificationService())->notify($userId, 'account', 'Security notice', 'Review your account activity.', null, true, 'account:terminal-test');
$expectedTimes = ['2026-12-03 12:01:00', '2026-12-03 12:06:00', '2026-12-03 12:21:00', '2026-12-03 13:21:00'];
$last = null;
foreach ($expectedTimes as $time) {
    $last = (new NotificationOutboxService())->dispatch(1);
    Clock::$fixed = $time;
}
$last = (new NotificationOutboxService())->dispatch(1);
T::eq($last['failed'], 1, 'fifth unsuccessful send is marked terminal');
T::eq((int) db()->value('SELECT attempts FROM notification_outbox'), 5, 'outbox stops after five attempts');
T::eq(db()->value('SELECT status FROM notification_outbox'), 'failed', 'terminal failure remains visible for operator action');
$retryId = (int) db()->value('SELECT id FROM notification_outbox');
T::ok((new NotificationOutboxService())->retryFailed($retryId), 'developer retry requeues a terminal failure');
T::eq(db()->value('SELECT status FROM notification_outbox WHERE id = ?', [$retryId]), 'pending', 'manual retry resets the failed message to pending');
T::eq((int) db()->value('SELECT attempts FROM notification_outbox WHERE id = ?', [$retryId]), 0, 'manual retry starts a fresh bounded attempt cycle');
$fakeMailer->result = true;
T::eq((new NotificationOutboxService())->dispatch(1)['sent'], 1, 'manually retried email can be delivered');

Clock::$fixed = null;


T::group('Phase A: DPO callbacks verify the merchant reference, not a supplied token');
T::fresh();
$buyerId = make_user('dpo-reference-check@example.com', 'DPO Reference Buyer');
$buyer = new Client();
$buyer->login('dpo-reference-check@example.com');
$courseId = make_course('Company reference verification course', 'app', 18000);
$buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
$buyer->post('/checkout', ['billing_name' => 'DPO Reference Buyer', 'billing_email' => 'dpo-reference-check@example.com', 'provider' => 'demo']);
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$payment = db()->one('SELECT * FROM payments WHERE order_id = ?', [$order['id']]);
db()->update('payments', ['provider' => 'dpo', 'provider_reference' => 'stored-token-for-this-payment'], 'id = ?', [$payment['id']]);
$payment = db()->one('SELECT * FROM payments WHERE id = ?', [$payment['id']]);
$referenceGateway = new FakeReconciliationGateway();
$referenceGateway->companyReferenceOutcomes[$payment['public_id']] = [
    'status' => 'successful', 'amount_minor' => (int) $payment['amount_minor'], 'currency' => $payment['currency'],
    'transaction_reference' => 'DPO-COMPANY-REF-OK', 'company_reference' => $payment['public_id'],
];
$referencePayments = new PaymentService(gateways: ['dpo' => $referenceGateway]);
$verifiedByCompany = $referencePayments->verifyAndApply($payment, 'dpo-company-event-1', 'pushPayments', true);
T::eq($verifiedByCompany['status'], 'successful', 'callback verification succeeds against the exact merchant company reference');
T::eq($referenceGateway->companyReferenceCalls, [$payment['public_id']], 'callback uses verifyCompanyReference even when a token is already stored');
T::eq($referenceGateway->calls, [], 'callback does not trust or verify solely by its supplied transaction token');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$payment['id']]), 'successful', 'matching company reference is fulfilled');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ?', [$buyerId, $courseId]), 1, 'verified matching callback grants exactly one enrollment');

$secondCourse = make_course('Mismatched company reference course', 'app', 19000);
$buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $secondCourse]);
$buyer->post('/checkout', ['billing_name' => 'DPO Reference Buyer', 'billing_email' => 'dpo-reference-check@example.com', 'provider' => 'demo']);
$secondOrder = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$secondPayment = db()->one('SELECT * FROM payments WHERE order_id = ?', [$secondOrder['id']]);
db()->update('payments', ['provider' => 'dpo', 'provider_reference' => null], 'id = ?', [$secondPayment['id']]);
$secondPayment = db()->one('SELECT * FROM payments WHERE id = ?', [$secondPayment['id']]);
$referenceGateway->companyReferenceOutcomes[$secondPayment['public_id']] = [
    'status' => 'successful', 'amount_minor' => (int) $secondPayment['amount_minor'], 'currency' => $secondPayment['currency'],
    'transaction_reference' => 'DPO-WRONG-COMPANY', 'company_reference' => 'another-payment-reference',
];
$mismatch = $referencePayments->verifyAndApply($secondPayment, 'dpo-company-event-2', 'pushPayments', true);
T::eq($mismatch['verification_mismatch'] ?? false, true, 'a DPO token result for another company reference is rejected');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$secondPayment['id']]), 'pending', 'mismatched provider result cannot change the victim payment state');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ?', [$buyerId, $secondCourse]), 0, 'mismatched provider result cannot grant course access');
