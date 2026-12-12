<?php

declare(strict_types=1);

T::group('Release readiness: privacy, cookie transparency, motion, performance and SEO');
T::fresh();

$cookiePage = (new Client())->get('/cookies');
T::eq($cookiePage->status, 200, 'cookie and browser storage notice is publicly reachable');
T::contains($cookiePage->body, 'ssp_session', 'cookie notice identifies the essential session cookie');
T::contains($cookiePage->body, 'ssp-theme', 'cookie notice identifies the theme preference storage');
T::contains($cookiePage->body, 'does not include first-party analytics', 'cookie notice accurately describes the core app tracking posture');

$googleLogin = new Client();
$googleLogin->get('/auth/google');
T::eq($googleLogin->loc(), '/login', 'existing Google sign-in route remains available without registration consent');
$google = new Client();
$google->csrf();
$google->post('/auth/google/consent', []);
T::eq($google->loc(), '/register', 'Google account creation requires explicit policy acknowledgement');
T::ok(empty($google->store['google_policy_acceptance']), 'missing policy acknowledgement does not set the OAuth continuation flag');
$google->post('/auth/google/consent', ['terms' => '1']);
T::eq($google->loc(), '/auth/google', 'explicit policy acknowledgement may continue to Google');
T::eq($google->store['google_policy_acceptance'] ?? null, true, 'Google consent is held only in the server-side session for the OAuth round trip');
$google->get('/auth/google');
T::eq($google->loc(), '/login', 'unconfigured Google sign-in falls back to password login');
T::ok(empty($google->store['google_policy_acceptance']), 'one-time Google policy acknowledgement is cleared when OAuth is unavailable');

$claims = ['sub' => 'google-new-user-subject', 'email' => 'google-new@example.com', 'name' => 'Google New', 'email_authoritative' => true];
$blockedGoogleSignup = auth()->googleLogin($claims, false);
T::eq($blockedGoogleSignup['reason'] ?? '', 'policy_required', 'new Google account creation is blocked without explicit policy acknowledgement');
T::eq((int) db()->value('SELECT COUNT(*) FROM users WHERE email = ?', ['google-new@example.com']), 0, 'blocked Google sign-up creates no account');
$allowedGoogleSignup = auth()->googleLogin($claims, true);
T::eq($allowedGoogleSignup['ok'] ?? false, true, 'new Google account creation proceeds after policy acknowledgement');
T::eq((int) db()->value('SELECT COUNT(*) FROM user_policy_acceptances WHERE user_id = ?', [(int) $allowedGoogleSignup['user']['id']]), 2, 'Google account policy acknowledgement is persisted atomically with account creation');

$privacyPage = db()->one("SELECT * FROM pages WHERE slug = 'privacy'");
$privacyContent = $privacyPage ? (new App\Services\PageService())->publishedContent($privacyPage) : [];
$privacyBody = (string) ($privacyContent['blocks'][0]['content']['body'] ?? '');
T::contains($privacyBody, 'cross-border', 'privacy policy covers international transfers');
T::contains($privacyBody, 'Children and young people', 'privacy policy includes a children and young people section');
T::contains($privacyBody, 'retention schedule', 'privacy policy does not invent unverified retention periods');

$termsPage = db()->one("SELECT * FROM pages WHERE slug = 'terms'");
$termsContent = $termsPage ? (new App\Services\PageService())->publishedContent($termsPage) : [];
$termsBody = (string) ($termsContent['blocks'][0]['content']['body'] ?? '');
T::contains($termsBody, 'consumer rights', 'terms preserve mandatory consumer rights');
T::contains($termsBody, 'academic-integrity', 'terms explain academic integrity');
T::contains($termsBody, 'cancellation/refund/reimbursement policy', 'terms require clear purchase policy disclosure');

$pagesService = new App\Services\PageService();
$seededPrivacyId = (int) db()->value("SELECT id FROM pages WHERE slug = 'privacy'");
$pagesService->delete($seededPrivacyId);
$legacyPrivacyId = $pagesService->create('Privacy policy', 'privacy', 'legal');
$pagesService->addBlock($legacyPrivacyId, 'text', [
    'heading' => 'Privacy policy',
    'body' => 'This policy explains how SmartStudyPro uses information when you use the AI learning companion. This is the untouched starter notice.',
]);
$pagesService->publish($legacyPrivacyId, null);
Database\Seeds\BaseSeeder::run();
$upgradedPrivacy = $pagesService->publishedContent($pagesService->findPublished('privacy'));
$upgradedBody = (string) ($upgradedPrivacy['blocks'][0]['content']['body'] ?? '');
T::contains($upgradedBody, 'cross-border', 'provisioning safely refreshes untouched starter privacy content');
$pagesService->replaceBlocks($legacyPrivacyId, [['text', ['heading' => 'Privacy policy', 'body' => 'Custom legal text reviewed by the operator.']]]);
$pagesService->publish($legacyPrivacyId, null);
Database\Seeds\BaseSeeder::run();
$customPrivacy = $pagesService->publishedContent($pagesService->findPublished('privacy'));
T::eq($customPrivacy['blocks'][0]['content']['body'] ?? '', 'Custom legal text reviewed by the operator.', 'provisioning preserves edited legal pages');

$root = dirname(__DIR__, 2);
$head = (string) file_get_contents($root . '/resources/views/components/head.php');
$publicLayout = (string) file_get_contents($root . '/resources/views/layouts/public.php');
$fonts = (string) preg_replace('/\s+/', ' ', $head);
T::contains($fonts, 'family=Outfit', 'shared font request keeps the SmartStudyPro display family');
T::contains($fonts, 'family=Plus+Jakarta+Sans', 'shared font request keeps the SmartStudyPro body family');
T::lacks($fonts, 'family=Open+Sans', 'unused font family is removed from the shared request');
T::lacks($fonts, 'family=Poppins', 'unused font family is removed from the shared request');
T::lacks($fonts, 'family=Raleway', 'unused font family is removed from the shared request');
T::eq(substr_count($head, 'css/builder-render.css') + substr_count($publicLayout, 'css/builder-render.css'), 1, 'public builder stylesheet is loaded only once');
$motion = (string) file_get_contents($root . '/public/assets/js/page-motion.js');
$motionCss = (string) file_get_contents($root . '/public/assets/css/app.css');
T::contains($motion, 'IntersectionObserver', 'shared page motion uses IntersectionObserver across layouts');
T::contains($motion, 'prefers-reduced-motion: reduce', 'shared page motion respects reduced-motion settings');
T::contains($motionCss, 'prefers-reduced-motion: reduce', 'shared motion styles preserve content for reduced-motion users');
T::contains($motionCss, '.ssp-motion-visible', 'revealed page sections transition into their visible state');
$compression = (string) file_get_contents($root . '/public/.htaccess');
T::contains($compression, 'mod_deflate.c', 'Apache compression is enabled where supported');
$llmsResponse = (new Client())->get('/llms.txt');
T::eq($llmsResponse->status, 200, 'domain-aware AI discovery index is publicly reachable');
T::contains($llmsResponse->body, 'http://localhost:3000/sitemap.xml', 'AI discovery index uses the configured application URL');
T::lacks($llmsResponse->body, 'smartstudypro.com', 'AI discovery index does not invent a production domain');

foreach (['admin', 'student', 'learn', 'auth'] as $layout) {
    $layoutContent = (string) file_get_contents($root . '/resources/views/layouts/' . $layout . '.php');
    T::contains($layoutContent, "View::set('noindex', true)", $layout . ' layout prevents private content from being indexed');
}
