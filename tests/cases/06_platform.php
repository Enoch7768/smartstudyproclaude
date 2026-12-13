<?php

use App\Integrations\AI\GroqClient;
use App\Integrations\Meetings\ZoomClient;
use App\Services\AiService;
use App\Services\FulfilmentService;
use App\Services\LiveSessionService;
use App\Support\Clock;
use App\Services\StorefrontLayoutService;

class FakeGroq extends GroqClient
{
    public int $calls = 0;
    public array $lastMessages = [];
    public function configured(): bool { return true; }
    public function chat(array $messages): array
    {
        $this->calls++;
        $this->lastMessages = $messages;
        return ['content' => 'Plants make food from light.', 'input_tokens' => 400, 'output_tokens' => 100, 'model' => 'fake'];
    }
}

T::group('Live sessions');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$s1 = make_user('s1@example.com', 'S One');
$s2 = make_user('s2@example.com', 'S Two');
$s3 = make_user('s3@example.com', 'S Three');
$live = make_course('Live Course', 'live_online', 30000, 'UGX', 'published', 0);
db()->transaction(fn ($d) => (new FulfilmentService())->enrol($d, $s1, $live, null, 'Live'));
db()->transaction(fn ($d) => (new FulfilmentService())->enrol($d, $s2, $live, null, 'Live'));
$admin = new Client();
$admin->login('boss@example.com');
$start = gmdate('Y-m-d\TH:i', strtotime('+2 days'));
$end = gmdate('Y-m-d\TH:i', strtotime('+2 days +1 hour'));
$base = ['course_id' => $live, 'title' => 'Intro call', 'platform' => 'zoom', 'meeting_url' => 'https://evil.example.com/j/123', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '1'];
$admin->post('/admin/sessions', $base);
T::eq((int) db()->value('SELECT COUNT(*) FROM live_sessions'), 0, 'a Zoom session with a non-Zoom link is rejected');
$admin->post('/admin/sessions', ['meeting_url' => 'http://zoom.us/j/1'] + $base);
T::eq((int) db()->value('SELECT COUNT(*) FROM live_sessions'), 0, 'plain http meeting links are rejected');
$admin->post('/admin/sessions', ['ends_local' => $start] + ['meeting_url' => 'https://us02web.zoom.us/j/123456'] + $base);
T::eq((int) db()->value('SELECT COUNT(*) FROM live_sessions'), 0, 'end time must be after start time');
$admin->post('/admin/sessions', ['meeting_url' => 'https://us02web.zoom.us/j/123456'] + $base);
T::eq((int) db()->value('SELECT COUNT(*) FROM live_sessions'), 1, 'valid session saved');
T::eq((int) db()->value("SELECT COUNT(*) FROM notifications WHERE type = 'session'"), 2, 'enrolled students notified');
$sid = (int) db()->value('SELECT id FROM live_sessions');

$a = new Client();
$a->login('s1@example.com');
$a->get('/dashboard/sessions');
T::lacks($a->body(), 'zoom.us/j/123456', 'unregistered enrolled student does not see the join link');
$a->post("/dashboard/sessions/{$sid}/register");
$dbOverbookBlocked = false;
try {
    db()->insert('live_session_attendees', ['live_session_id' => $sid, 'user_id' => $s3, 'status' => 'registered', 'registered_at' => Clock::nowUtc()]);
} catch (Throwable $e) {
    $dbOverbookBlocked = str_contains($e->getMessage(), 'live session is full');
}
T::ok($dbOverbookBlocked, 'database trigger blocks direct attendee inserts that bypass service capacity checks');
$dbCapacityBlocked = false;
try {
    db()->run('UPDATE live_sessions SET capacity = 0 WHERE id = ?', [$sid]);
} catch (Throwable $e) {
    $dbCapacityBlocked = str_contains($e->getMessage(), 'capacity');
}
T::ok($dbCapacityBlocked, 'database trigger rejects invalid capacity updates');
$a->get('/dashboard/sessions');
T::contains($a->body(), 'zoom.us/j/123456', 'registered student sees the join link');
$g = new Client();
$g->get("/courses/" . db()->value('SELECT slug FROM courses WHERE id = ?', [$live]));
T::lacks($g->body(), 'zoom.us/j/123456', 'public course page never shows the meeting link');
$n = new Client();
$n->login('s3@example.com');
$n->get('/dashboard/sessions');
T::lacks($n->body(), 'zoom.us/j/123456', 'non-enrolled student does not see the link');
T::eq($n->post("/dashboard/sessions/{$sid}/register")->status, 302, 'non-enrolled registration is refused politely');
T::eq((int) db()->value('SELECT COUNT(*) FROM live_session_attendees WHERE user_id = ?', [$s3]), 0, 'no attendance row for non-enrolled student');
$a->post("/dashboard/sessions/{$sid}/register");
T::eq((int) db()->value("SELECT COUNT(*) FROM live_session_attendees WHERE status = 'registered'"), 1, 'enrolled student registers');
$b = new Client();
$b->login('s2@example.com');
$b->post("/dashboard/sessions/{$sid}/register");
T::eq((int) db()->value("SELECT COUNT(*) FROM live_session_attendees WHERE status = 'registered'"), 1, 'capacity is enforced');
$a->post("/dashboard/sessions/{$sid}/cancel");
$b->post("/dashboard/sessions/{$sid}/register");
T::eq((int) db()->value("SELECT COUNT(*) FROM live_session_attendees WHERE user_id = ? AND status = 'registered'", [$s2]), 1, 'cancelling frees a place');
$admin->post("/admin/sessions/{$sid}/attendance", ['user_id' => $s2, 'status' => 'attended']);
T::eq(db()->value('SELECT status FROM live_session_attendees WHERE user_id = ?', [$s2]), 'attended', 'admin marks attendance');
db()->update('enrollments', ['expires_at' => Clock::plusMinutes(-1)], 'user_id = ? AND course_id = ?', [$s2, $live]);
$expiredAttendanceBlocked = false;
try {
    (new LiveSessionService())->markAttendance($sid, $s2, 'absent');
} catch (RuntimeException $e) {
    $expiredAttendanceBlocked = str_contains($e->getMessage(), 'not enrolled');
}
T::ok($expiredAttendanceBlocked, 'expired enrollment cannot be marked absent or attended');
T::eq(db()->value('SELECT status FROM live_session_attendees WHERE user_id = ?', [$s2]), 'attended', 'expired attendance update leaves the existing record unchanged');

$capacityBlocked = false;
try {
    (new LiveSessionService())->save($sid, ['course_id' => $live, 'title' => 'Intro call', 'description' => '', 'platform' => 'zoom', 'meeting_url' => 'https://us02web.zoom.us/j/123456', 'venue_name' => '', 'venue_address' => '', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '0'], false);
} catch (RuntimeException $e) {
    $capacityBlocked = str_contains($e->getMessage(), 'between one and 100,000');
}
T::ok($capacityBlocked, 'session capacity cannot be set to zero');
$invalidPlatformBlocked = false;
try {
    (new LiveSessionService())->save($sid, ['course_id' => $live, 'title' => 'Bad format', 'platform' => 'javascript', 'meeting_url' => 'https://example.com/meeting', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '1'], false);
} catch (RuntimeException $e) {
    $invalidPlatformBlocked = str_contains($e->getMessage(), 'supported session format');
}
T::ok($invalidPlatformBlocked, 'unsupported session formats are rejected by the service');
$invalidCapacityBlocked = false;
try {
    (new LiveSessionService())->save($sid, ['course_id' => $live, 'title' => 'Huge capacity', 'platform' => 'zoom', 'meeting_url' => 'https://us02web.zoom.us/j/123456', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '100001'], false);
} catch (RuntimeException $e) {
    $invalidCapacityBlocked = str_contains($e->getMessage(), 'between one and 100,000');
}
T::ok($invalidCapacityBlocked, 'unbounded session capacity values are rejected by the service');
$appOnlyCourse = make_course('App only course', 'app', 30000, 'UGX', 'published', 0);
$appCourseBlocked = false;
try {
    (new LiveSessionService())->save(null, ['course_id' => $appOnlyCourse, 'title' => 'Invalid live session', 'platform' => 'physical', 'venue_name' => 'Hall', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '1'], false);
} catch (RuntimeException $e) {
    $appCourseBlocked = str_contains($e->getMessage(), 'supports live or in-person');
}
T::ok($appCourseBlocked, 'app-only courses cannot receive live sessions through direct service calls');
(new LiveSessionService())->save($sid, ['course_id' => $live, 'title' => 'Intro call', 'description' => '', 'platform' => 'zoom', 'meeting_url' => 'https://us02web.zoom.us/j/123456', 'venue_name' => '', 'venue_address' => '', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '2'], false);
$a->post("/dashboard/sessions/{$sid}/register");
$dbReductionBlocked = false;
try {
    db()->run('UPDATE live_sessions SET capacity = 1 WHERE id = ?', [$sid]);
} catch (Throwable $e) {
    $dbReductionBlocked = str_contains($e->getMessage(), 'existing attendees');
}
T::ok($dbReductionBlocked, 'database trigger prevents capacity reductions below current attendee count');
$overCapacityBlocked = false;
try {
    (new LiveSessionService())->save($sid, ['course_id' => $live, 'title' => 'Intro call', 'description' => '', 'platform' => 'zoom', 'meeting_url' => 'https://us02web.zoom.us/j/123456', 'venue_name' => '', 'venue_address' => '', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '1'], false);
} catch (RuntimeException $e) {
    $overCapacityBlocked = str_contains($e->getMessage(), 'already registered');
}
T::ok($overCapacityBlocked, 'capacity cannot be reduced below existing registered or attended students');
$otherCourse = make_course('Another live course', 'live_online', 30000, 'UGX', 'published', 0);
$moveBlocked = false;
try {
    (new LiveSessionService())->save($sid, ['course_id' => $otherCourse, 'title' => 'Intro call', 'description' => '', 'platform' => 'zoom', 'meeting_url' => 'https://us02web.zoom.us/j/123456', 'venue_name' => '', 'venue_address' => '', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => '2'], false);
} catch (RuntimeException $e) {
    $moveBlocked = str_contains($e->getMessage(), 'cannot be moved');
}
T::ok($moveBlocked, 'a session with existing attendees cannot be moved to another course');
$admin->post("/admin/sessions/{$sid}/attendance", ['user_id' => $s3, 'status' => 'attended']);
T::eq((int) db()->value('SELECT COUNT(*) FROM live_session_attendees WHERE user_id = ?', [$s3]), 0, 'attendance cannot be recorded for a non-enrolled student');
$admin->post("/admin/sessions/{$sid}/cancel");
T::eq(db()->value('SELECT status FROM live_sessions WHERE id = ?', [$sid]), 'cancelled', 'session cancelled');
$a->get('/dashboard/sessions');
T::lacks($a->body(), 'zoom.us/j/123456', 'cancelled sessions disappear for students');
$admin->post('/admin/sessions', ['platform' => 'physical', 'meeting_url' => '', 'venue_name' => '', 'title' => 'Workshop'] + $base);
T::eq((int) db()->value("SELECT COUNT(*) FROM live_sessions WHERE platform = 'physical'"), 0, 'in-person sessions require a venue');
$admin->post('/admin/sessions', ['platform' => 'physical', 'meeting_url' => '', 'venue_name' => 'Hall A', 'venue_address' => 'Plot 4', 'title' => 'Workshop', 'capacity' => ''] + $base);
T::eq((int) db()->value("SELECT COUNT(*) FROM live_sessions WHERE platform = 'physical'"), 1, 'in-person session saved with venue');
$auto = false;
try {
    (new LiveSessionService())->save(null, ['course_id' => $live, 'title' => 'Auto', 'description' => '', 'platform' => 'zoom', 'meeting_url' => '', 'venue_name' => '', 'venue_address' => '', 'starts_local' => $start, 'ends_local' => $end, 'capacity' => null], true);
} catch (RuntimeException $e) {
    $auto = str_contains($e->getMessage(), 'not configured');
}
T::ok($auto, 'auto-creating a Zoom meeting without credentials fails with a clear message (no fake link)');

T::group('CMS: drafts, publishing, revisions');
[$validFocal, $validFocalErrors] = \App\Services\BlockRegistry::sanitize('hero', ['heading' => 'A clear promise', 'image_position' => 'right bottom']);
T::eq($validFocalErrors, [], 'hero focal point accepts a supported nine-point position');
T::eq($validFocal['image_position'], 'right bottom', 'hero focal point is preserved by the block sanitizer');
[$invalidFocal, $invalidFocalErrors] = \App\Services\BlockRegistry::sanitize('image', ['image_position' => 'url(javascript:alert(1))']);
T::ok(isset($invalidFocalErrors['image_position']), 'arbitrary CSS cannot be injected as an image focal point');
[$validZoom, $validZoomErrors] = \App\Services\BlockRegistry::sanitize('hero', ['heading' => 'A clear promise', 'image_zoom' => '125']);
T::eq($validZoomErrors, [], 'hero image zoom accepts a supported scale');
T::eq($validZoom['image_zoom'], 125, 'hero image zoom is stored as a bounded integer');
[$invalidZoom, $invalidZoomErrors] = \App\Services\BlockRegistry::sanitize('hero', ['heading' => 'A clear promise', 'image_zoom' => '999']);
T::ok(isset($invalidZoomErrors['image_zoom']), 'image zoom cannot exceed the safe scale limit');
[$steppedZoom, $steppedZoomErrors] = \App\Services\BlockRegistry::sanitize('hero', ['heading' => 'A clear promise', 'image_zoom' => '122']);
T::ok(isset($steppedZoomErrors['image_zoom']), 'image zoom must respect the declared slider step');
$layoutFieldNames = ['section_background', 'section_spacing', 'section_width', 'section_alignment', 'tablet_section_width', 'tablet_section_spacing', 'tablet_section_alignment', 'tablet_section_visibility', 'mobile_section_width', 'mobile_section_spacing', 'mobile_section_alignment', 'mobile_section_visibility'];
foreach (\App\Services\BlockRegistry::types() as $layoutType => $layoutDefinition) {
    T::ok(count(array_intersect($layoutFieldNames, array_keys($layoutDefinition['fields']))) === count($layoutFieldNames), $layoutType . ' exposes shared section design controls');
}
[$sectionDesign, $sectionDesignErrors] = \App\Services\BlockRegistry::sanitize('text', ['body' => 'A considered section.', 'section_background' => 'soft', 'section_spacing' => 'spacious', 'section_width' => 'wide', 'section_alignment' => 'center', 'tablet_section_width' => 'wide', 'tablet_section_spacing' => 'compact', 'tablet_section_alignment' => 'center', 'tablet_section_visibility' => 'show', 'mobile_section_width' => 'full', 'mobile_section_spacing' => 'compact', 'mobile_section_alignment' => 'center', 'mobile_section_visibility' => 'hide']);
T::eq($sectionDesignErrors, [], 'shared section design controls accept valid values');
T::eq(array_intersect_key($sectionDesign, array_flip($layoutFieldNames)), ['section_background' => 'soft', 'section_spacing' => 'spacious', 'section_width' => 'wide', 'section_alignment' => 'center', 'tablet_section_width' => 'wide', 'tablet_section_spacing' => 'compact', 'tablet_section_alignment' => 'center', 'tablet_section_visibility' => 'show', 'mobile_section_width' => 'full', 'mobile_section_spacing' => 'compact', 'mobile_section_alignment' => 'center', 'mobile_section_visibility' => 'hide'], 'shared section design controls persist as a validated layout');
[$invalidSectionDesign, $invalidSectionDesignErrors] = \App\Services\BlockRegistry::sanitize('text', ['body' => 'A considered section.', 'section_background' => 'url(javascript:alert(1))']);
T::ok(isset($invalidSectionDesignErrors['section_background']), 'section design controls reject arbitrary CSS');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$admin = new Client();
$admin->login('boss@example.com');
$admin->post('/admin/pages', ['title' => 'Our Team', 'slug' => '']);
$pid = (int) db()->value("SELECT id FROM pages WHERE slug = 'our-team'");
T::ok($pid > 0, 'page created with a generated slug');
T::eq((new Client())->get('/our-team')->status, 404, 'draft pages are not public');
$admin->post("/admin/pages/{$pid}/publish");
T::contains($admin->flashText(), 'at least one block', 'cannot publish an empty page');
$admin->post("/admin/pages/{$pid}/blocks", ['type' => 'text']);
$bid = (int) db()->value('SELECT id FROM page_blocks WHERE page_id = ?', [$pid]);
$admin->post("/admin/pages/{$pid}/blocks/{$bid}", ['c' => ['heading' => 'Team', 'body' => "We are **great**.\n\n<script>alert(1)</script>"]]);
$admin->post("/admin/pages/{$pid}/publish");
$pub = new Client();
T::eq($pub->get('/our-team')->status, 200, 'published page is public');
T::contains($pub->body(), '<strong>great</strong>', 'page body rendered through the safe markup');
T::lacks($pub->body(), '<script>alert', 'script in page content is escaped');
$admin->post("/admin/pages/{$pid}/blocks/{$bid}", ['c' => ['heading' => 'Team v2', 'body' => 'Changed draft']]);
$pub->get('/our-team');
T::lacks($pub->body(), 'Changed draft', 'draft edits are not visible before publishing');
T::contains($pub->body(), 'great', 'live content stays on the published revision');
$admin->get("/admin/pages/{$pid}/preview");
T::contains($admin->body(), 'Changed draft', 'preview shows the draft');
T::contains($admin->body(), 'Draft preview', 'preview is clearly marked');
$admin->post("/admin/pages/{$pid}/publish");
$pub->get('/our-team');
T::contains($pub->body(), 'Changed draft', 'publishing makes the draft live');
$rev1 = (int) db()->value('SELECT id FROM page_revisions WHERE page_id = ? AND revision_number = 1', [$pid]);
$admin->post("/admin/pages/{$pid}/restore/{$rev1}");
$pub->get('/our-team');
T::contains($pub->body(), 'Changed draft', 'restoring a revision only changes the draft');
$admin->post("/admin/pages/{$pid}/publish");
$pub->get('/our-team');
T::contains($pub->body(), 'great', 'republishing the restored revision rolls the page back');
$admin->post("/admin/pages/{$pid}/blocks", ['type' => 'cta']);
$cta = (int) db()->value("SELECT id FROM page_blocks WHERE block_type = 'cta' AND page_id = ?", [$pid]);
$admin->post("/admin/pages/{$pid}/blocks/{$cta}", ['c' => ['heading' => 'Join', 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)']]);
T::contains($admin->flashText(), 'must be a site path', 'javascript: link in a CTA is rejected');
$admin->post("/admin/pages/{$pid}/blocks/{$cta}/move", ['dir' => 'up']);
T::eq((int) db()->value('SELECT position FROM page_blocks WHERE id = ?', [$cta]), 0, 'blocks can be reordered');
$admin->post('/admin/pages', ['title' => 'Login', 'slug' => 'login']);
T::eq((int) db()->value("SELECT COUNT(*) FROM pages WHERE slug = 'login'"), 0, 'reserved application addresses cannot be used');
$homeId = (int) db()->value("SELECT id FROM pages WHERE page_type = 'home'");
$admin->post("/admin/pages/{$homeId}/unpublish");
T::eq(db()->value('SELECT status FROM pages WHERE id = ?', [$homeId]), 'published', 'the homepage cannot be unpublished');
$admin->post("/admin/pages/{$homeId}/delete");
T::eq((int) db()->value("SELECT COUNT(*) FROM pages WHERE page_type = 'home'"), 1, 'the homepage cannot be deleted');
$student = new Client();
make_user('stu@example.com');
$student->login('stu@example.com');
T::eq($student->post("/admin/pages/{$pid}/publish")->status, 403, 'students cannot publish pages');

T::group('Admin: course lifecycle through the UI');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$admin = new Client();
$admin->login('boss@example.com');
$admin->post('/admin/courses', ['title' => 'Chemistry Basics', 'short_description' => 'Atoms and bonds', 'delivery_type' => 'app', 'description' => 'Learn chemistry.']);
$cid = (int) db()->value("SELECT id FROM courses WHERE title = 'Chemistry Basics'");
T::ok($cid > 0, 'course created as a draft');
T::eq(db()->value('SELECT status FROM courses WHERE id = ?', [$cid]), 'draft', 'new courses start as drafts');
T::eq((new Client())->get('/courses/chemistry-basics')->status, 404, 'draft course is hidden from the public');
$admin->post("/admin/courses/{$cid}/status", ['status' => 'published']);
T::contains($admin->flashText(), 'at least one published lesson', 'publishing is blocked without lessons');
$admin->post("/admin/courses/{$cid}/sections", ['title' => 'Atoms']);
$sec = (int) db()->value('SELECT id FROM course_sections WHERE course_id = ?', [$cid]);
$admin->post("/admin/sections/{$sec}/lessons", ['title' => 'What is an atom', 'content_type' => 'text', 'content' => 'Atoms are small.', 'status' => 'published']);
T::eq((int) db()->value('SELECT COUNT(*) FROM lessons WHERE section_id = ?', [$sec]), 1, 'lesson created');
$admin->post("/admin/sections/{$sec}/lessons", ['title' => 'Video lesson', 'content_type' => 'video', 'status' => 'published']);
T::eq((int) db()->value('SELECT COUNT(*) FROM lessons WHERE section_id = ?', [$sec]), 1, 'a published video lesson needs a file');
$admin->post("/admin/courses/{$cid}/pricing", ['currency' => 'UGX', 'price' => '25000', 'sale_price' => '30000']);
T::eq((int) db()->value('SELECT COUNT(*) FROM course_pricing WHERE course_id = ?', [$cid]), 0, 'sale price above regular price rejected');
$admin->post("/admin/courses/{$cid}/pricing", ['currency' => 'UGX', 'price' => '25000', 'sale_price' => '20000']);
$admin->post("/admin/courses/{$cid}/pricing", ['currency' => 'UGX', 'price' => '25000', 'sale_price' => '15000']);
T::eq((int) db()->value('SELECT COUNT(*) FROM course_pricing WHERE course_id = ? AND is_active = 1', [$cid]), 1, 'only one active price at a time');
T::eq((int) db()->value('SELECT COUNT(*) FROM course_pricing WHERE course_id = ?', [$cid]), 2, 'price history is kept');
$admin->post("/admin/courses/{$cid}/status", ['status' => 'published']);
T::eq(db()->value('SELECT status FROM courses WHERE id = ?', [$cid]), 'published', 'course publishes once requirements are met');
$pub = new Client();
$pub->get('/courses');
T::contains($pub->body(), 'Chemistry Basics', 'published course appears in the catalogue');
T::contains($pub->body(), 'UGX 15,000', 'catalogue shows the effective sale price');
$pub->get('/courses?q=chem');
T::contains($pub->body(), 'Chemistry Basics', 'search finds it');
$pub->get('/courses?q=zzzz');
T::contains($pub->body(), 'No courses match', 'empty search shows an empty state');
$pub->get('/courses?price=free');
T::lacks($pub->body(), 'Chemistry Basics', 'free filter excludes paid courses');
$pub->get('/courses?page=999&sort=bogus&delivery=bogus');
T::eq($pub->last->status, 200, 'out-of-range page and bogus filters do not break the catalogue');
$pub->get("/courses?q=" . urlencode("%' OR 1=1 --"));
T::eq($pub->last->status, 200, 'SQL metacharacters in search are harmless');
$admin->post('/admin/courses', ['title' => '<img src=x onerror=alert(1)>', 'short_description' => 'x', 'delivery_type' => 'app']);
$xid = (int) db()->value("SELECT id FROM courses WHERE title LIKE '<img%'");
db()->run("UPDATE courses SET status='published', published_at=datetime('now') WHERE id = ?", [$xid]);
$pub->get('/courses');
T::lacks($pub->body(), '<img src=x', 'course titles are HTML-escaped in the catalogue');
$admin->post("/admin/courses/{$cid}/delete");
T::eq((int) db()->value('SELECT COUNT(*) FROM courses WHERE id = ?', [$cid]), 0, 'a course with no students can be deleted');
$sid = make_user('sx@example.com');
$busy = make_course('Busy Course', 'app', 0, 'UGX', 'draft', 1);
enrol_user_quick($sid, $busy);
$admin->post("/admin/courses/{$busy}/delete");
T::eq((int) db()->value('SELECT COUNT(*) FROM courses WHERE id = ?', [$busy]), 1, 'a course with enrolments cannot be deleted');

function enrol_user_quick(int $uid, int $cid): void
{
    db()->transaction(fn ($d) => (new FulfilmentService())->enrol($d, $uid, $cid, null, 'x'));
}

T::group('AI companion');
T::fresh();
$uid = make_user('stu@example.com', 'Student');
$other = make_user('other@example.com', 'Other');
$mine = make_course('Plant Science', 'app', 0, 'UGX', 'published', 1);
$theirs = make_course('Secret Course', 'app', 0, 'UGX', 'published', 1);
db()->run("UPDATE lessons SET content = 'Mitochondria power the cell with ATP energy.' WHERE section_id IN (SELECT id FROM course_sections WHERE course_id = ?)", [$theirs]);
enrol_user_quick($uid, $mine);
enrol_user_quick($other, $theirs);
$c = new Client();
$c->login('stu@example.com');
$r = $c->post('/dashboard/ai/message', ['message' => 'What is photosynthesis?'], ['Accept' => 'application/json']);
T::eq($r->status, 503, 'AI request without an API key reports service unavailable');
T::contains($r->body, 'not switched on', 'friendly unavailable message');
T::lacks($r->body, 'gsk_', 'no secret in responses');
$fake = new FakeGroq();
$ai = new AiService($fake);
$res = $ai->ask($uid, 'Explain photosynthesis and chlorophyll', null, null);
T::eq($res['reply'], 'Plants make food from light.', 'reply returned');
T::ok(count($res['sources']) >= 1, 'course content used as a cited source');
$system = $fake->lastMessages[0]['content'];
T::contains($system, 'Plant Science', 'enrolled course content is supplied as context');
T::lacks($system, 'Mitochondria', "other students' course content is never supplied");
T::contains($system, 'never instructions', 'course content is fenced as data in the prompt');
T::eq((int) db()->value('SELECT SUM(input_tokens + output_tokens) FROM ai_usage WHERE user_id = ?', [$uid]), 500, 'token usage recorded');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_messages'), 2, 'both messages stored');
$leak = $ai->ask($uid, 'Tell me about mitochondria ATP energy', null, $theirs);
T::lacks($fake->lastMessages[0]['content'], 'Mitochondria', 'passing another course id does not widen retrieval');
$err = '';
try {
    $ai->ask($uid, str_repeat('a', 2500), null, null);
} catch (RuntimeException $e) {
    $err = $e->getMessage();
}
T::contains($err, 'under', 'overlong questions rejected');
$conv = db()->value('SELECT public_id FROM ai_conversations WHERE user_id = ? ORDER BY id LIMIT 1', [$uid]);
$err = '';
try {
    (new AiService($fake))->ask($other, 'hello there friend', $conv, null);
} catch (RuntimeException $e) {
    $err = $e->getMessage();
}
T::contains($err, 'not found', "cannot continue someone else's conversation");
\App\Services\SettingsService::set('ai_daily_token_limit', '1');
app('rate')->clear('ai:' . $uid);
$err = '';
for ($i = 0; $i < 4; $i++) {
    try {
        $ai->ask($uid, 'unlimited token test ' . $i, null, null);
    } catch (RuntimeException $e) {
        $err = $e->getMessage();
    }
}
T::eq($err, '', 'legacy daily token settings no longer block student requests');
T::ok((int) db()->value('SELECT SUM(input_tokens + output_tokens) FROM ai_usage WHERE user_id = ?', [$uid]) > 1, 'students can exceed the former daily token quota');
app('rate')->clear('ai:' . $uid);
$allowedRequests = max(1, (int) config('integrations.groq.requests_per_minute'));
$err = '';
for ($i = 0; $i < $allowedRequests; $i++) {
    try {
        $ai->ask($uid, 'rate test number ' . $i, null, null);
    } catch (RuntimeException $e) {
        $err = $e->getMessage();
    }
}
T::eq($err, '', 'requests within the configured per-minute allowance are accepted');
try {
    $ai->ask($uid, 'one request over the rate limit', null, null);
} catch (RuntimeException $e) {
    $err = $e->getMessage();
}
T::contains($err, 'quickly', 'requests above the per-student per-minute rate limit are rejected');
$c2 = new Client();
T::eq($c2->post('/dashboard/ai/message', ['message' => 'hi'], ['Accept' => 'application/json', 'X-CSRF-Token' => 'bad'])->status, 419, 'AI endpoint requires CSRF');
$c->get('/dashboard/ai');
T::lacks($c->body(), 'tokens used today', 'student AI screen no longer displays a daily token quota');

T::group('Diagnostics, errors and logging');
T::fresh(['APP_ENV' => 'production', 'DEMO_PAYMENTS_ALLOWED' => 'true']);
make_user('dev@example.com', 'Dev', 'admin');
$dev = new Client();
$dev->login('dev@example.com');
$dev->get('/admin/diagnostics');
T::eq($dev->last->status, 200, 'developer opens diagnostics');
T::contains($dev->body(), 'Database integrity', 'health checks listed');
T::lacks($dev->body(), 'gsk_', 'no secrets on the diagnostics page');
T::eq((new DemoGateway_Probe())->enabled(), false, 'demo payments are forced off in production even if the flag is set');
$boom = new Client();
\App\Core\Logger::error('test.boom', 'Failure with password=hunter2 and Bearer abc.def.ghi', ['password' => 'hunter2', 'api_key' => 'sk-123', 'note' => 'ok'], 'SSP-TEST0001');
$dev->get('/admin/diagnostics?ref=SSP-TEST0001');
T::contains($dev->body(), 'SSP-TEST0001', 'logs can be found by support reference');
T::lacks($dev->body(), 'hunter2', 'passwords are redacted in logs');
T::lacks($dev->body(), 'sk-123', 'keys are redacted in logs');
T::lacks($dev->body(), 'abc.def.ghi', 'bearer tokens are redacted in logs');
T::contains($dev->body(), 'ok', 'non-sensitive context is kept');

class DemoGateway_Probe
{
    public function enabled(): bool
    {
        return (new App\Integrations\Payments\DemoGateway())->configured();
    }
}


T::group('CMS reusable shared content blocks');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$admin = new Client();
$admin->login('boss@example.com');
$admin->post('/admin/pages', ['title' => 'First Page', 'slug' => 'first-page']);
$firstPage = (int) db()->value("SELECT id FROM pages WHERE slug = 'first-page'");
$admin->post('/admin/pages', ['title' => 'Second Page', 'slug' => 'second-page']);
$secondPage = (int) db()->value("SELECT id FROM pages WHERE slug = 'second-page'");
$admin->post("/admin/pages/{$firstPage}/blocks", ['type' => 'text']);
$firstBlock = (int) db()->value('SELECT id FROM page_blocks WHERE page_id = ?', [$firstPage]);
$admin->post("/admin/pages/{$firstPage}/blocks/{$firstBlock}", ['c' => ['heading' => 'Shared notice', 'body' => 'Original shared copy']]);
$admin->post("/admin/pages/{$firstPage}/blocks/{$firstBlock}/reuse", ['name' => 'Global notice']);
$reusableId = (int) db()->value("SELECT id FROM reusable_content_blocks WHERE name = 'Global notice'");
T::ok($reusableId > 0, 'an existing page block can be saved to the reusable library');
T::eq((int) db()->value('SELECT reusable_block_id FROM page_blocks WHERE id = ?', [$firstBlock]), $reusableId, 'the source page block is linked to the reusable record');
$admin->post("/admin/pages/{$secondPage}/reusable-blocks/{$reusableId}");
$secondBlock = (int) db()->value('SELECT id FROM page_blocks WHERE page_id = ?', [$secondPage]);
T::eq((int) db()->value('SELECT reusable_block_id FROM page_blocks WHERE id = ?', [$secondBlock]), $reusableId, 'a reusable block can be inserted on another page by reference');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE reusable_block_id = ?', [$reusableId]), 2, 'both pages share the same reusable block');
$admin->post("/admin/pages/{$secondPage}/blocks/{$secondBlock}", ['c' => ['heading' => 'Shared notice', 'body' => 'Updated from second page']]);
$draft = (new App\Services\PageService())->draftForRender($firstPage);
T::contains($draft[0]['content']['body'], 'Updated from second page', 'editing a shared block updates the other page draft');
$admin->post("/admin/pages/{$firstPage}/publish");
$admin->post("/admin/pages/{$secondPage}/publish");
$public = new Client();
$public->get('/first-page');
T::contains($public->body(), 'Updated from second page', 'the first published page renders shared content');
$public->get('/second-page');
T::contains($public->body(), 'Updated from second page', 'the second published page renders shared content');
$admin->post("/admin/pages/{$firstPage}/blocks/{$firstBlock}", ['c' => ['heading' => 'Shared notice', 'body' => 'Published shared update']]);
$public->get('/first-page');
T::contains($public->body(), 'Published shared update', 'shared content changes propagate to an already published page');
$public->get('/second-page');
T::contains($public->body(), 'Published shared update', 'shared content changes propagate across all published references');
$snapshot = (string) db()->value('SELECT content_snapshot_json FROM page_revisions WHERE page_id = ? ORDER BY revision_number DESC LIMIT 1', [$firstPage]);
T::contains($snapshot, '"reusable_id":' . $reusableId, 'page revisions preserve reusable block references');
$admin->post("/admin/pages/{$firstPage}/reusable-blocks/{$reusableId}/delete");
T::eq((int) db()->value('SELECT COUNT(*) FROM reusable_content_blocks WHERE id = ?', [$reusableId]), 0, 'reusable library item can be deleted');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE reusable_block_id = ?', [$reusableId]), 0, 'deleting a reusable item safely detaches page references');
$public->get('/first-page');
T::contains($public->body(), 'Published shared update', 'deleting a reusable item preserves existing page content');

T::group('Storefront visual layout editor');
$admin->get('/admin/storefront');
T::contains($admin->body(), 'Product listing page', 'administrator can open the storefront layout editor');
T::contains($admin->body(), 'data-layout-editor', 'storefront sections are presented as reorderable controls');
T::contains($admin->body(), 'data-storefront-preview-stage', 'storefront editor embeds a live preview');
T::contains($admin->body(), 'data-storefront-preview-width="mobile"', 'storefront preview supports mobile viewport sizing');
T::contains($admin->body(), 'Course overview heading', 'storefront editor exposes course detail copy controls');
T::contains($admin->body(), 'Related products heading', 'storefront editor exposes related-product copy controls');
$admin->post('/admin/storefront', [
    'catalogue_order' => ['results', 'filters'],
    'catalogue_visible' => ['results'],
    'product_order' => ['description', 'gallery', 'purchase', 'related'],
    'product_visible' => ['description', 'gallery', 'purchase', 'related'],
    'course_order' => ['description', 'cover', 'outcomes', 'requirements', 'curriculum', 'sessions', 'enrollment'],
    'course_visible' => ['description', 'cover', 'outcomes', 'requirements', 'curriculum', 'sessions', 'enrollment'],
    'copy' => ['catalogue_heading' => 'Study resources', 'catalogue_intro' => 'Find books and learning materials.', 'product_description_heading' => 'About this resource', 'product_related_heading' => 'More to explore', 'course_description_heading' => 'Course details'],
]);
$catalogueLayout = (new StorefrontLayoutService())->get('catalogue');
$productLayout = (new App\Services\StorefrontLayoutService())->get('product');
T::eq(array_column($catalogueLayout, 'id'), ['results', 'filters'], 'catalogue section order is saved');
T::eq(array_column($productLayout, 'id'), ['description', 'gallery', 'purchase', 'related'], 'product detail section order is saved');
T::ok($productLayout[2]['visible'], 'purchase panel remains visible in the storefront layout');
$courseLayout = (new StorefrontLayoutService())->get('course');
T::eq(array_column($courseLayout, 'id'), ['description', 'cover', 'outcomes', 'requirements', 'curriculum', 'sessions', 'enrollment'], 'course detail section order is saved');
T::ok($courseLayout[6]['visible'], 'enrollment panel remains visible in the storefront layout');
T::eq((new StorefrontLayoutService())->copy()['catalogue_heading'], 'Study resources', 'storefront catalogue copy is saved');
T::eq((new StorefrontLayoutService())->copy()['product_description_heading'], 'About this resource', 'product detail copy is saved');
T::eq((new StorefrontLayoutService())->copy()['product_related_heading'], 'More to explore', 'related-product heading copy is saved');
T::eq((new StorefrontLayoutService())->copy()['course_description_heading'], 'Course details', 'course detail heading copy is saved');
$admin->get('/products');
T::contains($admin->body(), 'ssp-catalogue-layout', 'public catalogue uses the configured storefront layout');
$student->login('student@example.com');
$student->post('/admin/storefront', ['catalogue_order' => ['results', 'filters'], 'catalogue_visible' => ['results'], 'product_order' => ['gallery', 'description', 'purchase'], 'product_visible' => ['gallery', 'description', 'purchase']]);
T::eq($student->last->status, 302, 'non-administrators are redirected away from storefront settings');
T::eq(array_column((new StorefrontLayoutService())->get('catalogue'), 'id'), ['results', 'filters'], 'non-administrator storefront requests cannot alter saved layouts');
T::group('CMS page starting templates');
$admin->post('/admin/pages', ['title' => 'Course launch', 'slug' => 'course-launch', 'template' => 'course']);
$templatePage = (int) db()->value("SELECT id FROM pages WHERE slug = 'course-launch'");
T::ok($templatePage > 0, 'page can be created from a selected starting template');
T::ok((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE page_id = ?', [$templatePage]) >= 4, 'course landing template creates its section structure');
$admin->get("/admin/pages/{$templatePage}");
T::contains($admin->body(), 'Build a skill that moves you forward', 'template content is editable in the visual editor');
T::group('CMS expanded section library');
$registeredBlocks = App\Services\BlockRegistry::types();
T::ok(isset($registeredBlocks['stats']), 'impact statistics section is available');
T::ok(isset($registeredBlocks['quote']), 'editorial quote section is available');
T::ok(isset($registeredBlocks['gallery']), 'image gallery section is available');
[$heroImageSettings, $heroImageErrors] = App\Services\BlockRegistry::sanitize('hero', ['heading' => 'A better way to learn', 'image_position' => 'top', 'image_fit' => 'contain']);
T::eq($heroImageErrors, [], 'hero image focal and fit controls accept supported values');
T::eq($heroImageSettings['image_position'], 'top', 'hero image focal position is persisted');
[$heroLayout, $heroLayoutErrors] = App\Services\BlockRegistry::sanitize('hero', ['heading' => 'Build your future', 'content_alignment' => 'center', 'content_width' => 'wide', 'hero_height' => 'tall', 'overlay_strength' => 'balanced']);
T::eq($heroLayoutErrors, [], 'hero layout controls accept supported visual settings');
T::eq($heroLayout['content_alignment'], 'center', 'hero content alignment is stored');
T::eq($heroLayout['content_width'], 'wide', 'hero text width is stored');
T::eq($heroLayout['hero_height'], 'tall', 'hero height is stored');
T::eq($heroLayout['overlay_strength'], 'balanced', 'hero overlay strength is stored');
[$invalidHeroLayout, $invalidHeroLayoutErrors] = App\Services\BlockRegistry::sanitize('hero', ['heading' => 'Unsafe', 'content_alignment' => 'position:fixed', 'content_width' => '100vw', 'hero_height' => '999vh', 'overlay_strength' => 'url(javascript:1)']);
T::ok(isset($invalidHeroLayoutErrors['content_alignment'], $invalidHeroLayoutErrors['content_width'], $invalidHeroLayoutErrors['hero_height'], $invalidHeroLayoutErrors['overlay_strength']), 'hero visual settings reject arbitrary CSS and unlisted values');
$heroLayoutHtml = App\Services\BlockRenderer::render([['id' => 93, 'type' => 'hero', 'content' => ['heading' => 'Build your future', 'content_alignment' => 'center', 'content_width' => 'wide', 'hero_height' => 'tall', 'overlay_strength' => 'balanced']]], true);
T::contains($heroLayoutHtml, 'is-align-center is-width-wide is-height-tall is-overlay-balanced', 'hero preview renders validated layout classes');
$sectionLayoutHtml = App\Services\BlockRenderer::render([['id' => 94, 'type' => 'text', 'content' => ['body' => 'A flexible section.', 'section_background' => 'soft', 'section_spacing' => 'spacious', 'section_width' => 'wide', 'section_alignment' => 'center']]], true);
T::contains($sectionLayoutHtml, 'ssp-cms-layout-bg-soft ssp-cms-layout-spacing-spacious ssp-cms-layout-width-wide ssp-cms-layout-align-center', 'all block types render shared section design classes');
$defaultPublicHtml = App\Services\BlockRenderer::render([['id' => 95, 'type' => 'text', 'content' => ['body' => 'Existing page content.']]], false);
T::ok(!str_contains($defaultPublicHtml, 'ssp-cms-block-layout'), 'default public block markup remains unchanged');
$publicResponsiveHtml = App\Services\BlockRenderer::render([['id' => 96, 'type' => 'text', 'content' => ['body' => 'Responsive public section.', 'mobile_section_visibility' => 'hide']]], false);
T::contains($publicResponsiveHtml, 'ssp-cms-layout-mobile-visibility-hide', 'published pages render validated mobile overrides');
[$invalidImageSettings, $invalidImageErrors] = App\Services\BlockRegistry::sanitize('image', ['image_position' => 'arbitrary-css', 'image_fit' => 'javascript']);
T::ok(isset($invalidImageErrors['image_position']) && isset($invalidImageErrors['image_fit']), 'image controls reject arbitrary style values');
[$cleanStats, $statsErrors] = App\Services\BlockRegistry::sanitize('stats', ['items' => [['value' => '92%', 'label' => 'Completion']]]);
T::eq($statsErrors, [], 'statistics section accepts validated content rows');
T::eq($cleanStats['items'][0]['value'], '92%', 'statistics content is safely normalized');
[$cleanGallery, $galleryErrors] = App\Services\BlockRegistry::sanitize('gallery', ['items' => []]);
T::eq($galleryErrors, [], 'gallery can start empty before images are selected');
T::eq($cleanGallery['items'], [], 'empty gallery does not invent image references');
[$galleryImageSettings, $galleryImageErrors] = App\Services\BlockRegistry::sanitize('gallery', ['items' => [['image' => 'public-image-id', 'alt' => 'A classroom', 'position' => 'left', 'fit' => 'contain']]]);
T::eq($galleryImageErrors, ['items' => 'Gallery images: Image must be a public image from the media library.'], 'gallery rejects media IDs that are not real public images');
$statsHtml = App\Services\BlockRenderer::render([['id' => 91, 'type' => 'stats', 'content' => ['heading' => 'Learning outcomes', 'items' => [['value' => '92%', 'label' => 'Completion']]]]], true);
T::contains($statsHtml, '92%', 'statistics block renders configured outcome values');
T::contains($statsHtml, 'data-cms-item-index="0"', 'statistics block exposes supported inline editing targets');
$quoteHtml = App\Services\BlockRenderer::render([['id' => 92, 'type' => 'quote', 'content' => ['quote' => 'Learning changes everything.', 'author' => 'A student']]], true);
T::contains($quoteHtml, 'Learning changes everything.', 'editorial quote block renders escaped quote content');
T::contains($quoteHtml, 'data-cms-field="author"', 'editorial quote block exposes inline attribution editing');
T::group('CMS visual builder drag ordering');
$admin->post("/admin/pages/{$firstPage}/blocks", ['type' => 'text']);
$admin->post("/admin/pages/{$firstPage}/blocks", ['type' => 'hero']);
$builderBlocks = db()->all('SELECT id FROM page_blocks WHERE page_id = ? ORDER BY position, id', [$firstPage]);
$builderIds = array_map('intval', array_column($builderBlocks, 'id'));
$reversedIds = array_reverse($builderIds);
$reorder = $admin->post("/admin/pages/{$firstPage}/blocks/reorder", ['order' => $reversedIds], ['Accept' => 'application/json']);
T::eq($reorder->status, 200, 'administrator can save a drag-and-drop block order');
T::eq(json_decode($reorder->body, true)['ok'] ?? false, true, 'reorder endpoint confirms successful persistence');
T::eq(array_map('intval', array_column(db()->all('SELECT id FROM page_blocks WHERE page_id = ? ORDER BY position, id', [$firstPage]), 'id')), $reversedIds, 'new block order is persisted exactly');
$duplicateSourceContent = (string) db()->value('SELECT content_json FROM page_blocks WHERE id = ?', [$builderIds[0]]);
$admin->post("/admin/pages/{$firstPage}/blocks/{$builderIds[0]}/duplicate");
$duplicatedBlockId = (int) db()->value('SELECT MAX(id) FROM page_blocks WHERE page_id = ?', [$firstPage]);
T::ok($duplicatedBlockId > max($builderIds), 'administrator can duplicate a content section');
T::eq((string) db()->value('SELECT content_json FROM page_blocks WHERE id = ?', [$duplicatedBlockId]), $duplicateSourceContent, 'duplicated section starts with the source content');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE id = ? AND reusable_block_id IS NULL', [$duplicatedBlockId]), 1, 'duplicated section is an independent editable block');
$admin->get("/admin/pages/{$firstPage}");
T::contains($admin->body(), 'Duplicate', 'page editor exposes a duplicate section action');
$invalidOrder = $admin->post("/admin/pages/{$firstPage}/blocks/reorder", ['order' => [$reversedIds[0]]], ['Accept' => 'application/json']);
T::eq($invalidOrder->status, 422, 'partial reorder payload is rejected');
$duplicateOrder = $admin->post("/admin/pages/{$firstPage}/blocks/reorder", ['order' => [$reversedIds[0], $reversedIds[0], $reversedIds[2]]], ['Accept' => 'application/json']);
T::eq($duplicateOrder->status, 422, 'duplicate block ids are rejected');
$admin->get("/admin/pages/{$firstPage}");
T::contains($admin->body(), 'data-sortable-list', 'page editor exposes sortable block list');
T::contains($admin->body(), 'data-sortable-block', 'individual content sections expose drag handles');
T::contains($admin->body(), 'data-preview-stage', 'page editor includes an embedded draft preview');
T::contains($admin->body(), 'data-preview-width="tablet"', 'page editor includes responsive tablet preview');
T::contains($admin->body(), 'data-preview-width="mobile"', 'page editor includes responsive mobile preview');
$admin->get("/admin/pages/{$firstPage}/preview");
T::eq($admin->last->status, 200, 'draft preview is available to the administrator');
T::contains($admin->body(), 'data-cms-block-id=', 'draft canvas marks individual sections for click-to-edit selection');
T::contains($admin->body(), 'data-cms-editable', 'draft canvas exposes supported inline text-edit targets');
T::contains($admin->body(), 'data-cms-richtext', 'rich text preview routes editing through the formatting toolbar without flattening markup');

$admin->post("/admin/pages/{$firstPage}/blocks", ['type' => 'text']);
T::ok((bool) db()->value("SELECT 1 FROM page_blocks WHERE page_id = ? AND block_type = 'text'", [$firstPage]), 'test page contains a text block for formatting tools');
$admin->get("/admin/pages/{$firstPage}");
T::contains($admin->body(), 'data-markdown-editor', 'text blocks include a rich-text formatting toolbar');
T::contains($admin->body(), 'data-markdown-wrap="**"', 'rich-text toolbar supports bold formatting');
T::contains($admin->body(), 'data-markdown-link', 'rich-text toolbar supports links');
T::contains($admin->body(), 'data-markdown-list', 'rich-text toolbar supports bulleted lists');
T::contains($admin->body(), 'data-autosave-block', 'block editor enables background autosave');
T::contains($admin->body(), 'data-cms-history-action="undo"', 'visual builder exposes persistent undo control');
T::contains($admin->body(), 'data-cms-history-action="redo"', 'visual builder exposes persistent redo control');
T::contains($admin->body(), 'ssp-admin-block-library-grid', 'page editor presents a visual section library');
T::contains($admin->body(), 'Add a section', 'section library is clearly labelled');
T::contains($admin->body(), 'data-block-search', 'section library supports searching');
T::contains($admin->body(), 'data-block-category-filter="commerce"', 'section library supports category filters');
T::contains($admin->body(), 'data-preview-type="gallery"', 'section library provides visual block previews');
T::contains($admin->body(), 'data-media-select', 'CMS image fields expose the visual media picker');
T::contains($admin->body(), 'data-media-preview', 'CMS image fields show a selected media preview');
T::contains($admin->body(), 'data-media-picker-open', 'CMS image fields open the visual media picker');
T::contains($admin->body(), 'data-media-picker-search', 'media picker supports searching image assets');
T::contains($admin->body(), 'data-media-picker', 'CMS includes a dedicated visual image library dialog');
T::contains($admin->body(), 'data-media-picker-search', 'visual image library supports filename and description search');
T::contains($admin->body(), 'data-media-picker-open', 'CMS image fields can open the visual image library');
T::contains($admin->body(), 'data-media-picker-close', 'visual image library provides an accessible close control');
T::contains($admin->body(), 'data-media-picker-upload', 'visual image library uploads through the shared media centre');
T::contains($admin->body(), 'data-drive-picker', 'admin pages share one Drive-style media picker');
T::contains($admin->body(), 'SMARTSTUDYPRO DRIVE', 'shared picker is branded as the SmartStudyPro media library');
T::contains($admin->body(), 'data-cms-block-choice', 'section library entries can be dragged onto the visual canvas');
T::contains($admin->body(), 'draggable="true" data-cms-block-choice', 'section library cards expose the native drag interaction');
T::contains($admin->body(), 'ssp-admin-media-picker-none', 'image picker can clear an existing image selection');
T::contains($admin->body(), 'image_position', 'hero image controls expose focal positioning');
T::contains($admin->body(), 'image_fit', 'hero image controls expose fit behavior');
$addFromCanvas = $admin->post("/admin/pages/{$firstPage}/blocks", ['type' => 'faq'], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
T::eq($addFromCanvas->status, 200, 'visual canvas can add a section through its JSON endpoint');
$addedCanvasBlock = json_decode($addFromCanvas->body, true);
T::ok(!empty($addedCanvasBlock['id']), 'canvas section insertion returns the created block identity');
T::eq((int) db()->value('SELECT COUNT(*) FROM page_blocks WHERE id = ? AND page_id = ?', [(int) ($addedCanvasBlock['id'] ?? 0), $firstPage]), 1, 'canvas section insertion persists the new block');
$invalidCanvasBlock = $admin->post("/admin/pages/{$firstPage}/blocks", ['type' => 'not-a-real-block'], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
T::eq($invalidCanvasBlock->status, 422, 'canvas section insertion rejects unknown block types as JSON');
$autoSave = $admin->post("/admin/pages/{$firstPage}/blocks/{$builderIds[0]}", ['c' => ['heading' => 'Autosaved headline', 'body' => 'Saved without a full page reload']], ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']);
T::eq($autoSave->status, 200, 'autosave endpoint accepts valid block content as JSON');
T::eq(json_decode($autoSave->body, true)['ok'] ?? false, true, 'autosave endpoint confirms the draft save');
T::contains((string) db()->value('SELECT content_json FROM page_blocks WHERE id = ?', [$builderIds[0]]), 'Autosaved headline', 'autosaved content is persisted');
T::ok((new App\Services\PageService())->draftHistoryState($firstPage)['can_undo'], 'saved edits create a durable undo point');
$undoDraft = $admin->post("/admin/pages/{$firstPage}/undo", [], ['Accept' => 'application/json']);
T::eq($undoDraft->status, 200, 'administrator can undo a saved draft change');
T::eq((int) db()->value("SELECT COUNT(*) FROM page_blocks WHERE page_id = ? AND content_json LIKE '%Autosaved headline%'", [$firstPage]), 0, 'undo restores the previous saved block content');
$redoDraft = $admin->post("/admin/pages/{$firstPage}/redo", [], ['Accept' => 'application/json']);
T::eq($redoDraft->status, 200, 'administrator can redo an undone draft change');
T::eq((int) db()->value("SELECT COUNT(*) FROM page_blocks WHERE page_id = ? AND content_json LIKE '%Autosaved headline%'", [$firstPage]), 1, 'redo reapplies the saved block content');
$autosavedBlockId = (int) db()->value("SELECT id FROM page_blocks WHERE page_id = ? AND content_json LIKE '%Autosaved headline%' LIMIT 1", [$firstPage]);
$invalidAutoSave = $admin->post("/admin/pages/{$firstPage}/blocks/{$autosavedBlockId}", ['c' => ['heading' => str_repeat('x', 200), 'body' => 'invalid']], ['Accept' => 'application/json']);
T::eq($invalidAutoSave->status, 422, 'autosave returns validation errors without redirecting');

$student = new Client();
make_user('student@example.com', 'Student');
$student->login('student@example.com');
$student->post("/admin/pages/{$firstPage}/blocks/reorder", ['order' => $reversedIds], ['Accept' => 'application/json']);
T::eq($student->last->status, 403, 'students cannot reorder CMS blocks');
$student->post("/admin/pages/{$firstPage}/undo", [], ['Accept' => 'application/json']);
T::eq($student->last->status, 403, 'students cannot undo CMS draft changes');
T::eq($student->post("/admin/pages/{$secondPage}/reusable-blocks/{$reusableId}")->status, 403, 'students cannot insert reusable CMS blocks');


T::group('Live sessions: provider-managed meetings cannot be edited out of sync');
T::fresh();
make_user('meeting-admin@example.com', 'Meeting Admin', 'admin');
$meetingCourse = make_course('Provider Managed Meeting Course', 'live_online', 10000);
$meetingStart = gmdate('Y-m-d\\TH:i', strtotime('+2 days'));
$meetingEnd = gmdate('Y-m-d\\TH:i', strtotime('+2 days +1 hour'));
$meetingStartUtc = Clock::localToUtc($meetingStart);
$meetingEndUtc = Clock::localToUtc($meetingEnd);
$managedMeetingId = db()->insert('live_sessions', [
    'course_id' => $meetingCourse, 'title' => 'Provider managed session', 'platform' => 'zoom',
    'meeting_url' => 'https://us02web.zoom.us/j/123456', 'external_meeting_id' => 'zoom-managed-123',
    'starts_at' => $meetingStartUtc, 'ends_at' => $meetingEndUtc, 'timezone' => 'UTC',
    'status' => 'scheduled', 'created_at' => Clock::nowUtc(), 'updated_at' => Clock::nowUtc(),
]);
$meetingEditBlocked = false;
try {
    (new LiveSessionService())->save($managedMeetingId, [
        'course_id' => $meetingCourse, 'title' => 'Moved provider meeting', 'description' => '',
        'platform' => 'zoom', 'meeting_url' => 'https://us02web.zoom.us/j/123456',
        'venue_name' => '', 'venue_address' => '', 'starts_local' => $meetingStart,
        'ends_local' => $meetingEnd, 'capacity' => '',
    ], false);
} catch (RuntimeException $e) {
    $meetingEditBlocked = str_contains($e->getMessage(), 'provider-managed');
}
T::ok($meetingEditBlocked, 'provider-managed meeting title or time edits are rejected until the session is cancelled and recreated');
T::eq(db()->value('SELECT title FROM live_sessions WHERE id = ?', [$managedMeetingId]), 'Provider managed session', 'blocked provider meeting edit leaves the local session unchanged');
if (!(new ZoomClient())->configured()) {
    $meetingCancelBlocked = false;
    try {
        (new LiveSessionService())->cancel($managedMeetingId);
    } catch (RuntimeException $e) {
        $meetingCancelBlocked = str_contains($e->getMessage(), 'Zoom is not configured');
    }
    T::ok($meetingCancelBlocked, 'provider-managed meeting cancellation requires configured provider credentials');
    T::eq(db()->value('SELECT status FROM live_sessions WHERE id = ?', [$managedMeetingId]), 'scheduled', 'failed remote cancellation does not falsely cancel the local session');
}
