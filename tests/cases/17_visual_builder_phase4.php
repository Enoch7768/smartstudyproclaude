<?php

use App\Services\Builder\DocumentSchema;
use App\Services\Builder\DocumentRenderer;
use App\Services\Builder\BuilderComponentService;

T::group('Visual builder Phase 4: responsive geometry validation');

$document = [
    'schema_version' => 1,
    'theme' => ['tokens' => []],
    'nodes' => [[
        'id' => 'resizable_section',
        'type' => 'section',
        'props' => ['label' => 'Resizable section'],
        'style' => [
            'desktop' => ['width' => 960, 'height' => 420, 'padding' => 24, 'backgroundColor' => '#FFFFFF'],
            'tablet' => ['width' => '100%', 'padding' => 18],
            'mobile' => ['width' => '100%', 'padding' => 12],
        ],
        'children' => [[
            'id' => 'editable_heading',
            'type' => 'heading',
            'props' => ['text' => 'Editable heading', 'level' => 2],
            'style' => ['desktop' => ['fontSize' => 36, 'color' => '#20212A'], 'tablet' => ['fontSize' => 30], 'mobile' => ['fontSize' => 24]],
            'children' => [],
        ]],
    ]],
];

T::eq(DocumentSchema::validate($document), [], 'drag and resize dimensions are accepted across breakpoints');

$responsiveCascade = [
    'schema_version' => 1,
    'theme' => ['tokens' => []],
    'nodes' => [
        [
            'id' => 'cascade_heading',
            'type' => 'heading',
            'props' => ['text' => 'Responsive heading', 'level' => 2],
            'style' => [
                'desktop' => ['fontSize' => 48],
                'tablet' => ['fontSize' => 34],
                'mobile' => ['fontSize' => 24],
            ],
            'children' => [],
        ],
        [
            'id' => 'cascade_grid',
            'type' => 'grid',
            'props' => ['columns' => 4, 'gap' => 24],
            'style' => [
                'desktop' => ['gridTemplateColumns' => 'repeat(4,minmax(0,1fr))'],
                'tablet' => ['gridTemplateColumns' => 'repeat(2,minmax(0,1fr))'],
                'mobile' => ['gridTemplateColumns' => '1fr'],
            ],
            'children' => [],
        ],
    ],
];
T::eq(DocumentSchema::validate($responsiveCascade), [], 'responsive cascade fixture is valid');
$cascadeArtifacts = \App\Services\Builder\DocumentRenderer::renderArtifacts($responsiveCascade);
T::contains($cascadeArtifacts['css'], '.ssp-builder-node.ssp-builder-cascade_heading{font-size:48px}', 'desktop typography is emitted as a stylesheet rule');
T::contains($cascadeArtifacts['css'], '@media (max-width:1024px){.ssp-builder-node.ssp-builder-cascade_heading{font-size:34px!important}}', 'tablet typography overrides desktop cascade');
T::contains($cascadeArtifacts['css'], '@media (max-width:640px){.ssp-builder-node.ssp-builder-cascade_heading{font-size:24px!important}}', 'mobile typography overrides desktop cascade');
T::contains($cascadeArtifacts['css'], '@media (max-width:640px){.ssp-builder-node.ssp-builder-cascade_grid{grid-template-columns:1fr!important}}', 'mobile grid layout overrides its desktop grid declaration');
T::lacks($cascadeArtifacts['html'], 'style="font-size:48px', 'builder elements do not pin desktop styles inline');
T::lacks($cascadeArtifacts['html'], 'style="display:grid', 'grid layout is responsive CSS rather than a fixed inline style');
$visualDesign = $document;
$visualDesign['nodes'][0]['style']['desktop'] = ['width' => 'fit-content', 'fontSize' => 22, 'fontWeight' => 700, 'textAlign' => 'center', 'padding' => 28, 'borderRadius' => 8, 'backgroundColor' => '#0C086B'];
T::eq(DocumentSchema::validate($visualDesign), [], 'visual design choices are accepted by the page engine');
$themeDriven = $visualDesign;
$themeDriven['nodes'][0]['style']['desktop']['backgroundColor'] = 'var(--ssp-builder-color-brand,#0C086B)';
T::eq(DocumentSchema::validate($themeDriven), [], 'theme token references are accepted in element design styles');
$unsafe = $document;
$unsafe['nodes'][0]['style']['desktop']['width'] = 'url(javascript:alert(1))';
T::ok(DocumentSchema::validate($unsafe) !== [], 'unsafe resize values are rejected by the document schema');
$freePosition = $document;
$freePosition['nodes'][0]['style']['desktop'] = ['position' => 'relative', 'left' => 48, 'top' => 24];
T::eq(DocumentSchema::validate($freePosition), [], 'free canvas positioning is accepted by the page schema');
$layoutDesign = $document;
$layoutDesign['nodes'][0]['style']['desktop'] = ['alignItems' => 'center', 'justifyContent' => 'space-between', 'display' => 'none', 'zIndex' => 10, 'lineHeight' => 1.5];
T::eq(DocumentSchema::validate($layoutDesign), [], 'visual alignment, visibility, layer order and typography controls are accepted');
$decorative = $document;
$decorative['nodes'] = [
    ['id' => 'space_node', 'type' => 'spacer', 'props' => ['height' => 40], 'style' => ['desktop' => ['height' => 40]], 'children' => []],
    ['id' => 'divider_node', 'type' => 'divider', 'props' => ['orientation' => 'horizontal'], 'style' => [], 'children' => []],
    ['id' => 'shape_node', 'type' => 'shape', 'props' => ['shape' => 'circle'], 'style' => ['desktop' => ['width' => 100, 'height' => 100, 'backgroundColor' => '#E66A00']], 'children' => []],
];
T::eq(DocumentSchema::validate($decorative), [], 'spacer, divider and shape elements pass the document schema');
$invalidShape = $decorative;
$invalidShape['nodes'][2]['props']['shape'] = 'script';
T::ok(DocumentSchema::validate($invalidShape) !== [], 'unsupported decorative shape variants are rejected');
$imageFocus = $document;
$imageFocus['nodes'][0]['type'] = 'image';
$imageFocus['nodes'][0]['props'] = ['src' => '/media/example-image', 'alt' => 'Learning materials', 'fit' => 'cover', 'position' => 'right bottom'];
T::eq(DocumentSchema::validate($imageFocus), [], 'image focal point presets are accepted');
$imageFocus['nodes'][0]['props']['position'] = 'javascript:alert(1)';
T::ok(DocumentSchema::validate($imageFocus) !== [], 'unsafe image focal point values are rejected');
$unknown = $document;
$unknown['nodes'][0]['style']['desktop']['position'] = 'fixed';
T::ok(DocumentSchema::validate($unknown) !== [], 'unsupported positioning styles cannot be persisted');
$invalidResponsive = $document;
$invalidResponsive['nodes'][0]['style']['phone'] = ['width' => '100%'];
T::ok(DocumentSchema::validate($invalidResponsive) !== [], 'only defined responsive breakpoints can be saved');

$imageFraming = $document;
$imageFraming['nodes'][0]['type'] = 'image';
$imageFraming['nodes'][0]['props'] = ['src' => '/media/example-image', 'alt' => 'Learning materials', 'fit' => 'cover', 'zoom' => 1.8, 'focalX' => 72, 'focalY' => 34];
T::eq(DocumentSchema::validate($imageFraming), [], 'image zoom and focal framing values are accepted');
$imageFraming['nodes'][0]['props']['zoom'] = 3.1;
T::ok(DocumentSchema::validate($imageFraming) !== [], 'image zoom is bounded to prevent extreme framing');
$imageFraming['nodes'][0]['props']['zoom'] = 1.5;
$imageFraming['nodes'][0]['props']['aspectRatio'] = '16 / 9';
T::eq(DocumentSchema::validate($imageFraming), [], 'explicit landscape crop frame ratios are accepted');
$invalidFrameRatio = $imageFraming;
$invalidFrameRatio['nodes'][0]['props']['aspectRatio'] = '10 / 1';
T::ok(DocumentSchema::validate($invalidFrameRatio) !== [], 'unsupported crop frame ratios are rejected');
$imageFraming['nodes'][0]['props']['focalX'] = 101;
T::ok(DocumentSchema::validate($imageFraming) !== [], 'image focal framing cannot exceed image bounds');

$framedHtml = \App\Services\Builder\DocumentRenderer::render($imageFraming);
T::contains($framedHtml, 'transform:scale(1.5)', 'published image output applies the selected crop zoom');
T::contains($framedHtml, 'aspect-ratio:16 / 9', 'published image output uses the selected crop frame ratio');
T::contains($framedHtml, 'width:100%;height:100%', 'cropped images fill the selected frame while respecting object fit');
T::contains($framedHtml, 'object-position:100% 34%', 'renderer clamps invalid focal coordinates defensively');
$cssEscapeInjection = [
    'schema_version' => 1,
    'theme' => ['tokens' => []],
    'nodes' => [[
        'id' => 'css_injection_test', 'type' => 'section', 'props' => [],
        'style' => ['desktop' => ['backgroundColor' => 'u/**/rl(https://attacker.example/payload)']],
        'children' => [],
    ]],
];
$cssEscapeHtml = \App\Services\Builder\DocumentRenderer::render($cssEscapeInjection);
T::lacks($cssEscapeHtml, 'u/**/rl', 'renderer rejects CSS comment obfuscation in stored builder styles');
$cssBackslashInjection = $cssEscapeInjection;
$cssBackslashInjection['nodes'][0]['style']['desktop']['backgroundColor'] = 'u\\72l(https://attacker.example/payload)';
$cssBackslashHtml = \App\Services\Builder\DocumentRenderer::render($cssBackslashInjection);
T::lacks($cssBackslashHtml, 'u\\72l', 'renderer rejects CSS escape obfuscation in stored builder styles');

$unsafeThemeTokens = $cssEscapeInjection;
$unsafeThemeTokens['theme']['tokens'] = [
    'color.text;--injected' => 'red',
    'color.brand' => 'u/**/rl(https://attacker.example/payload)',
    'font.body' => 'u\\72l(https://attacker.example/payload)',
];
$unsafeThemeHtml = \App\Services\Builder\DocumentRenderer::render($unsafeThemeTokens);
T::lacks($unsafeThemeHtml, '--ssp-builder-color-text;--injected', 'renderer ignores unknown theme token keys in stored documents');
T::lacks($unsafeThemeHtml, 'u/**/rl', 'renderer rejects CSS comment obfuscation in stored theme tokens');
T::lacks($unsafeThemeHtml, 'u\\72l', 'renderer rejects CSS escape obfuscation in stored theme tokens');


T::group('Visual builder repeater item templates');
T::fresh();
$boundProductId = make_product('Dynamic study guide', 'digital', ['read' => 1500], 'UGX');
db()->update('products', ['status' => 'published', 'short_description' => 'A practical guide for students.', 'category' => 'Study Guides'], 'id = ?', [$boundProductId]);
$boundProduct = db()->one('SELECT slug FROM products WHERE id = ?', [$boundProductId]);
$boundDocument = [
    'schema_version' => 1,
    'theme' => ['tokens' => []],
    'nodes' => [[
        'id' => 'dynamic_product_repeater',
        'type' => 'repeater',
        'props' => ['source' => 'products', 'limit' => 4, 'columns' => 2, 'emptyText' => 'No resources'],
        'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []],
        'children' => [
            ['id' => 'dynamic_item_title', 'type' => 'heading', 'props' => ['text' => '{{item.title}}', 'level' => 3], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => []],
            ['id' => 'dynamic_item_description', 'type' => 'text', 'props' => ['text' => '{{item.description}}'], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => []],
            ['id' => 'dynamic_item_link', 'type' => 'button', 'props' => ['text' => 'View resource', 'url' => '{{item.url}}'], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => []],
            ['id' => 'dynamic_item_image', 'type' => 'image', 'props' => ['src' => '{{item.image}}', 'alt' => '{{item.title}}'], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => []],
        ],
    ]],
];
T::eq(DocumentSchema::validate($boundDocument), [], 'repeater item template is accepted by the document schema');
$unsafeBoundDocument = $boundDocument;
$unsafeBoundDocument['nodes'][0]['children'][2]['props']['url'] = '{{item.url}}javascript:alert(1)';
T::ok(DocumentSchema::validate($unsafeBoundDocument) !== [], 'repeater URL bindings cannot be combined with unsafe URL payloads');
$boundHtml = DocumentRenderer::render($boundDocument);
T::contains($boundHtml, 'Dynamic study guide', 'repeater renders the published product title from its item binding');
T::contains($boundHtml, 'A practical guide for students.', 'repeater renders the published product description from its item binding');
T::contains($boundHtml, '/products/' . $boundProduct['slug'], 'repeater resolves the product URL binding');
T::lacks($boundHtml, '{{item.', 'repeater does not leak unresolved item binding placeholders');
$boundEditorArtifacts = DocumentRenderer::renderArtifacts($boundDocument, true);
T::contains($boundEditorArtifacts['html'], 'data-node-id="dynamic_item_title"', 'repeater template children remain selectable in the visual editor');

$boundCourseId = make_course('Applied Science Projects', 'app', 0, 'UGX', 'published', 1);
$boundCourse = db()->one('SELECT slug FROM courses WHERE id = ?', [$boundCourseId]);
$courseDocument = $boundDocument;
$courseDocument['nodes'][0]['id'] = 'dynamic_course_repeater';
$courseDocument['nodes'][0]['props']['source'] = 'courses';
$courseDocument['nodes'][0]['children'][0]['id'] = 'dynamic_course_title';
$courseDocument['nodes'][0]['children'][1]['id'] = 'dynamic_course_description';
$courseDocument['nodes'][0]['children'][2]['id'] = 'dynamic_course_link';
$courseDocument['nodes'][0]['children'][2]['props']['url'] = '{{item.url}}';
$courseDocument['nodes'][0]['children'][3]['id'] = 'dynamic_course_image';
T::eq(DocumentSchema::validate($courseDocument), [], 'course repeater item template passes schema validation');
$courseHtml = DocumentRenderer::render($courseDocument);
T::contains($courseHtml, 'Applied Science Projects', 'repeater resolves published course titles');
T::contains($courseHtml, 'Short Applied Science Projects', 'repeater resolves published course descriptions');
T::contains($courseHtml, '/courses/' . $boundCourse['slug'], 'repeater resolves published course URLs');



T::group('Visual builder linked shared components');
T::fresh();
$sharedService = new BuilderComponentService();
$sharedNode = [
    'id' => 'saved_shared_root',
    'type' => 'section',
    'props' => ['label' => 'Global student support'],
    'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []],
    'children' => [[
        'id' => 'saved_shared_heading',
        'type' => 'heading',
        'props' => ['text' => 'Homework support for every learner', 'level' => 2],
        'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []],
        'children' => [],
    ]],
];
$sharedCreated = $sharedService->create('Student support banner', $sharedNode, null);
$sharedLoaded = $sharedService->find((int) $sharedCreated['id']);
T::ok(is_array($sharedLoaded) && preg_match('/^[a-f0-9]{64}$/D', (string) ($sharedLoaded['checksum'] ?? '')) === 1, 'shared section has a verifiable edit checksum');
T::eq((int) ($sharedLoaded['revision'] ?? 0), 1, 'new shared sections start at revision one');
$sharedReferenceDocument = [
    'schema_version' => 1,
    'theme' => ['tokens' => []],
    'nodes' => [[
        'id' => 'shared_support_instance',
        'type' => 'shared-component',
        'props' => ['componentId' => (int) $sharedCreated['id'], 'name' => 'Student support banner'],
        'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []],
        'children' => [],
    ]],
];
T::eq(DocumentSchema::validate($sharedReferenceDocument), [], 'shared component references pass document validation');
$sharedFirstHtml = DocumentRenderer::render($sharedReferenceDocument);
T::contains($sharedFirstHtml, 'Homework support for every learner', 'linked section renders its saved shared content');
$sharedUpdatedNode = $sharedNode;
$sharedUpdatedNode['children'][0]['props']['text'] = 'Science project innovation starts here';
$sharedUpdate = $sharedService->update((int) $sharedCreated['id'], 'Student support banner', $sharedUpdatedNode, (string) $sharedLoaded['checksum'], (int) $sharedLoaded['revision']);
$sharedSecondHtml = DocumentRenderer::render($sharedReferenceDocument);
T::contains($sharedSecondHtml, 'Science project innovation starts here', 'updating the shared source updates existing page references on render');
T::lacks($sharedSecondHtml, 'Homework support for every learner', 'updated shared content replaces the prior source content');
T::eq((int) ($sharedUpdate['revision'] ?? 0), 2, 'shared edits create a new component revision');
T::eq(count($sharedService->history((int) $sharedCreated['id'])), 2, 'shared component history retains the original and updated versions');
$sharedRestored = $sharedService->restore((int) $sharedCreated['id'], 1, (string) $sharedUpdate['checksum'], (int) $sharedUpdate['revision']);
T::eq((int) ($sharedRestored['revision'] ?? 0), 3, 'restoring an older version creates a new revision instead of rewriting history');
$sharedRestoredHtml = DocumentRenderer::render($sharedReferenceDocument);
T::contains($sharedRestoredHtml, 'Homework support for every learner', 'restoring a shared component revision restores its original content for every reference');
$sharedConflictRejected = false;
try { $sharedService->update((int) $sharedCreated['id'], 'Student support banner', $sharedNode, (string) $sharedLoaded['checksum'], (int) $sharedLoaded['revision']); } catch (\RuntimeException $sharedConflictError) { $sharedConflictRejected = $sharedConflictError->getCode() === 409; }
T::ok($sharedConflictRejected, 'stale shared component updates are rejected');
