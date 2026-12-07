<?php

declare(strict_types=1);

namespace App\Services\Builder;

use App\Support\Clock;
use RuntimeException;

final class BuilderThemeService
{
    private const DEFAULTS = [
        'color.brand' => '#0C086B',
        'color.accent' => '#E66A00',
        'color.text' => '#20212A',
        'color.muted' => '#646875',
        'color.surface' => '#FFFFFF',
        'color.surfaceAlt' => '#F3F4F6',
        'color.border' => '#E3E4E8',
        'font.body' => 'Plus Jakarta Sans, sans-serif',
        'font.heading' => 'Outfit, sans-serif',
    ];

    public function get(): array
    {
        $row = db()->one('SELECT revision, tokens_json FROM site_builder_theme WHERE id = 1');
        $tokens = $row ? json_decode((string) $row['tokens_json'], true) : [];
        $tokens = array_merge(self::DEFAULTS, is_array($tokens) ? $tokens : []);
        if (($tokens['font.body'] ?? '') === 'Plus Jakarta Sans') $tokens['font.body'] = 'Plus Jakarta Sans, sans-serif';
        if (($tokens['font.heading'] ?? '') === 'Outfit') $tokens['font.heading'] = 'Outfit, sans-serif';
        return ['revision' => (int) ($row['revision'] ?? 1), 'tokens' => $tokens];
    }

    public function save(array $updates, int $baseRevision, ?int $userId): array
    {
        if (!$updates) throw new RuntimeException('Choose at least one theme setting to change.', 422);
        $current = $this->get();
        if ($baseRevision !== $current['revision']) throw new RuntimeException('The site theme changed in another editor. Reload the theme panel before saving.', 409);
        $tokens = $current['tokens'];
        foreach ($updates as $key => $value) {
            if (!array_key_exists($key, self::DEFAULTS) || !is_string($value)) throw new RuntimeException('This theme setting is not supported.', 422);
            if (str_starts_with($key, 'color.') && !preg_match('/^#[0-9a-f]{6}$/i', $value)) throw new RuntimeException('Choose a valid six-digit colour.', 422);
            if (str_starts_with($key, 'font.') && !in_array($value, ['Arial, sans-serif', 'system-ui, sans-serif', 'Georgia, serif', 'Plus Jakarta Sans, sans-serif', 'Outfit, sans-serif'], true)) throw new RuntimeException('Choose a supported font family.', 422);
            $tokens[$key] = $value;
        }
        $json = json_encode($tokens, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) throw new RuntimeException('The site theme could not be saved.', 422);
        $updated = db()->execute('UPDATE site_builder_theme SET revision = revision + 1, tokens_json = ?, updated_by = ?, updated_at = ? WHERE id = 1 AND revision = ?', [$json, $userId, Clock::nowUtc(), $baseRevision]);
        if ($updated !== 1) throw new RuntimeException('The site theme changed in another editor. Reload the theme panel before saving.', 409);
        return $this->get();
    }

    public function css(): string
    {
        $tokens = $this->get()['tokens'];
        $vars = [];
        foreach ($tokens as $key => $value) {
            if (is_string($value) && preg_match('/^[A-Za-z0-9#(),.%\\s\\/_-]+$/', $value)) {
                $vars[] = '--ssp-builder-' . str_replace('.', '-', $key) . ':' . $value;
            }
        }
        $vars = implode(';', $vars);
        $site = '.ssp-public-site{' . $vars
            . ';--navy:var(--ssp-builder-color-brand,#0c086b)'
            . ';--orange:var(--ssp-builder-color-accent,#e66a00)'
            . ';--bg:var(--ssp-builder-color-surface,#fff)'
            . ';--surface:var(--ssp-builder-color-surface,#fff)'
            . ';--surface-2:var(--ssp-builder-color-surfaceAlt,#f3f4f6)'
            . ';--surface-3:var(--ssp-builder-color-surfaceAlt,#f3f4f6)'
            . ';--ink:var(--ssp-builder-color-text,#20212a)'
            . ';--heading:var(--ssp-builder-color-brand,#0c086b)'
            . ';--muted:var(--ssp-builder-color-muted,#646875)'
            . ';--line:var(--ssp-builder-color-border,#e3e4e8)'
            . ';--line-strong:var(--ssp-builder-color-border,#e3e4e8)'
            . ';--primary:var(--ssp-builder-color-brand,#0c086b)'
            . ';--primary-hover:var(--ssp-builder-color-brand,#0c086b)'
            . ';--on-primary:' . self::contrastText((string) $tokens['color.brand'])
            . ';--accent:var(--ssp-builder-color-accent,#e66a00)'
            . ';--accent-hover:var(--ssp-builder-color-accent,#e66a00)'
            . ';--on-accent:' . self::contrastText((string) $tokens['color.accent'])
            . ';--secondary:var(--ssp-builder-color-accent,#e66a00)'
            . ';--font-body:var(--ssp-builder-font-body,inherit)'
            . ';--font-display:var(--ssp-builder-font-heading,inherit)}';
        $document = '.ssp-builder-document{' . $vars . ';color:var(--ssp-builder-color-text,#20212a);font-family:var(--ssp-builder-font-body,inherit)}'
            . '.ssp-builder-document h1,.ssp-builder-document h2,.ssp-builder-document h3,.ssp-builder-document h4,.ssp-builder-document h5,.ssp-builder-document h6{font-family:var(--ssp-builder-font-heading,inherit)}';
        return $site . $document;
    }

    private static function contrastText(string $hex): string
    {
        if (!preg_match('/^#([0-9a-f]{6})$/i', $hex, $match)) return '#FFFFFF';
        $channels = array_map(static fn(string $part): float => hexdec($part) / 255, str_split($match[1], 2));
        $linear = array_map(static fn(float $value): float => $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4, $channels);
        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
        return $luminance > 0.179 ? '#172033' : '#FFFFFF';
    }
}
