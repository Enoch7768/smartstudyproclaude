<?php

declare(strict_types=1);

use App\Services\Builder\DocumentRenderer;
use App\Services\Builder\DocumentSchema;

T::group('Visual form schema and rendering');
T::fresh();
$formDocument = DocumentSchema::empty(1);
$formDocument['nodes'] = [[
    'id' => 'lead_form',
    'type' => 'form',
    'props' => [
        'formId' => 'custom',
        'title' => 'Request academic support',
        'submitLabel' => 'Send request',
        'successMessage' => 'Your request has been received.',
        'fields' => [
            ['id' => 'full_name', 'label' => 'Your name', 'type' => 'text', 'required' => true],
            ['id' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true],
            ['id' => 'topic', 'label' => 'What do you need help with?', 'type' => 'select', 'required' => true, 'options' => ['Homework support', 'Science project', 'Course enquiry']],
            ['id' => 'message', 'label' => 'More details', 'type' => 'textarea', 'required' => false],
        ],
    ],
    'style' => [],
    'children' => [],
]];
T::eq(DocumentSchema::validate($formDocument), [], 'custom form fields pass the page document schema');
$formHtml = DocumentRenderer::render($formDocument);
T::contains($formHtml, 'action="/forms/submit"', 'custom forms post to the managed submission endpoint');
T::contains($formHtml, 'name="page_id" value="1"', 'custom forms identify their published page');
T::contains($formHtml, 'name="node_id" value="lead_form"', 'custom forms identify their source component');
T::contains($formHtml, 'name="field_email"', 'custom forms render configured email fields');
T::contains($formHtml, 'Science project', 'custom forms render configured dropdown choices');
T::contains($formHtml, 'Request academic support', 'custom forms render their configured heading');
$invalidForm = $formDocument;
$invalidForm['nodes'][0]['props']['fields'][0]['id'] = 'not-valid-id';
T::ok(DocumentSchema::validate($invalidForm) !== [], 'custom form field identifiers reject unsafe values');
$invalidChoice = $formDocument;
$invalidChoice['nodes'][0]['props']['fields'][2]['options'] = [];
T::ok(DocumentSchema::validate($invalidChoice) !== [], 'dropdown fields require a valid choice list');

T::group('Custom content collections');
$collectionService = new \\App\\Services\\ContentCollectionService();
$collectionId = $collectionService->create(['name' => 'Study resources', 'slug' => '', 'description' => 'Helpful student resources', 'status' => 'published', 'fields' => []], null);
$collectionService->saveEntry($collectionId, null, ['title' => 'Science project guide', 'slug' => '', 'summary' => 'A practical guide to planning a science project.', 'status' => 'published', 'fields' => []], null);
$collectionDocument = DocumentSchema::empty(1);
$collectionDocument['nodes'] = [[
    'id' => 'resource_list',
    'type' => 'repeater',
    'props' => ['source' => 'collection', 'collectionId' => $collectionId, 'limit' => 6, 'columns' => 3],
    'style' => [],
    'children' => [],
]];
T::eq(DocumentSchema::validate($collectionDocument), [], 'custom collection repeaters pass the page document schema');
$collectionHtml = DocumentRenderer::render($collectionDocument);
T::contains($collectionHtml, 'Science project guide', 'collection repeaters render published entries');
T::contains($collectionHtml, '/collections/study-resources/science-project-guide', 'collection cards link to their dynamic entry pages');
$invalidCollectionDocument = $collectionDocument;
$invalidCollectionDocument['nodes'][0]['props']['collectionId'] = '1';
T::ok(DocumentSchema::validate($invalidCollectionDocument) !== [], 'collection repeaters require a numeric collection identity');
