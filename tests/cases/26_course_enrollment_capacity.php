<?php

use App\Services\CourseService;
use App\Services\FulfilmentService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Clock;


T::group('DPO payment lifetime: pending verification cannot extend a provider token beyond its PTL');
T::fresh();
$ttlUserId = make_user('dpo-ttl@example.com', 'DPO TTL Buyer');
$ttlCourseId = make_course('DPO TTL Course', 'app', 15000);
$ttlBuyer = new Client();
$ttlBuyer->login('dpo-ttl@example.com');
$ttlBuyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $ttlCourseId]);
$ttlBuyer->post('/checkout', ['billing_name' => 'DPO TTL Buyer', 'billing_email' => 'dpo-ttl@example.com', 'provider' => 'demo']);
$ttlPayment = db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
$providerCreatedAt = Clock::plusMinutes(-20);
db()->update('payments', ['provider' => 'dpo', 'created_at' => $providerCreatedAt], 'id = ?', [$ttlPayment['id']]);
$pendingResult = (new PaymentService())->apply((int) $ttlPayment['id'], ['status' => 'pending']);
$expectedProviderExpiry = (new DateTimeImmutable($providerCreatedAt, new DateTimeZone('UTC')))->modify('+60 minutes')->format('Y-m-d H:i:s');
$actualSeatExpiry = db()->value('SELECT expires_at FROM course_enrollment_reservations WHERE order_item_id IN (SELECT id FROM order_items WHERE order_id = ?)', [$ttlPayment['order_id']]);
T::eq($pendingResult['status'], 'pending', 'DPO pending verification remains pending');
T::eq($actualSeatExpiry, $expectedProviderExpiry, 'pending DPO verification keeps the seat expiry anchored to token creation rather than extending it on every check');
T::ok($actualSeatExpiry < Clock::plusMinutes(60), 'a delayed pending callback cannot extend the reservation beyond the original provider token lifetime');

T::group('Course capacity: database enforcement includes direct enrolments');
T::fresh();
$courseId = make_course('Capacity Guard Course');
db()->update('courses', ['enrollment_limit' => 1], 'id = ?', [$courseId]);
$firstUser = make_user('capacity-first@example.com', 'First Student');
$secondUser = make_user('capacity-second@example.com', 'Second Student');
db()->transaction(fn () => (new FulfilmentService())->enrol(db(), $firstUser, $courseId, null, 'Capacity Guard Course'));
$blocked = false;
try {
    db()->transaction(fn () => (new FulfilmentService())->enrol(db(), $secondUser, $courseId, null, 'Capacity Guard Course'));
} catch (PDOException $e) {
    $blocked = str_contains($e->getMessage(), 'course is full');
}
T::ok($blocked, 'database trigger rejects a direct or manual enrolment after the course fills');
T::eq((int) db()->value("SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND status IN ('active','completed')", [$courseId]), 1, 'course never exceeds its configured enrollment limit');
$course = (new CourseService())->find($courseId);
T::eq((int) $course['seats_remaining'], 0, 'course detail data reports no places after the final seat is enrolled');

T::group('Course capacity: checkout holds seats and cancellation releases them');
T::fresh();
make_user('seat-admin@example.com', 'Seat Admin', 'admin');
$buyerId = make_user('seat-buyer@example.com', 'Seat Buyer');
$otherId = make_user('seat-other@example.com', 'Other Buyer');
$courseId = make_course('Reserved Seat Course', 'app', 25000);
db()->update('courses', ['enrollment_limit' => 1], 'id = ?', [$courseId]);
$buyer = new Client();
$buyer->login('seat-buyer@example.com');
$buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
$buyer->post('/checkout', ['billing_name' => 'Seat Buyer', 'billing_email' => 'seat-buyer@example.com', 'provider' => 'demo']);
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
T::eq((int) db()->value("SELECT COUNT(*) FROM course_enrollment_reservations WHERE course_id = ? AND user_id = ? AND status = 'held'", [$courseId, $buyerId]), 1, 'checkout reserves a seat before redirecting to payment');
T::eq((int) (new CourseService())->find($courseId)['seats_remaining'], 0, 'storefront availability includes seats held by pending checkouts');
$other = new Client();
$other->login('seat-other@example.com');
$other->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
$other->post('/checkout', ['billing_name' => 'Other Buyer', 'billing_email' => 'seat-other@example.com', 'provider' => 'demo']);
T::eq((int) db()->value('SELECT COUNT(*) FROM orders'), 1, 'a full course cannot create a second payable order');
T::contains($other->flashText(), 'enrollment limit', 'the second checkout receives a safe capacity error');
T::ok((new OrderService())->cancelUnpaid((int) $order['id']), 'unpaid order can be cancelled');
T::eq(db()->value('SELECT status FROM course_enrollment_reservations WHERE order_item_id = (SELECT id FROM order_items WHERE order_id = ?)', [$order['id']]), 'released', 'cancellation releases the held course seat');
$other->post('/checkout', ['billing_name' => 'Other Buyer', 'billing_email' => 'seat-other@example.com', 'provider' => 'demo']);
T::eq((int) db()->value('SELECT COUNT(*) FROM orders'), 2, 'another student can reserve the released seat');

T::group('Course capacity: verified payment consumes its reservation once');
T::fresh();
$buyerId = make_user('seat-paid@example.com', 'Paid Seat Buyer');
$courseId = make_course('Paid Reserved Course', 'app', 18000);
db()->update('courses', ['enrollment_limit' => 1], 'id = ?', [$courseId]);
$buyer = new Client();
$buyer->login('seat-paid@example.com');
$buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
$buyer->post('/checkout', ['billing_name' => 'Paid Seat Buyer', 'billing_email' => 'seat-paid@example.com', 'provider' => 'demo']);
$payment = db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
$result = (new PaymentService())->apply((int) $payment['id'], [
    'status' => 'successful', 'amount_minor' => 18000, 'currency' => 'UGX', 'transaction_reference' => 'CAPACITY-PAID',
]);
T::eq($result['status'], 'successful', 'verified payment is accepted when the seat hold is valid');
T::eq((int) db()->value("SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ? AND status = 'active'", [$buyerId, $courseId]), 1, 'paid student is enrolled');
T::eq(db()->value('SELECT status FROM course_enrollment_reservations WHERE order_item_id = (SELECT id FROM order_items WHERE order_id = ?)', [$payment['order_id']]), 'consumed', 'seat hold is consumed during fulfilment');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$payment['order_id']]), 'paid', 'order is marked paid after seat conversion');

T::group('Course capacity: expired reservation and late payment require review');
T::fresh();
$buyerId = make_user('seat-late@example.com', 'Late Seat Buyer');
$courseId = make_course('Late Seat Course', 'app', 22000);
db()->update('courses', ['enrollment_limit' => 1], 'id = ?', [$courseId]);
$physicalId = make_product('Late Seat Physical Workbook', 'physical', ['standard' => 8000], 'UGX', 3, 0);
$buyer = new Client();
$buyer->login('seat-late@example.com');
$buyer->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
$buyer->post('/cart/add', ['item_type' => 'product', 'item_id' => $physicalId]);
$buyer->post('/checkout', ['billing_name' => 'Late Seat Buyer', 'billing_email' => 'seat-late@example.com', 'provider' => 'demo', 'ship_name' => 'Late Seat Buyer', 'ship_phone' => '+256700000000', 'ship_line1' => 'Plot 1', 'ship_city' => 'Kampala', 'ship_country' => 'Uganda']);
$payment = db()->one('SELECT * FROM payments ORDER BY id DESC LIMIT 1');
db()->update('payments', ['provider' => 'dpo'], 'id = ?', [$payment['id']]);
db()->update('course_enrollment_reservations', ['expires_at' => '2026-01-01 00:00:00'], 'order_item_id IN (SELECT id FROM order_items WHERE order_id = ?)', [$payment['order_id']]);
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$physicalId]), 1, 'late DPO order holds physical stock before the provider response');
$result = (new PaymentService())->apply((int) $payment['id'], [
    'status' => 'successful', 'amount_minor' => 30000, 'currency' => 'UGX', 'transaction_reference' => 'CAPACITY-LATE-DPO',
]);
T::eq($result['status'], 'successful', 'provider-confirmed money is recorded accurately');
T::ok(!empty($result['review_required']), 'late payment without a valid seat is flagged for administrator review');
T::eq(db()->value('SELECT failure_reason FROM payments WHERE id = ?', [$payment['id']]), 'course_seat_reservation_expired_manual_review', 'late-payment review reason is persisted');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$payment['order_id']]), 'cancelled', 'expired order is not reopened or fulfilled without a seat');
T::eq(db()->value('SELECT status FROM course_enrollment_reservations WHERE order_item_id IN (SELECT id FROM order_items WHERE order_id = ?)', [$payment['order_id']]), 'released', 'late DPO payment releases the expired course seat reservation');
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$physicalId]), 0, 'late DPO payment releases reserved physical inventory for manual review');
T::eq((int) db()->value('SELECT quantity_available FROM product_inventory WHERE product_id = ?', [$physicalId]), 3, 'late DPO payment does not sell stock when the order cannot be fulfilled');
T::eq(db()->value('SELECT status FROM payments WHERE id = ?', [$payment['id']]), 'successful', 'verified late DPO payment remains accurately recorded as successful');
T::eq((int) db()->value('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ?', [$buyerId, $courseId]), 0, 'late payment cannot silently over-enrol the course');
