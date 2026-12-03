<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    public function __construct(private Database $db)
    {
    }

    public function hit(string $key, int $windowSeconds): int
    {
        $now = time();
        $key = hash('sha256', $key);
        return (int) $this->db->transaction(function (Database $db) use ($key, $windowSeconds, $now) {
            $row = $db->one('SELECT hits, window_start FROM rate_limits WHERE key = ?', [$key]);
            if (!$row || $now - (int) $row['window_start'] >= $windowSeconds) {
                $db->run('INSERT INTO rate_limits (key, hits, window_start) VALUES (?, 1, ?) ON CONFLICT(key) DO UPDATE SET hits = 1, window_start = excluded.window_start', [$key, $now]);
                return 1;
            }
            $db->run('UPDATE rate_limits SET hits = hits + 1 WHERE key = ?', [$key]);
            return (int) $row['hits'] + 1;
        });
    }

    public function count(string $key, int $windowSeconds): int
    {
        $row = $this->db->one('SELECT hits, window_start FROM rate_limits WHERE key = ?', [hash('sha256', $key)]);
        if (!$row || time() - (int) $row['window_start'] >= $windowSeconds) {
            return 0;
        }
        return (int) $row['hits'];
    }

    public function retryAfter(string $key, int $windowSeconds): int
    {
        $row = $this->db->one('SELECT window_start FROM rate_limits WHERE key = ?', [hash('sha256', $key)]);
        if (!$row) {
            return 0;
        }
        return max(0, $windowSeconds - (time() - (int) $row['window_start']));
    }

    public function clear(string $key): void
    {
        $this->db->run('DELETE FROM rate_limits WHERE key = ?', [hash('sha256', $key)]);
    }

    public function purge(int $olderThanSeconds = 86400): void
    {
        $this->db->run('DELETE FROM rate_limits WHERE window_start < ?', [time() - $olderThanSeconds]);
    }
}
