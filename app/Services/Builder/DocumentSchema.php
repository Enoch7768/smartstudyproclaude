<?php

declare(strict_types=1);

namespace App\Services\Builder;

final class DocumentSchema
{
    public const VERSION = 1;
    public const NODE_TYPES = [
        'section', 'container', 'grid', 'stack', 'text', 'heading', 'button',
        'image', 'gallery', 'video', 'form', 'nav', 'product-grid', 'repeater', 'spacer', 'divider', 'shape', 'site-actions', 'site-footer-info', 'site-copyright', 'legacy-block', 'shared-component',
    ];

    private const PROP_KEYS = [
        'section' => ['label', 'tag', 'background', 'anchor', 'ariaLabel'],
        'container' => ['maxWidth', 'width', 'tag'],
        'grid' => ['columns', 'rows', 'gap'],
        'stack' => ['direction', 'gap', 'align', 'justify'],
        'text' => ['text', 'richText', 'tag', 'align'],
        'heading' => ['text', 'richText', 'level', 'tag', 'align'],
        'button' => ['text', 'label', 'url', 'target', 'variant'],
        'image' => ['src', 'alt', 'caption', 'fit', 'position', 'width', 'height', 'aspectRatio', 'zoom', 'focalX', 'focalY'],
        'gallery' => ['items', 'columns', 'gap'],
        'video' => ['src', 'poster', 'title', 'provider'],
        'form' => ['formId', 'title', 'submitLabel'],
        'nav' => ['menuId', 'orientation', 'label', 'primary'],
        'product-grid' => ['collectionId', 'limit', 'columns', 'title'],
        'repeater' => ['source', 'limit', 'columns', 'emptyText'],
        'spacer' => ['height'],
        'divider' => ['orientation', 'label'],
        'shape' => ['shape', 'label'],
        'site-actions' => ['showThemeToggle', 'showCart', 'showAccount', 'showCta', 'showMobileMenu', 'ctaLabel', 'ctaUrl'],
        'site-footer-info' => ['showContact', 'showSocial', 'showOfferings'],
        'site-copyright' => [],
        'shared-component' => ['componentId', 'name'],
        'legacy-block' => ['blockType', 'content', 'reusableId'],
    ];

    private const STYLE_KEYS = [
        'width', 'maxWidth', 'minWidth', 'height', 'minHeight', 'maxHeight',
        'margin', 'marginTop', 'marginRight', 'marginBottom', 'marginLeft',
        'padding', 'paddingTop', 'paddingRight', 'paddingBottom', 'paddingLeft',
        'gap', 'rowGap', 'columnGap', 'fontFamily', 'fontSize', 'fontWeight',
        'lineHeight', 'letterSpacing', 'textAlign', 'textTransform',
        'color', 'backgroundColor', 'borderColor', 'borderWidth', 'borderStyle',
        'borderRadius', 'boxShadow', 'display', 'flexDirection', 'flexWrap',
        'alignItems', 'justifyContent', 'gridTemplateColumns', 'gridTemplateRows', 'gridColumn', 'gridRow', 'gridAutoRows',
        'objectFit', 'objectPosition', 'opacity', 'overflow', 'position',
        'top', 'right', 'bottom', 'left', 'zIndex',
    ];

    private const THEME_TOKENS = [
        'color.brand', 'color.accent', 'color.text', 'color.muted',
        'color.surface', 'color.surfaceAlt', 'color.border',
        'font.body', 'font.heading', 'radius.small', 'radius.medium',
        'radius.large', 'space.section',
    ];

    public static function validate(array $document): array
    {
        $errors = [];
        if (array_diff(array_keys($document), ['schema_version', 'page_id', 'revision', 'theme', 'nodes'])) {
            $errors[] = 'Document contains unsupported top-level properties.';
        }
        $version = $document['schema_version'] ?? self::VERSION;
        if ($version !== self::VERSION) {
            $errors[] = 'Unsupported document schema version.';
        }
        if (isset($document['page_id']) && (!is_int($document['page_id']) || $document['page_id'] < 1)) {
            $errors[] = 'Page identity is invalid.';
        }
        if (isset($document['revision']) && (!is_int($document['revision']) || $document['revision'] < 0)) {
            $errors[] = 'Document revision is invalid.';
        }
        if (!isset($document['nodes']) || !is_array($document['nodes']) || !array_is_list($document['nodes'])) {
            $errors[] = 'Document nodes must be an ordered list.';
        }
        if (!isset($document['theme']) || !is_array($document['theme'])) {
            $errors[] = 'Document theme must be an object.';
        } else {
            self::validateTheme($document['theme'], $errors);
        }

        $seen = [];
        $count = 0;
        foreach (($document['nodes'] ?? []) as $index => $node) {
            self::validateNode($node, '$.nodes[' . $index . ']', 1, $seen, $count, $errors);
        }
        if ($count > 1000) {
            $errors[] = 'A page cannot contain more than 1,000 nodes.';
        }
        if (strlen((string) json_encode($document, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) > 2097152) {
            $errors[] = 'The page document exceeds the 2 MB limit.';
        }
        return array_values(array_unique($errors));
    }

    public static function empty(int $pageId): array
    {
        return [
            'schema_version' => self::VERSION,
            'page_id' => $pageId,
            'revision' => 0,
            'theme' => ['tokens' => []],
            'nodes' => [],
        ];
    }

    private static function validateTheme(array $theme, array &$errors): void
    {
        if (array_diff(array_keys($theme), ['tokens'])) {
            $errors[] = 'Theme contains unsupported properties.';
        }
        $tokens = $theme['tokens'] ?? [];
        if (!is_array($tokens) || count($tokens) > count(self::THEME_TOKENS)) {
            $errors[] = 'Theme tokens are invalid.';
            return;
        }
        foreach ($tokens as $name => $value) {
            if (!in_array($name, self::THEME_TOKENS, true) || !is_string($value) || strlen($value) > 120 || !self::safeCssValue($value)) {
                $errors[] = 'Theme contains an unsupported or unsafe token.';
            }
        }
    }

    private static function validateNode(mixed $node, string $path, int $depth, array &$seen, int &$count, array &$errors): void
    {
        $count++;
        if ($count > 1000) {
            return;
        }
        if ($depth > 24) {
            $errors[] = $path . ' exceeds the maximum nesting depth.';
            return;
        }
        if (!is_array($node) || array_is_list($node)) {
            $errors[] = $path . ' must be a node object.';
            return;
        }
        $allowed = ['id', 'type', 'props', 'style', 'children'];
        if (array_diff(array_keys($node), $allowed)) {
            $errors[] = $path . ' contains unsupported node fields.';
        }
        $id = $node['id'] ?? null;
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) || isset($seen[$id])) {
            $errors[] = $path . ' has an invalid or duplicate node ID.';
        } else {
            $seen[$id] = true;
        }
        $type = $node['type'] ?? null;
        if (!is_string($type) || !in_array($type, self::NODE_TYPES, true)) {
            $errors[] = $path . ' has an unsupported node type.';
            return;
        }
        $props = $node['props'] ?? [];
        if (!is_array($props) || array_is_list($props) && $props !== []) {
            $errors[] = $path . '.props must be an object.';
        } else {
            $unsupported = array_diff(array_keys($props), self::PROP_KEYS[$type]);
            if ($unsupported) {
                $errors[] = $path . '.props contains unsupported properties.';
            }
            self::validateValues($props, $path . '.props', $errors);
            if ($type === 'legacy-block') {
                $legacyType = $props['blockType'] ?? '';
                $legacyContent = $props['content'] ?? null;
                $reusableId = $props['reusableId'] ?? null;
                if ($reusableId !== null && (!is_int($reusableId) || $reusableId < 1)) $errors[] = $path . ' contains an invalid reusable block reference.';
                if (!is_string($legacyType) || !\App\Services\BlockRegistry::exists($legacyType) || !is_array($legacyContent)) {
                    $errors[] = $path . ' contains an invalid legacy CMS block.';
                } else {
                    [, $legacyErrors] = \App\Services\BlockRegistry::sanitize($legacyType, $legacyContent);
                    if ($legacyErrors) {
                        $errors[] = $path . ' contains invalid legacy CMS content.';
                    }
                }
            }
            if ($type === 'shared-component' && (!isset($props['componentId']) || !is_int($props['componentId']) || $props['componentId'] < 1)) $errors[] = $path . ' has an invalid shared component reference.';
            if ($type === 'nav' && isset($props['primary']) && !is_bool($props['primary'])) $errors[] = $path . ' has an invalid primary navigation setting.';
            if ($type === 'site-actions') {
                foreach (['showThemeToggle', 'showCart', 'showAccount', 'showCta', 'showMobileMenu'] as $key) if (isset($props[$key]) && !is_bool($props[$key])) $errors[] = $path . ' has an invalid site action setting.';
                if (isset($props['ctaUrl']) && (!is_string($props['ctaUrl']) || !self::safeUrl($props['ctaUrl']))) $errors[] = $path . ' has an unsafe call-to-action link.';
            }
            if ($type === 'site-footer-info') {
                foreach (['showContact', 'showSocial', 'showOfferings'] as $key) if (isset($props[$key]) && !is_bool($props[$key])) $errors[] = $path . ' has an invalid footer information setting.';
            }
            if ($type === 'form' && isset($props['formId']) && $props['formId'] !== 'contact') $errors[] = $path . ' has an unsupported form type.';
            if ($type === 'nav' && isset($props['menuId']) && !in_array($props['menuId'], ['nav_main', 'nav_footer'], true)) $errors[] = $path . ' has an unsupported navigation menu.';
            if ($type === 'nav' && isset($props['orientation']) && !in_array($props['orientation'], ['horizontal', 'vertical'], true)) $errors[] = $path . ' has an invalid navigation orientation.';
            if ($type === 'repeater' && isset($props['source']) && !in_array($props['source'], ['products', 'courses'], true)) $errors[] = $path . ' has an unsupported collection source.';
            if (in_array($type, ['product-grid', 'repeater'], true)) {
                if (isset($props['limit']) && (!is_numeric($props['limit']) || (int) $props['limit'] < 1 || (int) $props['limit'] > 12)) $errors[] = $path . ' has an invalid collection limit.';
                if (isset($props['columns']) && (!is_numeric($props['columns']) || (int) $props['columns'] < 1 || (int) $props['columns'] > 4)) $errors[] = $path . ' has an invalid collection column count.';
            }
            if ($type === 'divider' && isset($props['orientation']) && !in_array($props['orientation'], ['horizontal', 'vertical'], true)) $errors[] = $path . ' has an invalid divider orientation.';
            if ($type === 'shape' && isset($props['shape']) && !in_array($props['shape'], ['rectangle', 'circle', 'pill'], true)) $errors[] = $path . ' has an invalid shape type.';
            if ($type === 'image' && isset($props['position']) && !in_array($props['position'], ['left top', 'center top', 'right top', 'left center', 'center', 'right center', 'left bottom', 'center bottom', 'right bottom'], true)) $errors[] = $path . ' has an invalid image focal point.';
            if ($type === 'image' && isset($props['aspectRatio']) && !in_array($props['aspectRatio'], ['auto', '1 / 1', '4 / 3', '3 / 2', '16 / 9', '3 / 4', '2 / 3'], true)) $errors[] = $path . ' has an invalid image frame ratio.';
            if ($type === 'image') {
                foreach (['zoom' => [1, 3], 'focalX' => [0, 100], 'focalY' => [0, 100]] as $key => [$min, $max]) {
                    if (isset($props[$key]) && (!is_numeric($props[$key]) || (float) $props[$key] < $min || (float) $props[$key] > $max)) $errors[] = $path . ' has an invalid image framing value.';
                }
            }
            if ($type === 'heading' && isset($props['level']) && !in_array($props['level'], [1, 2, 3, 4, 5, 6], true)) {
                $errors[] = $path . ' heading level must be between 1 and 6.';
            }
            if (isset($props['url']) && (!is_string($props['url']) || !self::safeBoundUrl($props['url'], 'url'))) {
                $errors[] = $path . ' contains an unsafe link.';
            }
            if (isset($props['src']) && (!is_string($props['src']) || !self::safeBoundUrl($props['src'], 'image'))) {
                $errors[] = $path . ' contains an unsafe media URL.';
            }
        }

        $style = $node['style'] ?? [];
        if (!is_array($style) || array_is_list($style) && $style !== []) {
            $errors[] = $path . '.style must be an object.';
        } else {
            if (array_diff(array_keys($style), ['desktop', 'tablet', 'mobile'])) {
                $errors[] = $path . '.style contains an unsupported breakpoint.';
            }
            foreach ($style as $breakpoint => $rules) {
                if (!is_array($rules) || array_is_list($rules) && $rules !== []) {
                    $errors[] = $path . '.style.' . $breakpoint . ' must be an object.';
                    continue;
                }
                foreach ($rules as $property => $value) {
                    if (!in_array($property, self::STYLE_KEYS, true) || !self::validStyleValue($property, $value)) {
                        $errors[] = $path . '.style.' . $breakpoint . ' contains an invalid style declaration.';
                        break;
                    }
                }
            }
        }

        $children = $node['children'] ?? [];
        if (!is_array($children) || !array_is_list($children)) {
            $errors[] = $path . '.children must be an ordered list.';
            return;
        }
        foreach ($children as $index => $child) {
            self::validateNode($child, $path . '.children[' . $index . ']', $depth + 1, $seen, $count, $errors);
        }
    }

    private static function validateValues(array $values, string $path, array &$errors, int $depth = 0): void
    {
        if ($depth > 6) {
            $errors[] = $path . ' is nested too deeply.';
            return;
        }
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                if (count($value) > 100) {
                    $errors[] = $path . ' contains too many entries.';
                    continue;
                }
                if (!array_is_list($value) && $value !== []) {
                    foreach ($value as $childKey => $childValue) {
                        if (!is_string($childKey) || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{0,63}$/', $childKey)) {
                            $errors[] = $path . ' contains an invalid property name.';
                            continue;
                        }
                        self::validateValues([$childKey => $childValue], $path . '.' . $key, $errors, $depth + 1);
                    }
                } else {
                    self::validateValues($value, $path . '.' . $key, $errors, $depth + 1);
                }
            } elseif (is_string($value)) {
                if (strlen($value) > 10000 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value)) {
                    $errors[] = $path . ' contains invalid text.';
                }
            } elseif (!is_int($value) && !is_float($value) && !is_bool($value) && $value !== null) {
                $errors[] = $path . ' contains an unsupported value.';
            }
        }
    }

    private static function validStyleValue(string $property, mixed $value): bool
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) && abs((float) $value) <= 100000;
        }
        if (!is_string($value) || strlen($value) > 120 || !self::safeCssValue($value)) {
            return false;
        }
        if ($property === 'textAlign') {
            return in_array($value, ['left', 'center', 'right', 'justify', 'start', 'end'], true);
        }
        if ($property === 'gridColumn') {
            return is_string($value) && preg_match('/^([1-9]|1[0-2]) \/ span ([1-9]|1[0-2])$/D', $value, $m) === 1 && $m[1] + $m[2] <= 13;
        }
        if ($property === 'gridRow') {
            return is_string($value) && preg_match('/^[1-9][0-9]{0,2} \/ span [1-9][0-9]?$/D', $value) === 1;
        }
        if ($property === 'gridAutoRows') {
            return $value === 'minmax(40px,auto)';
        }
        if ($property === 'display') {
            return in_array($value, ['block', 'inline', 'inline-block', 'flex', 'grid', 'none'], true);
        }
        if ($property === 'position') {
            return in_array($value, ['static', 'relative', 'absolute', 'sticky'], true);
        }
        if ($property === 'fontWeight') {
            return in_array($value, ['normal', 'bold', 'lighter', 'bolder', '300', '400', '500', '600', '700', '800', '900'], true);
        }
        if ($property === 'objectFit') {
            return in_array($value, ['cover', 'contain', 'fill', 'none', 'scale-down'], true);
        }
        if ($property === 'overflow') {
            return in_array($value, ['visible', 'hidden', 'clip', 'auto', 'scroll'], true);
        }
        return preg_match('/^[A-Za-z0-9#(),.%\s\/_-]+$/', $value) === 1;
    }

    private static function safeCssValue(string $value): bool
    {
        return !preg_match('/(?:url\\s*\\(|expression\\s*\\(|javascript:|@import|[{};<>]|\\/\\*|\\*\\/)/i', $value) && !str_contains($value, chr(92));
    }

    private static function safeBoundUrl(string $url, string $field): bool
    {
        return self::safeUrl($url) || preg_match('/^\\{\\{\\s*item\\.' . preg_quote($field, '/') . '\\s*\\}\\}$/D', $url) === 1;
    }

    private static function safeUrl(string $url): bool
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//') || str_contains($url, '\\') || preg_match('/%5c/i', $url) || preg_match('/[\x00-\x20]/', $url)) {
            return false;
        }
        if (str_starts_with($url, '/') || str_starts_with($url, '#')) {
            return true;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['https', 'mailto', 'tel'], true);
    }
}
