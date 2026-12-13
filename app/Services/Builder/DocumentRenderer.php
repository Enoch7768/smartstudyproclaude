<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Core\View;
use App\Services\BlockRenderer;

final class DocumentRenderer
{
    private const THEME_TOKEN_KEYS = [
        'color.brand', 'color.accent', 'color.text', 'color.muted',
        'color.surface', 'color.surfaceAlt', 'color.border',
        'font.body', 'font.heading', 'radius.small', 'radius.medium',
        'radius.large', 'space.section',
    ];

    private const STYLE_MAP = [
        'width'=>'width','maxWidth'=>'max-width','minWidth'=>'min-width','height'=>'height','minHeight'=>'min-height','maxHeight'=>'max-height',
        'margin'=>'margin','marginTop'=>'margin-top','marginRight'=>'margin-right','marginBottom'=>'margin-bottom','marginLeft'=>'margin-left',
        'padding'=>'padding','paddingTop'=>'padding-top','paddingRight'=>'padding-right','paddingBottom'=>'padding-bottom','paddingLeft'=>'padding-left',
        'gap'=>'gap','rowGap'=>'row-gap','columnGap'=>'column-gap','fontFamily'=>'font-family','fontSize'=>'font-size','fontWeight'=>'font-weight',
        'lineHeight'=>'line-height','letterSpacing'=>'letter-spacing','textAlign'=>'text-align','textTransform'=>'text-transform','color'=>'color',
        'backgroundColor'=>'background-color','borderColor'=>'border-color','borderWidth'=>'border-width','borderStyle'=>'border-style',
        'borderRadius'=>'border-radius','boxShadow'=>'box-shadow','display'=>'display','flexDirection'=>'flex-direction','flexWrap'=>'flex-wrap',
        'alignItems'=>'align-items','justifyContent'=>'justify-content','gridTemplateColumns'=>'grid-template-columns','gridTemplateRows'=>'grid-template-rows','gridColumn'=>'grid-column','gridRow'=>'grid-row','gridAutoRows'=>'grid-auto-rows',
        'objectFit'=>'object-fit','objectPosition'=>'object-position','opacity'=>'opacity','overflow'=>'overflow','position'=>'position',
        'top'=>'top','right'=>'right','bottom'=>'bottom','left'=>'left','zIndex'=>'z-index',
    ];

    public static function render(array $document): string
    {
        $artifacts = self::renderArtifacts($document);
        return $artifacts['html'] . ($artifacts['css'] !== '' ? '<style>' . $artifacts['css'] . '</style>' : '');
    }

    public static function renderArtifacts(array $document, bool $editor = false): array
    {
        $responsive = [];
        $vars = [];
        foreach ((array) ($document['theme']['tokens'] ?? []) as $key => $value) {
            if (!is_string($key) || !in_array($key, self::THEME_TOKEN_KEYS, true) || !is_string($value)) continue;
            if (!preg_match('/^[A-Za-z0-9#(),.%\\s\\/_-]+$/', $value) || preg_match('/(?:url\\s*\\(|expression\\s*\\(|javascript:|@import|[{};<>]|\\/\\*|\\*\\/)/i', $value) || str_contains($value, chr(92))) continue;
            $vars[] = '--ssp-builder-' . str_replace('.', '-', $key) . ':' . $value;
        }
        $responsive[] = '.ssp-builder-document{position:relative;min-height:100%;color:var(--ssp-builder-color-text,#20212a);font-family:var(--ssp-builder-font-body,inherit)}.ssp-builder-document h1,.ssp-builder-document h2,.ssp-builder-document h3,.ssp-builder-document h4,.ssp-builder-document h5,.ssp-builder-document h6{font-family:var(--ssp-builder-font-heading,inherit)}';
        $responsive[] = (new BuilderThemeService())->css();
        $html = '<div class="ssp-builder-document"' . ($vars ? ' style="' . self::escape(implode(';', $vars)) . '"' : '') . '>';
        foreach ((array) ($document['nodes'] ?? []) as $node) $html .= self::node((array) $node, $responsive, $editor);
        $html .= '</div>';
        return ['html' => $html, 'css' => implode('', array_unique($responsive))];
    }

    private static function node(array $node, array &$responsive, bool $editor = false, array $bindings = [], array $componentStack = []): string
    {
        $type = (string) ($node['type'] ?? '');
        if ($type === 'shared-component') {
            $componentId = (int) ($node['props']['componentId'] ?? 0);
            if ($componentId < 1 || isset($componentStack[$componentId]) || count($componentStack) >= 8) return '<div class="ssp-builder-component-unavailable">Shared section unavailable</div>';
            $component = (new BuilderComponentService())->find($componentId);
            if (!$component || !is_array($component['node'] ?? null)) return '<div class="ssp-builder-component-unavailable">Shared section unavailable</div>';
            $componentStack[$componentId] = true;
            $resolved = self::componentInstance($component['node'], (string) ($node['id'] ?? 'shared'), true);
            return self::node($resolved, $responsive, $editor, $bindings, $componentStack);
        }
        $props = self::bindValues((array) ($node['props'] ?? []), $bindings);
        $class = 'ssp-builder-node ssp-builder-' . self::classToken((string) ($node['id'] ?? 'node'));
        $desktop = self::style((array) ($node['style']['desktop'] ?? []));
        if ($desktop !== '') $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $desktop . '}';
        foreach (['tablet' => 1024, 'mobile' => 640] as $breakpoint => $width) {
            $rules = self::style((array) ($node['style'][$breakpoint] ?? []), true);
            if ($rules !== '') $responsive[] = '@media (max-width:' . $width . 'px){.' . str_replace(' ', '.', $class) . '{' . $rules . '}}';
        }
        $attrs = ' class="' . self::escape($class) . '"' . ($editor ? ' data-node-id="' . self::escape((string) ($node['id'] ?? '')) . '" data-node-type="' . self::escape($type) . '"' : '');
        $styledAttrs = $attrs;
        $inner = '';
        if ($type !== 'repeater') foreach ((array) ($node['children'] ?? []) as $child) $inner .= self::node((array) $child, $responsive, $editor, $bindings, $componentStack);

        switch ($type) {
            case 'section':
                $tagValue = $props['tag'] ?? 'section';
                $tag = in_array($tagValue, ['section','header','footer','main','div'], true) ? $tagValue : 'section';
                $chromeClass = $tag === 'header' ? 'site-header ssp-site-header ssp-header' : ($tag === 'footer' ? 'site-footer ssp-site-footer ssp-footer' : '');
                $chromeAttrs = $chromeClass !== '' ? str_replace(' class="', ' class="' . $chromeClass . ' ', $styledAttrs) : $styledAttrs;
                $dataAttrs = $tag === 'header' ? ' data-site-header' : '';
                return '<' . $tag . $chromeAttrs . $dataAttrs . (empty($props['ariaLabel']) ? '' : ' aria-label="' . self::escape((string) $props['ariaLabel']) . '"') . '>' . $inner . '</' . $tag . '>';
            case 'container':
                $max = self::dimension($props['maxWidth'] ?? '');
                $style = trim(($max !== '' ? 'max-width:' . $max . ';margin-left:auto;margin-right:auto;' : '') . $desktop, ';');
                if ($style !== '') $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $style . '}';
                return '<div' . $attrs . '>' . $inner . '</div>';
            case 'grid':
                $columns = max(1, min(12, (int) ($props['columns'] ?? 2)));
                $gap = self::dimension($props['gap'] ?? '24px') ?: '24px';
                $layoutStyle = trim('display:grid;grid-template-columns:repeat(' . $columns . ',minmax(0,1fr));gap:' . $gap . ';' . $desktop, ';');
                $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $layoutStyle . '}';
                return '<div' . $attrs . '>' . $inner . '</div>';
            case 'stack':
                $direction = ($props['direction'] ?? 'vertical') === 'horizontal' ? 'row' : 'column';
                $gap = self::dimension($props['gap'] ?? '16px') ?: '16px';
                $layoutStyle = trim('display:flex;flex-direction:' . $direction . ';gap:' . $gap . ';' . $desktop, ';');
                $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $layoutStyle . '}';
                return '<div' . $attrs . '>' . $inner . '</div>';
            case 'heading':
                $level = max(1, min(6, (int) ($props['level'] ?? 2)));
                return '<h' . $level . $styledAttrs . '>' . self::richText($props['richText'] ?? null, (string) ($props['text'] ?? '')) . '</h' . $level . '>';
            case 'text':
                return '<p' . $styledAttrs . '>' . self::richText($props['richText'] ?? null, (string) ($props['text'] ?? '')) . '</p>';
            case 'button':
                $url = self::safeUrl((string) ($props['url'] ?? '#'));
                $target = ($props['target'] ?? '') === '_blank' ? ' target="_blank" rel="noopener noreferrer"' : '';
                return '<a' . $styledAttrs . ' href="' . self::escape($url) . '"' . $target . '>' . self::escape((string) ($props['text'] ?? $props['label'] ?? 'Learn more')) . '</a>';
            case 'image':
                $src = self::safeUrl((string) ($props['src'] ?? ''));
                if ($src === '') return '';
                $fit = in_array($props['fit'] ?? 'cover', ['cover', 'contain', 'fill', 'none', 'scale-down'], true) ? (string) ($props['fit'] ?? 'cover') : 'cover';
                $position = in_array($props['position'] ?? 'center', ['left top', 'center top', 'right top', 'left center', 'center', 'right center', 'left bottom', 'center bottom', 'right bottom'], true) ? (string) ($props['position'] ?? 'center') : 'center';
                $legacyX = str_starts_with($position, 'left') ? 0 : (str_starts_with($position, 'right') ? 100 : 50);
                $legacyY = str_ends_with($position, 'top') ? 0 : (str_ends_with($position, 'bottom') ? 100 : 50);
                $focalX = max(0, min(100, (float) ($props['focalX'] ?? $legacyX)));
                $focalY = max(0, min(100, (float) ($props['focalY'] ?? $legacyY)));
                $zoom = max(1, min(3, (float) ($props['zoom'] ?? 1)));
                $aspectRatio = in_array($props['aspectRatio'] ?? 'auto', ['auto', '1 / 1', '4 / 3', '3 / 2', '16 / 9', '3 / 4', '2 / 3'], true) ? (string) ($props['aspectRatio'] ?? 'auto') : 'auto';
                $frameStyle = $aspectRatio !== 'auto' ? 'aspect-ratio:' . $aspectRatio . ';overflow:hidden;' : ($zoom > 1 ? 'overflow:hidden;' : '');
                $figureStyle = trim($frameStyle, ';');
                if ($figureStyle !== '') $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $figureStyle . '}';
                $imageDimensions = $aspectRatio !== 'auto' ? 'width:100%;height:100%;' : 'max-width:100%;height:auto;';
                $imageStyle = $imageDimensions . 'object-fit:' . $fit . ';object-position:' . $focalX . '% ' . $focalY . '%;transform:scale(' . $zoom . ');transform-origin:' . $focalX . '% ' . $focalY . '%';
                return '<figure' . $attrs . '><img src="' . self::escape($src) . '" alt="' . self::escape((string) ($props['alt'] ?? '')) . '" loading="lazy" decoding="async" style="' . self::escape($imageStyle) . '">' . (!empty($props['caption']) ? '<figcaption>' . self::escape((string) $props['caption']) . '</figcaption>' : '') . '</figure>';
            case 'gallery':
                $items = '';
                foreach ((array) ($props['items'] ?? []) as $item) {
                    if (!is_array($item)) continue;
                    $src = self::safeUrl((string) ($item['src'] ?? ''));
                    if ($src === '') continue;
                    $items .= '<figure><img src="' . self::escape($src) . '" alt="' . self::escape((string) ($item['alt'] ?? '')) . '" loading="lazy" decoding="async" style="width:100%;height:auto"><figcaption>' . self::escape((string) ($item['caption'] ?? '')) . '</figcaption></figure>';
                }
                $columns = max(1, min(8, (int) ($props['columns'] ?? 3)));
                $galleryStyle = trim('display:grid;grid-template-columns:repeat(' . $columns . ',minmax(0,1fr));gap:16px;' . $desktop, ';');
                $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $galleryStyle . '}';
                return '<div' . $attrs . '>' . $items . '</div>';
            case 'video':
                $src = self::safeUrl((string) ($props['src'] ?? ''));
                if ($src === '') return '';
                $poster = self::safeUrl((string) ($props['poster'] ?? ''));
                return '<video' . $styledAttrs . ' controls preload="metadata"' . ($poster !== '' ? ' poster="' . self::escape($poster) . '"' : '') . '><source src="' . self::escape($src) . '"></video>';
            case 'form':
                $formId = (string) ($props['formId'] ?? 'contact');
                if ($formId !== 'contact') return '';
                return '<section' . $styledAttrs . '><h2>' . self::escape((string) ($props['title'] ?? 'Get in touch')) . '</h2><form method="post" action="/contact">' . csrf_field() . '<label>Name<input name="name" required maxlength="100" autocomplete="name"></label><label>Email<input type="email" name="email" required maxlength="190" autocomplete="email"></label><label>Message<textarea name="message" required minlength="10" maxlength="3000"></textarea></label><label class="ssp-form-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><button type="submit">' . self::escape((string) ($props['submitLabel'] ?? 'Send message')) . '</button></form></section>';
            case 'nav':
                $menuId = in_array($props['menuId'] ?? 'nav_main', ['nav_main', 'nav_footer'], true) ? (string) ($props['menuId'] ?? 'nav_main') : 'nav_main';
                $orientation = ($props['orientation'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';
                $links = '';
                foreach (\App\Services\SettingsService::nav($menuId) as $item) {
                    $href = (string) ($item['url'] ?? '');
                    $label = trim((string) ($item['label'] ?? ''));
                    if ($label === '' || !\App\Services\SettingsService::validNavUrl($href)) continue;
                    $external = str_starts_with($href, 'https://');
                    $links .= '<a href="' . self::escape($href) . '"' . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . self::escape($label) . '</a>';
                }
                $primary = !empty($props['primary']) && $menuId === 'nav_main';
                $navClass = $menuId === 'nav_main' ? 'ssp-nav-main' : 'ssp-nav-footer';
                $itemsMarkup = '<ul class="' . ($primary ? 'nav-links' : 'ssp-builder-nav-list') . '"' . ($primary ? ' id="primary-nav"' : '') . '>';
                foreach (\App\Services\SettingsService::nav($menuId) as $item) {
                    $href = (string) ($item['url'] ?? '');
                    $label = trim((string) ($item['label'] ?? ''));
                    if ($label === '' || !\App\Services\SettingsService::validNavUrl($href)) continue;
                    $external = str_starts_with($href, 'https://');
                    $itemsMarkup .= '<li><a href="' . self::escape($href) . '"' . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . self::escape($label) . '</a></li>';
                }
                $itemsMarkup .= '</ul>';
                $navAttrs = str_replace(' class="', ' class="' . $navClass . ' ', $styledAttrs);
                return '<nav' . $navAttrs . ' data-orientation="' . $orientation . '" aria-label="' . self::escape((string) ($props['label'] ?? 'Main navigation')) . '">' . $itemsMarkup . '</nav>';
            case 'product-grid':
                $count = max(1, min(12, (int) ($props['limit'] ?? 6)));
                $columns = max(1, min(4, (int) ($props['columns'] ?? 3)));
                $title = trim((string) ($props['title'] ?? ''));
                $grid = self::collection('products', $count, $columns, (string) ($node['id'] ?? 'products'), $responsive, 'New resources will appear here soon.', (string) ($props['collectionId'] ?? ''));
                return '<section' . $styledAttrs . '>' . ($title !== '' ? '<h2>' . self::escape($title) . '</h2>' : '') . $grid . '</section>';
            case 'repeater':
                $source = in_array($props['source'] ?? 'products', ['products', 'courses'], true) ? (string) ($props['source'] ?? 'products') : 'products';
                $count = max(1, min(12, (int) ($props['limit'] ?? 6)));
                $columns = max(1, min(4, (int) ($props['columns'] ?? 3)));
                $empty = trim((string) ($props['emptyText'] ?? ''));
                return '<div' . $styledAttrs . '>' . self::repeater($source, $count, $columns, (string) ($node['id'] ?? 'repeater'), (array) ($node['children'] ?? []), $responsive, $empty !== '' ? $empty : 'Nothing to show yet.', $editor, $componentStack) . '</div>';
            case 'spacer':
                $height = self::dimension($props['height'] ?? 40) ?: '40px';
                $responsive[] = '.' . str_replace(' ', '.', $class) . '{height:' . $height . ';' . $desktop . '}';
                return '<div' . $attrs . ' aria-hidden="true"></div>';
            case 'divider':
                $orientation = ($props['orientation'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';
                if ($orientation === 'vertical') {
                    $rules = (array) ($node['style']['desktop'] ?? []);
                    $color = is_string($rules['borderColor'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $rules['borderColor']) ? $rules['borderColor'] : '#D8DEE9';
                    $width = max(1, min(8, (int) ($rules['borderWidth'] ?? 1)));
                    $height = self::dimension($rules['height'] ?? '80px') ?: '80px';
                    $dividerStyle = 'width:' . $width . 'px;height:' . $height . ';background-color:' . $color . ';' . $desktop;
                    $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $dividerStyle . '}';
                    return '<div' . $attrs . ' role="separator" aria-orientation="vertical"></div>';
                }
                return '<hr' . $styledAttrs . ' role="separator">';
            case 'shape':
                $shape = ($props['shape'] ?? 'rectangle') === 'circle' ? 'border-radius:50%;' : (($props['shape'] ?? 'rectangle') === 'pill' ? 'border-radius:999px;' : '');
                $shapeStyle = $shape . $desktop;
                if ($shapeStyle !== '') $responsive[] = '.' . str_replace(' ', '.', $class) . '{' . $shapeStyle . '}';
                return '<div' . $attrs . ' aria-hidden="true"></div>';
            case 'site-actions':
                return '<div' . $styledAttrs . '>' . self::siteActions($props) . '</div>';
            case 'site-footer-info':
                return '<div' . $styledAttrs . '>' . self::siteFooterInfo($props) . '</div>';
            case 'site-copyright':
                return '<div' . str_replace(' class="', ' class="footer-bottom ssp-footer-bottom ', $styledAttrs) . '><span>© ' . date('Y') . ' <strong>' . self::escape((string) config('app.name')) . '</strong>. All Rights Reserved.</span></div>';
            case 'legacy-block':
                $legacyType = (string) ($props['blockType'] ?? '');
                if (!\App\Services\BlockRegistry::exists($legacyType)) return '';
                $legacyContent = (array) ($props['content'] ?? []);
                $reusableId = (int) ($props['reusableId'] ?? 0);
                if ($reusableId > 0) {
                    $shared = db()->one('SELECT block_type, content_json FROM reusable_content_blocks WHERE id = ?', [$reusableId]);
                    if ($shared && $shared['block_type'] === $legacyType) {
                        $legacyContent = json_decode($shared['content_json'], true) ?: $legacyContent;
                    }
                }
                return '<div' . $styledAttrs . '>' . BlockRenderer::render([['id' => 0, 'type' => $legacyType, 'content' => $legacyContent]], false) . '</div>';
            default:
                return '';
        }
    }

    private static function siteActions(array $props): string
    {
        $user = current_user();
        $cartCount = (new \App\Services\CartService())->count();
        $accountUrl = $user ? ($user['role'] === 'admin' ? '/admin' : '/dashboard') : '/login';
        $accountLabel = $user ? ($user['role'] === 'admin' ? 'Admin area' : 'My learning') : 'Sign in';
        $html = '<div class="nav-end ssp-nav-end ssp-builder-site-actions">';
        if (!empty($props['showThemeToggle'])) $html .= '<button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon">' . icon('moon') . '</span><span class="theme-sun">' . icon('sun') . '</span></button>';
        if (!empty($props['showCart'])) $html .= '<a class="icon-btn" href="/cart" aria-label="Cart, ' . $cartCount . ' items">' . icon('cart') . ($cartCount ? '<span class="count">' . $cartCount . '</span>' : '') . '</a>';
        if (!empty($props['showAccount'])) $html .= '<a class="icon-btn ssp-account-link" href="' . self::escape($accountUrl) . '" aria-label="' . self::escape($accountLabel) . '">' . icon('user') . '</a>';
        if (!empty($props['showCta'])) {
            $url = self::safeUrl((string) ($props['ctaUrl'] ?? '/courses'));
            $label = trim((string) ($props['ctaLabel'] ?? 'Explore Courses'));
            $html .= '<a class="btn btn-primary btn-sm ssp-header-cta hide-sm" href="' . self::escape($url) . '">' . self::escape($label !== '' ? $label : 'Explore Courses') . '</a>';
        }
        if (!empty($props['showMobileMenu'])) $html .= '<button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="primary-nav" aria-expanded="false" aria-label="Open menu">' . icon('menu') . '</button>';
        return $html . '</div>';
    }

    private static function siteFooterInfo(array $props): string
    {
        $brand = (string) config('app.name');
        $head = str_ends_with($brand, 'Pro') ? substr($brand, 0, -3) : $brand;
        $tail = str_ends_with($brand, 'Pro') ? 'Pro' : '';
        $html = '<div class="footer-about"><a class="ssp-footer-brand" href="/" aria-label="' . self::escape($brand) . ' home">' . self::escape($head) . ($tail !== '' ? '<span>' . self::escape($tail) . '</span>' : '') . '</a><p class="ssp-footer-tagline">' . self::escape((string) \App\Services\SettingsService::get('site_tagline')) . '</p>';
        if (!empty($props['showContact'])) {
            $address = (string) \App\Services\SettingsService::get('contact_address');
            $phone = (string) \App\Services\SettingsService::get('contact_phone');
            $email = (string) \App\Services\SettingsService::get('contact_email');
            $html .= '<ul class="ssp-footer-contact">';
            if ($address !== '') $html .= '<li>' . icon('pin') . '<span>' . self::escape($address) . '</span></li>';
            if ($phone !== '') $html .= '<li>' . icon('phone') . '<a href="tel:' . self::escape((string) preg_replace('/[^0-9+]/', '', $phone)) . '">' . self::escape($phone) . '</a></li>';
            if ($email !== '') $html .= '<li>' . icon('mail') . '<a href="mailto:' . self::escape($email) . '">' . self::escape($email) . '</a></li>';
            $html .= '</ul>';
        }
        $socialLabels = ['x' => ['X (Twitter)', 'twitter-x'], 'facebook' => ['Facebook', 'facebook'], 'instagram' => ['Instagram', 'instagram'], 'linkedin' => ['LinkedIn', 'linkedin']];
        $social = array_filter((array) config('app.social', []), static fn ($url) => is_string($url) && preg_match('#^https?://#i', $url) === 1);
        if (!empty($props['showSocial']) && $social) {
            $html .= '<div class="ssp-social" aria-label="Social media">';
            foreach ($social as $key => $url) if (isset($socialLabels[$key])) $html .= '<a class="ssp-social-btn" href="' . self::escape($url) . '" target="_blank" rel="noopener noreferrer" aria-label="' . self::escape($socialLabels[$key][0]) . '">' . icon($socialLabels[$key][1]) . '</a>';
            $html .= '</div>';
        }
        if (!empty($props['showOfferings'])) {
            $offerings = (array) config('app.footer_offerings', []);
            if ($offerings) {
                $html .= '<h4>Core Educational Offerings</h4><ul class="ssp-footer-offerings">';
                foreach ($offerings as $offer) $html .= '<li>' . icon('chevron') . '<span>' . self::escape((string) $offer) . '</span></li>';
                $html .= '</ul>';
            }
        }
        return $html . '</div>';
    }

    private static function componentInstance(array $node, string $instanceId, bool $root = false): array
    {
        $node['id'] = $root ? $instanceId : 'sc_' . substr(hash('sha256', $instanceId . ':' . (string) ($node['id'] ?? 'node')), 0, 24);
        foreach ((array) ($node['children'] ?? []) as $index => $child) {
            if (is_array($child)) $node['children'][$index] = self::componentInstance($child, $instanceId . ':' . (string) ($child['id'] ?? $index));
        }
        return $node;
    }

    private static function bindValues(array $values, array $bindings): array
    {
        if (!$bindings) return $values;
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = self::bindValues($value, $bindings);
            } elseif (is_string($value)) {
                $values[$key] = preg_replace_callback('/\\{\\{\\s*item\\.(title|description|category|slug|url|image)\\s*\\}\\}/', static fn (array $match): string => (string) ($bindings[$match[1]] ?? ''), $value) ?? $value;
            }
        }
        return $values;
    }

    private static function repeater(string $source, int $limit, int $columns, string $nodeId, array $template, array &$responsive, string $emptyText, bool $editor = false, array $componentStack = []): string
    {
        $items = $source === 'courses'
            ? ((new \App\Services\CourseService())->catalogue([], 1, $limit, true)['items'] ?? [])
            : ((new \App\Services\ProductService())->catalogue([], 1, $limit, true)['items'] ?? []);
        if (!$items) return '<p class="muted">' . self::escape($emptyText) . '</p>';
        if (!$template) return self::collection($source, $limit, $columns, $nodeId, $responsive, $emptyText);
        $class = 'ssp-builder-repeater-' . self::classToken($nodeId);
        $responsive[] = '.' . $class . '{display:grid;grid-template-columns:repeat(' . max(1, min(4, $columns)) . ',minmax(0,1fr));gap:1.25rem}';
        $responsive[] = '@media(max-width:900px){.' . $class . '{grid-template-columns:repeat(2,minmax(0,1fr))!important}}';
        $responsive[] = '@media(max-width:600px){.' . $class . '{grid-template-columns:1fr!important}}';
        $html = '';
        foreach ($items as $item) {
            $slug = (string) ($item['slug'] ?? '');
            $publicId = (string) ($item['cover_public_id'] ?? '');
            $bindings = [
                'title' => (string) ($source === 'courses' ? ($item['title'] ?? '') : ($item['name'] ?? '')),
                'description' => (string) ($item['short_description'] ?? ''),
                'category' => (string) ($item['category'] ?? ''),
                'slug' => $slug,
                'url' => $slug !== '' ? ($source === 'courses' ? '/courses/' : '/products/') . rawurlencode($slug) : '',
                'image' => $publicId !== '' ? '/media/' . rawurlencode($publicId) : '',
            ];
            foreach ($template as $child) $html .= self::node((array) $child, $responsive, $editor, $bindings, $componentStack);
        }
        return '<div class="' . self::escape($class) . '">' . $html . '</div>';
    }

    private static function collection(string $source, int $limit, int $columns, string $nodeId, array &$responsive, string $emptyText, string $category = ''): string
    {
        if ($source === 'courses') {
            $items = (new \App\Services\CourseService())->catalogue([], 1, $limit, true)['items'] ?? [];
            $partial = 'components/course-card';
            $key = 'c';
        } else {
            $items = (new \App\Services\ProductService())->catalogue($category !== '' ? ['category' => $category] : [], 1, $limit, true)['items'] ?? [];
            $partial = 'components/product-card';
            $key = 'p';
        }
        if (!$items) return '<p class="muted">' . self::escape($emptyText) . '</p>';
        $cards = '';
        foreach ($items as $item) $cards .= View::partial($partial, [$key => $item]);
        $class = 'ssp-builder-collection-' . self::classToken($nodeId);
        $responsive[] = '.' . $class . '{display:grid;grid-template-columns:repeat(' . max(1, min(4, $columns)) . ',minmax(0,1fr));gap:1.25rem}';
        $responsive[] = '@media(max-width:900px){.' . $class . '{grid-template-columns:repeat(2,minmax(0,1fr))!important}}';
        $responsive[] = '@media(max-width:600px){.' . $class . '{grid-template-columns:1fr!important}}';
        return '<div class="grid ' . self::escape($class) . '">' . $cards . '</div>';
    }

    private static function style(array $rules, bool $important = false): string
    {
        $out = [];
        foreach ($rules as $key => $value) {
            if (!isset(self::STYLE_MAP[$key]) || (!is_string($value) && !is_int($value) && !is_float($value))) continue;
            if (is_string($value) && preg_match('/(?:url\\s*\\(|expression\\s*\\(|javascript:|[{};<>\\\\]|\\/\\*|\\*\\/)/i', $value)) continue;
            $unitless = in_array($key, ['opacity','zIndex','fontWeight','lineHeight'], true);
            $value = is_numeric($value) && !$unitless ? $value . 'px' : (string) $value;
            $out[] = self::STYLE_MAP[$key] . ':' . $value . ($important ? '!important' : '');
        }
        return implode(';', $out);
    }

    private static function richText(mixed $html, string $fallback): string
    {
        $html = is_string($html) && $html !== '' ? $html : nl2br(self::escape($fallback));
        $html = strip_tags($html, '<strong><b><em><i><u><s><br><a>');
        return preg_replace_callback('/<\\/?(strong|b|em|i|u|s|br|a)\\b[^>]*>/i', static function (array $match): string {
            $tag = strtolower($match[1]);
            if (str_starts_with($match[0], '</')) return '</' . $tag . '>';
            if ($tag === 'br') return '<br>';
            if ($tag !== 'a') return '<' . $tag . '>';
            if (preg_match('/href\\s*=\\s*(["\\\'])(.*?)\\1/i', $match[0], $href)) {
                $url = self::safeUrl(html_entity_decode($href[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($url !== '') return '<a href="' . self::escape($url) . '" rel="noopener noreferrer">';
            }
            return '<a>';
        }, $html) ?? self::escape($fallback);
    }

    private static function dimension(mixed $value): string
    {
        if (is_int($value) || is_float($value)) return abs($value) <= 100000 ? $value . 'px' : '';
        return is_string($value) && strlen($value) <= 40 && preg_match('/^[0-9A-Za-z#.%()\\s_-]+$/', $value) ? $value : '';
    }

    private static function safeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || str_contains($url, '\\') || preg_match('/%5c/i', $url) || preg_match('/[\\x00-\\x20]/', $url) || str_starts_with($url, '//')) return '';
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) return $url;
        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https','mailto','tel'], true) ? $url : '';
    }

    private static function classToken(string $value): string
    {
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) ? $value : 'node';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
