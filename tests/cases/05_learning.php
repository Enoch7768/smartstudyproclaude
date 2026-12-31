<?php

use App\Services\AssessmentService;
use App\Services\CertificateService;
use App\Services\FulfilmentService;
use App\Services\LearningService;
use App\Services\LiveSessionService;
use App\Services\MediaService;
use App\Support\Clock;

function enrol_user(int $uid, int $courseId): int
{
    return (int) db()->transaction(fn ($d) => (new FulfilmentService())->enrol($d, $uid, $courseId, null, 'Course'));
}

function make_quiz(int $courseId, int $passing = 60, ?int $max = null, ?int $limit = null, string $status = 'published'): int
{
    $now = Clock::nowUtc();
    $aid = db()->insert('assessments', ['course_id' => $courseId, 'title' => 'Quiz', 'passing_score' => $passing, 'max_attempts' => $max, 'time_limit_minutes' => $limit, 'status' => $status, 'created_at' => $now, 'updated_at' => $now]);
    $svc = new AssessmentService();
    $svc->saveQuestion($aid, null, ['question_type' => 'single_choice', 'question_text' => 'Capital of Uganda?', 'options_text' => "Nairobi\n*Kampala\nDodoma", 'points' => 2, 'explanation' => 'Kampala is the capital.', 'tf_answer' => null]);
    $svc->saveQuestion($aid, null, ['question_type' => 'multiple_choice', 'question_text' => 'Pick primes', 'options_text' => "*2\n*3\n4\n9", 'points' => 2, 'explanation' => null, 'tf_answer' => null]);
    $svc->saveQuestion($aid, null, ['question_type' => 'true_false', 'question_text' => 'Water is wet', 'options_text' => '', 'points' => 1, 'explanation' => null, 'tf_answer' => 'true']);
    return $aid;
}

T::group('Learning: access, progress, completion');
T::fresh();
make_user('boss@example.com', 'Boss', 'admin');
$uid = make_user('stu@example.com', 'Student One');
make_user('out@example.com', 'Outsider');
$course = make_course('Biology 101', 'app', 0, 'UGX', 'published', 3);
$slug = db()->value('SELECT slug FROM courses WHERE id = ?', [$course]);
$eid = enrol_user($uid, $course);

$expiredCourse = make_course('Expired progress course', 'app', 0, 'UGX', 'published', 1);
$expiredEnrollment = enrol_user($uid, $expiredCourse);
$expiredLesson = (int) db()->value("SELECT l.id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? LIMIT 1", [$expiredCourse]);
db()->update('enrollments', ['expires_at' => Clock::plusMinutes(-1)], 'id = ?', [$expiredEnrollment]);
$expiredCompletion = (new LearningService())->completeLesson($expiredEnrollment, $expiredLesson);
T::eq($expiredCompletion['ok'], false, 'expired enrollments cannot complete lessons through the learning service');
$expiredStartBlocked = false;
try {
    (new LearningService())->start($expiredEnrollment, $expiredLesson);
} catch (RuntimeException) {
    $expiredStartBlocked = true;
}
T::ok($expiredStartBlocked, 'expired enrollments cannot start lessons through the learning service');
T::eq((int) db()->value('SELECT COUNT(*) FROM lesson_progress WHERE enrollment_id = ?', [$expiredEnrollment]), 0, 'expired enrollment actions do not write lesson progress');
$c = new Client();
$c->login('stu@example.com');
$out = new Client();
$out->login('out@example.com');
// Protected course media must only stream through the authorized lesson route.
$secureMediaPath = T::$tmp . '/course-private-resource.pdf';
pdf_file($secureMediaPath);
$secureMedia = (new MediaService())->storeFromPath($secureMediaPath, 'course-private-resource.pdf', 'private', 1);
$firstLessonId = (int) db()->value("SELECT l.id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.slug = 'lesson-1'", [$course]);
db()->update('lessons', ['content_type' => 'document', 'media_id' => $secureMedia['id']], 'id = ?', [$firstLessonId]);
$courseStream = $c->get("/learn/{$slug}/lesson-1/media?download=1");
T::eq($courseStream->status, 200, 'enrolled student can stream protected course material');
T::contains($courseStream->headers['Content-Disposition'] ?? '', 'inline', 'course material never becomes an attachment even with a download query');
T::contains($courseStream->headers['Cache-Control'] ?? '', 'no-store', 'course media responses cannot be cached');
T::contains($courseStream->headers['X-Robots-Tag'] ?? '', 'noarchive', 'course media is excluded from indexing and archives');
T::eq((new Client())->get('/media/' . $secureMedia['public_id'])->status, 404, 'protected course media cannot be reached through the public media route');
T::eq($out->get("/learn/{$slug}/lesson-1/media")->status, 404, 'another signed-in student cannot stream an unenrolled course lesson');
db()->update('lessons', ['content_type' => 'text', 'media_id' => null], 'id = ?', [$firstLessonId]);
$out->get("/learn/{$slug}/lesson-1");
T::eq($out->loc(), "/courses/{$slug}", 'non-enrolled student is redirected to the course page');
T::eq($out->get("/learn/{$slug}")->status, 302, 'course root redirects non-enrolled students');
T::eq($c->get("/learn/{$slug}")->status, 302, 'enrolled student is sent to a lesson');
T::eq($c->loc(), "/learn/{$slug}/lesson-1", 'resumes at the first incomplete lesson');
T::eq($c->get("/learn/{$slug}/lesson-1")->status, 200, 'lesson page renders');
T::contains($c->body(), 'photosynthesis', 'lesson content shown');
$hiddenLessonId = (int) db()->value("SELECT id FROM lessons WHERE slug = 'lesson-2'");
db()->update('lessons', ['status' => 'draft'], 'id = ?', [$hiddenLessonId]);
$hiddenLesson = db()->one('SELECT * FROM lessons WHERE id = ?', [$hiddenLessonId]);
$hiddenCourse = db()->one('SELECT * FROM courses WHERE id = ?', [$course]);
T::eq((new LearningService())->canAccessLesson(db()->one('SELECT * FROM users WHERE id = ?', [$uid]), $hiddenCourse, $hiddenLesson, db()->one('SELECT * FROM enrollments WHERE id = ?', [$eid])), false, 'unpublished lessons are denied even to enrolled students');
T::eq((new LearningService())->completeLesson($eid, $hiddenLessonId)['ok'], false, 'unpublished lesson cannot be completed by direct service call');
$hiddenStartBlocked = false;
try { (new LearningService())->start($eid, $hiddenLessonId); } catch (RuntimeException) { $hiddenStartBlocked = true; }
T::ok($hiddenStartBlocked, 'unpublished lesson cannot create progress or start timestamps');
$hiddenBookmarkBlocked = false;
try { (new LearningService())->toggleBookmark($uid, $hiddenLessonId); } catch (RuntimeException) { $hiddenBookmarkBlocked = true; }
T::ok($hiddenBookmarkBlocked, 'unpublished lesson cannot be bookmarked');
T::eq($c->get("/learn/{$slug}/lesson-2")->status, 404, 'direct URL cannot open an unpublished lesson');
T::eq($c->post("/learn/{$slug}/lesson-2/complete")->status, 403, 'direct completion endpoint rejects an unpublished lesson');
T::eq((int) db()->value('SELECT COUNT(*) FROM lesson_progress WHERE enrollment_id = ? AND lesson_id = ?', [$eid, $hiddenLessonId]), 0, 'unpublished lesson access attempts leave no progress record');
T::eq(count((new LearningService())->bookmarks($uid)), 0, 'student bookmark list excludes unpublished lessons');
db()->update('lessons', ['status' => 'published'], 'id = ?', [$hiddenLessonId]);
T::eq($c->get("/learn/{$slug}/nope")->status, 404, 'unknown lesson 404');
$c->post("/learn/{$slug}/lesson-1/complete", ['go_next' => '1']);
T::eq($c->loc(), "/learn/{$slug}/lesson-2", 'completing continues to the next lesson');
T::eq((int) db()->value('SELECT progress_percent FROM course_progress WHERE enrollment_id = ?', [$eid]), 33, 'progress recalculated on the server (1/3)');
$c->post("/learn/{$slug}/lesson-1/complete", ['go_next' => '1']);
T::eq((int) db()->value('SELECT completed_lessons FROM course_progress WHERE enrollment_id = ?', [$eid]), 1, 'completing twice does not double count');
$c->get("/learn/{$slug}");
T::eq($c->loc(), "/learn/{$slug}/lesson-2", 'resume skips completed lessons');
$c->post("/learn/{$slug}/lesson-1/complete", ['undo' => '1']);
T::eq((int) db()->value('SELECT progress_percent FROM course_progress WHERE enrollment_id = ?', [$eid]), 0, 'undo recalculates progress');
$out->post("/learn/{$slug}/lesson-1/complete", []);
T::eq($out->last->status, 403, 'non-enrolled user cannot mark progress');
$c->post("/learn/{$slug}/lesson-2/bookmark");
T::eq((int) db()->value('SELECT COUNT(*) FROM bookmarks WHERE user_id = ?', [$uid]), 1, 'bookmark saved');
$c->post("/learn/{$slug}/lesson-2/bookmark");
T::eq((int) db()->value('SELECT COUNT(*) FROM bookmarks WHERE user_id = ?', [$uid]), 0, 'bookmark toggles off');

db()->run("UPDATE lessons SET is_preview = 1 WHERE slug = 'lesson-3'");
T::eq($out->get("/learn/{$slug}/lesson-3")->status, 200, 'preview lessons open for signed-in non-enrolled users');
T::eq($out->get("/learn/{$slug}/lesson-2")->status, 302, 'non-preview lessons stay locked');
T::eq((new Client())->get("/learn/{$slug}/lesson-3")->status, 302, 'guests must sign in even for previews');

T::group('Learning: completion issues exactly one certificate');
foreach ([1, 2, 3] as $n) {
    $c->post("/learn/{$slug}/lesson-{$n}/complete", []);
}
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$eid]), 'completed', 'enrolment marked completed at 100%');
T::eq((int) db()->value('SELECT COUNT(*) FROM certificates WHERE user_id = ?', [$uid]), 1, 'certificate issued');
$c->post("/learn/{$slug}/lesson-3/complete", []);
T::eq((int) db()->value('SELECT COUNT(*) FROM certificates WHERE user_id = ?', [$uid]), 1, 'certificate issuance is idempotent');
$cert = db()->one('SELECT * FROM certificates WHERE user_id = ?', [$uid]);
T::ok(!empty($cert['signature']), 'new certificate receives a detached digital signature');
T::eq($cert['signature_key_id'], 'ssp-test-ed25519', 'certificate records its signing key identifier');
$proof = (new CertificateService())->verify($cert['certificate_number']);
T::eq($proof['signature_valid'], true, 'certificate signature verifies against the trusted public key');
db()->update('certificates', ['course_title_snapshot' => 'Altered Course'], 'id = ?', [$cert['id']]);
$tampered = (new CertificateService())->verify($cert['certificate_number']);
T::eq($tampered['signature_valid'], false, 'changing signed certificate data invalidates its signature');
db()->update('certificates', ['course_title_snapshot' => 'Biology 101'], 'id = ?', [$cert['id']]);
T::eq($c->get('/dashboard/certificates/' . $cert['public_id'])->status, 200, 'owner can view certificate');
T::contains($c->body(), 'Student One', 'certificate shows the student name');
T::eq($out->get('/dashboard/certificates/' . $cert['public_id'])->status, 404, "others cannot view someone's certificate");
$pub = new Client();
$pub->get('/verify/' . $cert['certificate_number']);
T::eq($pub->last->status, 200, 'public verification works without sign-in');
T::contains($pub->body(), 'Student O.', 'verification masks the holder name');
T::lacks($pub->body(), 'Student One', 'verification does not expose the full name');
T::lacks($pub->body(), 'stu@example.com', 'verification does not expose email');
T::eq((new Client())->get('/verify/SSP-2026-NOPE0000')->status, 404, 'unknown certificate 404');
$admin = new Client();
$admin->login('boss@example.com');
$admin->post('/admin/certificates/' . $cert['id'] . '/revoke');
$pub->get('/verify/' . $cert['certificate_number']);
T::contains($pub->body(), 'revoked', 'revoked certificates verify as revoked');

T::group('Learning: new lesson published after completion reopens the course');
db()->run("INSERT INTO lessons (section_id, title, slug, content_type, content, position, status, created_at, updated_at) SELECT id, 'Lesson 4', 'lesson-4', 'text', 'more', 4, 'published', datetime('now'), datetime('now') FROM course_sections WHERE course_id = ?", [$course]);
(new LearningService())->recalc(db(), $eid);
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$eid]), 'active', 'adding a lesson moves a completed enrolment back to active');
T::eq((int) db()->value('SELECT COUNT(*) FROM certificates WHERE enrollment_id = ?', [$eid]), 1, 'an issued certificate is kept');

T::group('Assessments: server-side grading');
T::fresh();
$uid = make_user('stu@example.com', 'Student One');
$course = make_course('Quiz Course', 'app', 0, 'UGX', 'published', 1);
$slug = db()->value('SELECT slug FROM courses WHERE id = ?', [$course]);
$eid = enrol_user($uid, $course);
$aid = make_quiz($course, 60, 2);
$c = new Client();
$c->login('stu@example.com');
$qs = db()->all('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY id', [$aid]);
$opts = fn ($q) => json_decode($q['options_json'] ?? '[]', true);
$c->post("/dashboard/assessments/{$aid}/start");
T::contains($c->loc(), '/dashboard/attempts/', 'starting creates an attempt');
$attemptUrl = $c->loc();
$c->get($attemptUrl);
T::eq($c->last->status, 200, 'attempt page renders');
T::contains($c->body(), 'Kampala', 'questions and options shown');
T::lacks($c->body(), 'correct', 'page does not mark correct answers');
T::lacks($c->body(), 'Kampala is the capital', 'explanations are hidden before submitting');
T::lacks($c->body(), 'correct_answer', 'answer key is not in the page');
$attemptId = (int) basename($attemptUrl);
$c->post("/dashboard/attempts/{$attemptId}/submit", ['q' => [$qs[0]['id'] => 'a', $qs[1]['id'] => ['a', 'b'], $qs[2]['id'] => 'false']]);
$att = db()->one('SELECT * FROM assessment_attempts WHERE id = ?', [$attemptId]);
T::eq((int) $att['score'], 40, 'score computed on the server: only the multiple-choice answer was right (2 of 5 points)');
T::eq((int) $att['passed'], 0, 'below pass mark is not a pass');
T::eq($att['status'], 'graded', 'attempt graded');
$c->get("/dashboard/attempts/{$attemptId}/result");
T::eq($c->last->status, 200, 'result page renders');
T::lacks($c->body(), 'is-correct', 'correct answers stay hidden while attempts remain');
T::contains($c->body(), 'Correct answers are shown once you pass', 'student is told why');
$c->post("/dashboard/attempts/{$attemptId}/submit", ['q' => [$qs[0]['id'] => 'b', $qs[1]['id'] => ['a', 'b'], $qs[2]['id'] => 'true']]);
T::eq((int) db()->value('SELECT score FROM assessment_attempts WHERE id = ?', [$attemptId]), 40, 'a graded attempt cannot be re-submitted to change the score');

$c->post("/dashboard/assessments/{$aid}/start");
$second = (int) basename($c->loc());
T::ok($second !== $attemptId, 'retake creates a new attempt');
$c->post("/dashboard/attempts/{$second}/submit", ['q' => [$qs[0]['id'] => 'b', $qs[1]['id'] => ['a', 'b'], $qs[2]['id'] => 'true']]);
$att2 = db()->one('SELECT * FROM assessment_attempts WHERE id = ?', [$second]);
T::eq((int) $att2['score'], 100, 'all correct scores 100');
T::eq((int) $att2['passed'], 1, 'passing recorded');
$c->get("/dashboard/attempts/{$second}/result");
T::contains($c->body(), 'is-correct', 'correct answers revealed after passing');
T::contains($c->body(), 'Kampala is the capital', 'explanations revealed after passing');
$c->post("/dashboard/assessments/{$aid}/start");
$c->follow();
T::contains($c->body(), 'used all', 'maximum attempts enforced');
T::eq((int) db()->value('SELECT COUNT(*) FROM assessment_attempts WHERE user_id = ?', [$uid]), 2, 'no third attempt created');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$eid]), 'active', 'passing the quiz alone does not complete the course (lesson still open)');
$c->post("/learn/{$slug}/lesson-1/complete", []);
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$eid]), 'completed', 'course completes once all lessons and required assessments are done');

T::group('Assessments: time limits, tampering, ownership');
T::fresh();
$uid = make_user('stu@example.com', 'Student');
$other = make_user('other@example.com', 'Other');
$course = make_course('Timed Course', 'app', 0, 'UGX', 'published', 1);
enrol_user($uid, $course);
$aid = make_quiz($course, 50, null, 10);
$qs = db()->all('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY id', [$aid]);
$c = new Client();
$c->login('stu@example.com');
$c->post("/dashboard/assessments/{$aid}/start");
$aid1 = (int) basename($c->loc());
db()->run("UPDATE assessment_attempts SET started_at = datetime('now', '-30 minutes') WHERE id = ?", [$aid1]);
$c->post("/dashboard/attempts/{$aid1}/submit", ['q' => [$qs[0]['id'] => 'b', $qs[1]['id'] => ['a', 'b'], $qs[2]['id'] => 'true']]);
$row = db()->one('SELECT * FROM assessment_attempts WHERE id = ?', [$aid1]);
T::eq($row['status'], 'expired', 'submissions after the time limit are expired');
T::eq((int) $row['score'], 0, 'late answers score zero');
$c->post("/dashboard/assessments/{$aid}/start");
$aid2 = (int) basename($c->loc());
db()->run("UPDATE assessment_attempts SET started_at = datetime('now', '-30 minutes') WHERE id = ?", [$aid2]);
$c->get("/dashboard/attempts/{$aid2}");
T::contains($c->loc(), '/result', 'opening an overdue attempt closes it');
$c->post("/dashboard/assessments/{$aid}/start");
$aid3 = (int) basename($c->loc());
$o = new Client();
$o->login('other@example.com');
T::eq($o->get("/dashboard/attempts/{$aid3}")->status, 404, "cannot open someone else's attempt");
T::eq($o->post("/dashboard/attempts/{$aid3}/submit", ['q' => []])->status, 404, "cannot submit someone else's attempt");
T::eq($o->post("/dashboard/assessments/{$aid}/start")->status, 403, 'non-enrolled student cannot start the assessment');
$c->post("/dashboard/attempts/{$aid3}/submit", ['q' => [$qs[0]['id'] => 'zzz', $qs[1]['id'] => ['a', 'zzz', 'b'], 999999 => 'a', $qs[2]['id'] => 'true']]);
T::eq((int) db()->value('SELECT score FROM assessment_attempts WHERE id = ?', [$aid3]), 60, 'unknown option ids and question ids are ignored safely');
$draft = make_quiz($course, 50, null, null, 'draft');
$c->post("/dashboard/assessments/{$draft}/start");
T::ok(!str_contains($c->loc(), '/attempts/'), 'draft assessments cannot be started');

T::group('Assessments: enrollment expiry and submission grace integrity');
T::fresh();
$uid = make_user('expiry-quiz@example.com', 'Expiry Quiz Student');
$course = make_course('Expiry Guarded Course', 'app', 0, 'UGX', 'published', 1);
$eid = enrol_user($uid, $course);
$aid = make_quiz($course, 50, null, 10);
$svc = new AssessmentService();
$assessment = $svc->find($aid);
$attempt = $svc->start($uid, $assessment, $eid);
$lessonId = (int) db()->value('SELECT l.id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? LIMIT 1', [$course]);
$now = Clock::nowUtc();
db()->insert('lesson_progress', [
    'enrollment_id' => $eid, 'lesson_id' => $lessonId, 'status' => 'completed',
    'started_at' => $now, 'completed_at' => $now, 'updated_at' => $now,
]);
db()->update('enrollments', ['expires_at' => Clock::plusMinutes(-1)], 'id = ?', [$eid]);
T::eq($svc->attemptForUser((int) $attempt['id'], $uid), null, 'an in-progress assessment is inaccessible after enrollment expiry');
$answers = [
    (int) db()->value("SELECT id FROM assessment_questions WHERE assessment_id = ? AND question_type = 'single_choice'", [$aid]) => 'b',
    (int) db()->value("SELECT id FROM assessment_questions WHERE assessment_id = ? AND question_type = 'multiple_choice'", [$aid]) => ['a', 'b'],
    (int) db()->value("SELECT id FROM assessment_questions WHERE assessment_id = ? AND question_type = 'true_false'", [$aid]) => 'true',
];
$expiredGrade = $svc->grade($attempt, $answers);
T::eq($expiredGrade['status'], 'expired', 'grading after enrollment expiry closes the attempt as expired');
T::eq((int) $expiredGrade['score'], 0, 'answers submitted after enrollment expiry receive no points');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$eid]), 'active', 'expired enrollment cannot be completed by assessment grading');
$progress = (new LearningService())->recalc(db(), $eid);
T::eq($progress['completed'], false, 'progress recalculation cannot complete an expired enrollment');
T::eq((int) db()->value('SELECT COUNT(*) FROM certificates WHERE enrollment_id = ?', [$eid]), 0, 'expired enrollment cannot earn a certificate through assessment grading');
T::ok($svc->attemptForUser((int) $attempt['id'], $uid) !== null, 'owner can still view a completed attempt result after enrollment expiry');

$invalidCourse = make_course('Invalid Certificate Expiry', 'app', 0, 'UGX', 'published', 1);
$invalidEnrollment = enrol_user($uid, $invalidCourse);
db()->update('enrollments', [
    'status' => 'completed',
    'completed_at' => Clock::plusMinutes(-1),
    'expires_at' => Clock::plusMinutes(-2),
], 'id = ?', [$invalidEnrollment]);
T::eq((new CertificateService())->issue(db(), $invalidEnrollment), null, 'certificate issuance rejects completion recorded after enrollment expiry');

$incompleteCourse = make_course('Incomplete Certificate Guard', 'app', 0, 'UGX', 'published', 1);
$incompleteEnrollment = enrol_user($uid, $incompleteCourse);
db()->update('enrollments', ['status' => 'completed', 'completed_at' => Clock::nowUtc()], 'id = ?', [$incompleteEnrollment]);
T::eq((new CertificateService())->issue(db(), $incompleteEnrollment), null, 'certificate issuance rejects a completed enrollment without completed published lessons');

$lateEvidenceCourse = make_course('Certificate Late Evidence Guard', 'app', 0, 'UGX', 'published', 1);
$lateEvidenceEnrollment = enrol_user($uid, $lateEvidenceCourse);
$lateEvidenceLesson = (int) db()->value("SELECT l.id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? LIMIT 1", [$lateEvidenceCourse]);
db()->update('enrollments', [
    'status' => 'completed', 'completed_at' => '2026-12-13 12:00:00', 'expires_at' => '2026-12-13 12:01:00',
], 'id = ?', [$lateEvidenceEnrollment]);
db()->insert('lesson_progress', [
    'enrollment_id' => $lateEvidenceEnrollment, 'lesson_id' => $lateEvidenceLesson, 'status' => 'completed',
    'started_at' => '2026-12-13 12:02:00', 'completed_at' => '2026-12-13 12:02:00', 'updated_at' => '2026-12-13 12:02:00',
]);
T::eq((new CertificateService())->issue(db(), $lateEvidenceEnrollment), null, 'certificate issuance rejects lesson completion evidence recorded after enrollment expiry');
T::eq((new LearningService())->recalc(db(), $lateEvidenceEnrollment)['completed'], false, 'progress recalculation cannot use lesson evidence recorded after enrollment expiry');

$lateAssessmentCourse = make_course('Certificate Late Assessment Guard', 'app', 0, 'UGX', 'published', 1);
$lateAssessmentEnrollment = enrol_user($uid, $lateAssessmentCourse);
$lateAssessmentId = make_quiz($lateAssessmentCourse);
$lateAssessmentLesson = (int) db()->value("SELECT l.id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? LIMIT 1", [$lateAssessmentCourse]);
db()->update('enrollments', [
    'status' => 'completed', 'completed_at' => '2026-12-13 12:00:00', 'expires_at' => '2026-12-13 12:01:00',
], 'id = ?', [$lateAssessmentEnrollment]);
db()->insert('lesson_progress', [
    'enrollment_id' => $lateAssessmentEnrollment, 'lesson_id' => $lateAssessmentLesson, 'status' => 'completed',
    'started_at' => '2026-12-13 12:00:00', 'completed_at' => '2026-12-13 12:00:00', 'updated_at' => '2026-12-13 12:00:00',
]);
db()->insert('assessment_attempts', [
    'assessment_id' => $lateAssessmentId, 'user_id' => $uid, 'enrollment_id' => $lateAssessmentEnrollment,
    'attempt_number' => 1, 'score' => 100, 'passed' => 1, 'status' => 'graded',
    'started_at' => '2026-12-13 12:00:00', 'submitted_at' => '2026-12-13 12:02:00', 'graded_at' => '2026-12-13 12:02:00',
]);
T::eq((new CertificateService())->issue(db(), $lateAssessmentEnrollment), null, 'certificate issuance rejects a passed assessment graded after enrollment expiry');
T::eq((new LearningService())->recalc(db(), $lateAssessmentEnrollment)['completed'], false, 'progress recalculation cannot use assessment evidence graded after enrollment expiry');

$renewalCourse = make_course('Certificate Assessment Renewal', 'app', 0, 'UGX', 'published', 1);
$oldEnrollment = enrol_user($uid, $renewalCourse);
$renewalAssessment = make_quiz($renewalCourse);
db()->insert('assessment_attempts', [
    'assessment_id' => $renewalAssessment, 'user_id' => $uid, 'enrollment_id' => $oldEnrollment,
    'attempt_number' => 1, 'score' => 100, 'passed' => 1, 'status' => 'graded',
    'started_at' => Clock::nowUtc(), 'submitted_at' => Clock::nowUtc(), 'graded_at' => Clock::nowUtc(),
]);
db()->update('enrollments', ['status' => 'expired', 'expires_at' => Clock::plusMinutes(-1)], 'id = ?', [$oldEnrollment]);
$newEnrollment = enrol_user($uid, $renewalCourse);
$renewalLessons = db()->all("SELECT l.id FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = ? AND l.status = 'published'", [$renewalCourse]);
foreach ($renewalLessons as $lesson) {
    db()->insert('lesson_progress', [
        'enrollment_id' => $newEnrollment, 'lesson_id' => $lesson['id'], 'status' => 'completed',
        'started_at' => Clock::nowUtc(), 'completed_at' => Clock::nowUtc(), 'updated_at' => Clock::nowUtc(),
    ]);
}
db()->update('enrollments', ['status' => 'completed', 'completed_at' => Clock::nowUtc()], 'id = ?', [$newEnrollment]);
T::eq((new CertificateService())->issue(db(), $newEnrollment), null, 'a passed assessment from an expired prior enrollment cannot qualify a renewed enrollment for a certificate');



$graceCourse = make_course('Assessment Grace Course', 'app', 0, 'UGX', 'published', 1);
$graceEnrollment = enrol_user($uid, $graceCourse);
$graceAssessmentId = make_quiz($graceCourse, 50, null, 10);
$graceAttempt = $svc->start($uid, $svc->find($graceAssessmentId), $graceEnrollment);
db()->update('assessment_attempts', ['started_at' => Clock::plusMinutes(-10)], 'id = ?', [$graceAttempt['id']]);
$student = new Client();
$student->login('expiry-quiz@example.com');
T::eq($student->get('/dashboard/attempts/' . $graceAttempt['id'])->status, 200, 'attempt remains resumable during the submission grace period');
$graceQuestions = db()->all('SELECT id, question_type FROM assessment_questions WHERE assessment_id = ?', [$graceAssessmentId]);
$graceAnswers = [];
foreach ($graceQuestions as $question) {
    $graceAnswers[(int) $question['id']] = match ($question['question_type']) {
        'single_choice' => 'b',
        'multiple_choice' => ['a', 'b'],
        default => 'true',
    };
}
$student->post('/dashboard/attempts/' . $graceAttempt['id'] . '/submit', ['q' => $graceAnswers]);
$graceResult = db()->one('SELECT status, score FROM assessment_attempts WHERE id = ?', [$graceAttempt['id']]);
T::eq($graceResult['status'], 'graded', 'submission within the grace period is graded normally');
T::eq((int) $graceResult['score'], 100, 'grace-period submission retains the saved answers');

T::group('Assessments: exact submission grace boundary');
$boundaryAssessment = ['time_limit_minutes' => 10];
$boundaryAttempt = ['started_at' => '2026-12-13 12:00:00'];
Clock::$fixed = '2026-12-13 12:11:00';
T::eq($svc->overGrace($boundaryAssessment, $boundaryAttempt), false, 'submission at the exact 60-second grace boundary is accepted');
T::eq($svc->secondsLeft($boundaryAssessment, $boundaryAttempt), 0, 'countdown reaches zero at the assessment deadline while grace remains available');
Clock::$fixed = '2026-12-13 12:11:01';
T::eq($svc->overGrace($boundaryAssessment, $boundaryAttempt), true, 'submission one second beyond the grace boundary is expired');
Clock::$fixed = null;



T::group('Learning: live-only courses complete from verified session attendance');
T::fresh();
$liveOnlyUser = make_user('live-only-certificate@example.com', 'Live Only Student');
$liveOnlyCourse = make_course('Live Only Attendance Course', 'live_online', 0, 'UGX', 'published', 0);
$liveOnlyEnrollment = enrol_user($liveOnlyUser, $liveOnlyCourse);
$pastStart = Clock::plusMinutes(-120);
$pastEnd = Clock::plusMinutes(-60);
$liveSessionOne = db()->insert('live_sessions', [
    'course_id' => $liveOnlyCourse, 'title' => 'Live session one', 'platform' => 'zoom',
    'meeting_url' => 'https://us02web.zoom.us/j/123456', 'starts_at' => $pastStart, 'ends_at' => $pastEnd,
    'timezone' => 'UTC', 'status' => 'scheduled', 'created_at' => Clock::nowUtc(), 'updated_at' => Clock::nowUtc(),
]);
$liveSessionTwo = db()->insert('live_sessions', [
    'course_id' => $liveOnlyCourse, 'title' => 'Live session two', 'platform' => 'zoom',
    'meeting_url' => 'https://us02web.zoom.us/j/234567', 'starts_at' => $pastStart, 'ends_at' => $pastEnd,
    'timezone' => 'UTC', 'status' => 'scheduled', 'created_at' => Clock::nowUtc(), 'updated_at' => Clock::nowUtc(),
]);
$liveAttendance = new \App\Services\LiveSessionService();
$liveAttendance->markAttendance($liveSessionOne, $liveOnlyUser, 'attended');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$liveOnlyEnrollment]), 'active', 'attending only part of a live-only course does not complete it');
T::eq((int) db()->value('SELECT completed_sessions FROM course_progress WHERE enrollment_id = ?', [$liveOnlyEnrollment]), 1, 'live-only progress counts attended sessions');
T::eq((int) db()->value('SELECT total_sessions FROM course_progress WHERE enrollment_id = ?', [$liveOnlyEnrollment]), 2, 'live-only progress counts all non-cancelled sessions');
T::eq((int) db()->value('SELECT progress_percent FROM course_progress WHERE enrollment_id = ?', [$liveOnlyEnrollment]), 50, 'live-only progress percentage reflects attendance');
db()->update('enrollments', ['status' => 'completed', 'completed_at' => Clock::nowUtc()], 'id = ?', [$liveOnlyEnrollment]);
T::eq((new CertificateService())->issue(db(), $liveOnlyEnrollment), null, 'certificate issuance independently rejects a live-only course without full attendance');
db()->update('enrollments', ['status' => 'active', 'completed_at' => null], 'id = ?', [$liveOnlyEnrollment]);
$liveAttendance->markAttendance($liveSessionTwo, $liveOnlyUser, 'attended');
T::eq(db()->value('SELECT status FROM enrollments WHERE id = ?', [$liveOnlyEnrollment]), 'completed', 'attending every completed live-only session completes the enrollment');
T::eq((int) db()->value('SELECT progress_percent FROM course_progress WHERE enrollment_id = ?', [$liveOnlyEnrollment]), 100, 'live-only progress reaches one hundred percent after all sessions are attended');
T::eq((int) db()->value('SELECT COUNT(*) FROM certificates WHERE enrollment_id = ?', [$liveOnlyEnrollment]), 1, 'live-only attendance completion issues one certificate');
$liveOnlyStudent = new Client();
$liveOnlyStudent->login('live-only-certificate@example.com');
$liveOnlyStudent->get('/dashboard/courses');
T::contains($liveOnlyStudent->body(), '2/2 sessions attended', 'student progress labels session attendance instead of lessons');
$attendanceCorrectionBlocked = false;
try {
    $liveAttendance->markAttendance($liveSessionTwo, $liveOnlyUser, 'absent');
} catch (RuntimeException) {
    $attendanceCorrectionBlocked = true;
}
T::ok($attendanceCorrectionBlocked, 'attendance cannot be changed after an unrevoked certificate is issued');
