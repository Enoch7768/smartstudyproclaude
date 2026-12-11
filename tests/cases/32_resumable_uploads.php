<?php

use App\Services\ResumableUploadService;

T::group('Resumable uploads: ownership, bounds and session recovery');
T::fresh();
$owner = make_user('resumable-owner@example.com', 'Upload Owner', 'admin');
$other = make_user('resumable-other@example.com', 'Other User');
$uploads = new ResumableUploadService();
T::eq((int) config('storage.max_upload_bytes'), 1024 * 1024 * 1024, 'configured maximum upload size is exactly 1 GiB');
$adminRoutes = file_get_contents(dirname(__DIR__, 2) . '/routes/admin.php');
T::ok(is_string($adminRoutes) && str_contains($adminRoutes, "throttle:resumable-chunk,300,600"), 'resumable chunks use a dedicated 300-request window');
T::ok(is_string($adminRoutes) && str_contains($adminRoutes, "throttle:resumable-session,30,600"), 'resumable session creation and completion use a separate throttle');
$uploadManager = file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/upload-manager.js');
$uploadWorker = file_get_contents(dirname(__DIR__, 2) . '/public/upload-worker.js');
T::ok(is_string($uploadManager) && str_contains($uploadManager, 'function handoffUploads()'), 'upload manager explicitly hands active uploads to the background worker');
T::ok(is_string($uploadManager) && str_contains($uploadManager, "window.addEventListener('pagehide'"), 'leaving the media page triggers upload handoff');
T::ok(is_string($uploadManager) && str_contains($uploadManager, "document.visibilityState==='hidden'"), 'background handoff also starts when the page is hidden');
T::ok(is_string($uploadManager) && str_contains($uploadManager, '/upload-worker.js?v=7'), 'upload manager requests the refreshed background worker');
T::ok(is_string($uploadWorker) && str_contains($uploadWorker, "ssp-upload-handoff") && str_contains($uploadWorker, "event.waitUntil(runQueue())"), 'service worker immediately resumes the queue when foreground work is handed off');
$session = $uploads->initialize($owner, 'project-notes.pdf', 2 * ResumableUploadService::CHUNK_BYTES + 17, 'private', 'media', '');
T::ok($session['chunk_size'] >= 1024 * 1024 && $session['chunk_size'] <= ResumableUploadService::CHUNK_BYTES, 'server selects a chunk size within the 20 MiB cap and PHP request limits');
T::eq($session['total_chunks'], (int) ceil((2 * ResumableUploadService::CHUNK_BYTES + 17) / $session['chunk_size']), 'server derives the exact chunk count from the negotiated chunk size');
$state = $uploads->status($session['upload_id'], $owner);
$incompleteRejected = false;
try {
    $uploads->complete($session['upload_id'], $owner);
} catch (RuntimeException $e) {
    $incompleteRejected = $e->getCode() === 409;
}
T::ok($incompleteRejected, 'server refuses to finalize an upload while chunks are missing');
T::eq($state['received'], [], 'new upload sessions start with no accepted chunks');
T::eq($state['received_bytes'], 0, 'new upload sessions report zero received bytes');
$wrongOwnerBlocked = false;
try {
    $uploads->status($session['upload_id'], $other);
} catch (RuntimeException $e) {
    $wrongOwnerBlocked = $e->getCode() === 404;
}
T::ok($wrongOwnerBlocked, 'upload sessions cannot be read by another account');
$badBuilderCategory = false;
try {
    $uploads->initialize($owner, 'notes.pdf', 100, 'public', 'builder', 'documents');
} catch (RuntimeException $e) {
    $badBuilderCategory = $e->getCode() === 422;
}
T::ok($badBuilderCategory, 'visual builder upload sessions reject unsupported categories');
$privateBuilderBlocked = false;
try {
    $uploads->initialize($owner, 'banner.png', 100, 'private', 'builder', 'images');
} catch (RuntimeException $e) {
    $privateBuilderBlocked = $e->getCode() === 422;
}
T::ok($privateBuilderBlocked, 'visual builder upload sessions cannot create private assets');
$oversizedBlocked = false;
try {
    $uploads->initialize($owner, 'large.zip', (int) config('storage.max_upload_bytes') + 1, 'private', 'media', '');
} catch (RuntimeException $e) {
    $oversizedBlocked = $e->getCode() === 413 && str_contains($e->getMessage(), 'exceeds the upload limit');
}
T::ok($oversizedBlocked, 'upload initialization rejects files larger than 1 GiB');
$emptyFileBlocked = false;
try {
    $uploads->initialize($owner, 'empty.txt', 0, 'public', 'media', '');
} catch (RuntimeException $e) {
    $emptyFileBlocked = $e->getCode() === 422 && str_contains($e->getMessage(), 'file is empty');
}
T::ok($emptyFileBlocked, 'upload initialization clearly rejects empty files');
$uploads->cancel($session['upload_id'], $owner);
T::eq((int) db()->value('SELECT COUNT(*) FROM resumable_uploads WHERE id = ?', [$session['upload_id']]), 0, 'cancelling a session removes its database state');
T::group('Resumable uploads: expiry cleanup');
$expired = $uploads->initialize($owner, 'expired.txt', 10, 'private', 'media', '');
db()->update('resumable_uploads', ['expires_at' => time() - 1], 'id = ?', [$expired['upload_id']]);
new ResumableUploadService();
T::eq((int) db()->value('SELECT COUNT(*) FROM resumable_uploads WHERE id = ?', [$expired['upload_id']]), 0, 'expired upload sessions are cleaned up');
