<?php

use App\Services\FulfilmentService;
use App\Services\MediaService;

T::group('Smoke: every page renders with realistic data');
T::fresh();
$adminId = make_user('boss@example.com', 'Boss', 'admin');
$uid = make_user('stu@example.com', 'Student One');
make_user('dev@example.com', 'Dev');
$course = make_course('Smoke Course', 'hybrid', 40000, 'UGX', 'published', 3);
$cslug = db()->value('SELECT slug FROM courses WHERE id = ?', [$course]);
$sec = (int) db()->value('SELECT id FROM course_sections WHERE course_id = ?', [$course]);
db()->transaction(fn ($d) => (new FulfilmentService())->enrol($d, $uid, $course, null, 'Smoke Course'));
$aid = make_quiz($course);
$lessonId = (int) db()->value("SELECT id FROM lessons WHERE section_id = ? AND slug = 'lesson-3'", [$sec]);
db()->run("UPDATE lessons SET content_type = 'assessment', assessment_id = ? WHERE id = ?", [$aid, $lessonId]);
db()->run('UPDATE assessments SET lesson_id = ? WHERE id = ?', [$lessonId, $aid]);
$start = gmdate('Y-m-d H:i:s', strtotime('+1 day'));
db()->insert('live_sessions', ['course_id' => $course, 'title' => 'Kickoff', 'platform' => 'zoom', 'meeting_url' => 'https://zoom.us/j/9', 'starts_at' => $start, 'ends_at' => gmdate('Y-m-d H:i:s', strtotime('+1 day +1 hour')), 'timezone' => 'Africa/Kampala', 'status' => 'scheduled']);
$sessionId = (int) db()->value('SELECT id FROM live_sessions');
$digital = make_product('Smoke eBook', 'digital', ['read' => 3000, 'download' => 6000]);
$physical = make_product('Smoke Book', 'physical', ['standard' => 20000], 'UGX', 4, 1000);
$media = new MediaService();
$tmp = T::$tmp . '/s.pdf';
pdf_file($tmp);
$m = $media->storeFromPath($tmp, 'ebook.pdf', 'private', $adminId);
db()->insert('product_files', ['product_id' => $digital, 'media_file_id' => $m['id'], 'access_type' => 'both', 'created_at' => App\Support\Clock::nowUtc()]);
$img = T::$tmp . '/i.webp';
file_put_contents($img, base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEAAUAmJaQAA3AA/v89WAAAAA=='));
$media->storeFromPath($img, 'cover.webp', 'public', $adminId, 'Cover');

$student = new Client();
$student->login('stu@example.com');
$student->post('/cart/add', ['item_type' => 'product', 'item_id' => $physical, 'quantity' => 1]);
$student->post('/cart/add', ['item_type' => 'product', 'item_id' => $digital, 'access_type' => 'read']);
$student->post('/checkout', ['billing_name' => 'S', 'billing_email' => 'stu@example.com', 'provider' => 'demo', 'ship_name' => 'S', 'ship_phone' => '+256700000001', 'ship_line1' => 'Plot 2', 'ship_city' => 'Entebbe', 'ship_country' => 'Uganda']);
$ref = basename($student->loc());
$student->get($student->loc());
$student->post('/payments/demo/' . $ref, ['outcome' => 'successful']);
$student->follow();
$order = db()->one('SELECT * FROM orders ORDER BY id DESC LIMIT 1');
$student->post('/cart/add', ['item_type' => 'product', 'item_id' => $physical, 'quantity' => 1]);
$pslug = db()->value('SELECT slug FROM products WHERE id = ?', [$physical]);
$dslug = db()->value('SELECT slug FROM products WHERE id = ?', [$digital]);
$fileId = (int) db()->value('SELECT id FROM product_files');
$pageId = (int) db()->value("SELECT id FROM pages WHERE slug = 'about'");
$mediaId = (int) db()->value('SELECT id FROM media_files ORDER BY id DESC LIMIT 1');
$cert = db()->one('SELECT * FROM certificates');

$guestPaths = ['/', '/about', '/faq', '/contact', '/privacy', '/terms', '/courses', "/courses/{$cslug}", '/products', "/products/{$pslug}", "/products/{$dslug}", '/cart', '/login', '/register', '/forgot-password', '/verify', '/health'];
$studentPaths = ['/dashboard', '/dashboard/courses', '/dashboard/bookmarks', '/dashboard/sessions', '/dashboard/assessments', '/dashboard/notifications', '/dashboard/library', "/dashboard/library/{$dslug}/read", '/dashboard/orders', '/dashboard/orders/' . $order['public_id'], '/dashboard/certificates', '/dashboard/account', '/dashboard/ai', '/checkout', "/learn/{$cslug}/lesson-1", "/learn/{$cslug}/lesson-3", "/courses/{$cslug}"];
$adminPaths = ['/admin', '/admin/courses', '/admin/courses/new', "/admin/courses/{$course}", "/admin/courses/{$course}?tab=pricing", "/admin/courses/{$course}?tab=curriculum", "/admin/courses/{$course}?tab=assessments", "/admin/courses/{$course}?tab=sessions", "/admin/courses/{$course}?tab=students", "/admin/sections/{$sec}/lessons/new", "/admin/lessons/{$lessonId}", "/admin/assessments/{$aid}", "/admin/assessments/{$aid}?question=" . (int) db()->value('SELECT id FROM assessment_questions LIMIT 1'),
    '/admin/products', '/admin/products/new', "/admin/products/{$physical}", "/admin/products/{$physical}?tab=pricing", "/admin/products/{$physical}?tab=inventory", "/admin/products/{$digital}", "/admin/products/{$digital}?tab=pricing", "/admin/products/{$digital}?tab=files",
    '/admin/orders', '/admin/orders/' . $order['public_id'], '/admin/orders?status=paid&q=SSP', '/admin/payments', '/admin/payments?status=successful', '/admin/reimbursements', '/admin/sessions', '/admin/sessions/new', "/admin/sessions/{$sessionId}", '/admin/users', '/admin/users?q=stu', '/admin/users/' . db()->value('SELECT public_id FROM users WHERE id = ?', [$uid]),
    '/admin/pages', "/admin/pages/{$pageId}", "/admin/pages/{$pageId}/preview", '/admin/media', '/admin/media?category=images', '/admin/reports', '/admin/reports?from=2026-01-01&to=2026-12-31', '/admin/reports?export=sales', '/admin/reports?export=payments', '/admin/settings'];

$render = function (Client $c, array $paths, string $who) {
    foreach ($paths as $p) {
        $r = $c->get($p);
        $ok = in_array($r->status, [200, 302], true) && !preg_match('/(Warning|Notice|Fatal error|Deprecated|Stack trace|Undefined (variable|index|array key|property))/', $r->body);
        T::ok($ok, "{$who} GET {$p} -> {$r->status}" . ($ok ? '' : ' ' . substr(strip_tags($r->body), 0, 160)));
    }
};
$render(new Client(), $guestPaths, 'guest');
$render($student, $studentPaths, 'student');
$admin = new Client();
$admin->login('boss@example.com');
$render($admin, $adminPaths, 'admin');
$admin->get('/admin/settings');
T::contains($admin->body(), 'data-nav-editor', 'settings expose visual navigation editors');
T::contains($admin->body(), 'data-nav-add', 'navigation editor supports adding links');
$dev = new Client();
$dev->login('dev@example.com');
$render($dev, ['/admin/diagnostics', '/admin/diagnostics?level=error'], 'developer');

$student->get('/dashboard/certificates');
$student->get('/dashboard/notifications');
$first = (int) db()->value('SELECT id FROM notifications WHERE user_id = ? ORDER BY id LIMIT 1', [$uid]);
$student->get("/dashboard/notifications/{$first}/open");
T::eq($student->last->status, 405, "notification read route rejects GET requests");
$student->post("/dashboard/notifications/{$first}/open");
T::ok(db()->value('SELECT read_at FROM notifications WHERE id = ?', [$first]) !== null, 'opening a notification marks it read');
$student->post('/dashboard/notifications/read-all');
T::eq((int) db()->value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$uid]), 0, 'mark all read works');
$student->post('/dashboard/account/profile', ['name' => 'Student Renamed', 'phone' => '+256700000009', 'country' => 'Uganda', 'bio' => 'Hi']);
T::eq(db()->value('SELECT name FROM users WHERE id = ?', [$uid]), 'Student Renamed', 'profile update saved');
$student->post('/dashboard/account/password', ['current_password' => 'wrong', 'password' => 'newpassword99', 'password_confirmation' => 'newpassword99']);
T::ok(password_verify('password123', db()->value('SELECT password_hash FROM users WHERE id = ?', [$uid])), 'password change requires the current password');
$student->post('/dashboard/account/password', ['current_password' => 'password123', 'password' => 'newpassword99', 'password_confirmation' => 'newpassword99']);
T::ok(password_verify('newpassword99', db()->value('SELECT password_hash FROM users WHERE id = ?', [$uid])), 'password changed');
T::eq($student->get('/dashboard')->status, 200, 'student stays signed in after changing password');
$student->post('/dashboard/account/goal', ['weekly_lessons_target' => '9']);
T::eq((int) db()->value('SELECT weekly_lessons_target FROM learning_goals WHERE user_id = ?', [$uid]), 9, 'weekly goal saved');
$admin->post('/admin/settings', ['site_tagline' => 'New tagline', 'contact_email' => 'help@example.com', 'contact_phone' => '', 'contact_address' => '', 'nav_main' => "Courses | /courses\nBad | javascript:alert(1)", 'nav_footer' => 'FAQ | /faq']);
T::contains(json_encode($admin->store['_flash_next']['errors'] ?? [], JSON_UNESCAPED_SLASHES), 'Label | /path', 'invalid navigation link rejected');
$admin->post('/admin/settings', ['site_tagline' => 'New tagline', 'contact_email' => 'help@example.com', 'contact_phone' => '', 'contact_address' => '', 'nav_main' => "Courses | /courses\nShop | /products", 'nav_footer' => 'FAQ | /faq']);
$admin->get('/admin/settings');
T::lacks($admin->body(), 'AI daily token limit', 'admin settings no longer expose a student token quota');
$g = new Client();
$g->get('/');
T::contains($g->body(), 'New tagline', 'settings change the public footer');
T::contains($g->body(), 'Shop', 'navigation is editable from settings');
$csv = $admin->get('/admin/reports?export=sales');
T::contains($csv->headers['Content-Type'], 'text/csv', 'CSV export has the right type');
$admin->post('/admin/users/' . db()->value('SELECT public_id FROM users WHERE id = ?', [$uid]) . '/status', ['status' => 'suspended']);
T::eq((int) db()->value('SELECT COUNT(*) FROM user_sessions WHERE user_id = ?', [$uid]), 0, 'suspending revokes every session');
$admin->post('/admin/users/' . db()->value('SELECT public_id FROM users WHERE id = ?', [$adminId]) . '/status', ['status' => 'suspended']);
T::eq(db()->value('SELECT status FROM users WHERE id = ?', [$adminId]), 'active', 'the administrator cannot be suspended');
$audit = (int) db()->value('SELECT COUNT(*) FROM admin_audit_logs');
T::ok($audit >= 2, 'admin actions are written to the audit log (' . $audit . ' rows)');
function quiz_helper_exists() { return true; }
