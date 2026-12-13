<?php

declare(strict_types=1);

namespace App\Integrations\Meetings;

use App\Integrations\HttpClient;
use RuntimeException;

final class ZoomClient
{
    public function configured(): bool
    {
        return (string) config('integrations.zoom.account_id') !== '' && (string) config('integrations.zoom.client_id') !== '' && (string) config('integrations.zoom.client_secret') !== '';
    }

    private function token(): string
    {
        $res = HttpClient::request(
            'POST',
            'https://zoom.us/oauth/token?grant_type=account_credentials&account_id=' . rawurlencode((string) config('integrations.zoom.account_id')),
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            '',
            20,
            config('integrations.zoom.client_id') . ':' . config('integrations.zoom.client_secret')
        );
        if ($res['status'] !== 200 || empty($res['json']['access_token'])) {
            throw new RuntimeException('Zoom authentication failed (HTTP ' . $res['status'] . ').');
        }
        return $res['json']['access_token'];
    }

    public function cancelMeeting(string $meetingId): void
    {
        if (!$this->configured()) {
            throw new RuntimeException('Zoom is not configured. Restore the integration credentials before cancelling this provider-managed meeting.');
        }
        $res = HttpClient::request('DELETE', 'https://api.zoom.us/v2/meetings/' . rawurlencode($meetingId), [
            'Authorization' => 'Bearer ' . $this->token(),
        ]);
        if (!in_array($res['status'], [204, 404], true)) {
            throw new RuntimeException('Zoom could not cancel the meeting (HTTP ' . $res['status'] . ').');
        }
    }

    public function createMeeting(string $topic, string $startUtc, int $durationMinutes): array
    {
        $res = HttpClient::request('POST', 'https://api.zoom.us/v2/users/me/meetings', [
            'Authorization' => 'Bearer ' . $this->token(),
            'Content-Type' => 'application/json',
        ], json_encode([
            'topic' => mb_substr($topic, 0, 200),
            'type' => 2,
            'start_time' => gmdate('Y-m-d\TH:i:s\Z', strtotime($startUtc . ' UTC')),
            'duration' => max(1, $durationMinutes),
            'timezone' => 'UTC',
        ]));
        if (!in_array($res['status'], [200, 201], true) || empty($res['json']['join_url'])) {
            throw new RuntimeException('Zoom could not create the meeting (HTTP ' . $res['status'] . ').');
        }
        return ['url' => $res['json']['join_url'], 'id' => (string) $res['json']['id']];
    }
}
