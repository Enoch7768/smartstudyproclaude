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
                if (in_array($slug, ['privacy', 'terms'], true)) {
                    self::refreshUnmodifiedLegalPage((int) $existingId, $slug, $def, $pages);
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
        return $created;
    }

    private static function refreshUnmodifiedLegalPage(int $pageId, string $slug, array $definition, PageService $pages): void
    {
        $page = db()->one(
            'SELECT p.*, (SELECT COUNT(*) FROM page_revisions r WHERE r.page_id = p.id) AS revision_count FROM pages p WHERE p.id = ?',
            [$pageId]
        );
        if (!$page || (int) $page['is_system'] === 1 || $page['status'] !== 'published'
            || (int) $page['revision_count'] !== 1) {
            return;
        }
        $snapshot = db()->one('SELECT content_snapshot_json FROM page_revisions WHERE id = ?', [(int) $page['published_revision_id']]);
        $content = $snapshot ? json_decode((string) $snapshot['content_snapshot_json'], true) : null;
        $blocks = is_array($content) ? ($content['blocks'] ?? []) : [];
        $draftRows = db()->all('SELECT block_type, content_json FROM page_blocks WHERE page_id = ? ORDER BY position, id', [$pageId]);
        if (!is_array($blocks) || count($blocks) !== 1 || ($blocks[0]['type'] ?? '') !== 'text'
            || count($draftRows) !== 1 || $draftRows[0]['block_type'] !== 'text'
            || (json_decode((string) $draftRows[0]['content_json'], true) ?: []) != ($blocks[0]['content'] ?? [])) {
            return;
        }
        $body = (string) ($blocks[0]['content']['body'] ?? '');
        $starter = $slug === 'privacy'
            ? str_starts_with($body, 'This policy explains how SmartStudyPro uses information when you use the AI learning companion.')
            : str_starts_with($body, 'These are starter terms and must be reviewed by a qualified professional before you rely on them.');
        if (!$starter) {
            return;
        }
        $pages->replaceBlocks($pageId, $definition['blocks']);
        $pages->updateMeta($pageId, ['seo_description' => $definition['description']]);
        $pages->publish($pageId, null);
    }

    private static function migrateMainNavigation(): bool
    {
        $navigation = SettingsService::get('nav_main', []);
        if (!is_array($navigation) || !$navigation) {
            return false;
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
            'privacy' => ['title' => 'Privacy policy', 'type' => 'legal', 'description' => 'How SmartStudyPro collects, uses, shares and protects personal information.', 'blocks' => [
                ['text', ['heading' => 'Privacy policy', 'body' => "Last reviewed: 10 December 2026. This policy describes the SmartStudyPro application and the information it processes. The registered legal entity, registered address, privacy contact and applicable registration details must be completed by the operator before public release; this draft is not a substitute for legal review.\n\n## Information we process\nDepending on how you use the service, we may process account and identity information (name, email, phone number, login and verification status); profile and preference information; course enrolments, lesson progress, assessments and certificates; academic-support requests, messages and attachments; product selections, orders, invoices or payment references; support and contact messages; AI conversation messages and any learning memories you choose to save; and technical information such as IP-derived security signals, browser/session identifiers, request logs and error records. Payment card and mobile-money credentials are handled by the payment provider; SmartStudyPro does not intentionally store full card numbers or payment passwords.\n\n## Why we use information\nWe use information to create and secure accounts, verify email addresses, provide courses and educational products, track learning progress, assess work, issue and verify certificates, respond to academic-support requests, process orders and payments, provide customer support, prevent abuse and fraud, maintain backups, troubleshoot errors and meet applicable legal obligations. Optional AI personalization and saved learning memories are controlled separately in your AI privacy settings.\n\n## AI companion\nWhen you use the AI companion, your message and relevant conversation context may be sent to the configured AI provider (currently Groq when enabled) to generate a response. Depending on your settings and the question, relevant course or lesson excerpts, limited learning progress and memories you explicitly save may also be included. Personalization and saved-memory features are optional and can be turned off. The AI provider processes information under its own terms and privacy commitments; its retention, processing location and permitted use must be checked against the provider account and contract used by SmartStudyPro. Do not submit passwords, payment credentials or highly sensitive information to the AI companion. AI output can be inaccurate and is not professional advice.\n\n## Service providers and sharing\nInformation may be processed by hosting and infrastructure providers, transactional email providers, the AI provider, Google when you choose Google sign-in, Zoom or Google Meet when a course uses those services, and PayPal or DPO when you choose those payment methods. We share only information needed for the relevant service, subject to the configuration and agreements with each provider. Providers may process information in countries outside your own. The operator must publish the actual provider legal names, processing locations, transfer safeguards and applicable contracts before production release; do not assume all providers use the same region or retention period. We do not sell personal information. We may disclose information where required by law or to protect users, the service and legal rights.\n\n## Cookies and browser storage\nThe core application uses a first-party session cookie to keep account sessions secure and browser local storage to remember the display theme you select. The current core application does not load analytics pixels, advertising cookies or session-replay scripts. External sign-in and payment providers may use their own browser technologies when you interact with their services. See the cookie and browser storage page for details.\n\n## Retention and security\nWe retain information for as long as needed to provide the service, maintain learning and transaction records, resolve disputes, protect the platform and meet legal obligations. Exact retention periods depend on the record type and applicable law; the operator must approve and publish a record-by-record retention schedule before production release. We use access controls, password hashing, session protections, encrypted transport where configured, restricted file storage, logging and backups. No internet service can guarantee absolute security.\n\n## Your privacy choices and rights\nDepending on the law that applies to you, you may have rights to request access, correction, deletion, restriction, objection, portability or withdrawal of consent. You can manage optional AI personalization and saved memories in the AI companion. For other requests, use the Contact page and identify the account email and the request you wish to make. We may need to verify your identity before acting and may retain records where lawfully required. You may also complain to the relevant data protection authority in your jurisdiction.\n\n## Children and young people\nThe operator must set and publish the minimum account age and any parental or guardian authorization process for the countries in which the service is offered before public release. If you believe a child has provided personal information inappropriately, contact SmartStudyPro so the request can be reviewed.\n\n## International transfers and changes\nBecause service providers may operate in multiple countries, information may be transferred internationally, including cross-border transfers. The operator must confirm actual destinations and safeguards for each configured provider. We may update this notice when the service or applicable requirements change; the version and review date will be updated when material changes are made.\n\n## Contact and legal information\nBefore production release, replace this section with the full registered legal entity name, registered address, privacy contact email, any appointed Data Protection Officer contact and applicable regulator/registration information. Until those details and the actual processing inventory have been verified, this notice must be treated as a release draft rather than a statement of completed legal compliance."]],
            ]],
            'terms' => ['title' => 'Terms and conditions', 'type' => 'legal', 'description' => 'The terms governing use of SmartStudyPro and its courses and products.', 'blocks' => [
                ['text', ['heading' => 'Terms and conditions', 'body' => "Last reviewed: 10 December 2026. These terms describe the general rules for using SmartStudyPro. They require review and completion by qualified counsel for the countries where the service is offered. The operator must add its registered legal identity, address, governing law, dispute process and legally required consumer disclosures before public release.\n\n## Accounts and security\nProvide accurate account information, keep your password and verification links private, and tell us if you believe your account has been accessed without permission. You are responsible for activity on your account where permitted by law. We may suspend access when necessary to protect users, investigate abuse or comply with law, while following applicable consumer and due-process requirements.\n\n## Educational services and academic integrity\nSmartStudyPro provides academic support, learning programmes and educational products. You must use support responsibly and comply with your institution's academic-integrity rules. Support is intended to help you understand and develop your own work; it must not be used to misrepresent another person's work as your own, evade assessment rules or facilitate cheating. Course availability, format, prerequisites, schedules and included services are described on the relevant listing.\n\n## AI features\nAI-generated responses may be incomplete, inaccurate or unsuitable for a particular purpose. Review outputs before relying on them. AI features are learning aids, not professional, medical, legal or financial advice and not a substitute for your own judgment or educator instructions. Optional personalization and saved-memory controls are described in the Privacy Policy.\n\n## Orders, pricing and payments\nThe price, currency, access type and any delivery charge are shown before an order is placed. Payment is processed through the provider selected at checkout. An order is not treated as paid until the payment provider confirms it and SmartStudyPro records the confirmation. Do not send card or payment credentials to SmartStudyPro support.\n\n## Digital products and courses\nDigital access is supplied for the account and access type purchased. Where permitted by law, access may begin after payment confirmation. Nothing in these terms removes mandatory consumer rights, including any applicable digital-content cancellation, conformity or refund rights. Any legally required consent or acknowledgement concerning immediate digital delivery must be collected separately at checkout before access begins.\n\n## Reimbursements, cancellations and physical delivery\nEligibility, process, time limits and method for cancellations, refunds, reimbursements, course changes and physical-product returns must be shown in the applicable purchase policy and checkout before payment. Any reimbursement or refund is handled according to that policy and mandatory local consumer law. A support decision alone does not mean a payment provider has transferred money. Delivery estimates and shipping restrictions are shown where physical products are offered.\n\n## Intellectual property and permitted use\nSmartStudyPro and its licensors retain rights in platform software, branding and supplied course or product content. You receive a limited, personal, non-transferable right to use purchased or enrolled content for the purpose and duration stated in the listing. Do not copy, resell, publicly redistribute, scrape, reverse engineer or interfere with the service except where law expressly permits.\n\n## Availability and changes\nWe may update features, content and these terms. Material changes will be communicated where required. We will take reasonable steps to maintain availability but cannot promise uninterrupted access during maintenance, provider outages or events beyond reasonable control. Mandatory consumer rights remain unaffected.\n\n## Contact and legal completion\nUse the Contact page for service questions and complaints. Before production release, the operator must publish the registered legal entity, address, privacy contact, governing law, complaint escalation route, complete cancellation/refund/reimbursement policy and any required jurisdiction-specific consumer terms. These terms are a release draft until those items have been verified by qualified counsel."]],
            ]],

        ];
    }
}
