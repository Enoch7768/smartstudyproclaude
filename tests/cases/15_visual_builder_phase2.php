<?php

use App\Services\Builder\BuilderDocumentService;
use App\Services\Builder\DocumentRenderer;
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
$import = $admin->post('/admin/builder/pages/' . $pageId . '/import-legacy', [], ['Accept' => 'application/json']);
T::eq($import->status, 200, 'administrator can import existing CMS sections');
$imported = json_decode($import->body, true);
T::eq($imported['revision'], 1, 'legacy import creates the first visual document revision');
T::eq(count($imported['document']['nodes']), $beforeCount, 'every legacy section becomes a compatibility node');
T::eq($imported['document']['nodes'][0]['type'], 'legacy-block', 'legacy sections retain their original CMS renderer type');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$pageId]), $beforeCount, 'import leaves the original CMS rows untouched');

$again = $admin->post('/admin/builder/pages/' . $pageId . '/import-legacy', [], ['Accept' => 'application/json']);
T::eq($again->status, 409, 'legacy content cannot be imported over an existing visual document');

$document = $imported['document'];
$html = DocumentRenderer::render($document);
T::contains($html, 'Learning that moves you forward', 'legacy hero content renders through the visual document renderer');
T::contains($html, 'What students say', 'legacy testimonial sections remain functional after import');

$publish = $admin->post('/admin/pages/' . $pageId . '/publish');
T::eq($publish->status, 302, 'visual document can be published through the existing CMS publish action');
$public = $admin->get('/builder-phase-two');
T::eq($public->status, 200, 'published visual document is served on its existing page route');
T::contains($public->body, 'Learning that moves you forward', 'public page uses the published visual document snapshot');
T::contains($public->body, 'A useful learning experience.', 'dynamic legacy block content survives visual publishing');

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

$sharedPage = (new PageService())->create('Shared section', 'shared-section');
$sharedBlockId = (new PageService())->addBlock($sharedPage, 'text', ['heading' => 'Shared heading', 'body' => 'Original shared copy']);
(new PageService())->saveAsReusable($sharedPage, $sharedBlockId, 'Shared introduction', $sharedUserId);
$sharedImport = $sharedAdmin->post('/admin/builder/pages/' . $sharedPage . '/import-legacy', [], ['Accept' => 'application/json']);
T::eq($sharedImport->status, 200, 'reusable legacy sections can be imported');
(new PageService())->updateBlock($sharedPage, $sharedBlockId, ['heading' => 'Shared heading', 'body' => 'Updated shared copy']);
$sharedDocument = (new BuilderDocumentService())->get($sharedPage)['document'];
$sharedHtml = DocumentRenderer::render($sharedDocument);
T::contains($sharedHtml, 'Updated shared copy', 'imported reusable sections continue reflecting shared content updates');
T::lacks($sharedHtml, 'Original shared copy', 'reusable section rendering does not freeze stale imported content');

