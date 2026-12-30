<?php

declare(strict_types=1);

use App\Core\RateLimiter;
use App\Integrations\Payments\DpoGateway;
use App\Services\Builder\DocumentSchema;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentService;

T::group('Concurrency and race conditions: inventory reservation oversell protection');
T::fresh();
$productId = make_product('Race Condition Book', 'physical', ['standard' => 15000], 'UGX', 1);
$userId1 = make_user('racer1@example.com', 'Racer One');
$userId2 = make_user('racer2@example.com', 'Racer Two');

$c1 = new Client();
$c1->login('racer1@example.com');
$c2 = new Client();
$c2->login('racer2@example.com');

$c1->post('/cart/add', ['item_type' => 'product', 'item_id' => $productId, 'quantity' => 1]);
$c2->post('/cart/add', ['item_type' => 'product', 'item_id' => $productId, 'quantity' => 1]);

$ship = ['ship_name' => 'Racer', 'ship_phone' => '+256700000000', 'ship_line1' => 'Plot 1', 'ship_city' => 'Kampala', 'ship_country' => 'Uganda'];

// First checkout succeeds
$c1->post('/checkout', $ship + ['billing_name' => 'Racer One', 'billing_email' => 'racer1@example.com', 'provider' => 'demo']);
T::eq((int) db()->value('SELECT quantity_reserved FROM product_inventory WHERE product_id = ?', [$productId]), 1, 'first checkout reserves the last available unit');

// Second checkout attempts to reserve the same single unit
$c2->post('/checkout', $ship + ['billing_name' => 'Racer Two', 'billing_email' => 'racer2@example.com', 'provider' => 'demo']);
$c2->follow();
T::contains($c2->body(), 'stock', 'simultaneous second checkout is rejected due to stock exhaustion');
T::eq((int) db()->value('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId2]), 0, 'no order is created for the oversell attempt');


T::group('Concurrency and race conditions: duplicate cart additions and concurrency locks');
T::fresh();
$courseId = make_course('Concurrent Enrolment Course', 'app', 20000);
$userId = make_user('concurrent-cart@example.com', 'Concurrent Cart User');
$client = new Client();
$client->login('concurrent-cart@example.com');

// Simulate rapid sequential additions (representing concurrent AJAX requests)
for ($i = 0; $i < 5; $i++) {
    $client->post('/cart/add', ['item_type' => 'course', 'item_id' => $courseId]);
}
$activeCart = (new CartService())->cart(false);
T::eq((int) db()->value('SELECT COUNT(*) FROM cart_items WHERE cart_id = ?', [$activeCart['id']]), 1, 'rapid duplicate additions result in exactly one cart line');
T::eq((int) db()->value('SELECT quantity FROM cart_items WHERE cart_id = ?', [$activeCart['id']]), 1, 'course cart item quantity remains 1');


T::group('Webhook fuzzing: malformed and malicious payloads');
T::fresh();
$dpo = new DpoGateway();

// Fuzzing test cases for DPO webhook
$malformedXmls = [
    '',
    'not xml at all',
    '<?xml version="1.0"?><API3G><Result>000</Result></API3G>', // missing tokens/refs
    '<?xml version="1.0"?><API3G><Result>000</Result><TransactionToken></TransactionToken><TransactionRef></TransactionRef></API3G>',
    str_repeat('<API3G><Result>000</Result></API3G>', 1000), // deep/large payload
];

foreach ($malformedXmls as $xml) {
    $result = $dpo->processWebhook([], $xml);
    T::eq($result['valid'], false, 'fuzzed or malformed webhook payload is safely rejected');
}


T::group('Rate limiting: multi-key and high-frequency throttling');
T::fresh();
$limiter = new RateLimiter(db());
$ipKey = 'fuzz:ip:198.51.100.99';
$userKey = 'fuzz:user:123';

// Hit limits within boundaries
for ($i = 0; $i < 5; $i++) {
    T::ok($limiter->hitWithinLimits([$ipKey => 10, $userKey => 5], 60), 'request within limits is permitted');
}

// Exceed user limit
T::ok(!$limiter->hitWithinLimits([$ipKey => 10, $userKey => 5], 60), 'request exceeding user rate limit is rejected');
T::ok(!$limiter->hitWithinLimits([$ipKey => 2, $userKey => 10], 60), 'request exceeding IP rate limit is rejected');


T::group('Builder validation: strict boundary and XSS fuzzing');
T::fresh();

$validDocument = [
    'schema_version' => 1,
    'page_id' => 1,
    'revision' => 1,
    'theme' => ['tokens' => ['color.brand' => '#0f172a']],
    'nodes' => [
        [
            'id' => 'sec-1',
            'type' => 'section',
            'props' => ['label' => 'Hero', 'tag' => 'section'],
            'style' => ['desktop' => ['padding' => '2rem']],
            'children' => [
                [
                    'id' => 'heading-1',
                    'type' => 'heading',
                    'props' => ['text' => 'Welcome', 'level' => 1],
                    'style' => [],
                    'children' => [],
                ],
            ],
        ],
    ],
];

T::eq(DocumentSchema::validate($validDocument), [], 'valid builder document passes schema validation');

// Fuzzing document structure and malicious inputs
$fuzzedDocuments = [
    'unsupported_top_level' => $validDocument + ['extra_field' => 'bad'],
    'invalid_version' => array_merge($validDocument, ['schema_version' => 99]),
    'invalid_node_id' => array_replace_recursive($validDocument, ['nodes' => [['id' => 'bad id with spaces!', 'type' => 'heading', 'props' => ['text' => 'Hi', 'level' => 1], 'style' => [], 'children' => []]]]),
    'duplicate_node_id' => array_replace_recursive($validDocument, ['nodes' => [
        ['id' => 'dup', 'type' => 'heading', 'props' => ['text' => 'Hi', 'level' => 1], 'style' => [], 'children' => []],
        ['id' => 'dup', 'type' => 'text', 'props' => ['text' => 'Hi'], 'style' => [], 'children' => []],
    ]]),
    'unsupported_node_type' => array_replace_recursive($validDocument, ['nodes' => [['id' => 'n1', 'type' => 'malicious-type', 'props' => [], 'style' => [], 'children' => []]]]),
    'unsafe_url' => array_replace_recursive($validDocument, ['nodes' => [['id' => 'btn-1', 'type' => 'button', 'props' => ['text' => 'Click', 'url' => 'javascript:alert(document.cookie)'], 'style' => [], 'children' => []]]]),
    'unsafe_css_expression' => array_replace_recursive($validDocument, ['nodes' => [['id' => 'sec-1', 'type' => 'section', 'props' => ['label' => 'H'], 'style' => ['desktop' => ['backgroundColor' => 'expression(alert(1))']], 'children' => []]]]),
    'unsafe_css_url' => array_replace_recursive($validDocument, ['nodes' => [['id' => 'sec-1', 'type' => 'section', 'props' => ['label' => 'H'], 'style' => ['desktop' => ['background' => 'url(https://evil.com)']], 'children' => []]]]),
];

foreach ($fuzzedDocuments as $fuzzName => $fuzzedDoc) {
    $errors = DocumentSchema::validate($fuzzedDoc);
    T::ok(count($errors) > 0, "fuzzed builder document '{$fuzzName}' is correctly rejected with errors");
}
