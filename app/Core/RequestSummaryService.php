<?php

declare(strict_types=1);

namespace App\Core;

use App\Support\Clock;

final class RequestSummaryService
{
    public function record(Request $request, string $route, Response $response, int $durationMs): void
    {
        if ($response->status < 400 && $durationMs < 750) {
            return;
        }
        $userId = null;
        try {
            $userId = auth()->id();
        } catch (\Throwable) {
        }
        db()->insert('request_summaries', [
            'request_id' => (string) $request->attr('request_id', ''),
            'method' => $request->method,
            'route' => mb_substr($route, 0, 180),
            'response_status' => $response->status,
            'duration_ms' => max(0, $durationMs),
            'content_type' => mb_substr((string) ($response->headers['Content-Type'] ?? 'unknown'), 0, 100),
            'user_id' => $userId,
            'created_at' => Clock::nowUtc(),
        ]);
        db()->run('DELETE FROM request_summaries WHERE id NOT IN (SELECT id FROM request_summaries ORDER BY id DESC LIMIT 1000)');
    }
}
