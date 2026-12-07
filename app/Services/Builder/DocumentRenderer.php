<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Core\View;
use App\Services\BlockRenderer;

final class DocumentRenderer
{
    private const STYLE_MAP = [
        'width'=>'width','maxWidth'=>'max-width','minWidth'=>'min-width','height'=>'height','minHeight'=>'min-height','maxHeight'=>'max-height',
        'margin'=>'margin','marginTop'=>'margin-top','marginRight'=>'margin-right','marginBottom'=>'margin-bottom','marginLeft'=>'margin-left',
        'padding'=>'padding','paddingTop'=>'padding-top','paddingRight'=>'padding-right','paddingBottom'=>'padding-bottom','paddingLeft'=>'padding-left',
        'gap'=>'gap','rowGap'=>'row-gap','columnGap'=>'column-gap','fontFamily'=>'font-family','fontSize'=>'font-size','fontWeight'=>'font-weight',
        'lineHeight'=>'line-height','letterSpacing'=>'letter-spacing','textAlign'=>'text-align','textTransform'=>'text-transform','color'=>'color',
        'backgroundColor'=>'background-color','borderColor'=>'border-color','borderWidth'=>'border-width','borderStyle'=>'border-style',
        'borderRadius'=>'border-radius','boxShadow'=>'box-shadow','display'=>'display','flexDirection'=>'flex-direction','flexWrap'=>'flex-wrap',
        'alignItems'=>'align-items','justifyContent'=>'justify-content','gridTemplateColumns'=>'grid-template-columns','gridTemplateRows'=>'grid-template-rows',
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
            if (is_string($value) && preg_match('/^[A-Za-z0-9#(),.%\\s\\/_-]+$/', $value)) {
                $vars[] = '--ssp-builder-' . str_replace('.', '-', (string) $key) . ':' . $value;
            }
        }
        $responsive[] = '.ssp-builder-document{position:relative;min-height:100%;color:var(--ssp-builder-color-text,#20212a);font-family:var(--ssp-builder-font-body,inherit)}.ssp-builder-document h1,.ssp-builder-document h2,.ssp-builder-document h3,.ssp-builder-document h4,.ssp-builder-document h5,.ssp-builder-document h6{font-family:var(--ssp-builder-font-heading,inherit)}';
        $responsive[] = (new BuilderThemeService())->css();
        $html = '<div class="ssp-builder-document"' . ($vars ? ' style="' . self::escape(implode(';', $vars)) . '"' : '') . '>';
        $pageId = (int) ($document['page_id'] ?? 0);
        foreach ((array) ($document['nodes'] ?? []) as $node) $html .= self::node((array) $node, $responsive, $editor, $pageId);
        $html .= '</div>';
        return ['html' => $html, 'css' => implode('', $responsive)];
    }

    private static function node(array $node, array &$responsive, bool $editor = false, int $pageId = 0): string
    {
        $type = (string) ($node['type'] ?? '');
        $props = (array) ($node['props'] ?? []);
        $class = 'ssp-builder-node ssp-builder-' . self::classToken((string) ($node['id'] ?? 'node'));
        $desktop = self::style((array) ($node['style']['desktop'] ?? []));
        foreach (['tablet' => 1024, 'mobile' => 640] as $breakpoint => $width) {
            $rules = self::style((array) ($node['style'][$breakpoint] ?? []), true);
            if ($rules !== '') $responsive[] = '@media (max-width:' . $width . 'px){.' . str_replace(' ', '.', $class) . '{' . $rules . '}}';
        }
        $attrs = ' class="' . self::escape($class) . '"' . ($editor ? ' data-node-id="' . self::escape((string) ($node['id'] ?? '')) . '" data-node-type="' . self::escape($type) . '"' : '');
        $styledAttrs = $attrs . ($desktop !== '' ? ' style="' . self::escape($desktop) . '"' : '');
        $inner = '';
        foreach ((array) ($node['children'] ?? []) as $child) $inner .= self::node((array) $child, $responsive, $editor, $pageId);

        switch ($type) {
            case 'section':
                $tag = in_array($props['tag'] ?? 'section', ['section','header','footer','main','div'], true) ? $props['tag'] : 'section';
                $chromeClass = $tag === 'header' ? 'site-header ssp-site-header ssp-header' : ($tag === 'footer' ? 'site-footer ssp-site-footer ssp-footer' : '');
                $chromeAttrs = $chromeClass !== '' ? str_replace(' class="', ' class="' . $chromeClass . ' ', $styledAttrs) : $styledAttrs;
                $dataAttrs = $tag === 'header' ? ' data-site-header' : '';
                return '<' . $tag . $chromeAttrs . $dataAttrs . (empty($props['ariaLabel']) ? '' : ' aria-label="' . self::escape((string) $props['ariaLabel']) . '"') . '>' . $inner . '</' . $tag . '>';
            case 'container':
                $max = self::dimension($props['maxWidth'] ?? '');
                $style = trim(($max !== '' ? 'max-width:' . $max . ';margin-left:auto;margin-right:auto;' : '') . $desktop, ';');
                return '<div' . $attrs . ($style !== '' ? ' style="' . self::escape($style) . '"' : '') . '>' . $inner . '</div>';
            case 'grid':
                $columns = max(1, min(12, (int) ($props['columns'] ?? 2)));
                $gap = self::dimension($props['gap'] ?? '24px') ?: '24px';
                return '<div' . $attrs . ' style="' . self::escape(trim('display:grid;grid-template-columns:repeat(' . $columns . ',minmax(0,1fr));gap:' . $gap . ';' . $desktop, ';')) . '">' . $inner . '</div>';
            case 'stack':
                $direction = ($props['direction'] ?? 'vertical') === 'horizontal' ? 'row' : 'column';
                $gap = self::dimension($props['gap'] ?? '16px') ?: '16px';
                return '<div' . $attrs . ' style="' . self::escape(trim('display:flex;flex-direction:' . $direction . ';gap:' . $gap . ';' . $desktop, ';')) . '">' . $inner . '</div>';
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
                $frameStyle = $zoom > 1 ? 'overflow:hidden;' : '';
                $figureStyle = trim($desktop . ';' . $frameStyle, ';');
                $imageStyle = 'max-width:100%;height:auto;object-fit:' . $fit . ';object-position:' . $focalX . '% ' . $focalY . '%;transform:scale(' . $zoom . ');transform-origin:' . $focalX . '% ' . $focalY . '%';
                return '<figure' . $attrs . ($figureStyle !== '' ? ' style="' . self::escape($figureStyle) . '"' : '') . '><img src="' . self::escape($src) . '" alt="' . self::escape((string) ($props['alt'] ?? '')) . '" loading="lazy" decoding="async" style="' . self::escape($imageStyle) . '">' . (!empty($props['caption']) ? '<figcaption>' . self::escape((string) $props['caption']) . '</figcaption>' : '') . '</figure>';
            case 'gallery':
                $items = '';
                foreach ((array) ($props['items'] ?? []) as $item) {
                    if (!is_array($item)) continue;
                    $src = self::safeUrl((string) ($item['src'] ?? ''));
                    if ($src === '') continue;
                    $items .= '<figure><img src="' . self::escape($src) . '" alt="' . self::escape((string) ($item['alt'] ?? '')) . '" loading="lazy" decoding="async" style="width:100%;height:auto"><figcaption>' . self::escape((string) ($item['caption'] ?? '')) . '</figcaption></figure>';
                }
                $columns = max(1, min(8, (int) ($props['columns'] ?? 3)));
                return '<div' . $attrs . ' style="' . self::escape(trim('display:grid;grid-template-columns:repeat(' . $columns . ',minmax(0,1fr));gap:16px;' . $desktop, ';')) . '">' . $items . '</div>';
            case 'video':
                $src = self::safeUrl((string) ($props['src'] ?? ''));
                if ($src === '') return '';
                $poster = self::safeUrl((string) ($props['poster'] ?? ''));
                return '<video' . $styledAttrs . ' controls preload="metadata"' . ($poster !== '' ? ' poster="' . self::escape($poster) . '"' : '') . '><source src="' . self::escape($src) . '"></video>';
            case 'form':
                $formId = (string) ($props['formId'] ?? 'contact');
                if (isset($props['fields']) && is_array($props['fields'])) {
                    if ($pageId < 1) return '';
                    $fieldsMarkup = '';
                    foreach ($props['fields'] as $field) {
                        $fieldId = (string) ($field['id'] ?? '');
                        $fieldName = 'field_' . $fieldId;
                        $fieldType = (string) ($field['type'] ?? 'text');
                        $fieldLabel = self::escape((string) ($field['label'] ?? ''));
                        $required = !empty($field['required']) ? ' required' : '';
                        $placeholder = isset($field['placeholder']) && $field['placeholder'] !== '' ? ' placeholder="' . self::escape((string) $field['placeholder']) . '"' : '';
                        $inputId = 'form-' . self::classToken((string) ($node['id'] ?? 'form')) . '-' . $fieldId;
                        if ($fieldType === 'textarea') {
                            $control = '<textarea id="' . self::escape($inputId) . '" name="' . self::escape($fieldName) . '"' . $required . $placeholder . ' maxlength="2000"></textarea>';
                        } elseif ($fieldType === 'select') {
                            $control = '<select id="' . self::escape($inputId) . '" name="' . self::escape($fieldName) . '"' . $required . '><option value="">Choose an option</option>';
                            foreach ((array) ($field['options'] ?? []) as $option) $control .= '<option value="' . self::escape((string) $option) . '">' . self::escape((string) $option) . '</option>';
                            $control .= '</select>';
                        } elseif ($fieldType === 'checkbox') {
                            $control = '<label class="ssp-form-checkbox" for="' . self::escape($inputId) . '"><input id="' . self::escape($inputId) . '" type="checkbox" name="' . self::escape($fieldName) . '" value="1"' . $required . '> ' . $fieldLabel . '</label>';
                            $fieldsMarkup .= '<div class="field ssp-form-field">' . $control . '</div>';
                            continue;
                        } else {
                            $control = '<input id="' . self::escape($inputId) . '" type="' . self::escape($fieldType) . '" name="' . self::escape($fieldName) . '"' . $required . $placeholder . ' maxlength="500">';
                        }
                        $fieldsMarkup .= '<div class="field ssp-form-field"><label for="' . self::escape($inputId) . '">' . $fieldLabel . '</label>' . $control . '</div>';
                    }
                    $nodeId = (string) ($node['id'] ?? '');
                    return '<section' . $styledAttrs . ' id="form-' . self::escape($nodeId) . '"><h2>' . self::escape((string) ($props['title'] ?? 'Get in touch')) . '</h2><form method="post" action="/forms/submit">' . csrf_field() . '<input type="hidden" name="page_id" value="' . $pageId . '"><input type="hidden" name="node_id" value="' . self::escape($nodeId) . '"><label class="ssp-form-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>' . $fieldsMarkup . '<button type="submit">' . self::escape((string) ($props['submitLabel'] ?? 'Send message')) . '</button></form></section>';
                }
                if ($formId !== 'contact') return '';
                return '<section' . $styledAttrs . '><h2>' . self::escape((string) ($props['title'] ?? 'Get in touch')) . '</h2><form method="post" action="/contact">' . csrf_field() . '<label>Name<input name="name" required maxlength="100" autocomplete="name"></label><label>Email<input type="email" name="email" required maxlength="190" autocomplete="email"></label><label>Message<textarea name="message" required minlength="10" maxlength="3000"></textarea></label><label class="ssp-form-trap" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><button type="submit">' . self::escape((string) ($props['submitLabel'] ?? 'Send message')) . '</button></form></section>';
            case 'nav':
                $menuId = in_array($props['menuId'] ?? 'nav_main', ['nav_main', 'nav_footer'], true) ? (string) ($props['menuId'] ?? 'nav_main') : 'nav_main';
                $orientation = ($props['orientation'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';
                $menuItems = is_array($props['items'] ?? null) ? $props['items'] : \App\Services\SettingsService::nav($menuId);
                $primary = !empty($props['primary']) && $menuId === 'nav_main';
                $navClass = $menuId === 'nav_main' ? 'ssp-nav-main' : 'ssp-nav-footer';
                $itemsMarkup = '<ul class="' . ($primary ? 'nav-links' : 'ssp-builder-nav-list') . '"' . ($primary ? ' id="primary-nav"' : '') . '>';
                foreach ($menuItems as $item) {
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
                $source = in_array($props['source'] ?? 'products', ['products', 'courses', 'collection'], true) ? (string) ($props['source'] ?? 'products') : 'products';
                $count = max(1, min(12, (int) ($props['limit'] ?? 6)));
                $columns = max(1, min(4, (int) ($props['columns'] ?? 3)));
                $empty = trim((string) ($props['emptyText'] ?? ''));
                return '<div' . $styledAttrs . '>' . self::collection($source, $count, $columns, (string) ($node['id'] ?? 'repeater'), $responsive, $empty !== '' ? $empty : 'Nothing to show yet.', '', (int) ($props['collectionId'] ?? 0)) . '</div>';
            case 'spacer':
                $height = self::dimension($props['height'] ?? 40) ?: '40px';
                return '<div' . $attrs . ' aria-hidden="true" style="height:' . self::escape($height) . ';' . self::escape($desktop) . '"></div>';
            case 'divider':
                $orientation = ($props['orientation'] ?? 'horizontal') === 'vertical' ? 'vertical' : 'horizontal';
                if ($orientation === 'vertical') {
                    $rules = (array) ($node['style']['desktop'] ?? []);
                    $color = is_string($rules['borderColor'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $rules['borderColor']) ? $rules['borderColor'] : '#D8DEE9';
                    $width = max(1, min(8, (int) ($rules['borderWidth'] ?? 1)));
                    $height = self::dimension($rules['height'] ?? '80px') ?: '80px';
                    return '<div' . $attrs . ' role="separator" aria-orientation="vertical" style="width:' . $width . 'px;height:' . self::escape($height) . ';background-color:' . self::escape($color) . '"></div>';
                }
                return '<hr' . $styledAttrs . ' role="separator">';
            case 'shape':
                $shape = ($props['shape'] ?? 'rectangle') === 'circle' ? 'border-radius:50%;' : (($props['shape'] ?? 'rectangle') === 'pill' ? 'border-radius:999px;' : '');
                return '<div' . $attrs . ' aria-hidden="true" style="' . self::escape($shape . $desktop) . '"></div>';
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

    private static function collection(string $source, int $limit, int $columns, string $nodeId, array &$responsive, string $emptyText, string $category = '', int $collectionId = 0): string
    {
        if ($source === 'collection') {
            $collection = (new \\App\\Services\\ContentCollectionService())->find($collectionId);
            $items = $collection && $collection['status'] === 'published'
                ? (new \\App\\Services\\ContentCollectionService())->publishedItems($collectionId, $limit)
                : [];
            if (!$items) return '<p class="muted">' . self::escape($emptyText) . '</p>';
            $cards = '';
            foreach ($items as $item) {
                $url = '/collections/' . rawurlencode((string) $collection['slug']) . '/' . rawurlencode((string) $item['slug']);
                $cards .= '<article class="card ssp-collection-card"><h3><a href="' . self::escape($url) . '">' . self::escape((string) $item['title']) . '</a></h3>';
                if ((string) ($item['summary'] ?? '') !== '') $cards .= '<p>' . self::escape((string) $item['summary']) . '</p>';
                $cards .= '<a class="btn btn-sm" href="' . self::escape($url) . '">Read more ' . icon('arrow') . '</a></article>';
            }
            $class = 'ssp-builder-collection-' . self::classToken($nodeId);
            $responsive[] = '@media(max-width:900px){.' . $class . '{grid-template-columns:repeat(2,minmax(0,1fr))!important}}';
            $responsive[] = '@media(max-width:600px){.' . $class . '{grid-template-columns:1fr!important}}';
            return '<div class="grid ' . self::escape($class) . '" style="display:grid;grid-template-columns:repeat(' . max(1, min(4, $columns)) . ',minmax(0,1fr));gap:1.25rem">' . $cards . '</div>';
        }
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
        $responsive[] = '@media(max-width:900px){.' . $class . '{grid-template-columns:repeat(2,minmax(0,1fr))!important}}';
        $responsive[] = '@media(max-width:600px){.' . $class . '{grid-template-columns:1fr!important}}';
        return '<div class="grid ' . self::escape($class) . '" style="display:grid;grid-template-columns:repeat(' . max(1, min(4, $columns)) . ',minmax(0,1fr));gap:1.25rem">' . $cards . '</div>';
    }

    private static function style(array $rules, bool $important = false): string
    {
        $out = [];
        foreach ($rules as $key => $value) {
            if (!isset(self::STYLE_MAP[$key]) || (!is_string($value) && !is_int($value) && !is_float($value))) continue;
            if (is_string($value) && preg_match('/(?:url\\s*\\(|expression\\s*\\(|javascript:|[{};<>])/i', $value)) continue;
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
        if ($url === '' || preg_match('/[\\x00-\\x20]/', $url) || str_starts_with($url, '//')) return '';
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
