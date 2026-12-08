<?php

declare(strict_types=1);

use App\Services\AiService;
use App\Services\Builder\PublishedPageService;
use App\Services\FulfilmentService;
use App\Support\Clock;
use App\Support\Str;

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
    @unlink(BASE_PATH . '/storage/published-pages/' . $pageId . '/r1.html');
    @rmdir(BASE_PATH . '/storage/published-pages/' . $pageId);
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
$aboutBlocks = $pageService->draftForRender($aboutId);
$aboutTextBlock = array_values(array_filter($aboutBlocks, static fn ($block) => $block['type'] === 'text'))[0];
$aboutContent = $aboutTextBlock['content'];
$aboutContent['body'] = 'Administrator-authored About content must survive provisioning.';
$pageService->updateBlock($aboutId, (int) $aboutTextBlock['id'], $aboutContent);
$pageService->publish($aboutId, null);
\Database\Seeds\BaseSeeder::run();
$aboutAfter = $pageService->draftForRender($aboutId);
$aboutTextAfter = array_values(array_filter($aboutAfter, static fn ($block) => $block['type'] === 'text'))[0];
T::contains($aboutTextAfter['content']['body'], 'Administrator-authored', 'provisioning preserves edited About page content');
$aboutPublished = $pageService->publishedContent($pageService->find($aboutId));
$aboutPublishedText = array_values(array_filter($aboutPublished['blocks'], static fn ($block) => $block['type'] === 'text'))[0];
T::contains($aboutPublishedText['content']['body'], 'Administrator-authored', 'provisioning does not silently republish an old About page snapshot');

T::fresh();
$pageService = new \App\Services\PageService();
$homeId = (int) db()->value("SELECT id FROM pages WHERE page_type = 'home'");
$homeBlocks = $pageService->draftForRender($homeId);
$homeContent = $homeBlocks[0]['content'];
$homeContent['subheading'] = 'Administrator-authored homepage copy must survive provisioning.';
$pageService->updateBlock($homeId, (int) $homeBlocks[0]['id'], $homeContent);
$pageService->publish($homeId, null);
\Database\Seeds\BaseSeeder::run();
$homeAfter = $pageService->draftForRender($homeId);
T::contains($homeAfter[0]['content']['subheading'], 'Administrator-authored', 'provisioning preserves edited homepage copy');
$homePublished = $pageService->publishedContent($pageService->find($homeId));
T::contains($homePublished['blocks'][0]['content']['subheading'], 'Administrator-authored', 'provisioning does not silently republish the homepage');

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

T::group('Phase 1 reliability regressions: public video media delivery');
T::fresh();
$uploaderId = make_user('phase1-media@example.com', 'Media Uploader', 'admin');
$relative = 'uploads/videos/phase1-' . Str::token(8) . '.mp4';
$absolute = config('storage.path') . '/' . $relative;
if (!is_dir(dirname($absolute))) {
    mkdir(dirname($absolute), 0750, true);
}
$videoBytes = "\0\0\0\x18ftypmp42" . str_repeat("\0", 32);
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
$video = $public->get('/media/' . $publicId);
T::eq($video->status, 200, 'public uploaded video can be served to a published builder page');
T::eq($video->headers['Content-Type'] ?? '', 'video/mp4', 'video delivery preserves its media type');
$range = $public->get('/media/' . $publicId, ['Range' => 'bytes=4-9']);
T::eq($range->status, 206, 'video delivery supports byte ranges for browser seeking');
T::eq($range->headers['Content-Range'] ?? '', 'bytes 4-9/' . strlen($videoBytes), 'video byte range is bounded to the stored file');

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
