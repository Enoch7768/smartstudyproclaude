<?php

use App\Services\NotificationOutboxService;
use App\Services\NotificationService;
use App\Support\Clock;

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
