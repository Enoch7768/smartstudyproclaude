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
        if (SettingsService::get('site_tagline') === 'Learn at your pace. Build real skills.') {
            SettingsService::set('site_tagline', 'Academic support. Practical learning. Student progress.');
        }
        if (self::migrateMainNavigation()) {
            $created[] = 'main navigation (updated)';
        }
        $pages = new PageService();
        foreach (self::pages() as $slug => $def) {
            $existingId = db()->value('SELECT id FROM pages WHERE slug = ?', [$slug]);
            if ($existingId !== null) {
                if ($slug === 'home' && self::refreshLegacyHome($pages, (int) $existingId)) {
                    $created[] = $slug . ' (refreshed)';
                }
                if ($slug === 'about' && self::refreshLegacyAbout($pages, (int) $existingId)) {
                    $created[] = $slug . ' (refreshed)';
                }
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
        if (self::removeDefaultFormatsPage($pages)) {
            $created[] = 'learning-formats (removed)';
        }
        return $created;
    }

    private static function migrateMainNavigation(): bool
    {
        $navigation = SettingsService::get('nav_main', []);
        if (!is_array($navigation) || !$navigation) {
            return false;
        }

        $labels = array_map(static fn ($item) => (string) ($item['label'] ?? ''), $navigation);
        $legacySections = array_intersect($labels, ['Academic Support', 'Science & Innovation', 'Resources']);
        if ($legacySections) {
            SettingsService::set('nav_main', [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'About', 'url' => '/about'],
                ['label' => 'Courses', 'url' => '/courses'],
                ['label' => 'Products', 'url' => '/products'],
                ['label' => 'Contact', 'url' => '/contact'],
            ]);
            return true;
        }

        $changed = false;
        foreach ($navigation as &$item) {
            if (($item['url'] ?? '') === '/about' && ($item['label'] ?? '') === 'About Us') {
                $item['label'] = 'About';
                $changed = true;
            }
        }
        unset($item);
        if ($changed) {
            SettingsService::set('nav_main', $navigation);
        }
        return $changed;
    }

    private static function removeDefaultFormatsPage(PageService $pages): bool
    {
        $page = db()->one("SELECT * FROM pages WHERE slug = 'learning-formats' AND page_type = 'page'");
        if (!$page) {
            return false;
        }
        $snapshot = $pages->publishedContent($page);
        $blocks = $snapshot['blocks'] ?? [];
        if (count($blocks) !== 2 || ($blocks[0]['type'] ?? '') !== 'formats' || ($blocks[0]['content']['heading'] ?? '') !== 'Choose how you learn' || ($blocks[1]['type'] ?? '') !== 'text' || ($blocks[1]['content']['heading'] ?? '') !== 'Good to know') {
            return false;
        }
        $draft = $pages->draftForRender((int) $page['id']);
        if (count($draft) < 2 || count($draft) > 3) {
            return false;
        }
        foreach ($blocks as $index => $publishedBlock) {
            $draftBlock = $draft[$index] ?? [];
            if (($draftBlock['type'] ?? '') !== ($publishedBlock['type'] ?? '') || ($draftBlock['content'] ?? []) != ($publishedBlock['content'] ?? [])) {
                return false;
            }
        }
        if (isset($draft[2]) && ($draft[2]['type'] ?? '') !== 'cta') {
            return false;
        }
        $pages->delete((int) $page['id']);
        return true;
    }

    private static function refreshLegacyAbout(PageService $pages, int $pageId): bool
    {
        $page = $pages->find($pageId);
        if (!$page || $page['status'] !== 'published' || empty($page['published_revision_id'])) {
            return false;
        }
        $published = $pages->publishedContent($page);
        $blocks = $published['blocks'] ?? [];
        $expected = [
            ['text', 'Our mission'],
            ['stats', 'Statistics'],
            ['cta', 'See what is available'],
        ];
        if (count($blocks) !== count($expected)) {
            return false;
        }
        foreach ($expected as $index => [$type, $heading]) {
            if (($blocks[$index]['type'] ?? '') !== $type || ($blocks[$index]['content']['heading'] ?? '') !== $heading) {
                return false;
            }
        }
        $draft = $pages->draftForRender($pageId);
        if (count($draft) !== count($expected)) {
            return false;
        }
        foreach ($expected as $index => [$type, $heading]) {
            if (($draft[$index]['type'] ?? '') !== $type || ($draft[$index]['content']['heading'] ?? '') !== $heading) {
                return false;
            }
        }

        $definition = self::pages()['about'];
        $pages->replaceBlocks($pageId, $definition['blocks']);
        $pages->updateMeta($pageId, [
            'title' => $definition['title'],
            'seo_description' => $definition['description'],
        ]);
        $pages->publish($pageId, null);
        return true;
    }

    private static function refreshLegacyHome(PageService $pages, int $pageId): bool
    {
        $page = $pages->find($pageId);
        if (!$page || $page['status'] !== 'published' || empty($page['published_revision_id'])) {
            return false;
        }

        $published = $pages->publishedContent($page);
        $publishedBlocks = $published['blocks'] ?? [];
        $draftBlocks = $pages->draftForRender($pageId);
        $expectedTypes = ['hero', 'features', 'testimonials', 'formats', 'courses', 'products', 'cta'];
        $expectedHeadings = [
            0 => 'Study smarter. Learn your way',
            1 => 'Built around how students actually study',
            3 => 'Four ways to learn',
            4 => 'Newest courses',
            5 => 'Study resources',
        ];

        if (count($publishedBlocks) !== count($expectedTypes) || count($draftBlocks) !== count($expectedTypes)) {
            return false;
        }

        foreach ($expectedTypes as $index => $type) {
            $publishedBlock = $publishedBlocks[$index] ?? [];
            $draftBlock = $draftBlocks[$index] ?? [];
            if (($publishedBlock['type'] ?? '') !== $type || ($draftBlock['type'] ?? '') !== $type) {
                return false;
            }
            if (($draftBlock['content'] ?? []) != ($publishedBlock['content'] ?? [])) {
                return false;
            }
            if (isset($expectedHeadings[$index]) && ($publishedBlock['content']['heading'] ?? '') !== $expectedHeadings[$index]) {
                return false;
            }
        }

        $changes = [
            0 => [
                'eyebrow' => 'ACADEMIC SUPPORT · PRACTICAL LEARNING',
                'heading' => 'Build understanding. Put ideas into action.',
                'subheading' => 'SmartStudyPro helps students make progress through guided academic support, practical learning programmes and educational products that strengthen understanding, confidence and useful skills.',
                'primary_label' => 'Explore Courses',
                'primary_url' => '/courses',
                'secondary_label' => 'About SmartStudyPro',
                'secondary_url' => '/about',
            ],
            1 => [
                'heading' => 'What students can work on',
                'intro' => 'Explore support for everyday academic work, exam preparation, practical projects and useful digital skills.',
            ],
            3 => [
                'heading' => 'Learning that fits the work',
                'intro' => 'Different subjects and goals call for different ways of learning. Each course explains how its sessions and materials are delivered before you enrol.',
            ],
            4 => [
                'heading' => 'Explore Courses',
                'intro' => 'Find guided programmes for academic growth, subject support, practical projects and skills development.',
            ],
            5 => [
                'heading' => 'Educational Products',
                'intro' => 'Explore books, study guides and other learning materials that support independent study and classroom learning.',
            ],
        ];

        $normalizeValues = static function (array $values) use (&$normalizeValues): array {
            foreach ($values as $key => $value) {
                if (is_int($value)) {
                    $values[$key] = (string) $value;
                } elseif (is_array($value)) {
                    $values[$key] = $normalizeValues($value);
                }
            }
            return $values;
        };

        $updates = [];
        foreach ($changes as $index => $fields) {
            $block = $draftBlocks[$index];
            if (!empty($block['reusable_id'])) {
                return false;
            }
            $merged = $normalizeValues(array_merge((array) ($block['content'] ?? []), $fields));
            [, $errors] = \App\Services\BlockRegistry::sanitize($block['type'], $merged);
            if ($errors) {
                return false;
            }
            $updates[] = [(int) $block['id'], $merged];
        }

        foreach ($updates as [$blockId, $content]) {
            $errors = $pages->updateBlock($pageId, $blockId, $content);
            if ($errors) {
                throw new \RuntimeException('The legacy homepage could not be updated safely.');
            }
        }

        $pages->publish($pageId, null);
        return true;
    }

    private static function pages(): array
    {
        return [
            'home' => ['title' => 'Home', 'type' => 'home', 'description' => 'SmartStudyPro helps students build understanding, strengthen skills and turn learning into practical progress through guided courses and educational products.', 'blocks' => [
                ['hero', ['eyebrow' => 'ACADEMIC SUPPORT · PRACTICAL LEARNING', 'heading' => 'Build understanding. Put ideas into action.', 'subheading' => 'SmartStudyPro helps students make progress through guided academic support, practical learning programmes and educational products that strengthen understanding, confidence and useful skills.', 'primary_label' => 'Explore Courses', 'primary_url' => '/courses', 'secondary_label' => 'About SmartStudyPro', 'secondary_url' => '/about', 'image' => '', 'image_alt' => '']],
                ['about', ['eyebrow' => 'ABOUT SMARTSTUDYPRO', 'heading' => 'Education support that starts with understanding', 'intro' => 'Schoolwork can be challenging, and learning does not always happen in one way. SmartStudyPro brings academic guidance, structured learning and practical activities together to help students work through difficult topics, build confidence and develop skills they can use beyond the classroom.', 'items' => [
                    ['title' => 'Understand the work', 'text' => 'Get clear explanations, guided practice and support that helps make difficult subjects easier to approach.'],
                    ['title' => 'Learn by doing', 'text' => 'Explore science, technology and project-based activities that connect classroom ideas with practical problem-solving.'],
                    ['title' => 'Build useful skills', 'text' => 'Develop academic, digital and practical skills through programmes designed around real learning goals.'],
                ], 'button_label' => 'About SmartStudyPro', 'button_url' => '/about', 'image' => '', 'image_alt' => 'A student working through a learning activity', 'image_side' => 'right']],
                ['courses', ['heading' => 'Explore Courses', 'intro' => 'Find guided programmes for academic growth, subject support, practical projects and skills development.', 'count' => 3, 'category' => '', 'section_background' => 'soft']],
                ['formats', ['heading' => 'Learning that fits the work', 'intro' => 'Different subjects and goals call for different ways of learning. Each course explains how its sessions and materials are delivered before you enrol.', 'items' => [
                    ['title' => 'Self-paced online', 'text' => 'Work through available lessons and activities in your own time, with your progress saved.'],
                    ['title' => 'Live online', 'text' => 'Take part in scheduled online sessions and ask questions as you work through a topic.'],
                    ['title' => 'In person', 'text' => 'Join face-to-face learning or practical activities where a programme offers an in-person option.'],
                    ['title' => 'Blended learning', 'text' => 'Combine independent study with scheduled online or in-person guidance when a course is designed that way.'],
                ]]],
                ['features', ['heading' => 'What you can work on', 'intro' => 'Our courses bring together different forms of academic and practical support. Availability and delivery details are shown on each programme.', 'items' => [
                    ['title' => 'Homework and assignments', 'text' => 'Work through questions, understand instructions and improve the way you approach academic tasks.'],
                    ['title' => 'Subject tutoring', 'text' => 'Strengthen understanding through focused explanations, examples and guided practice.'],
                    ['title' => 'Exam preparation', 'text' => 'Review important topics, practise questions and identify areas that need more attention.'],
                    ['title' => 'Science and STEM projects', 'text' => 'Explore project ideas, experiments and practical problem-solving with appropriate guidance.'],
                    ['title' => 'ICT and digital skills', 'text' => 'Build confidence using computers and digital tools through structured practical learning.'],
                    ['title' => 'Guided learning programmes', 'text' => 'Use planned learning activities and holiday programmes to keep building knowledge and skills.'],
                ]]],
                ['products', ['heading' => 'Educational Products', 'intro' => 'Explore books, study guides and other learning materials that support independent study and classroom learning.', 'count' => 3, 'kind' => 'any']],
                ['cta', ['heading' => 'Find the right next step', 'text' => 'Explore the courses and educational products currently available, or contact SmartStudyPro if you need help choosing where to begin.', 'button_label' => 'Browse Courses', 'button_url' => '/courses']],
            ]],
            'about' => ['title' => 'About SmartStudyPro', 'type' => 'page', 'description' => 'Learn about SmartStudyPro, an education and student-support company focused on understanding, practical learning and student development.', 'blocks' => [
                ['hero', ['eyebrow' => 'ABOUT SMARTSTUDYPRO', 'heading' => 'Helping students move from questions to understanding', 'subheading' => 'We bring academic guidance, practical learning and educational products together to support students as they learn, create and grow.']],
                ['about', ['eyebrow' => 'OUR PURPOSE', 'heading' => 'Education support for the work students do every day', 'intro' => 'SmartStudyPro is an education and student-support company focused on helping learners make sense of their studies and develop skills through guided learning. We recognise that students need more than access to information: they need clear explanations, thoughtful guidance, opportunities to practise and room to explore their own ideas.', 'items' => [
                    ['title' => 'Academic understanding', 'text' => 'We help learners approach difficult topics, homework and assignments with guidance that supports understanding rather than simply copying answers.'],
                    ['title' => 'Practical learning', 'text' => 'We encourage students to connect what they study with projects, experiments, technology and real problems they can investigate.'],
                    ['title' => 'Progress at different stages', 'text' => 'We aim to make useful learning support accessible to students with different goals, strengths and starting points.'],
                ], 'button_label' => 'Explore Courses', 'button_url' => '/courses', 'image' => '', 'image_alt' => 'Students learning and working together', 'image_side' => 'right']],
                ['text', ['heading' => 'Why SmartStudyPro exists', 'body' => 'Students can understand a topic in class and still need help when they meet a new question on their own. Others have ideas for a science project but are unsure how to plan, test or explain them. Some need more practice with a subject, while others want to build confidence with computers and digital tools.\n\nSmartStudyPro exists to respond to these everyday learning needs with guidance that is practical, respectful and focused on progress. Our role is to help students take the next step: clarify what they are learning, practise what they have understood and apply their knowledge with greater confidence.']],
                ['text', ['heading' => 'Our mission and vision', 'body' => 'Our mission is to support students as they build sound academic understanding, develop useful skills and explore ideas through guided and practical learning.\n\nOur vision is to contribute to a learning culture in which students feel able to ask questions, think independently, create, experiment and keep improving. We want learning to be more than completing a task; it should help students become more capable of tackling the next one.']],
                ['features', ['heading' => 'The principles behind our work', 'intro' => 'These principles guide how we think about learning support and the programmes we make available.', 'items' => [
                    ['title' => 'Understanding before answers', 'text' => 'We value explanations and guided thinking that help students understand how to approach a problem.'],
                    ['title' => 'Learning through practice', 'text' => 'Practice, feedback and reflection help turn new information into knowledge students can use.'],
                    ['title' => 'Curiosity and innovation', 'text' => 'Questions, experiments and original ideas deserve room to develop through careful exploration.'],
                    ['title' => 'Practical relevance', 'text' => 'We connect learning with useful skills, everyday situations and appropriate real-world applications.'],
                    ['title' => 'Respect for every learner', 'text' => 'Students should be supported with patience, clarity and encouragement as they progress.'],
                ]]],
                ['text', ['heading' => 'Who we aim to support', 'body' => 'SmartStudyPro is designed around the needs of students who want help understanding school subjects, completing academic work responsibly, preparing for assessments, exploring science and technology projects or developing practical digital skills. Parents and guardians looking for structured learning support can also use our courses and contact channels to understand what is available.\n\nThe programmes and products offered may vary over time. Each course and product page provides the current description, format, requirements and any applicable price or delivery details so that students and families can make informed choices.']],
                ['cta', ['heading' => 'Let’s make the next step clearer', 'text' => 'Explore the programmes and learning materials available through SmartStudyPro, or get in touch with a question about what may be suitable.', 'button_label' => 'Explore Courses', 'button_url' => '/courses']],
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
