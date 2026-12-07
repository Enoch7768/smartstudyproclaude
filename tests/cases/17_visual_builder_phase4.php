<?php

use App\Services\Builder\DocumentSchema;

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
$visualDesign = $document;
$visualDesign['nodes'][0]['style']['desktop'] = ['width' => 'fit-content', 'fontSize' => 22, 'fontWeight' => 700, 'textAlign' => 'center', 'padding' => 28, 'borderRadius' => 8, 'backgroundColor' => '#0C086B'];
T::eq(DocumentSchema::validate($visualDesign), [], 'visual design choices are accepted by the page engine');
$unsafe = $document;
$unsafe['nodes'][0]['style']['desktop']['width'] = 'url(javascript:alert(1))';
T::ok(DocumentSchema::validate($unsafe) !== [], 'unsafe resize values are rejected by the document schema');
$freePosition = $document;
$freePosition['nodes'][0]['style']['desktop'] = ['position' => 'relative', 'left' => 48, 'top' => 24];
T::eq(DocumentSchema::validate($freePosition), [], 'free canvas positioning is accepted by the page schema');
$layoutDesign = $document;
$layoutDesign['nodes'][0]['style']['desktop'] = ['alignItems' => 'center', 'justifyContent' => 'space-between', 'display' => 'none', 'zIndex' => 10, 'lineHeight' => 1.5];
T::eq(DocumentSchema::validate($layoutDesign), [], 'visual alignment, visibility, layer order and typography controls are accepted');
$unknown = $document;
$unknown['nodes'][0]['style']['desktop']['position'] = 'fixed';
T::ok(DocumentSchema::validate($unknown) !== [], 'unsupported positioning styles cannot be persisted');
$invalidResponsive = $document;
$invalidResponsive['nodes'][0]['style']['phone'] = ['width' => '100%'];
T::ok(DocumentSchema::validate($invalidResponsive) !== [], 'only defined responsive breakpoints can be saved');
