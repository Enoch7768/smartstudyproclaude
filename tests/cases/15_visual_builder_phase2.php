<?php

use App\Services\Builder\BuilderDocumentService;
use App\Services\Builder\DocumentRenderer;
use App\Services\Builder\DocumentSchema;
use App\Services\Builder\PublishedPageService;
use App\Services\PageService;

T::group('Visual builder Phase 2: legacy import, rendering and publishing');
T::fresh();
make_user('builder-phase2@example.com', 'Builder Phase Two', 'admin');
$admin = new Client();
$admin->login('builder-phase2@example.com');

$pageId = (new PageService())->create('Builder Phase Two', 'builder-phase-two');
$pages = new PageService();
$pages->addBlock($pageId, 'hero', [
    'eyebrow' => 'SMARTSTUDYPRO',
    'heading' => 'Learning that moves you forward',
    'subheading' => 'A real legacy hero section.',
    'primary_label' => 'Explore courses',
    'primary_url' => '/courses',
]);
$pages->addBlock($pageId, 'testimonials', [
    'heading' => 'What students say',
    'items' => [['quote' => 'A useful learning experience.', 'name' => 'Student A', 'role' => 'Learner']],
]);

$beforeCount = (int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$pageId]);
$previewResponse = $admin->get('/admin/builder/pages/' . $pageId . '/import-legacy-preview');
T::eq($previewResponse->status, 200, 'legacy import preview is available before conversion');
$preview = json_decode($previewResponse->body, true);
T::eq($preview['section_count'] ?? 0, $beforeCount, 'legacy preview reports every existing section');
T::eq(count($preview['backup']['blocks'] ?? []), $beforeCount, 'legacy preview includes a portable source backup');
T::ok(!db()->value('SELECT 1 FROM page_builder_documents WHERE page_id = ?', [$pageId]), 'preview does not create or change a visual document');
$missingPreview = $admin->post('/admin/builder/pages/' . $pageId . '/import-legacy', [], ['Accept' => 'application/json']);
T::eq($missingPreview->status, 422, 'legacy import requires a completed preview checksum');
$staleImport = $admin->post('/admin/builder/pages/' . $pageId . '/import-legacy', ['source_checksum' => str_repeat('0', 64)], ['Accept' => 'application/json']);
T::eq($staleImport->status, 409, 'legacy import rejects a stale or mismatched preview checksum');
T::ok(!db()->value('SELECT 1 FROM page_builder_documents WHERE page_id = ?', [$pageId]), 'rejected stale import leaves the page untouched');
$import = $admin->post('/admin/builder/pages/' . $pageId . '/import-legacy', ['source_checksum' => $preview['source_checksum']], ['Accept' => 'application/json']);
T::eq($import->status, 200, 'administrator can import existing CMS sections');
$imported = json_decode($import->body, true);
T::eq($imported['revision'], 1, 'legacy import creates the first visual document revision');
T::eq(count($imported['document']['nodes']), $beforeCount, 'every legacy section becomes a compatibility node');
T::eq($imported['document']['nodes'][0]['type'], 'legacy-block', 'legacy sections retain their original CMS renderer type');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$pageId]), $beforeCount, 'import leaves the original CMS rows untouched');

$again = $admin->post('/admin/builder/pages/' . $pageId . '/import-legacy', ['source_checksum' => $preview['source_checksum']], ['Accept' => 'application/json']);
T::eq($again->status, 409, 'legacy content cannot be imported over an existing visual document');

$document = $imported['document'];
$html = DocumentRenderer::render($document);
$canvas = DocumentRenderer::renderArtifacts($document, true);
T::contains($canvas['html'], 'data-node-id="' . $document['nodes'][0]['id'] . '"', 'server-rendered canvas keeps imported sections selectable');
T::contains($canvas['html'], 'Learning that moves you forward', 'editor canvas renders the real legacy hero markup');
T::contains($canvas['html'], 'A useful learning experience.', 'editor canvas renders imported testimonial content');
T::lacks($canvas['html'], 'Imported CMS section', 'editor canvas never substitutes imported section labels for page content');
T::contains($html, 'Learning that moves you forward', 'legacy hero content renders through the visual document renderer');
T::contains($html, 'What students say', 'legacy testimonial sections remain functional after import');

$publish = $admin->post('/admin/pages/' . $pageId . '/publish');
T::eq($publish->status, 302, 'visual document can be published through the existing CMS publish action');
$public = $admin->get('/builder-phase-two');
T::eq($public->status, 200, 'published visual document is served on its existing page route');
T::contains($public->body, 'Learning that moves you forward', 'public page uses the published visual document snapshot');

T::contains($public->body, 'A useful learning experience.', 'dynamic legacy block content survives visual publishing');
$publishedPage = $pages->findPublished('builder-phase-two');
$publishedSnapshot = $pages->publishedContent($publishedPage);
$artifacts = $publishedSnapshot['published_artifacts'] ?? [];
T::eq($artifacts['revision'] ?? 0, 1, 'publishing stores the artifact revision in the page snapshot');
$static = PublishedPageService::read($pageId, $publishedSnapshot);
T::ok(is_array($static), 'published static HTML and CSS artifacts pass checksum verification');
T::contains($static['html'] ?? '', 'Learning that moves you forward', 'static HTML contains the rendered page document');
T::contains($public->body, 'assets/published-pages/page-' . $pageId . '-r1.css', 'public page links its compiled stylesheet');
T::contains($public->body, 'application/ld+json', 'published page includes JSON-LD structured data');
T::contains($public->body, 'og:description', 'published page includes social sharing metadata');
T::ok(is_file(config('storage.path') . '/published-pages/' . $pageId . '/r1.html'), 'published HTML is stored outside the public web root');
T::ok(is_file(BASE_PATH . '/public/assets/published-pages/page-' . $pageId . '-r1.css'), 'compiled CSS is stored as a versioned public asset');
$sitemap = $admin->get('/sitemap.xml');
T::eq($sitemap->status, 200, 'sitemap endpoint responds successfully');
T::contains($sitemap->body, '/builder-phase-two', 'sitemap includes published CMS pages');
$robots = $admin->get('/robots.txt');
T::eq($robots->status, 200, 'robots endpoint responds successfully');
T::contains($robots->body, '/sitemap.xml', 'robots output advertises the sitemap');

$changedDocument = $imported['document'];
$changedDocument['nodes'][0]['props']['content']['heading'] = 'A newer visual revision';
(new BuilderDocumentService())->save($pageId, 1, $changedDocument, null);
$pages->publish($pageId, null);
$latestPublished = $pages->findPublished('builder-phase-two');
$latestSnapshot = $pages->publishedContent($latestPublished);
T::eq((int) ($latestSnapshot['document']['revision'] ?? 0), 2, 'published snapshot captures the current saved visual revision');
T::eq((int) ($latestSnapshot['document']['page_id'] ?? 0), $pageId, 'published visual snapshot remains bound to its owning page');
$firstPageRevision = (int) db()->value('SELECT id FROM page_revisions WHERE page_id = ? ORDER BY revision_number ASC LIMIT 1', [$pageId]);
$pages->restore($pageId, $firstPageRevision);
$restoredDocument = (new BuilderDocumentService())->get($pageId);
T::eq($restoredDocument['revision'], 3, 'restoring a visual page creates a new document revision');
T::eq($restoredDocument['document']['nodes'][0]['props']['content']['heading'], 'Learning that moves you forward', 'page revision restore restores the selected visual document');
$builderHistory = $admin->get('/admin/builder/pages/' . $pageId . '/revisions');
T::eq($builderHistory->status, 200, 'visual editor exposes saved document versions');
$builderRestore = $admin->post('/admin/builder/pages/' . $pageId . '/restore/1', [], ['Accept' => 'application/json']);
T::eq($builderRestore->status, 200, 'visual editor can restore an earlier saved document version');
T::eq(json_decode($builderRestore->body, true)['revision'], 4, 'restoring an editor version creates a new revision without rewriting history');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$pageId]), $beforeCount, 'restoring a visual document preserves its original legacy CMS records');
@unlink(config('storage.path') . '/published-pages/' . $pageId . '/r2.html');
@unlink(BASE_PATH . '/public/assets/published-pages/page-' . $pageId . '-r2.css');
@unlink(config('storage.path') . '/published-pages/' . $pageId . '/r1.html');
@rmdir(config('storage.path') . '/published-pages/' . $pageId);
@unlink(BASE_PATH . '/public/assets/published-pages/page-' . $pageId . '-r1.css');
@rmdir(BASE_PATH . '/public/assets/published-pages');


T::fresh();
$sharedUserId = make_user('builder-phase2-shared@example.com', 'Builder Shared Admin', 'admin');
$sharedAdmin = new Client();
$sharedAdmin->login('builder-phase2-shared@example.com');
$emptyPage = (new PageService())->create('Empty Visual', 'empty-visual');
$emptySave = (new BuilderDocumentService())->save($emptyPage, 0, [
    'schema_version' => 1,
    'theme' => ['tokens' => []],
    'nodes' => [[
        'id' => 'responsive_title',
        'type' => 'heading',
        'props' => ['text' => '<script>alert(1)</script>', 'level' => 1],
        'style' => ['desktop' => ['fontSize' => 48], 'tablet' => ['fontSize' => 36], 'mobile' => ['fontSize' => 28]],
        'children' => [],
    ]],
], null);
$rendered = DocumentRenderer::render($emptySave['document']);
T::contains($rendered, '&lt;script&gt;', 'visual text is escaped before rendering');
T::contains($rendered, '@media (max-width:1024px)', 'tablet style overrides compile into responsive CSS');
T::contains($rendered, '@media (max-width:640px)', 'mobile style overrides compile into responsive CSS');


T::lacks($rendered, '<script>alert(1)</script>', 'rendered content cannot inject executable markup');
$richDocument = DocumentSchema::empty($emptyPage);
$richDocument['theme']['tokens'] = ['color.brand' => '#0C086B', 'font.heading' => 'Georgia, serif'];
$richDocument['nodes'] = [['id' => 'formatted_copy', 'type' => 'text', 'props' => ['text' => 'Fallback', 'richText' => '<strong>Bold copy</strong><a href="/courses" onclick="alert(1)">Safe link</a><a href="javascript:alert(1)">Unsafe link</a><script>alert(2)</script>'], 'style' => [], 'children' => []]];
$richHtml = DocumentRenderer::render($richDocument);
T::contains($richHtml, '<strong>Bold copy</strong>', 'rich text formatting is retained');
T::contains($richHtml, 'href="/courses"', 'safe rich text links are retained');
T::lacks($richHtml, 'onclick', 'rich text event handlers are stripped');
T::lacks($richHtml, 'javascript:', 'unsafe rich text links are stripped');
T::lacks($richHtml, '<script>', 'rich text script elements are stripped');
T::contains($richHtml, '--ssp-builder-color-brand:#0C086B', 'site theme tokens are exposed to the rendered document');
$emptyService = new PageService();
$emptyService->publish($emptyPage, $sharedUserId);
$emptyPublished = $emptyService->findPublished('empty-visual');
$emptySnapshot = $emptyService->publishedContent($emptyPublished);
$emptyArtifact = PublishedPageService::read($emptyPage, $emptySnapshot);
$compiledCss = (string) file_get_contents(BASE_PATH . '/public/assets/published-pages/page-' . $emptyPage . '-r1.css');
T::contains($compiledCss, '@media (max-width:1024px)', 'compiled page CSS contains tablet breakpoint rules');
T::contains($compiledCss, '@media (max-width:640px)', 'compiled page CSS contains mobile breakpoint rules');
T::ok(is_file(BASE_PATH . '/public/assets/published-pages/page-' . $emptyPage . '-r1.css'), 'responsive CSS is persisted as its own page asset');
@unlink(config('storage.path') . '/published-pages/' . $emptyPage . '/r1.html');
@rmdir(config('storage.path') . '/published-pages/' . $emptyPage);
@unlink(BASE_PATH . '/public/assets/published-pages/page-' . $emptyPage . '-r1.css');
@rmdir(BASE_PATH . '/public/assets/published-pages');


$sharedPage = (new PageService())->create('Shared section', 'shared-section');
$sharedBlockId = (new PageService())->addBlock($sharedPage, 'text', ['heading' => 'Shared heading', 'body' => 'Original shared copy']);
(new PageService())->saveAsReusable($sharedPage, $sharedBlockId, 'Shared introduction', $sharedUserId);
$sharedPreviewResponse = $sharedAdmin->get('/admin/builder/pages/' . $sharedPage . '/import-legacy-preview');
$sharedPreview = json_decode($sharedPreviewResponse->body, true);
$sharedImport = $sharedAdmin->post('/admin/builder/pages/' . $sharedPage . '/import-legacy', ['source_checksum' => $sharedPreview['source_checksum']], ['Accept' => 'application/json']);
T::eq($sharedImport->status, 200, 'reusable legacy sections can be imported');
(new PageService())->updateBlock($sharedPage, $sharedBlockId, ['heading' => 'Shared heading', 'body' => 'Updated shared copy']);
$sharedDocument = (new BuilderDocumentService())->get($sharedPage)['document'];
$sharedHtml = DocumentRenderer::render($sharedDocument);
T::contains($sharedHtml, 'Updated shared copy', 'imported reusable sections continue reflecting shared content updates');
T::lacks($sharedHtml, 'Original shared copy', 'reusable section rendering does not freeze stale imported content');

