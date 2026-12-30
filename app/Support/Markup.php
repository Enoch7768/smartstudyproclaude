<?php

declare(strict_types=1);

namespace App\Support;

final class Markup
{
    public static function render(?string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string) $text));
        if ($text === '') {
            return '';
        }
        $html = '';
        foreach (preg_split("/\n{2,}/", $text) ?: [] as $block) {
            $lines = array_map('rtrim', explode("\n", trim($block)));
            if (self::allMatch($lines, '/^[-*]\s+/')) {
                $html .= '<ul>';
                foreach ($lines as $line) {
                    $html .= '<li>' . self::inline(preg_replace('/^[-*]\s+/', '', $line) ?? '') . '</li>';
                }
                $html .= '</ul>';
            } elseif (self::allMatch($lines, '/^\d+[.)]\s+/')) {
                $html .= '<ol>';
                foreach ($lines as $line) {
                    $html .= '<li>' . self::inline(preg_replace('/^\d+[.)]\s+/', '', $line) ?? '') . '</li>';
                }
                $html .= '</ol>';
            } elseif (count($lines) === 1 && preg_match('/^(#{2,3})\s+(.+)$/', $lines[0], $m)) {
                $tag = strlen($m[1]) === 2 ? 'h3' : 'h4';
                $html .= '<' . $tag . '>' . self::inline($m[2]) . '</' . $tag . '>';
            } else {
                $html .= '<p>' . implode('<br>', array_map([self::class, 'inline'], $lines)) . '</p>';
            }
        }
        return $html;
    }

    public static function plain(?string $text): string
    {
        $text = (string) $text;
        $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', $text) ?? $text;
        $text = preg_replace('/[*#]+/', '', $text) ?? $text;
        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    private static function allMatch(array $lines, string $pattern): bool
    {
        foreach ($lines as $line) {
            if (!preg_match($pattern, $line)) {
                return false;
            }
        }
        return $lines !== [];
    }

    private static function inline(string $text): string
    {
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?![*\w])/s', '<em>$1</em>', $text) ?? $text;
        $text = preg_replace_callback(
            '/\[([^\]]+)\]\(([^\s)"\']+)\)/',
            function (array $m): string {
                $url = $m[2];
                if (str_contains($url, '\\') || preg_match('/%5c/i', $url)) {
                    return $m[1];
                }
                // Strict URL scheme whitelist (http, https, mailto, relative starting with /)
                if (!preg_match('/^(https?:\/\/|mailto:|\/(?!\/))/i', $url)) {
                    return $m[1];
                }
                $external = str_starts_with(strtolower($url), 'http');
                return '<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . ($external ? ' rel="noopener noreferrer" target="_blank"' : '') . '>' . $m[1] . '</a>';
            },
            $text
        ) ?? $text;
        return $text;
    }
}
