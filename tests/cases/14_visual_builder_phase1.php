<?php

use App\Services\Builder\DocumentSchema;
use App\Services\Builder\DocumentRenderer;

T::group('Visual builder Phase 1: schema, persistence and access');
T::eq(DocumentSchema::VERSION, 1, 'builder document schema has a stable version');
T::ok(in_array('product-grid', DocumentSchema::NODE_TYPES, true), 'product grid is a supported node');
T::ok(in_array('repeater', DocumentSchema::NODE_TYPES, true), 'repeater is a supported node');

$validDocument = [
    'schema_version' => 1,
    'theme' => ['tokens' => ['color.brand' => '#0C086B', 'color.accent' => '#E66A00']],
    'nodes' => [[
        'id' => 'hero_section',
        'type' => 'section',
        'props' => ['label' => 'Hero'],
        'style' => [
            'desktop' => ['paddingTop' => 80, 'backgroundColor' => '#FFFFFF'],
            'tablet' => ['paddingTop' => 56],
            'mobile' => ['paddingTop' => 36],
        ],
        'children' => [[
            'id' => 'hero_title',
            'type' => 'heading',
            'props' => ['text' => 'Build understanding', 'level' => 1],
            'style' => ['desktop' => ['fontSize' => 52], 'tablet' => [], 'mobile' => ['fontSize' => 32]],
            'children' => [],
        ]],
    ]],
];
T::eq(DocumentSchema::validate($validDocument), [], 'valid responsive document passes schema validation');

$unsafe = $validDocument;
$unsafe['nodes'][0]['style']['desktop']['backgroundColor'] = 'url(javascript:alert(1))';
T::ok(DocumentSchema::validate($unsafe) !== [], 'unsafe CSS values are rejected');
$duplicate = $validDocument;
$duplicate['nodes'][0]['children'][0]['id'] = 'hero_section';
T::ok(DocumentSchema::validate($duplicate) !== [], 'duplicate node IDs are rejected');
$unknown = $validDocument;
$unknown['nodes'][0]['type'] = 'script';
T::ok(DocumentSchema::validate($unknown) !== [], 'unknown node types are rejected');
$badUrl = $validDocument;
$badUrl['nodes'][0]['children'][0]['props']['url'] = 'javascript:alert(1)';
T::ok(DocumentSchema::validate($badUrl) !== [], 'unsafe node links are rejected');

T::fresh();
make_user('builder-admin@example.com', 'Builder Admin', 'admin');
$rendererWarnings = [];
set_error_handler(static function (int $severity, string $message) use (&$rendererWarnings): bool {
    $rendererWarnings[] = $message;
    return true;
});
$renderedDefaultSection = DocumentRenderer::render($validDocument);
restore_error_handler();
T::contains($renderedDefaultSection, '<section', 'section without an explicit tag renders with the safe default');
T::eq($rendererWarnings, [], 'default section rendering does not emit undefined-property warnings');

$admin = new Client();
$admin->login('builder-admin@example.com');
$admin->post('/admin/pages', ['title' => 'Builder Blank', 'slug' => 'builder-blank']);
$pageId = (int) db()->value("SELECT id FROM pages WHERE slug = 'builder-blank'");
T::ok($pageId > 0, 'blank CMS page is available for visual document initialization');

$initial = $admin->get('/admin/builder/pages/' . $pageId . '/document');
T::eq($initial->status, 200, 'admin can read the builder document endpoint');
$initialData = json_decode($initial->body, true);
T::eq($initialData['revision'], 0, 'new page starts without a visual document revision');
T::eq($initialData['can_initialize'], true, 'empty page can initialize a visual document');

$saved = $admin->post('/admin/builder/pages/' . $pageId . '/document', [
    'base_revision' => 0,
    'document' => $validDocument,
], ['Accept' => 'application/json']);
T::eq($saved->status, 200, 'admin can save a valid visual document');
$savedData = json_decode($saved->body, true);
T::eq($savedData['revision'], 1, 'first save creates revision one');
T::eq($savedData['document']['page_id'], $pageId, 'server binds the document to its page');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_builder_revisions WHERE page_id = ?', [$pageId]), 1, 'first save is recorded in version history');

$stale = $admin->post('/admin/builder/pages/' . $pageId . '/document', [
    'base_revision' => 0,
    'document' => $validDocument,
], ['Accept' => 'application/json']);
T::eq($stale->status, 409, 'stale editor revision is rejected instead of overwriting newer work');

$invalid = $validDocument;
$invalid['nodes'][0]['type'] = 'raw-html';
$rejected = $admin->post('/admin/builder/pages/' . $pageId . '/document', [
    'base_revision' => 1,
    'document' => $invalid,
], ['Accept' => 'application/json']);
T::eq($rejected->status, 422, 'invalid node schema is rejected by the API');

$history = $admin->get('/admin/builder/pages/' . $pageId . '/revisions');
T::eq($history->status, 200, 'admin can retrieve document revision history');
T::eq(count(json_decode($history->body, true)['revisions']), 1, 'history lists the saved revision');

$homeId = (int) db()->value("SELECT id FROM pages WHERE page_type = 'home'");
$legacy = $admin->get('/admin/builder/pages/' . $homeId . '/document');
$legacyData = json_decode($legacy->body, true);
T::eq($legacyData['requires_legacy_import'], true, 'existing CMS pages are protected until their blocks are imported');
$legacySave = $admin->post('/admin/builder/pages/' . $homeId . '/document', [
    'base_revision' => 0,
    'document' => $validDocument,
], ['Accept' => 'application/json']);
T::eq($legacySave->status, 409, 'visual saves cannot overwrite an existing legacy CMS page');

$studentId = make_user('builder-student@example.com', 'Builder Student');
$student = new Client();
$student->login('builder-student@example.com');
T::eq($student->get('/admin/builder/pages/' . $pageId . '/document')->status, 403, 'students cannot read builder documents');
T::eq($student->post('/admin/builder/pages/' . $pageId . '/document', [
    'base_revision' => 1,
    'document' => $validDocument,
], ['Accept' => 'application/json'])->status, 403, 'students cannot save builder documents');

$csrf = new Client();
$csrf->login('builder-admin@example.com');
T::eq($csrf->request('POST', '/admin/builder/pages/' . $pageId . '/document', [
    'base_revision' => 1,
    'document' => $validDocument,
], ['Accept' => 'application/json'])->status, 419, 'builder writes remain protected by global CSRF middleware');
