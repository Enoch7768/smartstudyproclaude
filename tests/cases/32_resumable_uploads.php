<?php

use App\Services\ResumableUploadService;

T::group('Resumable uploads: ownership, bounds and session recovery');
T::fresh();
$owner = make_user('resumable-owner@example.com', 'Upload Owner', 'admin');
$other = make_user('resumable-other@example.com', 'Other User');
$uploads = new ResumableUploadService();
T::eq((int) config('storage.max_upload_bytes'), 1024 * 1024 * 1024, 'configured maximum upload size is exactly 1 GiB');
$courseController = file_get_contents(dirname(__DIR__, 2) . '/app/Controllers/Admin/CourseController.php');
$productController = file_get_contents(dirname(__DIR__, 2) . '/app/Controllers/Admin/ProductController.php');
$builderController = file_get_contents(dirname(__DIR__, 2) . '/app/Controllers/Admin/BuilderController.php');
$builderRoutes = file_get_contents(dirname(__DIR__, 2) . '/routes/admin.php');
$adminRoutes = file_get_contents(dirname(__DIR__, 2) . '/routes/admin.php');
$courseForm = file_get_contents(dirname(__DIR__, 2) . '/resources/views/admin/course-edit.php');
$lessonForm = file_get_contents(dirname(__DIR__, 2) . '/resources/views/admin/lesson-form.php');
$productForm = file_get_contents(dirname(__DIR__, 2) . '/resources/views/admin/product-edit.php');
$builderScript = file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/builder-editor.js');
T::ok(!str_contains($courseController, "fromUpload("), 'course covers cannot bypass the media library');
T::ok(!str_contains($productController, "fromUpload("), 'product covers and digital files cannot bypass the media library');
T::ok(!str_contains($productController, '$media->delete('), 'detaching product files never deletes the source library asset');
T::ok(!str_contains($builderController, 'function uploadMedia(') && !str_contains($builderRoutes, "post('/builder/media'"), 'visual builder has no direct media upload endpoint');
T::ok(!str_contains($courseForm, "'type' => 'file'") && str_contains($courseForm, 'cover_media_id'), 'course cover is selected from the media library');
T::ok(!str_contains($lessonForm, "'type' => 'file'") && str_contains($lessonForm, 'media_id'), 'lesson media is selected from the media library');
T::ok(!str_contains($productForm, "'type' => 'file'") && str_contains($productForm, 'media_id'), 'product media is selected from the media library');
T::ok(!str_contains($builderScript, "fetch('/admin/builder/media'"), 'visual builder only selects existing media and never uploads files');
T::ok(is_string($adminRoutes) && str_contains($adminRoutes, "post('/media', [MediaController::class, 'upload']"), 'Media Manager remains the single admin media upload endpoint');
$workerScript = file_get_contents(dirname(__DIR__, 2) . '/public/upload-worker.js');
$uploadManagerScript = file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/upload-manager.js');
T::ok(is_string($workerScript) && str_contains($workerScript, "destination.pathname!=='/admin/media'"), 'background uploads are restricted to the Media Manager endpoint');
T::ok(is_string($uploadManagerScript) && str_contains($uploadManagerScript, "target:'media'") && str_contains($uploadManagerScript, '/upload-worker.js?v=8'), 'foreground uploads always create Media Manager assets and refresh the worker');
T::ok(is_string($adminRoutes) && str_contains($adminRoutes, "throttle:resumable-chunk,300,600"), 'resumable chunks use a dedicated 300-request window');
T::ok(is_string($adminRoutes) && str_contains($adminRoutes, "throttle:resumable-session,30,600"), 'resumable session creation and completion use a separate throttle');
$uploadManager = file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/upload-manager.js');
$handoffWorker = file_get_contents(dirname(__DIR__, 2) . '/public/upload-worker.js');
T::ok(is_string($uploadManager) && str_contains($uploadManager, 'function handoffUploads()'), 'active uploads are explicitly handed to the background worker');
T::ok(is_string($uploadManager) && str_contains($uploadManager, "window.addEventListener('pagehide'"), 'page navigation hands uploads to the background worker');
T::ok(is_string($uploadManager) && str_contains($uploadManager, "document.visibilityState==='hidden'"), 'hidden admin pages hand off uploads before navigation completes');
T::ok(is_string($handoffWorker) && str_contains($handoffWorker, "ssp-upload-handoff") && str_contains($handoffWorker, "event.waitUntil(runQueue())"), 'service worker wakes immediately after foreground upload handoff');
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
$builderUploadBlocked = false;
try {
    $uploads->initialize($owner, 'banner.png', 100, 'public', 'builder', 'images');
} catch (RuntimeException $e) {
    $builderUploadBlocked = $e->getCode() === 422 && str_contains($e->getMessage(), 'Media Manager');
}
T::ok($builderUploadBlocked, 'resumable media can only enter through the Media Manager');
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
