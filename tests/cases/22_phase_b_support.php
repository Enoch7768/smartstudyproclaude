<?php

use App\Services\MediaService;
use App\Services\PaymentService;
use App\Services\SupportDeskService;
use App\Support\Clock;

T::group('Phase B: student academic support workflow');
T::fresh();
$adminId = make_user('support-admin@example.com', 'Support Admin', 'admin');
$secondAdminId = make_user('support-admin-two@example.com', 'Second Support Admin', 'admin');
$studentId = make_user('support-student@example.com', 'Support Student');
$otherId = make_user('support-other@example.com', 'Other Student');
$client = new Client();
$client->login('support-student@example.com');
T::eq($client->get('/dashboard/support')->status, 200, 'authenticated student can open the support desk');
T::eq($client->get('/dashboard/support/new')->status, 200, 'student can open the new request form');
$client->post('/dashboard/support', [
    'category' => 'science_project',
    'subject_area' => 'Biology',
    'academic_level' => 'Senior 5',
    'title' => 'Help planning a water filtration project',
    'description' => 'I am designing a low-cost water filtration experiment and need help planning variables and measurements.',
    'deadline_at' => '',
]);
$request = db()->one('SELECT * FROM support_requests ORDER BY id DESC LIMIT 1');
T::ok($request !== null, 'student request is persisted');
T::eq($request['status'], 'submitted', 'new requests begin in submitted status');
T::eq((int) $request['user_id'], $studentId, 'request is owned by the authenticated student');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'support' AND title = 'New academic support request'", [$adminId]), 1, 'new request creates an administrator in-app alert');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'support' AND title = 'New academic support request'", [$secondAdminId]), 1, 'new request alerts every active administrator, not only the first account');
T::eq((int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE dedupe_key = ?", ['support:' . $request['id'] . ':created:admin:' . $adminId]), 1, 'new request queues an email for the first administrator');
T::eq((int) db()->value("SELECT COUNT(*) FROM notification_outbox WHERE dedupe_key = ?", ['support:' . $request['id'] . ':created:admin:' . $secondAdminId]), 1, 'new request queues an email for every active administrator');
T::contains($client->get('/dashboard/support')->body, 'ssp-support-hub', 'student support list uses the redesigned support hub');
T::contains($client->get('/dashboard/support/new')->body, 'ssp-support-form', 'new request page uses the structured support form');
T::eq($client->loc(), '/dashboard/support/' . $request['public_id'], 'student is redirected to the private request thread');
T::eq($client->get('/dashboard/support/' . $request['public_id'])->status, 200, 'student can open their own request');
T::eq((new SupportDeskService())->findForStudent($request['public_id'], $otherId), null, 'another student cannot load the request by public ID');
$spoofedReplyRejected = false;
try {
    (new SupportDeskService())->reply((int) $request['id'], $otherId, 'student', 'Attempt to reply to another student request.');
} catch (RuntimeException $e) {
    $spoofedReplyRejected = str_contains($e->getMessage(), 'cannot reply');
}
T::ok($spoofedReplyRejected, 'service enforces request ownership even if a controller passes another student ID');
$other = new Client();
$other->login('support-other@example.com');
T::eq($other->get('/dashboard/support/' . $request['public_id'])->status, 404, 'another student receives not found for a private request');
T::eq($other->get('/dashboard/support')->status, 200, 'another student can only see their own empty request list');

T::group('Phase B: private support attachments and ownership');
$source = T::$tmp . '/support-brief.txt';
file_put_contents($source, 'Student experiment notes for support desk testing.');
$media = (new MediaService())->storeFromPath($source, 'experiment-brief.txt', 'private', $studentId, null, ['documents']);
$requestWithFile = (new SupportDeskService())->createRequest($studentId, [
    'category' => 'homework_help', 'subject_area' => 'Physics', 'academic_level' => 'Senior 4',
    'title' => 'Help with a mechanics question',
    'description' => 'I need help understanding the forces acting on a block on an inclined plane.',
    'deadline_at' => null,
], [(int) $media['id']]);
$attachment = db()->one('SELECT * FROM support_attachments WHERE request_id = ?', [$requestWithFile['id']]);
T::eq($media['visibility'], 'private', 'support attachment is stored as private media');
T::eq((int) $attachment['visible_to_student'], 1, 'student-uploaded evidence is visible to its owner');
T::ok((new MediaService())->inUse((int) $media['id']), 'media library protects attached support evidence from deletion');
T::eq($other->get('/dashboard/support/' . $requestWithFile['public_id'] . '/attachments/' . $attachment['id'])->status, 404, 'a different student cannot download another student attachment');
T::eq($other->get('/dashboard/support/' . $requestWithFile['public_id'] . '/attachments/' . $attachment['id'])->status, 404, 'attachment route enforces request ownership');
$ownerDownload = $client->get('/dashboard/support/' . $requestWithFile['public_id'] . '/attachments/' . $attachment['id']);
T::eq($ownerDownload->status, 200, 'request owner can download their private attachment');
T::ok($ownerDownload->filePath !== null, 'authorized attachment response streams the private file');
$admin = new Client();
$admin->login('support-admin@example.com');
T::eq($admin->get('/admin/support/' . $requestWithFile['public_id'] . '/attachments/' . $attachment['id'])->status, 200, 'administrator can access request evidence');
T::eq($admin->get('/admin/support')->status, 200, 'administrator can open the support queue');
T::contains($admin->get('/admin/support')->body, 'ssp-admin-support', 'administrator support queue has the redesigned admin inbox');

T::group('Phase B: internal notes, student replies and status history');
$svc = new SupportDeskService();
$admin->post('/admin/support/' . $requestWithFile['public_id'] . '/reply', ['body' => 'Internal triage: check the exact syllabus level.', 'visibility' => 'internal']);
$admin->post('/admin/support/' . $requestWithFile['public_id'] . '/reply', ['body' => 'Thanks for sending the question. We will review the diagram and explain the forces step by step.', 'visibility' => 'student']);
T::eq(count($svc->messages((int) $requestWithFile['id'])), 1, 'student message history excludes internal admin notes');
T::eq(count($svc->messages((int) $requestWithFile['id'], true)), 2, 'admin history includes both public replies and internal notes');
$studentThread = $client->get('/dashboard/support/' . $requestWithFile['public_id']);
$adminThread = $admin->get('/admin/support/' . $requestWithFile['public_id']);
T::lacks($studentThread->body, 'Internal triage: check the exact syllabus level.', 'student request page never renders internal admin notes');
T::contains($adminThread->body, 'Internal triage: check the exact syllabus level.', 'administrator request page renders internal notes');
$studentHistory = $svc->history((int) $requestWithFile['id']);
$adminHistory = $svc->history((int) $requestWithFile['id'], true);
T::eq($studentHistory[0]['note'], null, 'student status history does not expose internal operator notes');
$admin->post('/admin/support/' . $requestWithFile['public_id'] . '/status', ['status' => 'needs_information', 'note' => 'Please share the diagram from your assignment.']);
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$requestWithFile['id']]), 'needs_information', 'administrator can request clarification');
$client->post('/dashboard/support/' . $requestWithFile['public_id'] . '/reply', ['body' => 'I have attached the diagram and clarified the dimensions.']);
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$requestWithFile['id']]), 'submitted', 'student reply moves a clarification request back to the submitted queue');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title = 'Student replied to a request'", [$secondAdminId]), 1, 'student replies notify every active administrator');
T::ok(count($adminHistory) >= 1, 'administrator status history includes audit context');

T::group('Phase B: quote acceptance uses existing order and payment flow');
$admin->post('/admin/support/' . $request['public_id'] . '/quote', ['amount' => '25000', 'description' => 'Research planning, experiment variables and a review session.']);
$quoteId = (int) db()->value('SELECT id FROM support_quotes WHERE request_id = ? ORDER BY id DESC LIMIT 1', [$request['id']]);
$quote = db()->one('SELECT * FROM support_quotes WHERE id = ?', [$quoteId]);
T::eq($quote['status'], 'sent', 'administrator quote is sent for student decision');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$request['id']]), 'quoted', 'request status changes to quoted');
$client->post('/dashboard/support/' . $request['public_id'] . '/quote/' . $quoteId, ['decision' => 'accept']);
T::contains($client->loc(), '/dashboard/orders/', 'student quote acceptance redirects to the existing payment order');
$studentQuote = db()->one('SELECT o.* FROM orders o JOIN support_quotes q ON q.order_id = o.id WHERE q.id = ?', [$quoteId]);
T::eq($studentQuote['status'], 'awaiting_payment', 'accepted quote creates an ordinary payable order');
$paymentBypassBlocked = false;
try {
    $svc->setStatus($request['public_id'], $adminId, 'submitted', 'Admin cannot bypass the unpaid order.');
} catch (RuntimeException) {
    $paymentBypassBlocked = true;
}
T::ok($paymentBypassBlocked, 'administrator cannot move an awaiting-payment request around the payment workflow');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$request['id']]), 'awaiting_payment', 'blocked admin payment bypass preserves the awaiting-payment state');
T::eq(db()->value('SELECT status FROM support_quotes WHERE id = ?', [$quoteId]), 'accepted', 'quote records student acceptance');
$item = db()->one('SELECT * FROM order_items WHERE order_id = ?', [$studentQuote['id']]);
T::eq($item['item_kind_snapshot'], 'support:service', 'order uses the support service fulfillment type');
T::eq((int) $studentQuote['total_minor'], 25000, 'support order total equals the quoted amount');
$payment = (new PaymentService())->initiate($studentQuote, 'demo')['payment'];
(new App\Integrations\Payments\DemoGateway())->resolve($payment['provider_reference'], 'successful');
$result = (new PaymentService())->verifyAndApply($payment);
T::eq($result['status'], 'successful', 'existing demo provider verifies the support order payment');
T::eq(db()->value('SELECT status FROM support_quotes WHERE id = ?', [$quoteId]), 'paid', 'payment fulfillment marks the support quote paid');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$request['id']]), 'in_progress', 'verified payment moves academic work into progress');
T::eq(db()->value('SELECT status FROM orders WHERE id = ?', [$studentQuote['id']]), 'paid', 'support service order is fulfilled by existing order pipeline');
$client->get('/dashboard/orders/' . $studentQuote['public_id']);

T::group('Phase B: quote expiry and cancellation consistency');
$expiredRequest = $svc->createRequest($studentId, [
    'category' => 'academic_guidance', 'subject_area' => 'Mathematics', 'academic_level' => 'Diploma',
    'title' => 'Guidance with calculus revision', 'description' => 'I need help making a revision plan for differentiation and integration.',
    'deadline_at' => null,
]);
Clock::$fixed = '2026-12-01 09:00:00';
$expiredQuoteId = $svc->createQuote($expiredRequest['public_id'], $adminId, 10000, 'UGX', 'A short guided revision session.', '2026-12-01 10:00:00');
Clock::$fixed = '2026-12-01 10:01:00';
$expiredRejected = false;
try {
    $svc->decideQuote($expiredRequest['public_id'], $expiredQuoteId, $studentId, 'accept');
} catch (RuntimeException $e) {
    $expiredRejected = str_contains($e->getMessage(), 'expired');
}
T::ok($expiredRejected, 'student cannot accept an expired quote');
T::eq(db()->value('SELECT status FROM support_quotes WHERE id = ?', [$expiredQuoteId]), 'expired', 'expired quote state is committed before the error is shown');
Clock::$fixed = null;
$cancelRequest = $svc->createRequest($studentId, [
    'category' => 'homework_help', 'subject_area' => 'Chemistry', 'academic_level' => 'Senior 6',
    'title' => 'Help with organic chemistry mechanisms', 'description' => 'I need help understanding reaction mechanisms and how to identify the major product.',
    'deadline_at' => null,
]);
$cancelQuoteId = $svc->createQuote($cancelRequest['public_id'], $adminId, 15000, 'UGX', 'Guided explanation of the reaction mechanisms.');
$cancelOrder = $svc->decideQuote($cancelRequest['public_id'], $cancelQuoteId, $studentId, 'accept');
T::ok((new App\Services\OrderService())->cancelUnpaid((int) $cancelOrder['id']), 'student can cancel an unpaid support quote order');
T::eq(db()->value('SELECT status FROM support_quotes WHERE id = ?', [$cancelQuoteId]), 'cancelled', 'cancelling the unpaid order cancels its quote');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$cancelRequest['id']]), 'submitted', 'cancelled quote order returns request to the support queue');

T::group('Phase B: quote decline and internal attachment visibility');
$declineRequest = $svc->createRequest($studentId, [
    'category' => 'science_project', 'subject_area' => 'Agriculture', 'academic_level' => 'Senior 3',
    'title' => 'Plan a soil moisture project', 'description' => 'I would like help planning a simple soil moisture experiment with measurable results.',
    'deadline_at' => null,
]);
$admin->post('/admin/support/' . $declineRequest['public_id'] . '/quote', ['amount' => '8000', 'description' => 'Project planning consultation.']);
$declineQuoteId = (int) db()->value('SELECT id FROM support_quotes WHERE request_id = ? ORDER BY id DESC LIMIT 1', [$declineRequest['id']]);
$client->post('/dashboard/support/' . $declineRequest['public_id'] . '/quote/' . $declineQuoteId, ['decision' => 'decline']);
T::contains($client->loc(), '/dashboard/support/', 'student quote decline returns to the support conversation');
T::eq(db()->value('SELECT status FROM support_quotes WHERE id = ?', [$declineQuoteId]), 'declined', 'decline decision is recorded');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$declineRequest['id']]), 'submitted', 'declined quote returns the request to the queue');
$internalPath = T::$tmp . '/internal-note.txt';
file_put_contents($internalPath, 'Internal review notes only.');
$internalMedia = (new MediaService())->storeFromPath($internalPath, 'internal-note.txt', 'private', $adminId, null, ['documents']);
$svc->reply((int) $declineRequest['id'], $adminId, 'admin', 'Private triage attachment.', [(int) $internalMedia['id']], true);
$internalAttachment = db()->one('SELECT * FROM support_attachments WHERE media_file_id = ?', [$internalMedia['id']]);
T::eq((int) $internalAttachment['visible_to_student'], 0, 'internal note attachment is hidden from student history');
T::eq(count($svc->attachments((int) $declineRequest['id'])), 0, 'student attachment list excludes internal files');
T::eq($svc->attachmentForStudent($declineRequest['public_id'], (int) $internalAttachment['id'], $studentId), null, 'student cannot fetch an internal-only attachment by its ID');
T::eq($client->get('/dashboard/support/' . $declineRequest['public_id'] . '/attachments/' . $internalAttachment['id'])->status, 404, 'student attachment download route blocks internal-only files');
T::eq(count($svc->attachments((int) $declineRequest['id'], true)), 1, 'administrator can see internal attachments');
T::eq($admin->get('/admin/support/' . $declineRequest['public_id'] . '/attachments/' . $internalAttachment['id'])->status, 200, 'administrator can download internal-only attachments');

T::group('Phase B: support upload limits and archive rejection');
$uploadSvc = new App\Services\SupportAttachmentService();
$zipPath = T::$tmp . '/unsafe.zip';
file_put_contents($zipPath, 'not an archive');
$zipRejected = false;
try {
    $uploadSvc->store([['name' => 'unsafe.zip', 'tmp_name' => $zipPath, 'size' => filesize($zipPath)]], $studentId);
} catch (RuntimeException $e) {
    $zipRejected = str_contains($e->getMessage(), 'ZIP archives are not accepted');
}
T::ok($zipRejected, 'ZIP archive attachments are rejected before storage');
$largePath = T::$tmp . '/large.pdf';
$large = fopen($largePath, 'wb');
ftruncate($large, 10485761);
fclose($large);
$largeRejected = false;
try {
    $uploadSvc->store([['name' => 'large.pdf', 'tmp_name' => $largePath, 'size' => filesize($largePath)]], $studentId);
} catch (RuntimeException $e) {
    $largeRejected = str_contains($e->getMessage(), 'smaller than 10 MB');
}
T::ok($largeRejected, 'oversized support attachments are rejected before media inspection');

Clock::$fixed = null;


T::group('Phase B: support request status transition graph and explicit reopening');
$transitionRequest = $svc->createRequest($studentId, [
    'category' => 'homework_help', 'subject_area' => 'Physics', 'academic_level' => 'Senior 4',
    'title' => 'Transition graph test request', 'description' => 'Test controlled status transitions.',
    'deadline_at' => null,
]);
$invalidCompletionBlocked = false;
try {
    $svc->setStatus($transitionRequest['public_id'], $adminId, 'completed', 'Cannot skip the work stages.');
} catch (RuntimeException $e) {
    $invalidCompletionBlocked = str_contains($e->getMessage(), 'workflow');
}
T::ok($invalidCompletionBlocked, 'submitted requests cannot jump directly to completed');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$transitionRequest['id']]), 'submitted', 'rejected status transitions do not mutate the request');
$transitionQuoteId = $svc->createQuote($transitionRequest['public_id'], $adminId, 12000, 'UGX', 'A scoped support consultation.');
$manualAwaitingPaymentBlocked = false;
try {
    $svc->setStatus($transitionRequest['public_id'], $adminId, 'awaiting_payment', 'Quote acceptance must create an order.');
} catch (RuntimeException) {
    $manualAwaitingPaymentBlocked = true;
}
T::ok($manualAwaitingPaymentBlocked, 'administrator cannot mark a quote as awaiting payment without student acceptance and an order');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$transitionRequest['id']]), 'quoted', 'blocked manual payment transition leaves the quote workflow intact');
$svc->setStatus($transitionRequest['public_id'], $adminId, 'closed', 'Closing this request before payment.');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$transitionRequest['id']]), 'closed', 'valid admin transition closes a request');
T::eq(db()->value('SELECT status FROM support_quotes WHERE id = ?', [$transitionQuoteId]), 'cancelled', 'closing a request cancels any outstanding quote');
$closedResumeBlocked = false;
try {
    $svc->setStatus($transitionRequest['public_id'], $adminId, 'in_progress', 'Do not resume without reopening.');
} catch (RuntimeException $e) {
    $closedResumeBlocked = str_contains($e->getMessage(), 'workflow');
}
T::ok($closedResumeBlocked, 'closed requests cannot jump directly back into work');
$svc->setStatus($transitionRequest['public_id'], $adminId, 'submitted', 'Explicitly reopening the request.');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$transitionRequest['id']]), 'submitted', 'closed requests can be explicitly reopened to submitted');
$svc->setStatus($transitionRequest['public_id'], $adminId, 'in_progress', 'Work can now begin after reopening.');
T::eq(db()->value('SELECT status FROM support_requests WHERE id = ?', [$transitionRequest['id']]), 'in_progress', 'reopened requests can progress through the normal workflow');
