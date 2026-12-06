<?php

declare(strict_types=1);

namespace Database\Seeds;

use App\Services\PageService;
use App\Services\SettingsService;

final class BaseSeeder
{
    public static function run(): array
    {
        $created = [];
        foreach (SettingsService::DEFAULTS as $key => [$value]) {
            if (db()->value('SELECT 1 FROM site_settings WHERE setting_key = ?', [$key]) === null) {
                SettingsService::set($key, $value);
            }
        }
        $pages = new PageService();
        foreach (self::pages() as $slug => $def) {
            if (db()->value('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
                continue;
            }
            $id = $pages->create($def['title'], $slug, $def['type']);
            $pages->updateMeta($id, ['seo_description' => $def['description']]);
            foreach ($def['blocks'] as [$type, $content]) {
                $pages->addBlock($id, $type, $content);
            }
            $pages->publish($id, null);
            $created[] = $slug;
        }
        return $created;
    }

    private static function pages(): array
    {
        return [
            'home' => ['title' => 'Home', 'type' => 'home', 'description' => 'Courses you can take in the app, online with live teachers, or in person, plus study resources to go with them.', 'blocks' => [
                ['hero', ['eyebrow' => 'Study Made Simple, Success Made Sure', 'heading' => 'Learning Today, Leading Tomorrow', 'subheading' => 'Empowering students with innovative learning solutions, professional tutoring, and academic excellence in Uganda.', 'primary_label' => 'Start Learning Today', 'primary_url' => '/courses', 'secondary_label' => 'Discover SmartStudyPro', 'secondary_url' => '/about', 'image' => '', 'image_alt' => '']],
                ['about', ['eyebrow' => 'About SmartStudyPro', 'heading' => 'Empowering Education Through Smart & Flexible Learning', 'intro' => 'SmartStudyPro is a complete online educational platform engineered to simplify learning, resource access, and academic booking across Uganda.', 'items' => [
                    ['title' => 'Distraction-Free Platform', 'text' => 'Clean, intuitive layout structured specifically to keep students focused on academic success.'],
                    ['title' => 'Unified Learning Ecosystem', 'text' => 'Seamless access to course content, holiday guidance packages, and specialized ICT lessons.'],
                    ['title' => 'Reliable & Secured Infrastructure', 'text' => 'Built on modern, fast web standards to ensure student data safety and fast dynamic loading.'],
                ], 'button_label' => 'Read More About Us', 'button_url' => '/about', 'image' => '', 'image_alt' => 'A student learning on a laptop', 'image_side' => 'right']],
                ['courses', ['heading' => 'Explore Popular Courses', 'intro' => 'Explore structured learning programs designed to boost academic growth.', 'count' => 3, 'category' => '', 'section_background' => 'soft']],
                ['formats', ['heading' => 'Four ways to learn', 'intro' => 'Every course tells you up front how it is delivered, so there are no surprises.', 'items' => [
                    ['title' => 'Self-paced', 'text' => 'Work through lessons in the app whenever suits you. Your progress is saved.'],
                    ['title' => 'Live online', 'text' => 'Join scheduled sessions with your teacher from wherever you are.'],
                    ['title' => 'In person', 'text' => 'Attend classes at a physical venue with the details shared up front.'],
                    ['title' => 'Hybrid', 'text' => 'A mix of app lessons and live or in-person sessions in one course.'],
                ]]],
                ['features', ['heading' => 'Built around how students actually study', 'intro' => 'Everything stays in one account.', 'items' => [
                    ['title' => 'Pick up where you left off', 'text' => 'Resume exactly where you stopped, on any device.'],
                    ['title' => 'Check your understanding', 'text' => 'Short assessments are graded for you, with explanations.'],
                    ['title' => 'Earn a certificate', 'text' => 'Finish a course and get a certificate anyone can verify online.'],
                    ['title' => 'Ask the AI companion', 'text' => 'Get explanations grounded in the lessons you are enrolled in.'],
                    ['title' => 'Books and guides', 'text' => 'Read online, download, or get a printed copy delivered.'],
                    ['title' => 'Pay your way', 'text' => 'Secure checkout with the payment methods available for your currency.'],
                ]]],
                ['products', ['heading' => 'Study resources', 'intro' => 'Books and guides to support your courses.', 'count' => 3, 'kind' => 'any']],
                ['cta', ['heading' => 'Ready to begin?', 'text' => 'Create a free account and start with any free course today.', 'button_label' => 'Create your account', 'button_url' => '/register']],
            ]],
            'about' => ['title' => 'About SmartStudyPro', 'type' => 'page', 'description' => 'Study Made Simple, Success Made Sure', 'blocks' => [
                ['about', ['eyebrow' => 'Our Purpose & Vision', 'heading' => 'About Us', 'intro' => 'SmartStudyPro is dedicated to providing high-quality educational resources, personalized tutoring, and modern learning solutions across Uganda.', 'items' => [
                    ['title' => 'Expert & Dedicated Instructors', 'text' => 'Professional educators providing targeted guidance across multiple disciplines.'],
                    ['title' => 'Tailored Academic Packages', 'text' => 'Customized learning solutions built around individual student schedules and needs.'],
                    ['title' => 'Innovative STEM & ICT Guidance', 'text' => 'Hands-on assistance for modern science projects and digital computer literacy.'],
                ], 'button_label' => 'Browse Our Courses', 'button_url' => '/courses', 'image' => '', 'image_alt' => 'A student learning on a laptop', 'image_side' => 'right']],
                ['cta', ['heading' => 'See what is available', 'text' => 'Browse the catalogue and find your first course.', 'button_label' => 'Explore courses', 'button_url' => '/courses']],
            ]],
            'learning-formats' => ['title' => 'Learning formats', 'type' => 'page', 'description' => 'How self-paced, live online, in-person and hybrid courses work.', 'blocks' => [
                ['formats', ['heading' => 'Choose how you learn', 'intro' => 'Each course page shows its format clearly before you buy.', 'items' => [
                    ['title' => 'Self-paced (app)', 'text' => 'Lessons, quizzes and resources available any time. Your progress and bookmarks are saved.'],
                    ['title' => 'Live online', 'text' => 'Scheduled sessions on Zoom or Google Meet. Join links are shared after you enrol.'],
                    ['title' => 'In person', 'text' => 'Classes at a physical venue. The place and time are listed on the course page.'],
                    ['title' => 'Hybrid', 'text' => 'App lessons plus live or in-person sessions in the same course.'],
                ]]],
                ['text', ['heading' => 'Good to know', 'body' => "- Online courses can be eligible for reimbursement in line with our policy.\n- Physical products and in-person courses follow the terms shown at checkout.\n- You can always see your sessions and progress from your dashboard."]],
            ]],
            'faq' => ['title' => 'Frequently asked questions', 'type' => 'page', 'description' => 'Answers to common questions.', 'blocks' => [
                ['faq', ['heading' => 'Questions students ask', 'items' => [
                    ['question' => 'Do I need an account to browse?', 'answer' => 'No. You can browse courses and products freely. You need an account to check out and to learn.'],
                    ['question' => 'How do I access a course after paying?', 'answer' => 'Once your payment is confirmed, the course appears under My courses in your dashboard.'],
                    ['question' => 'How do digital products work?', 'answer' => 'Some can be read online in your library, and some can be downloaded. The product page shows which access options you can buy.'],
                    ['question' => 'How do I get my certificate?', 'answer' => 'Complete every lesson and pass any required assessments. Your certificate then appears under Certificates and can be verified online.'],
                    ['question' => 'What if a payment is pending?', 'answer' => 'Some providers take a moment to confirm. Your order updates automatically once the provider confirms the payment.'],
                ]]],
            ]],
            'contact' => ['title' => 'Get In Touch', 'type' => 'page', 'description' => 'Reach out to us for any inquiries, guidance, or educational support.', 'blocks' => [
                ['contact', ['heading' => 'Send Us A Message', 'intro' => '']],
            ]],
            'privacy' => ['title' => 'Privacy policy', 'type' => 'legal', 'description' => 'How we handle your personal information.', 'blocks' => [
                ['text', ['heading' => 'Privacy policy', 'body' => "This policy explains how SmartStudyPro uses information when you use the AI learning companion. It should be reviewed by a qualified privacy professional for the laws and requirements that apply to your organisation and users.\n\n## Information used by the AI companion\nWhen you send a message, SmartStudyPro sends that message and up to the eight most recent messages in the same conversation to its AI service provider (currently Groq) to generate a response. Depending on the question, SmartStudyPro may also send relevant excerpts from lessons in courses you are enrolled in and basic details of published course listings.\n\n## Optional learning personalization\nPersonalization is off unless you turn it on in the AI companion. If enabled, the AI may receive a limited summary of your enrolled courses and lesson progress. Saved AI memory is a separate optional setting. Only the short learning preferences, goals or current focus items you explicitly save are included when saved-memory use is enabled. SmartStudyPro does not automatically turn conversations into long-term memories.\n\n## Information not included as AI context\nSmartStudyPro does not intentionally include your password, authentication tokens, payment-card or mobile-money details, private messages with other users, or unrelated account records in AI prompts. Do not enter sensitive personal information into the AI chat or saved memories.\n\n## Conversations and saved memories\nAI conversations are stored in your SmartStudyPro account so you can view your conversation history. Saved learning memories are stored separately. You can turn off learning-progress personalization and saved-memory use, delete individual memories, or clear all saved memories from the AI companion. Turning a setting off stops that information from being included in future AI requests; it does not itself delete existing conversation history or saved memories. Account-data requests can be sent to the site team.\n\n## AI service provider\nYour message and the context described above are processed by our current AI provider, Groq, to generate replies. The provider's own privacy, security and data-retention terms also apply to its processing. Please consult the provider's current privacy information before using the AI companion. SmartStudyPro does not make a guarantee here about the provider's retention period or use of submitted data.\n\n## Payments and other platform services\nPayment details are handled by the payment providers. SmartStudyPro does not store card numbers. Other information is used to operate your account, provide courses and resources, record learning progress, fulfil orders and protect the service.\n\n## Your choices\nYou can use the AI companion with personalization and saved memory turned off. You can change these settings at any time from the AI companion. You can also contact SmartStudyPro through the Contact page with questions or requests about your personal information."]],
            ]],
            'terms' => ['title' => 'Terms and conditions', 'type' => 'legal', 'description' => 'The terms for using SmartStudyPro.', 'blocks' => [
                ['text', ['heading' => 'Terms and conditions', 'body' => "These are starter terms and must be reviewed by a qualified professional before you rely on them.\n\n## Using the service\nKeep your sign-in details private and use the platform lawfully.\n\n## Purchases\nPrices are shown at checkout. Access to courses and digital products starts once payment is confirmed.\n\n## Reimbursements\nOnline learning activities may be eligible for reimbursement at our discretion in line with the policy shown at purchase. Physical products follow separate delivery and return rules.\n\n## Content\nCourse materials are for your personal learning and may not be redistributed."]],
            ]],
        ];
    }
}
