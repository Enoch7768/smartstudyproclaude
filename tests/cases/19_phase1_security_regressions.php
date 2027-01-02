<?php

declare(strict_types=1);

use App\Services\AiService;
use App\Services\Builder\PublishedPageService;
use App\Services\FulfilmentService;
use App\Support\Clock;
use App\Support\Str;

T::group('Phase 1 private path hardening: traversal and dangling symlinks');
$traversalRejected = false;
try {
    App\Core\PrivatePath::resolve('storage/__ssp_missing_parent__/../../public/__ssp_private_probe__.sqlite', 'DB_PATH');
} catch (RuntimeException) {
    $traversalRejected = true;
}
T::ok($traversalRejected, 'private paths reject parent traversal through nonexistent directories');

$storagePath = config('storage.path');
@mkdir($storagePath, 0750, true);
$danglingLink = $storagePath . DIRECTORY_SEPARATOR . '__ssp_dangling_private_path__';
@unlink($danglingLink);
$linkCreated = function_exists('symlink') && @symlink(BASE_PATH . '/public/__ssp_missing_target__', $danglingLink);
T::ok($linkCreated, 'test environment can create a dangling symlink for path validation');
if ($linkCreated) {
    $danglingLinkRejected = false;
    try {
        App\Core\PrivatePath::resolve($danglingLink . DIRECTORY_SEPARATOR . 'database.sqlite', 'STORAGE_PATH');
    } catch (RuntimeException) {
        $danglingLinkRejected = true;
    }
    T::ok($danglingLinkRejected, 'private paths reject dangling symlink ancestors');
    @unlink($danglingLink);
}



T::group('Phase 1 integrity: global site sections cannot be deleted');
T::fresh();
$systemPageId = db()->insert('pages', [
    'public_id' => App\Support\Str::publicId(),
    'title' => 'Site header',
    'slug' => '__site_header',
    'page_type' => 'page',
    'status' => 'published',
    'is_system' => 1,
    'created_at' => App\Support\Clock::nowUtc(),
    'updated_at' => App\Support\Clock::nowUtc(),
]);
$systemDeleteBlocked = false;
try {
    (new App\Services\PageService())->delete($systemPageId);
} catch (RuntimeException) {
    $systemDeleteBlocked = true;
}
T::ok($systemDeleteBlocked, 'system header and footer pages cannot be deleted through the page service');
T::ok((new App\Services\PageService())->find($systemPageId) !== null, 'blocked system page deletion preserves the global section');
$systemMetaBlocked = false;
try {
    (new App\Services\PageService())->updateMeta($systemPageId, ['title' => 'Changed header', 'slug' => 'changed-header']);
} catch (RuntimeException) {
    $systemMetaBlocked = true;
}
T::ok($systemMetaBlocked, 'system page metadata cannot be changed through legacy page management');
T::eq(db()->value('SELECT slug FROM pages WHERE id = ?', [$systemPageId]), '__site_header', 'global section identity remains stable');

T::group('Phase 1 security regressions: visitor-specific published output');
T::fresh();
$dynamicTypes = ['site-actions', 'site-footer-info', 'site-copyright'];
foreach ($dynamicTypes as $index => $type) {
    $pageId = 990001 + $index;
    $document = [
        'schema_version' => 1,
        'theme' => ['tokens' => []],
        'nodes' => [[
            'id' => 'dynamic_' . $type,
            'type' => $type,
            'props' => ['showAccount' => true, 'showCart' => true, 'showContact' => true],
            'style' => [],
            'children' => [],
        ]],
    ];
    $artifacts = PublishedPageService::write($pageId, 1, ['document' => $document]);
    $snapshot = ['document' => $document, 'published_artifacts' => $artifacts];
    T::eq(PublishedPageService::read($pageId, $snapshot), null, $type . ' is rendered per request instead of reusing visitor-sensitive HTML');
    @unlink(config('storage.path') . '/published-pages/' . $pageId . '/r1.html');
    @rmdir(config('storage.path') . '/published-pages/' . $pageId);
    @unlink(BASE_PATH . '/public/assets/published-pages/page-' . $pageId . '-r1.css');
}

T::group('Phase 1 data preservation: provisioning keeps custom navigation');
T::fresh();
$customNavigation = [
    ['label' => 'Home', 'url' => '/'],
    ['label' => 'Academic Support', 'url' => '/support'],
    ['label' => 'My Resources', 'url' => '/resources'],
    ['label' => 'Custom resource', 'url' => '/custom-resource'],
];
\App\Services\SettingsService::set('nav_main', $customNavigation);
\Database\Seeds\BaseSeeder::run();
T::eq(\App\Services\SettingsService::get('nav_main'), $customNavigation, 're-running provisioning preserves the complete administrator-managed navigation');

T::group('Phase 1 data preservation: provisioning leaves edited pages untouched');
T::fresh();
$pageService = new \App\Services\PageService();
$aboutId = (int) db()->value("SELECT id FROM pages WHERE slug = 'about'");
$pageService->replaceBlocks($aboutId, [
    ['text', ['heading' => 'Our mission', 'body' => 'Administrator-authored About content must survive provisioning.']],
    ['stats', ['heading' => 'Statistics', 'items' => [['value' => '100+', 'label' => 'Learners', 'detail' => 'Administrator statistic']]]],
    ['cta', ['heading' => 'See what is available', 'text' => 'Administrator CTA copy', 'button_label' => 'Explore courses', 'button_url' => '/courses']],
]);
$pageService->publish($aboutId, null);
\Database\Seeds\BaseSeeder::run();
$aboutAfter = $pageService->draftForRender($aboutId);
T::contains($aboutAfter[0]['content']['body'], 'Administrator-authored', 'provisioning preserves an edited legacy About page');
$aboutPublished = $pageService->publishedContent($pageService->find($aboutId));
T::contains($aboutPublished['blocks'][0]['content']['body'], 'Administrator-authored', 'provisioning does not silently republish the About page');

T::fresh();
$pageService = new \App\Services\PageService();
$formatsId = $pageService->create('Learning formats', 'learning-formats');
$pageService->addBlock($formatsId, 'formats', ['heading' => 'Choose how you learn', 'intro' => 'Administrator-authored formats introduction', 'items' => [['title' => 'Guided support', 'text' => 'Administrator-authored format copy']]]);
$pageService->addBlock($formatsId, 'text', ['heading' => 'Good to know', 'body' => 'Administrator-authored formats details']);
$pageService->publish($formatsId, null);
\Database\Seeds\BaseSeeder::run();
T::ok($pageService->find($formatsId) !== null, 'provisioning preserves an administrator-edited Learning formats page');
$formatsPublished = $pageService->publishedContent($pageService->find($formatsId));
T::contains($formatsPublished['blocks'][0]['content']['intro'], 'Administrator-authored', 'provisioning does not delete custom Learning formats content');

T::group('Phase 1 security regressions: expired course access in AI retrieval');
T::fresh();
$userId = make_user('phase1-ai@example.com');
$expiredCourse = make_course('Expired Biology Course');
$activeCourse = make_course('Current Biology Course');
$expiredEnrollment = db()->transaction(fn ($db) => (new FulfilmentService())->enrol($db, $userId, $expiredCourse, null, 'Expired Biology Course'));
$activeEnrollment = db()->transaction(fn ($db) => (new FulfilmentService())->enrol($db, $userId, $activeCourse, null, 'Current Biology Course'));
db()->update('enrollments', ['expires_at' => gmdate('Y-m-d H:i:s', time() - 86400)], 'id = ?', [$expiredEnrollment]);
db()->update('enrollments', ['expires_at' => null], 'id = ?', [$activeEnrollment]);

$ai = new AiService();
$sources = $ai->retrieve($userId, 'photosynthesis chlorophyll', null, 20);
T::ok($sources !== [], 'AI can still retrieve lesson material from a valid enrollment');
T::eq(count(array_filter($sources, static fn ($source) => $source['course_title'] === 'Expired Biology Course')), 0, 'expired enrollment lessons never enter AI retrieval');
T::ok(count(array_filter($sources, static fn ($source) => $source['course_title'] === 'Current Biology Course')) > 0, 'unexpired enrollment lessons remain available to AI retrieval');
$visibleEnrollments = (new \App\Services\LearningService())->enrollments($userId);
T::eq(array_column($visibleEnrollments, 'title'), ['Current Biology Course'], 'expired courses are omitted from the student course list');
$expiredAssessment = make_quiz($expiredCourse);
$activeAssessment = make_quiz($activeCourse);
db()->update('assessments', ['title' => 'Expired Course Assessment'], 'id = ?', [$expiredAssessment]);
db()->update('assessments', ['title' => 'Current Course Assessment'], 'id = ?', [$activeAssessment]);
$student = new Client();
$student->login('phase1-ai@example.com');
$assessmentList = $student->get('/dashboard/assessments');
T::lacks($assessmentList->body, 'Expired Course Assessment', 'expired course assessments are hidden from students');
T::contains($assessmentList->body, 'Current Course Assessment', 'assessments for unexpired enrollments remain visible');


T::group('Phase 1 CSP reliability: AI memory confirmation');
T::fresh();
$aiUiUser = make_user('phase1-ai-ui@example.com');
(new \App\Services\AiMemoryService())->save($aiUiUser, 'learning_goal', 'Finish a learning module');
$aiStudent = new Client();
$aiStudent->login('phase1-ai-ui@example.com');
$aiPage = $aiStudent->get('/dashboard/ai');
T::contains($aiPage->body, 'data-confirm-submit="Delete all saved AI memories?"', 'AI memory clearing uses an external-script confirmation hook');
T::lacks($aiPage->body, 'onsubmit=', 'AI memory clearing does not rely on a CSP-blocked inline event handler');

T::group('Phase 1 CMS: expanded SmartStudyPro starter sections');
$builderScript = file_get_contents(BASE_PATH . '/public/assets/js/builder-editor.js');
$builderView = file_get_contents(BASE_PATH . '/resources/views/admin/builder/editor.php');
foreach (['courses', 'products', 'faq', 'contact', 'gallery'] as $template) {
    T::contains($builderView, 'data-template="' . $template . '"', $template . ' starter section is available in the visual editor');
}
T::contains($builderScript, "source:'courses'", 'course collection template binds to published courses');
T::contains($builderScript, "title:'Featured learning resources'", 'product collection template uses the live product grid');
T::contains($builderScript, "formId:'contact'", 'contact starter section uses the protected contact form component');
T::contains($builderScript, "items:[]", 'gallery starter section begins with an editable image collection');

T::group('Phase 1 reliability regressions: public media visibility policy');
T::fresh();
$uploaderId = make_user('phase1-media@example.com', 'Media Uploader', 'admin');
$relative = 'uploads/videos/phase1-' . Str::token(8) . '.mp4';
$absolute = config('storage.path') . '/' . $relative;
if (!is_dir(dirname($absolute))) {
    mkdir(dirname($absolute), 0750, true);
}
$videoBytes = "\\0\\0\\0\\x18ftypmp42" . str_repeat("\\0", 32);
file_put_contents($absolute, $videoBytes);
$publicId = Str::publicId();
db()->insert('media_files', [
    'public_id' => $publicId,
    'original_name' => 'builder-video.mp4',
    'stored_name' => basename($relative),
    'storage_path' => $relative,
    'mime_type' => 'video/mp4',
    'extension' => 'mp4',
    'size_bytes' => strlen($videoBytes),
    'media_category' => 'videos',
    'visibility' => 'public',
    'uploaded_by' => $uploaderId,
    'created_at' => Clock::nowUtc(),
]);
$public = new Client();
T::eq($public->get('/media/' . $publicId)->status, 404, 'public media endpoint never exposes videos; published videos use protected delivery');
T::eq($public->get('/media/' . $publicId, ['Range' => 'bytes=4-9'])->status, 404, 'byte-range requests cannot bypass protected video delivery');

$privateId = Str::publicId();
db()->insert('media_files', [
    'public_id' => $privateId,
    'original_name' => 'private-video.mp4',
    'stored_name' => 'private-' . basename($relative),
    'storage_path' => $relative,
    'mime_type' => 'video/mp4',
    'extension' => 'mp4',
    'size_bytes' => strlen($videoBytes),
    'media_category' => 'videos',
    'visibility' => 'private',
    'uploaded_by' => $uploaderId,
    'created_at' => Clock::nowUtc(),
]);
T::eq($public->get('/media/' . $privateId)->status, 404, 'private videos remain inaccessible through the public media route');
@unlink($absolute);
@rmdir(dirname($absolute));

T::group('Protected media viewer: supported browser formats and safe text rendering');
$viewerScript = file_get_contents(BASE_PATH . '/public/assets/js/media-viewer.js');
$viewerCss = file_get_contents(BASE_PATH . '/public/assets/css/media-viewer.css');
$lessonView = file_get_contents(BASE_PATH . '/resources/views/learn/lesson.php');
$libraryView = file_get_contents(BASE_PATH . '/resources/views/student/reader.php');
T::contains($viewerScript, 'media.playbackRate', 'custom media controls provide playback-speed selection');
T::contains($viewerScript, 'media.currentTime = Math.max(0, media.currentTime - 10)', 'custom media controls support keyboard and button seeking');
T::contains($viewerScript, 'content.textContent = text', 'text previews render as text and cannot execute uploaded markup');
T::contains($viewerScript, 'pdf.getPage(page)', 'PDF previews render through the custom page canvas');
T::contains($viewerScript, 'isEvalSupported: false', 'PDF.js disables the vulnerable eval code path when rendering untrusted PDFs');
T::contains($viewerCss, '.ssp-viewer-speed', 'playback speed control has a responsive accessible style');
foreach (['mov', 'avi', 'mkv', 'mpeg', 'mpg', '3gp', 'ogv'] as $extension) {
    T::contains($libraryView, "'" . $extension . "'", $extension . ' video format is routed to the custom player');
}
foreach (['wma'] as $extension) {
    T::contains($libraryView, "'" . $extension . "'", $extension . ' audio format is routed to the custom player');
}
T::contains($lessonView, 'data-ssp-viewer', 'course lesson media uses the custom viewer shell');
T::contains($lessonView, 'controlsList="nodownload noremoteplayback"', 'course media player hides native download and remote-playback controls');
T::contains($libraryView, 'controlsList="nodownload noremoteplayback"', 'product library media player hides native download and remote-playback controls');
$productAdminView = file_get_contents(BASE_PATH . '/resources/views/admin/product-edit.php');
T::lacks($productAdminView, "form_field('download',", 'product administration no longer offers download pricing');
T::lacks($productAdminView, "'download' => 'Download only'", 'product administration no longer offers download-only file access');
$learnController = file_get_contents(BASE_PATH . '/app/Controllers/Student/LearnController.php');
$libraryController = file_get_contents(BASE_PATH . '/app/Controllers/Student/LibraryController.php');
T::lacks($libraryController, "'docx'", 'unsupported office documents are not offered as browser-readable library files');
T::contains($libraryView, 'Downloads are disabled for library resources', 'unsupported product formats do not expose a download link');
T::lacks($learnController, "visibility'] !== 'private'", 'lesson-owned public image records are still delivered only through lesson authorization');
T::lacks($libraryController, "m.visibility = 'private'", 'product-owned public image records are still delivered only through entitlement authorization');
T::contains($viewerScript, 'disableAutoFetch: true', 'large PDFs fetch only requested page ranges instead of eagerly downloading the remaining document');
T::contains($viewerScript, 'rangeChunkSize: 262144', 'PDF reader requests documents in bounded 256 KiB chunks');
T::contains($libraryView, 'preload="none"', 'product library videos and audio do not preload media before playback');
T::contains($lessonView, 'preload="none"', 'course videos and audio do not preload media before playback');

$rangeProbe = T::$tmp . '/protected-range-probe.bin';
file_put_contents($rangeProbe, '0123456789abcdef');
$validRange = \App\Core\Response::file($rangeProbe, 'probe.bin', 'application/octet-stream', true, new \App\Core\Request('GET', '/', [], [], [], ['HTTP_RANGE' => 'bytes=2-5']));
T::eq($validRange->status, 206, 'protected file responses honour valid byte-range requests');
T::eq($validRange->headers['Content-Range'] ?? '', 'bytes 2-5/16', 'partial response declares the exact requested byte range');
T::eq($validRange->headers['Content-Length'] ?? '', '4', 'partial response sends only the requested number of bytes');
$invalidRange = \App\Core\Response::file($rangeProbe, 'probe.bin', 'application/octet-stream', true, new \App\Core\Request('GET', '/', [], [], [], ['HTTP_RANGE' => 'bytes=0-2,8-10']));
T::eq($invalidRange->status, 416, 'malformed and multi-range requests are rejected instead of falling back to a full-file response');
@unlink($rangeProbe);
$largeRangeProbe = T::$tmp . '/protected-large-range-probe.bin';
file_put_contents($largeRangeProbe, str_repeat('x', 2 * 1024 * 1024));
$boundedRange = \App\Core\Response::file($largeRangeProbe, 'large.bin', 'application/octet-stream', true, new \App\Core\Request('GET', '/', [], [], [], ['HTTP_RANGE' => 'bytes=0-']));
T::eq($boundedRange->status, 206, 'open-ended media requests return partial content');
T::eq($boundedRange->headers['Content-Length'] ?? '', '1048576', 'each byte-range response is capped at one MiB');
T::eq($boundedRange->headers['Content-Range'] ?? '', 'bytes 0-1048575/2097152', 'large media can be fetched in consecutive bounded ranges');
@unlink($largeRangeProbe);


T::group('Security: forwarded headers require an explicitly trusted proxy');
$originalTrustedProxy = getenv('TRUSTED_PROXY');
$originalTrustedProxyIps = getenv('TRUSTED_PROXY_IPS');
\App\Core\Env::set('TRUSTED_PROXY', 'true');
\App\Core\Env::set('TRUSTED_PROXY_IPS', '10.0.0.0/8,2001:db8::/32');
\App\Core\Config::flush();
$spoofed = new \App\Core\Request('GET', '/', [], [], [], [
    'REMOTE_ADDR' => '198.51.100.20',
    'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
    'HTTP_X_FORWARDED_PROTO' => 'https',
]);
T::eq($spoofed->ip(), '198.51.100.20', 'untrusted clients cannot spoof their rate-limit IP with X-Forwarded-For');
T::eq($spoofed->isSecure(), false, 'untrusted clients cannot spoof HTTPS with X-Forwarded-Proto');
$trusted = new \App\Core\Request('GET', '/', [], [], [], [
    'REMOTE_ADDR' => '10.1.2.3',
    'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
    'HTTP_X_FORWARDED_PROTO' => 'http, https',
]);
T::eq($trusted->ip(), '203.0.113.9', 'a configured proxy supplies the client address');
T::eq($trusted->isSecure(), true, 'a configured proxy supplies the effective HTTPS scheme');
$chain = new \App\Core\Request('GET', '/', [], [], [], [
    'REMOTE_ADDR' => '10.1.2.3',
    'HTTP_X_FORWARDED_FOR' => '198.51.100.10, 10.9.8.7',
]);
T::eq($chain->ip(), '198.51.100.10', 'proxy chains are resolved from the nearest trusted hop');
$ipv6 = new \App\Core\Request('GET', '/', [], [], [], [
    'REMOTE_ADDR' => '2001:db8::5',
    'HTTP_X_FORWARDED_FOR' => '203.0.113.12',
]);
T::eq($ipv6->ip(), '203.0.113.12', 'IPv6 trusted proxy CIDRs are supported');
\App\Core\Env::set('TRUSTED_PROXY_IPS', '');
\App\Core\Config::flush();
$noAllowlist = new \App\Core\Request('GET', '/', [], [], [], [
    'REMOTE_ADDR' => '10.1.2.3',
    'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
    'HTTP_X_FORWARDED_PROTO' => 'https',
]);
T::eq($noAllowlist->ip(), '10.1.2.3', 'TRUSTED_PROXY without a CIDR allowlist does not trust forwarded headers');
T::eq($noAllowlist->isSecure(), false, 'forwarded scheme is ignored without a trusted proxy allowlist');
\App\Core\Env::set('TRUSTED_PROXY_IPS', '0.0.0.0/0');
\App\Core\Config::flush();
$unrestrictedRange = new \App\Core\Request('GET', '/', [], [], [], [
    'REMOTE_ADDR' => '198.51.100.20',
    'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
]);
T::eq($unrestrictedRange->ip(), '198.51.100.20', 'zero-prefix CIDRs cannot make every address a trusted proxy');
\App\Core\Env::set('TRUSTED_PROXY', $originalTrustedProxy === false ? null : $originalTrustedProxy);
\App\Core\Env::set('TRUSTED_PROXY_IPS', $originalTrustedProxyIps === false ? null : $originalTrustedProxyIps);
\App\Core\Config::flush();

T::group('Security: JSON request body size limits');
$smallJson = new \App\Core\Request('POST', '/', [], [], [], [], [], '{"ready":true}');
T::eq($smallJson->json(14), ['ready' => true], 'JSON bodies at the configured size limit are accepted');
$largeJson = new \App\Core\Request('POST', '/', [], [], [], [], [], '{"payload":"' . str_repeat('x', 64) . '"}');
$payloadException = null;
try {
    $largeJson->json(32);
} catch (\App\Core\HttpException $e) {
    $payloadException = $e;
}
T::eq($payloadException?->status, 413, 'oversized JSON bodies are rejected with HTTP 413');

