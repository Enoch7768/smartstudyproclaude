<?php

T::group('Theme contrast: light, dark and admin controls');
$root = dirname(__DIR__, 2);
$app = (string) file_get_contents($root . '/public/assets/css/app.css');
$mentor = (string) file_get_contents($root . '/public/assets/css/mentor.css');
$brand = (string) file_get_contents($root . '/public/assets/css/brand.css');
$admin = (string) file_get_contents($root . '/public/assets/css/admin-workspace.css');
$operations = (string) file_get_contents($root . '/public/assets/css/admin-operations.css');
$states = (string) file_get_contents($root . '/public/assets/css/interface-states.css');
$builderRender = (string) file_get_contents($root . '/public/assets/css/builder-render.css');
$front = (string) file_get_contents($root . '/public/assets/css/ssp-front.css');
$designSystem = (string) file_get_contents($root . '/public/assets/css/design-system.css');
preg_match('/:root\\s*\\{([^}]*)\\}/', $app, $lightMatch);
preg_match('/:root\\[data-theme="dark"\\]\\s*\\{([^}]*)\\}/', $app, $darkMatch);
$light = $lightMatch[1] ?? '';
$dark = $darkMatch[1] ?? '';
$token = static function (string $block, string $name): string {
    preg_match('/--' . preg_quote($name, '/') . '\s*:\s*(#[0-9a-f]{3,6})/i', $block, $match);
    return strtolower($match[1] ?? '#000000');
};
$luminance = static function (string $hex): float {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    $channels = [];
    foreach ([0, 2, 4] as $offset) {
        $value = hexdec(substr($hex, $offset, 2)) / 255;
        $channels[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }
    return .2126 * $channels[0] + .7152 * $channels[1] + .0722 * $channels[2];
};
$contrast = static function (string $a, string $b) use ($luminance): float {
    $values = [$luminance($a), $luminance($b)];
    rsort($values);
    return ($values[0] + .05) / ($values[1] + .05);
};
T::ok($light !== '', 'authoritative light theme token block is present in app.css');
T::ok($dark !== '', 'authoritative dark theme token block is present in app.css');
T::ok(!preg_match('/:root(?:\\[data-theme="(?:light|dark)"\\])?\\s*\\{/', $mentor), 'mentor component stylesheet does not override global theme tokens');
T::ok(!preg_match('/(?:^|\\n)\\.ssp-public-site\\s*\\{[^}]*--[\\w-]+\\s*:/s', $mentor) && !preg_match('/(?:^|\\n):root\\[data-theme="dark"\\]\\s+\\.ssp-public-site\\s*\\{[^}]*--[\\w-]+\\s*:/s', $mentor), 'mentor component stylesheet leaves public-site theme tokens to ssp-front.css');
T::ok($contrast($token($light, 'ink'), $token($light, 'surface')) >= 4.5, 'light body text meets WCAG AA contrast');
T::ok($contrast($token($light, 'muted'), $token($light, 'surface')) >= 4.5, 'light secondary text meets WCAG AA contrast');
T::ok($contrast($token($light, 'accent-text'), $token($light, 'surface')) >= 4.5, 'light accent text meets WCAG AA contrast');
T::ok($contrast($token($light, 'on-primary'), $token($light, 'primary')) >= 4.5, 'light primary button text meets WCAG AA contrast');
T::ok($contrast($token($light, 'on-accent'), $token($light, 'accent')) >= 4.5, 'light accent button text meets WCAG AA contrast');
T::ok($contrast($token($light, 'focus'), $token($light, 'surface')) >= 3, 'light focus indicator meets non-text contrast');
T::ok($contrast($token($dark, 'ink'), $token($dark, 'surface')) >= 4.5, 'dark body text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'muted'), $token($dark, 'surface')) >= 4.5, 'dark secondary text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'accent-text'), $token($dark, 'surface')) >= 4.5, 'dark accent text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'on-primary'), $token($dark, 'primary')) >= 4.5, 'dark primary button text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'on-accent'), $token($dark, 'accent')) >= 4.5, 'dark accent button text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'focus'), $token($dark, 'surface')) >= 3, 'dark focus indicator meets non-text contrast');
T::ok($contrast($token($light, 'ink'), $token($light, 'surface-2')) >= 4.5, 'light authenticator QR details meet WCAG AA contrast');
T::ok($contrast($token($dark, 'ink'), $token($dark, 'surface-2')) >= 4.5, 'dark authenticator QR details meet WCAG AA contrast');
T::ok($contrast($token($light, 'muted'), $token($light, 'surface-2')) >= 4.5, 'light authenticator QR metadata meets WCAG AA contrast');
T::ok($contrast($token($dark, 'muted'), $token($dark, 'surface-2')) >= 4.5, 'dark authenticator QR metadata meets WCAG AA contrast');
$mfaCss = (string) file_get_contents($root . '/public/assets/css/app.css');
T::ok(str_contains($mfaCss, '.mfa-qr-panel') && str_contains($mfaCss, 'background:var(--surface-2);color:var(--ink)'), 'authenticator QR panel uses theme-aware surface and text colours');
T::ok(str_contains($mfaCss, '.mfa-qr-details span{color:var(--muted)'), 'authenticator QR metadata uses the accessible muted text token');

T::ok($contrast($token($light, 'ink'), $token($light, 'surface')) >= 4.5, 'light AI assistant messages meet WCAG AA text contrast');
T::ok($contrast($token($dark, 'ink'), $token($dark, 'surface')) >= 4.5, 'dark AI assistant messages meet WCAG AA text contrast');
T::ok($contrast($token($light, 'on-primary'), $token($light, 'primary')) >= 4.5, 'light AI student message bubbles meet WCAG AA text contrast');
T::ok($contrast($token($dark, 'on-primary'), $token($dark, 'primary')) >= 4.5, 'dark AI student message bubbles meet WCAG AA text contrast');
T::ok($contrast($token($light, 'primary'), $token($light, 'primary-soft')) >= 4.5, 'light AI suggested prompts meet WCAG AA text contrast');
T::ok($contrast($token($dark, 'primary'), $token($dark, 'primary-soft')) >= 4.5, 'dark AI suggested prompts meet WCAG AA text contrast');
$aiCss = (string) file_get_contents($root . '/public/assets/css/mentor.css');
$aiJs = (string) file_get_contents($root . '/public/assets/js/ai.js');
$aiView = (string) file_get_contents($root . '/resources/views/student/ai.php');
T::ok(str_contains($aiCss, '.ssp-ai-chat .msg.user') && str_contains($aiCss, 'color: var(--on-primary)'), 'AI student bubbles use the theme-aware foreground token');
T::ok(str_contains($aiCss, '.ssp-ai-chat .msg-content') && str_contains($aiCss, 'color: var(--ink)'), 'AI assistant messages use the theme-aware text token');
T::ok(str_contains($aiView, 'data-prompt=') && str_contains($aiView, 'ssp-ai-welcome'), 'AI welcome screen offers focused starter prompts');
T::ok(str_contains($aiJs, 'function renderMarkdown') && str_contains($aiJs, 'window.SSPMarkdown.render'), 'AI markdown rendering uses the shared safe Markdown renderer');
T::ok(str_contains($aiJs, "pending.setAttribute('role', 'status')") && str_contains($aiJs, "pending.setAttribute('role', 'alert')") && str_contains($aiJs, "form.setAttribute('aria-busy', 'false')"), 'AI chat announces pending and error states accessibly and clears busy state');
T::ok(str_contains($mentor, 'min-height: min(520px, 58vh)') && str_contains($mentor, '.ssp-ai-chat .chat-form textarea { min-width: 0; flex: 1 1 0; }'), 'AI chat remains usable on short mobile screens without input overflow');

T::ok((bool) preg_match('/\.btn-primary\{[^}]*color:\s*var\(--on-primary\)/', $admin), 'admin primary buttons use the theme-aware foreground token');
T::ok(str_contains($brand, '.ssp-admin-content .btn-primary{background:var(--primary);border-color:var(--primary);color:var(--on-primary)}'), 'admin dashboard primary buttons use the accessible theme foreground');
T::ok(str_contains($brand, '.ssp-learn-side{background:var(--surface);border-right:1px solid var(--line)}') && str_contains($brand, 'color:var(--muted);font-size:.82rem;line-height:1.45'), 'lesson navigation uses theme-aware surfaces and readable secondary text');
T::ok(str_contains($brand, 'color:var(--on-accent)') && str_contains($brand, 'color:var(--on-primary)'), 'student learning controls use theme-aware button foregrounds');
T::ok(str_contains($brand, 'background:var(--success)') && str_contains($brand, 'border-left:3px solid var(--warning)'), 'admin status and warning surfaces use semantic status tokens');
$uploadCss = (string) file_get_contents($root . '/public/assets/css/upload-manager.css');
T::ok(str_contains($uploadCss, 'background:var(--admin-accent,var(--primary));color:var(--on-primary)'), 'Drive picker active tabs use a theme-aware foreground');
T::ok(str_contains($brand, '.ssp-cms-stats{padding:clamp(2rem,5vw,4rem) 0;background:var(--surface-2)}'), 'CMS statistic surfaces follow the active theme');
T::ok($contrast($token($light, 'on-danger'), $token($light, 'danger')) >= 4.5, 'light danger button text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'on-danger'), $token($dark, 'danger')) >= 4.5, 'dark danger button text meets WCAG AA contrast');
T::ok($contrast($token($light, 'warning'), $token($light, 'warning-soft')) >= 4.5, 'light warning text meets WCAG AA contrast');
T::ok($contrast($token($dark, 'warning'), $token($dark, 'warning-soft')) >= 4.5, 'dark warning text meets WCAG AA contrast');
T::ok(str_contains($brand, ':focus-visible{ outline:3px solid var(--focus)'), 'global keyboard focus uses the accessible focus token');
T::ok(str_contains($brand, '.ssp-admin-content :focus-visible{outline:2px solid var(--focus)'), 'admin keyboard focus uses the accessible focus token');
T::ok(str_contains($states, 'outline:2px solid var(--focus)'), 'role-specific focus states use the accessible focus token');
T::ok(str_contains($admin, 'summary:focus-visible{outline:2px solid var(--focus)'), 'page-builder disclosure controls use the accessible focus token');
T::ok(str_contains($brand, 'border-color:var(--focus)'), 'authentication form focus borders use the accessible focus token');
T::ok(str_contains($mentor, 'border-color: var(--focus)'), 'shared form focus borders use the accessible focus token');

T::ok(str_contains($operations, 'color: var(--ink);') && str_contains($operations, 'background-color: var(--bg);'), 'admin workspace text and canvas use semantic theme tokens');
T::ok(str_contains($operations, 'background-color: var(--surface);') && str_contains($operations, 'border-color: var(--line-strong);'), 'admin panels remain distinct from the page canvas in both themes');
T::ok(str_contains($operations, 'opacity: 1;'), 'admin helper text does not lose contrast through opacity');
T::ok($contrast($token($light, 'muted'), $token($light, 'surface-2')) >= 4.5, 'light admin helper text meets WCAG AA on the admin paper surface');
T::ok($contrast($token($dark, 'muted'), $token($dark, 'surface-2')) >= 4.5, 'dark admin helper text meets WCAG AA on the admin paper surface');
T::ok(str_contains($states, 'max-height: min(70vh, 32rem)'), 'notification rail is constrained to a compact viewport-safe area');

T::ok(str_contains($builderRender, 'color:var(--on-primary,#fff)'), 'CMS-rendered form actions use the generated high-contrast theme foreground');
T::ok(str_contains($builderRender, 'background:var(--ssp-builder-color-surface,#fff);color:var(--ssp-builder-color-text,#20212a)'), 'CMS-rendered form controls use the configured theme surface and text colours');
T::ok(str_contains($builderRender, 'a:focus-visible') && str_contains($builderRender, 'button:focus-visible') && str_contains($builderRender, 'outline-offset:3px'), 'CMS-rendered links and controls expose a visible keyboard focus indicator');
T::ok(str_contains($builderRender, 'min-height:44px;color:inherit;text-decoration:none'), 'CMS-rendered navigation links retain a comfortable touch target');

T::ok(str_contains($front, 'body.ssp-public-site .btn-primary { background: var(--ssp-orange-btn); border-color: var(--ssp-orange-btn); color: var(--on-accent);') && str_contains($front, 'body.ssp-public-site .ssp-header { background: var(--surface);'), 'public primary actions and header surfaces use shared theme foreground and surface tokens');
T::ok(str_contains($front, 'color: var(--primary); background: none;') && str_contains($front, 'color: var(--accent-text); background: none;'), 'public navigation uses semantic primary and accent text tokens in both themes');
T::ok(str_contains($states, 'min-width:44px;min-height:44px') && str_contains($states, '.ssp-form-error-summary a:focus-visible'), 'notification dismissal and form-error links have accessible touch and keyboard states');
T::ok(str_contains($states, '.ssp-form-error-summary a{color:var(--accent-text)'), 'form-error links use the contrast-safe accent text token');

T::ok(str_contains($app, 'dialog[open] { max-height: min(85dvh, 720px); overflow: auto;') && str_contains($app, 'dialog :focus-visible { outline: 2px solid var(--focus)'), 'native dialogs remain scrollable on short screens and show keyboard focus');
T::ok(str_contains($app, '@media (max-width: 600px) { dialog { width: calc(100% - 2rem);') && str_contains($app, '@media (prefers-reduced-motion: reduce) { dialog *, .toast'), 'native dialogs adapt to narrow screens and respect reduced-motion preferences');
T::ok(str_contains($app, '.table-wrap { overflow-x: auto;') && str_contains($app, '.table tbody tr:hover'), 'shared data tables retain horizontal overflow and theme-aware row hover');
T::ok(str_contains($app, '.empty { text-align: center;') && str_contains($app, 'background: var(--surface);'), 'shared empty states retain a theme-aware surface');

T::ok(!str_contains((string) file_get_contents($root . '/resources/views/components/site-footer.php'), 'ssp-legal-access'), 'public footer renders legal links in one canonical location only');
T::ok(str_contains((string) file_get_contents($root . '/resources/views/public/page.php'), 'ssp-about-page') && str_contains((string) file_get_contents($root . '/resources/views/public/page.php'), "\$displayBlocks = array_values(array_filter(\$blocks") && str_contains($front, '.ssp-about-heading'), 'About page renders a normal heading and excludes its CMS hero without changing the homepage');
T::ok(str_contains((string) file_get_contents($root . '/public/assets/js/page-motion.js'), "'/about': ['about'") && str_contains($front, 'prefers-reduced-motion: no-preference') && str_contains($front, 'ssp-about-intro'), 'public page motion includes About reveals and a reduced-motion-safe introduction');


$loginView = (string) file_get_contents($root . '/resources/views/auth/login.php');
$frontBrand = (string) file_get_contents($root . '/public/assets/css/brand.css');
$motionScript = (string) file_get_contents($root . '/public/assets/js/page-motion.js');
T::ok(str_contains($loginView, '<svg class="ssp-google-mark"') && str_contains($loginView, 'fill="#EA4335"') && str_contains($loginView, 'fill="#4285F4"') && !str_contains($loginView, 'ssp-google-mark" aria-hidden="true">G'), 'Google sign-in uses the four-colour inline Google SVG mark, not a text substitute');
T::ok(str_contains($loginView, 'class="ssp-auth-home-link" href="/"') && str_contains($frontBrand, '.ssp-auth-home-link:focus-visible'), 'login includes a visible, keyboard-accessible link back to the homepage');
T::ok(str_contains($frontBrand, '.ssp-catalogue-heading > .container') && str_contains($frontBrand, '.ssp-product-index-heading > .container') && str_contains($frontBrand, 'grid-template-rows: minmax(1.4rem,auto) auto minmax(3.2rem,auto)'), 'course and product catalogue headings share identical breadcrumb, title and intro alignment geometry');
T::ok(str_contains($frontBrand, '.ssp-catalogue-heading .breadcrumbs a') && str_contains($frontBrand, '.ssp-product-index-heading .breadcrumbs a') && str_contains($frontBrand, 'color: #ffd0a8'), 'course and product banner breadcrumbs retain high contrast against the navy masthead');
T::ok(str_contains($motionScript, "'/dashboard/ai': ['ai-companion'") && str_contains($motionScript, "'/admin/media': ['admin-media'") && str_contains($motionScript, "'/courses': ['courses'") && str_contains($motionScript, "'/products': ['products'"), 'public, student and admin routes receive distinct page motion identities');
T::ok(str_contains($app, '@keyframes ssp-enter-home') && str_contains($app, '@keyframes ssp-enter-ai') && str_contains($app, '@keyframes ssp-enter-media') && str_contains($app, 'prefers-reduced-motion: reduce'), 'route-specific page entrance animations include reduced-motion overrides');
T::ok(str_contains((string) file_get_contents($root . '/resources/views/components/head.php'), "asset('js/page-motion.js')"), 'shared page motion is loaded from the global head on every layout');

T::ok(str_contains($front, 'grid-template-columns: minmax(250px, .82fr) minmax(0, 1.45fr)') && str_contains($front, 'align-items: stretch'), 'contact information and message panels use balanced, aligned responsive columns');
T::ok(str_contains($front, 'grid-template-columns: minmax(0, 820px)') && str_contains($front, ':not(:has(.ssp-contact-info))'), 'contact form remains centred and full-width when no contact information cards are configured');
T::ok(str_contains($front, '.ssp-contact-row { grid-template-columns: repeat(2, minmax(0, 1fr))') && str_contains($front, 'max-width: 100%'), 'contact form fields share consistent widths without horizontal overflow');
T::ok(str_contains($front, '@media (max-width: 560px)') && str_contains($front, 'ssp-contact-row { grid-template-columns: minmax(0, 1fr); }'), 'contact form fields stack cleanly on narrow mobile screens');

T::ok(!str_contains($front, '.ssp-about-page > .hero-m') && str_contains($front, '.ssp-about-heading h1') && str_contains($front, 'background: var(--surface);'), 'About page has no hero styling and uses a simple theme-aware page heading');

T::ok(str_contains($frontBrand, '.ssp-auth-brand {') && str_contains($frontBrand, 'background: #07044a !important;') && str_contains($frontBrand, '.ssp-auth-brand .ssp-auth-quote'), 'authentication brand panel retains white-on-navy contrast in dark mode');
T::ok(str_contains($frontBrand, '.ssp-auth-card h1 { color: var(--heading) !important; }') && str_contains($frontBrand, '.ssp-auth-card .field input::placeholder'), 'authentication card headings, fields and placeholders use explicit theme-aware contrast');
T::ok(str_contains($front, '.ssp-cms-page[data-public-page="contact"] .ssp-contact-form > h2') && str_contains($front, 'text-align: left;') && str_contains($front, 'max-width: 34ch'), 'Contact heading aligns to the form content column with a controlled readable measure');
T::ok(str_contains($motionScript, '.ssp-home-page > section, .ssp-about-page > section, .ssp-cms-page > section') && str_contains($motionScript, '.ssp-contact-grid > *') && str_contains($motionScript, '.hero-m-inner'), 'page motion observes nested page sections, hero content and contact columns');
T::ok(str_contains($motionScript, '.ssp-admin-content .card, .ssp-student-content .card') && str_contains($motionScript, '.ssp-auth-form .field') && str_contains($motionScript, '.ssp-info-card'), 'page motion also reaches workspace cards, authentication fields and contact info cards');
T::ok(str_contains($frontBrand, 'ssp-auth-step') && str_contains($frontBrand, 'animation-delay: calc(var(--ssp-motion-order, 0) * 65ms)'), 'authentication screens use a staggered route-specific entrance');
T::ok(str_contains($front, 'ssp-contact-card-enter') && str_contains($front, 'ssp-about-copy-enter') && str_contains($front, 'prefers-reduced-motion: reduce'), 'Contact and About receive distinct motion while respecting reduced-motion preferences');

T::ok(str_contains($front, '.ssp-about-page > section') && str_contains($front, 'color: var(--ink);') && str_contains($front, 'background-color: var(--surface);'), 'About content sections set explicit readable foreground and surface colours');
T::ok(str_contains($front, ':root[data-theme="dark"] body.ssp-public-site .ssp-about-page > section') && str_contains($front, 'color: #f1f5f9;') && str_contains($front, 'background-color: #172033;'), 'About body copy and alternating panels retain high contrast in dark mode');



$designSystem = (string) file_get_contents($root . '/public/assets/css/design-system.css');
$sharedHead = (string) file_get_contents($root . '/resources/views/components/head.php');
T::ok(str_contains($sharedHead, "asset('css/design-system.css')"), 'one unified design system is loaded by the shared head for every layout');
T::ok(str_contains($designSystem, '.ssp-student-sidebar, .ssp-admin-sidebar, .ssp-learn-side') && str_contains($designSystem, '.ssp-student-sidebar .side-nav a, .ssp-admin-sidebar .side-nav a'), 'student, admin and learning navigation share the same navigation language');
T::ok(!str_contains($brand, 'background:#e6eaff!important') && !str_contains($brand, 'background:#34415e!important') && !str_contains($brand, 'background:var(--surface-2)!important'), 'legacy student and admin sidebar fills do not override the unified navigation surface');
T::ok(!str_contains($brand, 'color:#34415e!important') && !str_contains($brand, 'color:#17233d!important'), 'legacy student navigation text colours do not override shared active and hover states');
T::ok(str_contains($designSystem, '.app-shell .ssp-student-sidebar') && str_contains($designSystem, '.admin-shell .ssp-admin-sidebar') && str_contains($designSystem, '.learn-shell .ssp-learn-side'), 'shared navigation selectors outrank legacy layout-specific sidebar rules');
$mentor = (string) file_get_contents($root . '/public/assets/css/mentor.css');
T::ok(str_contains($mentor, '.sidebar:not(.ssp-student-sidebar):not(.ssp-admin-sidebar)') && str_contains($mentor, ':root[data-theme="dark"] .sidebar:not(.ssp-student-sidebar):not(.ssp-admin-sidebar)'), 'legacy dark-theme sidebar token rules exclude dedicated student and admin sidebars');
T::ok(str_contains($designSystem, '.admin-shell .ssp-admin-sidebar .side-nav a.is-active') && str_contains($designSystem, '.learn-shell .ssp-learn-side nav li a.is-current'), 'admin and lesson active navigation states use the shared treatment');
T::ok(str_contains($designSystem, ':root[data-theme="dark"] img[src*="smartstudypro-logo"]') && str_contains($designSystem, 'background-color: #fff !important') && str_contains($designSystem, 'padding: 5px 7px !important'), 'original SmartStudyPro logo receives a consistent high-contrast backing on every dark-theme page');
T::ok(str_contains($designSystem, '.ssp-student-sidebar .brand img, .ssp-admin-sidebar .brand img, .ssp-learn-side .brand img') && str_contains($designSystem, 'max-width: 164px') && str_contains($mentor, '.admin-shell .ssp-admin-sidebar .brand img') && str_contains($mentor, 'max-width: 145px') && str_contains($mentor, '.admin-shell .ssp-admin-sidebar .admin-tag'), 'student and admin sidebar logos use the existing bounded logo sizes and admin badge layout');
T::ok(str_contains($designSystem, '--ssp-control-height: 44px') && str_contains($designSystem, '--ssp-panel-radius: var(--r-2)') && str_contains($designSystem, 'background: var(--surface)'), 'shared controls and workspace surfaces use central design tokens');
T::ok(str_contains($designSystem, '--ssp-control-radius: var(--r-2)') && str_contains($designSystem, 'min-height: 44px;') && str_contains($designSystem, 'border-radius: var(--ssp-control-radius);'), 'shared buttons and navigation use the same 44px touch target and control radius');
T::ok(str_contains($designSystem, '.ssp-student-sidebar.open, .ssp-admin-sidebar.open') && str_contains($sharedHead, "asset('css/design-system.css')"), 'mobile workspace navigation follows the existing accessible open-state contract');
T::ok(str_contains($designSystem, '@media (prefers-reduced-motion: reduce)') && str_contains($designSystem, 'outline-color: #ffb36e'), 'unified workspace focus and reduced-motion states are explicit');
T::ok(str_contains($designSystem, 'body.ssp-public-site .btn, .ssp-auth-shell .btn') && str_contains($designSystem, '.ssp-auth-card { border-radius:'), 'public and authentication controls share the same sizing and corner language');


$adminOperations = (string) file_get_contents($root . '/public/assets/css/admin-operations.css');
T::ok(str_contains($adminOperations, '@media(max-width:600px)') && str_contains($adminOperations, '.admin-shell .ssp-console-user,.admin-shell .ssp-console-env{display:none;}'), 'admin console header suppresses secondary identity metadata on narrow phones to prevent horizontal overflow');
T::ok(str_contains($adminOperations, '.admin-shell .ssp-admin-top{gap:.5rem;padding-inline:.75rem;}') && str_contains($adminOperations, '.admin-shell .ssp-console-bar-right{gap:.4rem;}'), 'admin console header spacing contracts on phone widths');

T::ok(str_contains($designSystem, 'html[data-theme="light"] .app-shell .ssp-student-sidebar') && str_contains($designSystem, 'html[data-theme="dark"] .app-shell .ssp-student-sidebar') && str_contains($designSystem, 'html[data-theme="light"] .admin-shell .ssp-admin-sidebar') && str_contains($designSystem, 'html[data-theme="dark"] .admin-shell .ssp-admin-sidebar'), 'student and admin sidebars explicitly retain the same dark surface in both themes');
T::ok(str_contains($designSystem, 'background: #070443 !important;') && str_contains($designSystem, 'color: #edf0ff !important;') && str_contains($designSystem, 'background: #29265f !important;') && str_contains($designSystem, 'box-shadow: inset 3px 0 #ff8a1a !important;'), 'both workspace sidebars share dark navigation, active and hover styling in light and dark themes');
T::ok(str_contains($designSystem, 'html[data-theme="light"] .ssp-student-sidebar .brand img') && str_contains($designSystem, 'html[data-theme="light"] .ssp-admin-sidebar .brand img'), 'both workspace logos retain their high-contrast backing on the fixed dark sidebar in light mode');

$lessonAiView = (string) file_get_contents($root . '/resources/views/learn/lesson.php');
$aiService = (string) file_get_contents($root . '/app/Services/AiService.php');
T::ok(str_contains($lessonAiView, 'ssp-lesson-ai-help') && str_contains($lessonAiView, 'data-lesson-id="<?= (int) $lesson[\'id\'] ?>"') && str_contains($lessonAiView, 'data-course-id="<?= (int) $course[\'id\'] ?>"'), 'course lesson page offers contextual AI help for the current lesson');
T::ok(str_contains($aiService, '<current_lesson>') && str_contains($aiService, 'Never claim to have watched a video'), 'AI lesson helper receives scoped lesson context without pretending to inspect video files');
T::ok(str_contains($aiView, 'Your questions and recent chat turns are sent to the AI provider') && str_contains($aiView, 'lesson\'s text and title are also shared'), 'AI privacy panel clearly explains external provider and lesson context sharing');

T::ok(str_contains($lessonAiView, 'data-lesson-ai-launcher') && str_contains($lessonAiView, 'data-lesson-ai-open'), 'lesson tutor includes a dedicated floating launcher that opens the chat widget');
$lessonAiJs = (string) file_get_contents($root . '/public/assets/js/lesson-ai.js');
T::ok(str_contains($lessonAiJs, 'function renderMarkdown') && str_contains($lessonAiJs, 'window.SSPMarkdown.render') && str_contains($lessonAiJs, 'pending.body.innerHTML=renderMarkdown(d.reply'), 'lesson AI responses use the shared escaped Markdown renderer');
T::ok(str_contains($brand, 'max-height:calc(100dvh - 16px)') && str_contains($brand, 'overflow-wrap:anywhere') && str_contains($brand, 'min-height:0'), 'lesson AI panel and long replies remain within the viewport without horizontal overflow');
T::ok(str_contains($aiService, 'When you use an enrolled-course excerpt, say which course and lesson it came from.') && str_contains($aiService, 'short paragraphs and readable Markdown') && str_contains($aiService, 'valid Markdown table'), 'lesson tutor attributes retrieved lesson sources and uses readable structured Markdown');
T::ok(str_contains($lessonAiJs, "if(launcher)launcher.hidden=true") && str_contains($lessonAiJs, "if(launcher)launcher.hidden=false"), 'lesson tutor launcher and chat window switch visibility together');
T::ok(str_contains($brand, '.ssp-lesson-ai-launcher{position:fixed!important;') && str_contains($brand, 'inset:auto 24px 94px auto!important') && str_contains($brand, '@media(max-width:600px)'), 'lesson tutor uses an anchored Elfsight-style floating widget with responsive mobile placement');
T::ok(str_contains($lessonAiJs, 'document.body.appendChild(launcher)') && str_contains($lessonAiJs, 'document.body.appendChild(panel)'), 'lesson tutor floating controls are portalled to body to escape scrolling and transformed ancestors');
T::ok(str_contains($brand, 'body>.ssp-lesson-ai-launcher,body>.ssp-lesson-ai-panel{position:fixed!important;') && str_contains($brand, 'z-index:2147483000'), 'lesson tutor launcher and popover stay fixed above lesson content while scrolling');


$courseProductLightCss = [
    ':root:not([data-theme="dark"]) body.ssp-public-site .course-card',
    ':root:not([data-theme="dark"]) body.ssp-public-site .product-card',
    ':root:not([data-theme="dark"]) body.ssp-public-site .ssp-catalogue-filters',
    ':root:not([data-theme="dark"]) body.ssp-public-site .ssp-enrol-card',
    ':root:not([data-theme="dark"]) body.ssp-public-site .ssp-purchase-card',
    ':root:not([data-theme="dark"]) .ssp-admin-content .ssp-admin-course-row',
    ':root:not([data-theme="dark"]) .ssp-admin-content .ssp-admin-product-row',
];
foreach ($courseProductLightCss as $selector) {
    T::ok(str_contains($brand, $selector), 'course/product light-mode styling is explicitly scoped: ' . $selector);
}
T::ok(str_contains($brand, 'background:#fff') && str_contains($brand, 'color:#59627b') && str_contains($brand, 'border:1px solid #e0e5f0'), 'light-mode course and product surfaces define readable text, borders and white card backgrounds');
T::ok(str_contains($brand, '@media(max-width:720px)') && str_contains($brand, 'ssp-purchase-card{padding:19px'), 'course and product purchase panels retain their card treatment on mobile');


$studentCoursesView = (string) file_get_contents($root . '/resources/views/student/courses.php');
$studentLibraryView = (string) file_get_contents($root . '/resources/views/student/library.php');
T::ok(str_contains($studentCoursesView, 'ssp-student-course-grid') && str_contains($studentCoursesView, 'ssp-student-course-card'), 'student course catalogue exposes dedicated card styling hooks');
T::ok(str_contains($studentLibraryView, 'ssp-student-product-grid') && str_contains($studentLibraryView, 'ssp-student-product-card'), 'student product library exposes dedicated card styling hooks');
T::ok(str_contains($brand, 'html[data-theme="light"] .app-content .ssp-student-course-card') && str_contains($brand, 'html[data-theme="light"] .app-content .ssp-student-product-card'), 'student course and product cards have explicit light-theme treatments');
T::ok(str_contains($brand, 'html[data-theme="light"] .app-content .ssp-enrollment-row') && str_contains($brand, 'html[data-theme="light"] .app-content .ssp-learning-metric'), 'student dashboard learning rows and metrics have explicit light-theme styling');


T::ok(str_contains($front, 'About page: make every section follow the actual page canvas') && str_contains($front, '.ssp-about-page > section:first-child .why-box') && str_contains($front, 'background: transparent !important;'), 'About feature panel no longer paints an isolated navy block');
T::ok(str_contains($front, 'background-color: var(--bg) !important;') && str_contains($front, 'color: var(--heading) !important;') && str_contains($front, 'color: var(--ink) !important;'), 'About sections and copy use page-matched backgrounds and readable theme tokens');
T::ok(str_contains($front, '.ssp-about-page > section :where(.icon-box,.card,.feature-card,.value-card,.stat-card)') && str_contains($front, 'background: var(--surface) !important;'), 'About value cards retain deliberate theme-aware surfaces');



T::ok(str_contains($designSystem, 'FINAL OVERRIDE: About page canvas and CMS feature panel') && str_contains($designSystem, '.ssp-about-page .why-box') && str_contains($designSystem, 'background: transparent !important;'), 'About page CMS why-box panel is neutralised by the final stylesheet');
T::ok(str_contains($designSystem, 'main#main') && str_contains($designSystem, 'background: #0b0d26 !important;') && str_contains($designSystem, 'color: #414b65 !important;'), 'About page canvas and text have explicit light and dark contrast');
