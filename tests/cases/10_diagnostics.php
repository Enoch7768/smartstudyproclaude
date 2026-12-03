<?php

T::group('Diagnostics: safe request and response summaries');
T::fresh(['APP_ENV' => 'production']);
$guest = new Client();
$missing = $guest->get('/missing-diagnostic-route?access_token=private-query-value');
T::eq($missing->status, 404, 'missing route returns the expected safe error');
$row = db()->one('SELECT * FROM request_summaries ORDER BY id DESC LIMIT 1');
T::ok($row !== null, 'failed request is captured in the diagnostics summary');
T::eq($row['route'], '/{slug}', 'catch-all route is stored as its safe route template rather than the requested slug');
T::eq((int) $row['response_status'], 404, 'response status is recorded');
T::eq($row['method'], 'GET', 'request method is recorded');
T::ok((int) $row['duration_ms'] >= 0, 'request duration is recorded');
T::ok(str_starts_with((string) ($missing->headers['X-Request-ID'] ?? ''), 'REQ-'), 'response includes a correlatable request identifier');
T::lacks(json_encode($row), 'private-query-value', 'query values are not stored in request summaries');
make_user('dev@example.com', 'Developer', 'admin');
$dev = new Client();
$dev->login('dev@example.com');
$dev->get('/admin/diagnostics');
T::contains($dev->body(), 'Slow and failed requests', 'developer diagnostics displays request summaries');
T::contains($dev->body(), '/{slug}', 'developer can inspect the safe route template');
T::lacks($dev->body(), 'private-query-value', 'diagnostics does not expose query values');
