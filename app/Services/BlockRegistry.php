<?php

declare(strict_types=1);

namespace App\Services;

final class BlockRegistry
{
    public static function types(): array
    {
        $link = ['type' => 'url', 'max' => 200];
        $types = [
            'hero' => [
                'label' => 'Hero',
                'fields' => [
                    'eyebrow' => ['label' => 'Small heading above title', 'type' => 'text', 'max' => 80],
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140, 'required' => true],
                    'subheading' => ['label' => 'Supporting text', 'type' => 'textarea', 'max' => 400],
                    'primary_label' => ['label' => 'Main button label', 'type' => 'text', 'max' => 40],
                    'primary_url' => ['label' => 'Main button link'] + $link,
                    'secondary_label' => ['label' => 'Second button label', 'type' => 'text', 'max' => 40],
                    'secondary_url' => ['label' => 'Second button link'] + $link,
                    'image' => ['label' => 'Image', 'type' => 'media'],
                    'image_alt' => ['label' => 'Image description', 'type' => 'text', 'max' => 160],
                    'image_position' => ['label' => 'Image focal point', 'type' => 'position', 'default' => 'center'],
                    'image_zoom' => ['label' => 'Image zoom', 'type' => 'range', 'min' => 100, 'max' => 180, 'step' => 5, 'default' => 100],
                    'image_fit' => ['label' => 'Image fit', 'type' => 'select', 'options' => ['cover' => 'Fill frame', 'contain' => 'Show entire image'], 'default' => 'cover'],
                    'content_alignment' => ['label' => 'Content alignment', 'type' => 'select', 'options' => ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], 'default' => 'left'],
                    'content_width' => ['label' => 'Text width', 'type' => 'select', 'options' => ['compact' => 'Compact', 'standard' => 'Standard', 'wide' => 'Wide'], 'default' => 'standard'],
                    'hero_height' => ['label' => 'Hero height', 'type' => 'select', 'options' => ['compact' => 'Compact', 'standard' => 'Standard', 'tall' => 'Tall'], 'default' => 'standard'],
                    'overlay_strength' => ['label' => 'Image overlay', 'type' => 'select', 'options' => ['strong' => 'Strong contrast', 'balanced' => 'Balanced', 'soft' => 'Soft'], 'default' => 'strong'],
                ],
            ],
            'about' => [
                'label' => 'About (text and image)',
                'fields' => [
                    'eyebrow' => ['label' => 'Small heading above title', 'type' => 'text', 'max' => 80],
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140, 'required' => true],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 500],
                    'items' => ['label' => 'Key points', 'type' => 'items', 'max_items' => 6, 'fields' => [
                        'title' => ['label' => 'Title', 'type' => 'text', 'max' => 80, 'required' => true],
                        'text' => ['label' => 'Description', 'type' => 'textarea', 'max' => 240],
                    ]],
                    'button_label' => ['label' => 'Button label', 'type' => 'text', 'max' => 40],
                    'button_url' => ['label' => 'Button link'] + $link,
                    'image' => ['label' => 'Image', 'type' => 'media'],
                    'image_alt' => ['label' => 'Image description', 'type' => 'text', 'max' => 160],
                    'image_position' => ['label' => 'Image focal point', 'type' => 'position', 'default' => 'center'],
                    'image_side' => ['label' => 'Image side', 'type' => 'select', 'options' => ['right' => 'Right', 'left' => 'Left'], 'default' => 'right'],
                ],
            ],
            'text' => [
                'label' => 'Text section',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'body' => ['label' => 'Text', 'type' => 'textarea', 'max' => 8000, 'required' => true, 'toolbar' => true, 'help' => 'Use the formatting tools or Markdown. Blank lines start paragraphs; lines starting with - create lists.'],
                ],
            ],
            'features' => [
                'label' => 'Feature list',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                    'items' => ['label' => 'Features', 'type' => 'items', 'max_items' => 8, 'fields' => [
                        'title' => ['label' => 'Title', 'type' => 'text', 'max' => 80, 'required' => true],
                        'text' => ['label' => 'Description', 'type' => 'textarea', 'max' => 300],
                    ]],
                ],
            ],
            'formats' => [
                'label' => 'Learning formats',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                    'items' => ['label' => 'Formats', 'type' => 'items', 'max_items' => 6, 'fields' => [
                        'title' => ['label' => 'Format name', 'type' => 'text', 'max' => 60, 'required' => true],
                        'text' => ['label' => 'Description', 'type' => 'textarea', 'max' => 300],
                    ]],
                ],
            ],
            'stats' => [
                'label' => 'Impact statistics',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                    'items' => ['label' => 'Statistics', 'type' => 'items', 'max_items' => 4, 'fields' => [
                        'value' => ['label' => 'Value', 'type' => 'text', 'max' => 24, 'required' => true],
                        'label' => ['label' => 'Label', 'type' => 'text', 'max' => 80, 'required' => true],
                        'detail' => ['label' => 'Supporting detail', 'type' => 'text', 'max' => 120],
                    ]],
                ],
            ],
            'quote' => [
                'label' => 'Editorial quote',
                'fields' => [
                    'quote' => ['label' => 'Quote', 'type' => 'textarea', 'max' => 1200, 'required' => true],
                    'author' => ['label' => 'Attribution', 'type' => 'text', 'max' => 100],
                    'role' => ['label' => 'Role or context', 'type' => 'text', 'max' => 120],
                ],
            ],
            'gallery' => [
                'label' => 'Image gallery',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                    'items' => ['label' => 'Gallery images', 'type' => 'items', 'max_items' => 8, 'fields' => [
                        'image' => ['label' => 'Image', 'type' => 'media', 'required' => true],
                        'alt' => ['label' => 'Image description', 'type' => 'text', 'max' => 160, 'required' => true],
                        'caption' => ['label' => 'Caption', 'type' => 'text', 'max' => 140],
                        'position' => ['label' => 'Image focal point', 'type' => 'position', 'default' => 'center'],
                        'zoom' => ['label' => 'Image zoom', 'type' => 'range', 'min' => 100, 'max' => 180, 'step' => 5, 'default' => 100],
                        'fit' => ['label' => 'Image fit', 'type' => 'select', 'options' => ['cover' => 'Fill frame', 'contain' => 'Show entire image'], 'default' => 'cover'],
                    ]],
                ],
            ],
            'courses' => [
                'label' => 'Course showcase',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                    'count' => ['label' => 'Number of courses', 'type' => 'int', 'min' => 1, 'max' => 12, 'default' => 3],
                    'category' => ['label' => 'Only this category (optional)', 'type' => 'text', 'max' => 80],
                ],
            ],
            'products' => [
                'label' => 'Product showcase',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                    'count' => ['label' => 'Number of products', 'type' => 'int', 'min' => 1, 'max' => 12, 'default' => 3],
                    'kind' => ['label' => 'Product kind', 'type' => 'select', 'options' => ['any' => 'Digital and physical', 'digital' => 'Digital only', 'physical' => 'Physical only'], 'default' => 'any'],
                ],
            ],
            'faq' => [
                'label' => 'Questions and answers',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'items' => ['label' => 'Questions', 'type' => 'items', 'max_items' => 30, 'fields' => [
                        'question' => ['label' => 'Question', 'type' => 'text', 'max' => 200, 'required' => true],
                        'answer' => ['label' => 'Answer', 'type' => 'textarea', 'max' => 1500, 'required' => true],
                    ]],
                ],
            ],
            'testimonials' => [
                'label' => 'Student feedback',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'items' => ['label' => 'Feedback (only real, permitted quotes)', 'type' => 'items', 'max_items' => 6, 'fields' => [
                        'quote' => ['label' => 'Quote', 'type' => 'textarea', 'max' => 400, 'required' => true],
                        'name' => ['label' => 'Name', 'type' => 'text', 'max' => 80, 'required' => true],
                        'role' => ['label' => 'Role or course', 'type' => 'text', 'max' => 80],
                    ]],
                ],
            ],
            'cta' => [
                'label' => 'Call to action',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140, 'required' => true],
                    'text' => ['label' => 'Supporting text', 'type' => 'textarea', 'max' => 300],
                    'button_label' => ['label' => 'Button label', 'type' => 'text', 'max' => 40, 'required' => true],
                    'button_url' => ['label' => 'Button link', 'required' => true] + $link,
                ],
            ],
            'image' => [
                'label' => 'Image',
                'fields' => [
                    'image' => ['label' => 'Image', 'type' => 'media', 'required' => true],
                    'alt' => ['label' => 'Image description', 'type' => 'text', 'max' => 160, 'required' => true],
                    'caption' => ['label' => 'Caption', 'type' => 'text', 'max' => 200],
                    'image_position' => ['label' => 'Image focal point', 'type' => 'position', 'default' => 'center'],
                    'image_zoom' => ['label' => 'Image zoom', 'type' => 'range', 'min' => 100, 'max' => 180, 'step' => 5, 'default' => 100],
                    'image_fit' => ['label' => 'Image fit', 'type' => 'select', 'options' => ['cover' => 'Fill frame', 'contain' => 'Show entire image'], 'default' => 'cover'],
                ],
            ],
            'contact' => [
                'label' => 'Contact form',
                'fields' => [
                    'heading' => ['label' => 'Heading', 'type' => 'text', 'max' => 140],
                    'intro' => ['label' => 'Intro', 'type' => 'textarea', 'max' => 400],
                ],
            ],
        ];
        $layoutFields = [
            'section_background' => ['label' => 'Section background', 'type' => 'select', 'options' => ['default' => 'Theme default', 'soft' => 'Soft surface', 'surface' => 'Clean surface'], 'default' => 'default'],
            'section_spacing' => ['label' => 'Section spacing', 'type' => 'select', 'options' => ['compact' => 'Compact', 'standard' => 'Standard', 'spacious' => 'Spacious'], 'default' => 'standard'],
            'section_width' => ['label' => 'Content width', 'type' => 'select', 'options' => ['narrow' => 'Narrow', 'standard' => 'Standard', 'wide' => 'Wide', 'full' => 'Full width'], 'default' => 'standard'],
            'section_alignment' => ['label' => 'Section alignment', 'type' => 'select', 'options' => ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], 'default' => 'left'],
            'tablet_section_width' => ['label' => 'Tablet · content width', 'type' => 'select', 'options' => ['inherit' => 'Use desktop', 'narrow' => 'Narrow', 'standard' => 'Standard', 'wide' => 'Wide', 'full' => 'Full width'], 'default' => 'inherit'],
            'tablet_section_spacing' => ['label' => 'Tablet · section spacing', 'type' => 'select', 'options' => ['inherit' => 'Use desktop', 'compact' => 'Compact', 'standard' => 'Standard', 'spacious' => 'Spacious'], 'default' => 'inherit'],
            'tablet_section_alignment' => ['label' => 'Tablet · alignment', 'type' => 'select', 'options' => ['inherit' => 'Use desktop', 'left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], 'default' => 'inherit'],
            'tablet_section_visibility' => ['label' => 'Tablet · visibility', 'type' => 'select', 'options' => ['show' => 'Show section', 'hide' => 'Hide section'], 'default' => 'show'],
            'mobile_section_width' => ['label' => 'Mobile · content width', 'type' => 'select', 'options' => ['inherit' => 'Use desktop', 'narrow' => 'Narrow', 'standard' => 'Standard', 'wide' => 'Wide', 'full' => 'Full width'], 'default' => 'inherit'],
            'mobile_section_spacing' => ['label' => 'Mobile · section spacing', 'type' => 'select', 'options' => ['inherit' => 'Use desktop', 'compact' => 'Compact', 'standard' => 'Standard', 'spacious' => 'Spacious'], 'default' => 'inherit'],
            'mobile_section_alignment' => ['label' => 'Mobile · alignment', 'type' => 'select', 'options' => ['inherit' => 'Use desktop', 'left' => 'Left', 'center' => 'Centre', 'right' => 'Right'], 'default' => 'inherit'],
            'mobile_section_visibility' => ['label' => 'Mobile · visibility', 'type' => 'select', 'options' => ['show' => 'Show section', 'hide' => 'Hide section'], 'default' => 'show'],
        ];
        foreach ($types as &$definition) {
            $definition['fields'] = $definition['fields'] + $layoutFields;
        }
        unset($definition);
        return $types;
    }

    public static function exists(string $type): bool
    {
        return isset(self::types()[$type]);
    }

    public static function defaults(string $type): array
    {
        $out = [];
        foreach (self::types()[$type]['fields'] ?? [] as $name => $field) {
            $out[$name] = $field['type'] === 'items' ? [] : ($field['default'] ?? '');
        }
        return $out;
    }

    public static function sanitize(string $type, array $input): array
    {
        $schema = self::types()[$type]['fields'] ?? null;
        if ($schema === null) {
            return [[], ['_type' => 'Unknown block type.']];
        }
        return self::sanitizeFields($schema, $input);
    }

    private static function sanitizeFields(array $schema, array $input): array
    {
        $clean = [];
        $errors = [];
        foreach ($schema as $name => $field) {
            $raw = $input[$name] ?? null;
            if ($field['type'] === 'items') {
                $rows = [];
                foreach (is_array($raw) ? $raw : [] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $filled = array_filter($row, fn ($v) => is_string($v) && trim($v) !== '');
                    if (!$filled) {
                        continue;
                    }
                    [$cleanRow, $rowErrors] = self::sanitizeFields($field['fields'], $row);
                    if ($rowErrors) {
                        $errors[$name] = $field['label'] . ': ' . reset($rowErrors);
                        continue;
                    }
                    $rows[] = $cleanRow;
                }
                if (count($rows) > ($field['max_items'] ?? 10)) {
                    $errors[$name] = $field['label'] . ' allows at most ' . ($field['max_items'] ?? 10) . ' entries.';
                }
                $clean[$name] = $rows;
                continue;
            }
            $value = is_string($raw) ? trim($raw) : '';
            $label = $field['label'];
            if ($value === '') {
                if (!empty($field['required'])) {
                    $errors[$name] = $label . ' is required.';
                }
                $clean[$name] = in_array($field['type'], ['int', 'position', 'range'], true) ? ($field['default'] ?? ($field['type'] === 'position' ? 'center' : 0)) : '';
                continue;
            }
            switch ($field['type']) {
                case 'text':
                case 'textarea':
                    if (mb_strlen($value) > ($field['max'] ?? 255)) {
                        $errors[$name] = $label . ' is too long (maximum ' . $field['max'] . ' characters).';
                    }
                    $clean[$name] = $field['type'] === 'text' ? preg_replace('/\s+/', ' ', $value) : str_replace("\r\n", "\n", $value);
                    break;
                case 'url':
                    if (!SettingsService::validNavUrl($value) || mb_strlen($value) > ($field['max'] ?? 200)) {
                        $errors[$name] = $label . ' must be a site path like /courses or a full https:// address.';
                    }
                    $clean[$name] = $value;
                    break;
                case 'int':
                case 'range':
                    $minimum = (int) ($field['min'] ?? 0);
                    $maximum = (int) ($field['max'] ?? 1000);
                    $step = max(1, (int) ($field['step'] ?? 1));
                    if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $minimum || (int) $value > $maximum || ($field['type'] === 'range' && ((int) $value - $minimum) % $step !== 0)) {
                        $errors[$name] = $label . ' must be between ' . $minimum . ' and ' . $maximum . ($field['type'] === 'range' ? ' in steps of ' . $step : '') . '.';
                    }
                    $clean[$name] = (int) $value;
                    break;
                case 'position':
                    if (!in_array($value, ['left top', 'center top', 'right top', 'left center', 'center', 'right center', 'left bottom', 'center bottom', 'right bottom', 'top', 'bottom', 'left', 'right'], true)) {
                        $errors[$name] = 'Choose a valid image focal point.';
                    }
                    $clean[$name] = $value;
                    break;
                case 'select':
                    if (!isset($field['options'][$value])) {
                        $errors[$name] = 'Choose a valid option for ' . strtolower($label) . '.';
                    }
                    $clean[$name] = $value;
                    break;
                case 'media':
                    $media = (new MediaService())->findByPublicId($value);
                    if (!$media || $media['visibility'] !== 'public' || $media['media_category'] !== 'images') {
                        $errors[$name] = $label . ' must be a public image from the media library.';
                    }
                    $clean[$name] = $value;
                    break;
            }
        }
        return [$clean, $errors];
    }
}
