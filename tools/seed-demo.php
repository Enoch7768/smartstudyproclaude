<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use App\Services\AssessmentService;
use App\Services\CourseService;
use App\Services\InventoryService;
use App\Services\MediaService;
use App\Services\ProductService;
use App\Support\Clock;
use App\Support\Str;

if (config('app.env') === 'production') {
    fwrite(STDERR, "Refusing to load demo content in production.\n");
    exit(1);
}
if (db()->value("SELECT 1 FROM courses WHERE title = 'Study Skills Foundations'")) {
    echo "Demo content is already loaded.\n";
    exit(0);
}

$now = Clock::nowUtc();
$courses = new CourseService();
$products = new ProductService();

$addCourse = function (string $title, string $short, string $desc, string $delivery, string $cat, string $level, int $price, array $lessons = [], string $outcomes = '') use ($courses, $now): int {
    $id = db()->insert('courses', [
        'public_id' => Str::publicId(), 'title' => $title, 'slug' => $courses->uniqueSlug($title), 'short_description' => $short, 'description' => $desc,
        'learning_outcomes' => $outcomes, 'requirements' => "A notebook and a quiet place to study.\nNo previous experience needed.", 'category' => $cat, 'course_level' => $level,
        'delivery_type' => $delivery, 'status' => 'published', 'duration_minutes' => array_sum(array_column($lessons, 2)) ?: null, 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now,
    ]);
    if ($price > 0) {
        $courses->savePricing($id, $price, 'UGX', null, null, null);
    }
    $sections = [];
    foreach ($lessons as $i => [$section, $lessonTitle, $minutes, $body]) {
        if (!isset($sections[$section])) {
            $sections[$section] = db()->insert('course_sections', ['course_id' => $id, 'title' => $section, 'position' => count($sections) + 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        db()->insert('lessons', ['section_id' => $sections[$section], 'title' => $lessonTitle, 'slug' => Str::slug($lessonTitle), 'content_type' => 'text', 'content' => $body, 'duration_minutes' => $minutes, 'position' => $i + 1, 'is_preview' => $i === 0 ? 1 : 0, 'status' => 'published', 'created_at' => $now, 'updated_at' => $now]);
    }
    return $id;
};

$study = $addCourse(
    'Study Skills Foundations', 'Learn how to plan, focus and remember more of what you study.',
    "A practical, self-paced course for students who want better study habits.\n\nYou will build a weekly plan, learn techniques that help you remember, and practise them on your own subjects.",
    'app', 'Study skills', 'beginner', 0,
    [
        ['Getting started', 'Why study habits matter', 6, "Good grades usually come from **good habits**, not just talent.\n\nIn this course you will:\n\n- Plan your week\n- Focus for short, useful bursts\n- Remember more with less rereading"],
        ['Getting started', 'Plan your week', 10, "Start by listing **fixed commitments**: classes, work, family time.\n\nThen place study blocks of 25 to 45 minutes in the gaps. Short, regular blocks beat one long session the night before."],
        ['Remembering more', 'Active recall', 12, "Active recall means testing yourself instead of rereading.\n\n1. Close your notes\n2. Write down everything you remember\n3. Check what you missed\n\nThe effort of retrieving an answer is what strengthens memory."],
        ['Remembering more', 'Spaced repetition', 12, "Reviewing material over increasing gaps (1 day, 3 days, 1 week) helps it stay in memory far better than cramming."],
    ],
    "Build a realistic weekly study plan\nUse active recall to test yourself\nSpace your reviews so you remember longer"
);
$aid = db()->insert('assessments', ['course_id' => $study, 'title' => 'Study skills check', 'instructions' => 'Answer all questions. You need 60% to pass.', 'passing_score' => 60, 'max_attempts' => 3, 'status' => 'published', 'created_at' => $now, 'updated_at' => $now]);
$assess = new AssessmentService();
$assess->saveQuestion($aid, null, ['question_type' => 'single_choice', 'question_text' => 'Which method strengthens memory most?', 'options_text' => "Rereading notes\n*Testing yourself from memory\nHighlighting everything", 'points' => 2, 'explanation' => 'Retrieving information is more effective than passively rereading it.', 'tf_answer' => null]);
$assess->saveQuestion($aid, null, ['question_type' => 'true_false', 'question_text' => 'Short regular study blocks can beat one long session.', 'options_text' => '', 'points' => 1, 'explanation' => 'Spacing helps you remember.', 'tf_answer' => 'true']);
$lid = db()->insert('lessons', ['section_id' => db()->value('SELECT id FROM course_sections WHERE course_id = ? ORDER BY position DESC LIMIT 1', [$study]), 'title' => 'Check your understanding', 'slug' => 'check-your-understanding', 'content_type' => 'assessment', 'assessment_id' => $aid, 'duration_minutes' => 5, 'position' => 9, 'status' => 'published', 'created_at' => $now, 'updated_at' => $now]);
db()->run('UPDATE assessments SET lesson_id = ? WHERE id = ?', [$lid, $aid]);

$addCourse('Introduction to Web Design', 'Build your first responsive web page with HTML and CSS.', "Learn the building blocks of the web by making a real page.\n\nThis course is delivered in the app with short lessons and practice tasks.", 'app', 'Technology', 'beginner', 60000, [
    ['Basics', 'How web pages work', 8, 'A web page is a document your browser downloads and displays.'],
    ['Basics', 'Your first HTML page', 15, 'HTML describes the **structure** of a page using tags such as headings, paragraphs and links.'],
    ['Styling', 'Adding colour with CSS', 15, 'CSS controls how elements look: colour, spacing and layout.'],
], "Write a simple HTML page\nStyle it with CSS\nMake it work on a phone");

$live = $addCourse('Public Speaking Workshop', 'Speak with confidence in live online sessions with feedback.', "Four live sessions covering structure, delivery and handling questions.\n\nYou will practise in small groups and get personal feedback.", 'live_online', 'Communication', 'all', 90000);
db()->insert('live_sessions', ['course_id' => $live, 'title' => 'Session 1: Structure your message', 'platform' => 'google_meet', 'meeting_url' => 'https://meet.google.com/abc-defg-hij', 'starts_at' => gmdate('Y-m-d H:i:s', strtotime('+5 days 10:00')), 'ends_at' => gmdate('Y-m-d H:i:s', strtotime('+5 days 11:30')), 'timezone' => 'Africa/Kampala', 'capacity' => 25, 'status' => 'scheduled', 'created_at' => $now, 'updated_at' => $now]);

$inperson = $addCourse('Hands-on Bookkeeping', 'Learn practical bookkeeping at a classroom in Kampala.', "A weekend classroom course for small business owners.\n\nBring a laptop or a notebook.", 'physical', 'Business', 'beginner', 150000);
db()->insert('live_sessions', ['course_id' => $inperson, 'title' => 'Weekend class', 'platform' => 'physical', 'venue_name' => 'Training Room 2', 'venue_address' => 'Kampala Road, Kampala', 'starts_at' => gmdate('Y-m-d H:i:s', strtotime('+9 days 09:00')), 'ends_at' => gmdate('Y-m-d H:i:s', strtotime('+9 days 13:00')), 'timezone' => 'Africa/Kampala', 'capacity' => 12, 'status' => 'scheduled', 'created_at' => $now, 'updated_at' => $now]);

$pdf = sys_get_temp_dir() . '/ssp-demo-guide.pdf';
$text = "BT /F1 18 Tf 50 740 Td (Exam Revision Guide - sample) Tj ET";
$objs = ["<< /Type /Catalog /Pages 2 0 R >>", "<< /Type /Pages /Kids [3 0 R] /Count 1 >>", "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>", "<< /Length " . strlen($text) . " >>\nstream\n{$text}\nendstream", "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>"];
$out = "%PDF-1.4\n";
$offsets = [];
foreach ($objs as $i => $o) {
    $offsets[] = strlen($out);
    $out .= ($i + 1) . " 0 obj\n{$o}\nendobj\n";
}
$xref = strlen($out);
$out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
foreach ($offsets as $off) {
    $out .= sprintf("%010d 00000 n \n", $off);
}
$out .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
file_put_contents($pdf, $out);
$media = (new MediaService())->storeFromPath($pdf, 'exam-revision-guide.pdf', 'private', null);
$d = db()->insert('products', ['public_id' => Str::publicId(), 'name' => 'Exam Revision Guide', 'slug' => 'exam-revision-guide', 'short_description' => 'A concise guide to planning your revision. Read online or download.', 'description' => "Short, practical revision advice.\n\n- Build a timetable\n- Practise past questions\n- Look after your sleep", 'category' => 'Study guides', 'product_type' => 'digital', 'status' => 'published', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
$products->savePrice($d, 'read', 5000, 'UGX');
$products->savePrice($d, 'download', 12000, 'UGX');
db()->insert('product_files', ['product_id' => $d, 'media_file_id' => $media['id'], 'access_type' => 'both', 'created_at' => $now]);
$p = db()->insert('products', ['public_id' => Str::publicId(), 'name' => 'Study Planner Notebook', 'slug' => 'study-planner-notebook', 'short_description' => 'A printed weekly planner with space for goals and reviews.', 'description' => 'A5 notebook with 52 weekly planning spreads.', 'category' => 'Stationery', 'product_type' => 'physical', 'delivery_fee_minor' => 5000, 'status' => 'published', 'published_at' => $now, 'created_at' => $now, 'updated_at' => $now]);
$products->savePrice($p, 'standard', 25000, 'UGX');
(new InventoryService())->adjust($p, 20, 3, 'Opening stock');
@unlink($pdf);

echo "Demo content loaded: 4 courses, 1 assessment, 2 products and 2 sessions.\n";
