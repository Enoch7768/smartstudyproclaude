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
                ['hero', ['eyebrow' => 'Learning that fits your week', 'heading' => 'Study smarter. Learn your way.', 'subheading' => 'Take courses in the app, join live classes online, or learn in person. Pick up books and study guides to go with them.', 'primary_label' => 'Explore courses', 'primary_url' => '/courses', 'secondary_label' => 'Browse study resources', 'secondary_url' => '/products', 'image' => '', 'image_alt' => '']],
                ['formats', ['heading' => 'Four ways to learn', 'intro' => 'Every course tells you up front how it is delivered, so there are no surprises.', 'items' => [
                    ['title' => 'Self-paced', 'text' => 'Work through lessons in the app whenever suits you. Your progress is saved.'],
                    ['title' => 'Live online', 'text' => 'Join scheduled sessions with your teacher from wherever you are.'],
                    ['title' => 'In person', 'text' => 'Attend classes at a physical venue with the details shared up front.'],
                    ['title' => 'Hybrid', 'text' => 'A mix of app lessons and live or in-person sessions in one course.'],
                ]]],
                ['courses', ['heading' => 'Newest courses', 'intro' => 'Fresh from the catalogue.', 'count' => 3, 'category' => '']],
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
            'about' => ['title' => 'About us', 'type' => 'page', 'description' => 'Who we are and how SmartStudyPro works.', 'blocks' => [
                ['text', ['heading' => 'Our mission', 'body' => "SmartStudyPro helps students learn in the format that suits them, whether that is self-paced lessons, live online classes, in-person teaching or a mix.\n\nWe combine courses, assessments, certificates and study resources in one place, so your learning, purchases and progress stay together.\n\nEdit this page from the admin area to tell your own story."]],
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
            'contact' => ['title' => 'Contact us', 'type' => 'page', 'description' => 'Get in touch with the SmartStudyPro team.', 'blocks' => [
                ['contact', ['heading' => 'Send us a message', 'intro' => 'Questions about a course, an order or your account? We are happy to help.']],
            ]],
            'privacy' => ['title' => 'Privacy policy', 'type' => 'legal', 'description' => 'How we handle your personal information.', 'blocks' => [
                ['text', ['heading' => 'Privacy policy', 'body' => "This is a starter policy and must be reviewed by a qualified professional before you rely on it.\n\n## What we collect\nAccount details you provide (name, email, phone), your learning activity, orders and delivery details for physical items.\n\n## How we use it\nTo run your account, deliver what you buy, show your progress, issue certificates, and keep the service secure.\n\n## Payments\nCard and mobile-money details are handled by our payment providers. We do not store card numbers.\n\n## Your choices\nYou can update your account details from your dashboard and contact us to ask about your data."]],
            ]],
            'terms' => ['title' => 'Terms and conditions', 'type' => 'legal', 'description' => 'The terms for using SmartStudyPro.', 'blocks' => [
                ['text', ['heading' => 'Terms and conditions', 'body' => "These are starter terms and must be reviewed by a qualified professional before you rely on them.\n\n## Using the service\nKeep your sign-in details private and use the platform lawfully.\n\n## Purchases\nPrices are shown at checkout. Access to courses and digital products starts once payment is confirmed.\n\n## Reimbursements\nOnline learning activities may be eligible for reimbursement at our discretion in line with the policy shown at purchase. Physical products follow separate delivery and return rules.\n\n## Content\nCourse materials are for your personal learning and may not be redistributed."]],
            ]],
        ];
    }
}
