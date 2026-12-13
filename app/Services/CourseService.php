<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\Clock;
use App\Support\Str;

final class CourseService
{
    public const PRICE_SQL = "CASE WHEN cp.sale_price_minor IS NOT NULL AND (cp.valid_from IS NULL OR cp.valid_from <= datetime('now')) AND (cp.valid_until IS NULL OR cp.valid_until >= datetime('now')) THEN cp.sale_price_minor ELSE COALESCE(cp.price_minor, 0) END";

    public const DELIVERY = ['app' => 'Self-paced in the app', 'live_online' => 'Live online', 'physical' => 'In person', 'hybrid' => 'Hybrid'];
    public const LEVELS = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced', 'all' => 'All levels'];

    private function base(): string
    {
        return "SELECT c.*, cp.price_minor, cp.sale_price_minor, COALESCE(cp.currency, :cur) AS currency, COALESCE(cp.delivery_fee_minor, 0) AS delivery_fee_minor, " . self::PRICE_SQL . " AS effective_minor,
            (SELECT COUNT(*) FROM lessons l JOIN course_sections s ON s.id = l.section_id WHERE s.course_id = c.id AND l.status = 'published') AS lesson_count,
            CASE WHEN c.enrollment_limit IS NULL THEN NULL ELSE MAX(0, c.enrollment_limit -
                (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status IN ('active','completed')) -
                (SELECT COUNT(*) FROM course_enrollment_reservations r WHERE r.course_id = c.id AND r.status = 'held' AND r.expires_at > datetime('now'))
            ) END AS seats_remaining,
            (SELECT public_id FROM media_files m WHERE m.id = c.cover_media_id AND m.visibility = 'public') AS cover_public_id
            FROM courses c LEFT JOIN course_pricing cp ON cp.course_id = c.id AND cp.is_active = 1";
    }

    public function catalogue(array $f, int $page = 1, int $perPage = 9, bool $publishedOnly = true): array
    {
        $where = [];
        $params = [':cur' => config('app.currency')];
        if ($publishedOnly) {
            $where[] = "c.status = 'published'";
        }
        if (!empty($f['q'])) {
            $like = '%' . addcslashes((string) $f['q'], '%_\\') . '%';
            $where[] = "(c.title LIKE :q ESCAPE '\\' OR c.short_description LIKE :q ESCAPE '\\' OR c.category LIKE :q ESCAPE '\\')";
            $params[':q'] = $like;
        }
        if (!empty($f['category'])) {
            $where[] = 'c.category = :cat';
            $params[':cat'] = $f['category'];
        }
        if (!empty($f['delivery']) && isset(self::DELIVERY[$f['delivery']])) {
            $where[] = 'c.delivery_type = :del';
            $params[':del'] = $f['delivery'];
        }
        if (!empty($f['level']) && isset(self::LEVELS[$f['level']])) {
            $where[] = 'c.course_level = :lvl';
            $params[':lvl'] = $f['level'];
        }
        if (($f['price'] ?? '') === 'free') {
            $where[] = self::PRICE_SQL . ' = 0';
        } elseif (($f['price'] ?? '') === 'paid') {
            $where[] = self::PRICE_SQL . ' > 0';
        }
        $order = match ($f['sort'] ?? 'newest') {
            'price_asc' => 'effective_minor ASC, c.title',
            'price_desc' => 'effective_minor DESC, c.title',
            'title' => 'c.title COLLATE NOCASE',
            default => 'COALESCE(c.published_at, c.created_at) DESC, c.id DESC',
        };
        $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) db()->value('SELECT COUNT(*) FROM (' . $this->base() . $sqlWhere . ')', $params);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $items = db()->all($this->base() . $sqlWhere . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public function categories(bool $publishedOnly = true): array
    {
        return array_column(db()->all("SELECT DISTINCT category FROM courses WHERE category IS NOT NULL AND category != ''" . ($publishedOnly ? " AND status = 'published'" : '') . ' ORDER BY category'), 'category');
    }

    public function findBySlug(string $slug, bool $publishedOnly = true): ?array
    {
        return db()->one($this->base() . ' WHERE c.slug = :slug' . ($publishedOnly ? " AND c.status = 'published'" : ''), [':cur' => config('app.currency'), ':slug' => $slug]);
    }

    public function find(int $id): ?array
    {
        return db()->one($this->base() . ' WHERE c.id = :id', [':cur' => config('app.currency'), ':id' => $id]);
    }

    public function curriculum(int $courseId, bool $publishedLessonsOnly = true): array
    {
        $sections = db()->all('SELECT * FROM course_sections WHERE course_id = ? ORDER BY position, id', [$courseId]);
        foreach ($sections as &$section) {
            $section['lessons'] = db()->all(
                'SELECT * FROM lessons WHERE section_id = ?' . ($publishedLessonsOnly ? " AND status = 'published'" : '') . ' ORDER BY position, id',
                [$section['id']]
            );
        }
        return $sections;
    }

    public function lessonsFlat(int $courseId): array
    {
        return db()->all(
            "SELECT l.*, s.title AS section_title, s.position AS section_position FROM lessons l JOIN course_sections s ON s.id = l.section_id
             WHERE s.course_id = ? AND l.status = 'published' ORDER BY s.position, s.id, l.position, l.id",
            [$courseId]
        );
    }

    public function activeEnrollment(int $userId, int $courseId): ?array
    {
        return db()->one("SELECT * FROM enrollments WHERE user_id = ? AND course_id = ? AND status IN ('active','completed') AND (expires_at IS NULL OR expires_at > ?)", [$userId, $courseId, Clock::nowUtc()]);
    }

    public function uniqueSlug(string $base, ?int $exceptId = null): string
    {
        $slug = Str::slug($base);
        $candidate = $slug;
        $i = 2;
        while (db()->value('SELECT 1 FROM courses WHERE slug = ?' . ($exceptId ? ' AND id != ?' : ''), $exceptId ? [$candidate, $exceptId] : [$candidate])) {
            $candidate = $slug . '-' . $i++;
        }
        return $candidate;
    }

    public function publishProblems(int $courseId): array
    {
        $course = db()->one('SELECT * FROM courses WHERE id = ?', [$courseId]);
        $problems = [];
        if (!$course) {
            return ['Course not found.'];
        }
        if (trim((string) $course['short_description']) === '') {
            $problems[] = 'Add a short description.';
        }
        if (trim((string) $course['description']) === '') {
            $problems[] = 'Add a full description.';
        }
        if (in_array($course['delivery_type'], ['app', 'hybrid'], true) && count($this->lessonsFlat($courseId)) === 0) {
            $problems[] = 'Add at least one published lesson.';
        }
        if (in_array($course['delivery_type'], ['live_online', 'physical', 'hybrid'], true)
            && !db()->value("SELECT 1 FROM live_sessions WHERE course_id = ? AND status != 'cancelled'", [$courseId])) {
            $problems[] = 'Schedule at least one session.';
        }
        return $problems;
    }

    public function savePricing(int $courseId, int $priceMinor, string $currency, ?int $saleMinor, ?string $from, ?string $until, int $deliveryFeeMinor = 0): void
    {
        if ($priceMinor < 0 || $deliveryFeeMinor < 0 || ($saleMinor !== null && ($saleMinor < 0 || $saleMinor > $priceMinor))) {
            throw new \InvalidArgumentException('Course pricing amounts must be valid non-negative minor-unit values.');
        }
        $now = Clock::nowUtc();
        db()->transaction(function ($db) use ($courseId, $priceMinor, $currency, $saleMinor, $from, $until, $deliveryFeeMinor, $now) {
            $db->run('UPDATE course_pricing SET is_active = 0, updated_at = ? WHERE course_id = ? AND is_active = 1', [$now, $courseId]);
            $db->insert('course_pricing', [
                'course_id' => $courseId, 'price_minor' => $priceMinor, 'currency' => $currency, 'sale_price_minor' => $saleMinor,
                'delivery_fee_minor' => $deliveryFeeMinor, 'valid_from' => $from, 'valid_until' => $until, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
        });
    }

    public function isOnline(array $course): bool
    {
        return in_array($course['delivery_type'], ['app', 'live_online'], true);
    }
}
