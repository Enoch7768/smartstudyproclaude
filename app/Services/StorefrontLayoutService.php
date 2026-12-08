<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;
use RuntimeException;

final class StorefrontLayoutService
{
    private const DEFINITIONS = [
        'catalogue' => [
            'filters' => 'Search and filters',
            'results' => 'Product results',
        ],
        'product' => [
            'gallery' => 'Product image',
            'description' => 'Product description',
            'purchase' => 'Purchase and access panel',
            'related' => 'Related resources',
        ],
        'course' => [
            'cover' => 'Course cover',
            'description' => 'Course overview',
            'outcomes' => 'Learning outcomes',
            'requirements' => 'What students need',
            'curriculum' => 'Course curriculum',
            'sessions' => 'Upcoming sessions',
            'enrollment' => 'Enrollment panel',
        ],
    ];

    public function copy(): array
    {
        $defaults = [
            'catalogue_heading' => 'Products',
            'catalogue_intro' => 'Explore educational books, study guides and digital learning materials. Each product page explains the available access or delivery options.',
            'product_description_heading' => 'Made to be used.',
            'product_related_heading' => 'Related resources',
            'course_description_heading' => 'About this course',
            'course_outcomes_heading' => "What you'll leave knowing",
            'course_requirements_heading' => "What you'll need",
            'course_curriculum_heading' => 'Inside the course',
            'course_sessions_heading' => 'Upcoming sessions',
        ];
        $stored = db()->value('SELECT setting_value FROM site_settings WHERE setting_key = ?', ['storefront_copy']);
        $decoded = is_string($stored) ? json_decode($stored, true) : null;
        if (!is_array($decoded)) {
            return $defaults;
        }
        $copy = array_merge($defaults, array_intersect_key($decoded, $defaults));
        foreach ($defaults as $key => $fallback) {
            if (!is_string($copy[$key] ?? null) || trim($copy[$key]) === '') $copy[$key] = $fallback;
        }
        if (($copy['catalogue_heading'] ?? '') === 'Products & Learning Resources') {
            $copy['catalogue_heading'] = 'Products';
        }
        if (($copy['catalogue_intro'] ?? '') === 'Digital guides, books and course materials. Read online, download a file or order a physical copy for delivery.') {
            $copy['catalogue_intro'] = $defaults['catalogue_intro'];
        }
        return $copy;
    }

    public function saveCopy(array $input): void
    {
        $copy = [];
        $current = $this->copy();
        foreach (['catalogue_heading' => 140, 'catalogue_intro' => 300, 'product_description_heading' => 100, 'product_related_heading' => 100, 'course_description_heading' => 100, 'course_outcomes_heading' => 100, 'course_requirements_heading' => 100, 'course_curriculum_heading' => 100, 'course_sessions_heading' => 100] as $key => $max) {
            $value = trim((string) ($input[$key] ?? $current[$key] ?? ''));
            if ($value === '' || mb_strlen($value) > $max) throw new RuntimeException('Storefront copy is required and must fit its field limit.');
            $copy[$key] = $value;
        }
        $key = 'storefront_copy';
        $value = json_encode($copy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now = Clock::nowUtc();
        if (db()->value('SELECT 1 FROM site_settings WHERE setting_key = ?', [$key])) {
            db()->update('site_settings', ['setting_value' => $value, 'value_type' => 'json', 'is_public' => 1, 'updated_at' => $now], 'setting_key = ?', [$key]);
        } else {
            db()->insert('site_settings', ['setting_key' => $key, 'setting_value' => $value, 'value_type' => 'json', 'is_public' => 1, 'updated_at' => $now]);
        }
    }

    public function get(string $type): array
    {
        $definitions = self::DEFINITIONS[$type] ?? null;
        if (!$definitions) throw new RuntimeException('Unknown storefront layout.');
        $stored = db()->value('SELECT setting_value FROM site_settings WHERE setting_key = ?', ['storefront_' . $type . '_layout']);
        $decoded = is_string($stored) ? json_decode($stored, true) : null;
        $order = is_array($decoded['order'] ?? null) ? $decoded['order'] : array_keys($definitions);
        $visible = is_array($decoded['visible'] ?? null) ? $decoded['visible'] : array_keys($definitions);
        $order = array_values(array_filter($order, fn ($id) => is_string($id) && array_key_exists($id, $definitions)));
        foreach (array_keys($definitions) as $id) if (!in_array($id, $order, true)) $order[] = $id;
        return array_map(fn ($id) => ['id' => $id, 'label' => $definitions[$id], 'visible' => in_array($id, $visible, true) || ($type === 'product' && $id === 'purchase') || ($type === 'catalogue' && $id === 'results') || ($type === 'course' && $id === 'enrollment')], $order);
    }

    public function save(string $type, array $order, array $visible): void
    {
        $definitions = self::DEFINITIONS[$type] ?? null;
        if (!$definitions) throw new RuntimeException('Unknown storefront layout.');
        $allowed = array_keys($definitions);
        $order = array_values(array_map('strval', $order));
        $sorted = $order;
        $expected = $allowed;
        sort($sorted);
        sort($expected);
        if (count($order) !== count($allowed) || count(array_unique($order)) !== count($order) || $sorted !== $expected) {
            throw new RuntimeException('The storefront section order is invalid.');
        }
        $visible = array_values(array_intersect(array_map('strval', $visible), $allowed));
        if ($type === 'product' && !in_array('purchase', $visible, true)) {
            throw new RuntimeException('The purchase panel must remain available to customers.');
        }
        if ($type === 'catalogue' && !in_array('results', $visible, true)) {
            throw new RuntimeException('Product results must remain available to customers.');
        }
        if ($type === 'course' && !in_array('enrollment', $visible, true)) {
            throw new RuntimeException('The course enrollment panel must remain available to students.');
        }
        $key = 'storefront_' . $type . '_layout';
        $value = json_encode(['order' => $order, 'visible' => $visible], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $now = Clock::nowUtc();
        if (db()->value('SELECT 1 FROM site_settings WHERE setting_key = ?', [$key])) {
            db()->update('site_settings', ['setting_value' => $value, 'value_type' => 'json', 'is_public' => 1, 'updated_at' => $now], 'setting_key = ?', [$key]);
        } else {
            db()->insert('site_settings', ['setting_key' => $key, 'setting_value' => $value, 'value_type' => 'json', 'is_public' => 1, 'updated_at' => $now]);
        }
    }
}
