<?php

use App\Core\Validator;
use App\Support\Markup;
use App\Support\Money;
use App\Services\BlockRegistry;

T::group('Core: money, markup, validation');
T::eq(Money::format(1500000, 'UGX'), 'UGX 1,500,000', 'UGX has no decimals');
T::eq(Money::format(1250, 'USD'), '$12.50', 'USD formats with 2 decimals');
T::eq(Money::toMinor('12.50', 'USD'), 1250, 'USD decimal to minor units');
T::eq(Money::toMinor('15,000', 'UGX'), 15000, 'UGX comma input to minor units');
T::eq(Money::toMinor('1e3', 'UGX'), 0, 'scientific notation is not accepted as a money amount');
T::eq(Money::toDecimal(1250, 'USD'), '12.50', 'minor to gateway decimal string');
T::eq(Money::toDecimal(15000, 'UGX'), '15000', 'UGX gateway string has no decimals');

$html = Markup::render("Hello <script>alert(1)</script> **bold**\n\n- one\n- two\n\n[x](javascript:alert(1)) [ok](https://example.com) [rel](//evil.com)");
T::lacks($html, '<script', 'markup escapes script tags');
T::contains($html, '<strong>bold</strong>', 'markup renders bold');
T::contains($html, '<ul><li>one</li>', 'markup renders lists');
T::lacks($html, 'href="javascript', 'markup refuses javascript: links');
T::lacks($html, 'href="//evil.com', 'markup refuses protocol-relative links');
T::contains($html, 'href="https://example.com" rel="noopener noreferrer"', 'markup keeps https links with rel');

$v = Validator::make(['email' => 'nope', 'age' => 'x', 'n' => '5'], ['email' => 'required|email', 'age' => 'required|int', 'n' => 'required|int|min:10']);
T::ok($v->fails() && isset($v->errors()['email'], $v->errors()['age'], $v->errors()['n']), 'validator reports each failing field');
T::ok(Validator::make(['price' => '1e3'], ['price' => 'required|numeric'])->fails(), 'numeric validation rejects scientific notation');
$unsafeBuilderUrl = ['schema_version' => 1, 'theme' => ['tokens' => []], 'nodes' => [['id' => 'bad_link', 'type' => 'button', 'props' => ['text' => 'Open', 'url' => '/\\evil.example'], 'style' => [], 'children' => []]]];
T::ok(App\Services\Builder\DocumentSchema::validate($unsafeBuilderUrl) !== [], 'visual builder rejects browser-normalized backslash URLs');
$encodedBuilderUrl = $unsafeBuilderUrl;
$encodedBuilderUrl['nodes'][0]['props']['url'] = '/%5cevil.example';
T::ok(App\Services\Builder\DocumentSchema::validate($encodedBuilderUrl) !== [], 'visual builder rejects encoded backslash URLs');

[$clean, $errors] = BlockRegistry::sanitize('cta', ['heading' => 'Hi', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)']);
T::ok(isset($errors['button_url']), 'block registry rejects javascript: link');
[$clean, $errors] = BlockRegistry::sanitize('cta', ['heading' => 'Hi', 'button_label' => 'Go', 'button_url' => '/courses']);
T::ok(!$errors, 'block registry accepts internal link');
[$clean, $errors] = BlockRegistry::sanitize('nonsense', []);
T::ok(isset($errors['_type']), 'unknown block type rejected');

T::fresh();
$blockedBackupDir = T::$tmp . '/backup-path-blocked';
file_put_contents($blockedBackupDir, 'not a directory');
$migrationDir = T::$tmp . '/pending-migrations';
mkdir($migrationDir, 0750, true);
file_put_contents($migrationDir . '/999_backup_guard.sql', 'CREATE TABLE migration_must_not_run (id INTEGER PRIMARY KEY);');
$migrationBlocked = false;
try {
    (new App\Core\Migrator(db(), $migrationDir, $blockedBackupDir))->run();
} catch (RuntimeException) {
    $migrationBlocked = true;
}
T::ok($migrationBlocked, 'a migration is blocked when its pre-migration backup cannot be created');
T::eq(db()->value("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'migration_must_not_run'"), null, 'a failed backup never allows schema changes to proceed');
T::lacks(App\Services\Builder\DocumentRenderer::render($unsafeBuilderUrl), 'href="/\\evil.example"', 'public renderer never emits a browser-normalized external link');
$checkbox = form_field('agree', '<img src=x onerror=alert(1)>', ['type' => 'checkbox']);
T::lacks($checkbox, '<img', 'checkbox labels escape untrusted HTML');
T::contains($checkbox, '&lt;img', 'checkbox labels remain readable after escaping');
$trustedCheckbox = form_field('terms', '<a href="/terms">terms</a>', ['type' => 'checkbox', 'html' => true]);
T::contains($trustedCheckbox, '<a href="/terms">terms</a>', 'trusted template checkbox labels can include intentional links');
T::lacks(App\Support\Markup::render('[External](/\\evil.example)'), 'href=', 'rich text rejects browser-normalized backslash links');
T::lacks(App\Support\Markup::render('[External](/%5cevil.example)'), 'href=', 'rich text rejects encoded backslash links');
$c = new Client();
T::eq($c->get('/')->status, 200, 'home page renders');
T::contains($c->body(), 'Build understanding. Put ideas into action.', 'home page content comes from CMS seed');
T::eq($c->get('/does-not-exist')->status, 404, 'unknown route 404');
T::eq($c->get('/about')->status, 200, 'CMS page /about renders');
T::eq($c->get('/home')->status, 404, '/home is not a public alias of the homepage');
$r = $c->request('POST', '/login', ['email' => 'a@b.com', 'password' => 'x']);
T::eq($r->status, 419, 'POST without CSRF token is rejected');
$c->get('/');
T::ok(isset($c->last->headers['Content-Security-Policy']) && isset($c->last->headers['X-Content-Type-Options']), 'security headers are set');
T::contains($c->last->headers['Content-Security-Policy'], "script-src 'self'", 'CSP restricts scripts to self');
T::contains($c->last->headers['Content-Security-Policy'], "object-src 'none'", 'CSP blocks plugin and object content that could execute embedded payloads');
T::contains($c->last->headers['Content-Security-Policy'], 'https://fonts.googleapis.com', 'CSP permits the configured Google Fonts stylesheet');
T::contains($c->last->headers['Content-Security-Policy'], 'https://fonts.gstatic.com', 'CSP permits the configured font files');
T::lacks($c->body(), 'onclick=', 'no inline event handlers on home');
T::eq($c->request('DELETE', '/courses')->status, 405, 'wrong method gives 405');
