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
        return '.ssp-builder-document{' . implode(';', $vars) . ';color:var(--ssp-builder-color-text,#20212a);font-family:var(--ssp-builder-font-body,inherit)}.ssp-builder-document h1,.ssp-builder-document h2,.ssp-builder-document h3,.ssp-builder-document h4,.ssp-builder-document h5,.ssp-builder-document h6{font-family:var(--ssp-builder-font-heading,inherit)}';
    }
}
