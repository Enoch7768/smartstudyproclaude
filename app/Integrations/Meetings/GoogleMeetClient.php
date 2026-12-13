<?php

declare(strict_types=1);

namespace App\Integrations\Meetings;

use App\Integrations\HttpClient;
use RuntimeException;

final class GoogleMeetClient
{
    public function configured(): bool
    {
        return (string) config('integrations.google.client_id') !== '' && (string) config('integrations.google.client_secret') !== '' && (string) config('integrations.google.refresh_token') !== '';
    }

    private function token(): string
    {
        $res = HttpClient::request('POST', 'https://oauth2.googleapis.com/token', ['Content-Type' => 'application/x-www-form-urlencoded'], http_build_query([
            'client_id' => config('integrations.google.client_id'),
            'client_secret' => config('integrations.google.client_secret'),
            'refresh_token' => config('integrations.google.refresh_token'),
            'grant_type' => 'refresh_token',
        ]));
        if ($res['status'] !== 200 || empty($res['json']['access_token'])) {
            throw new RuntimeException('Google authentication failed (HTTP ' . $res['status'] . ').');
        }
        return $res['json']['access_token'];
    }

    public function cancelMeeting(string $eventId): void
    {
        if (!$this->configured()) {
            throw new RuntimeException('Google Meet is not configured. Restore the integration credentials before cancelling this provider-managed meeting.');
        }
        $res = HttpClient::request('DELETE', 'https://www.googleapis.com/calendar/v3/calendars/primary/events/' . rawurlencode($eventId), [
            'Authorization' => 'Bearer ' . $this->token(),
        ]);
        if (!in_array($res['status'], [204, 404], true)) {
            throw new RuntimeException('Google Calendar could not cancel the meeting (HTTP ' . $res['status'] . ').');
        }
    }

    public function createMeeting(string $title, string $startUtc, string $endUtc): array
    {
        $res = HttpClient::request('POST', 'https://www.googleapis.com/calendar/v3/calendars/primary/events?conferenceDataVersion=1', [
            'Authorization' => 'Bearer ' . $this->token(),
            'Content-Type' => 'application/json',
        ], json_encode([
            'summary' => mb_substr($title, 0, 200),
            'start' => ['dateTime' => gmdate('c', strtotime($startUtc . ' UTC')), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => gmdate('c', strtotime($endUtc . ' UTC')), 'timeZone' => 'UTC'],
            'conferenceData' => ['createRequest' => ['requestId' => bin2hex(random_bytes(8)), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]],
        ]));
        $link = $res['json']['hangoutLink'] ?? null;
        if (!in_array($res['status'], [200, 201], true) || !$link) {
            throw new RuntimeException('Google could not create the meeting (HTTP ' . $res['status'] . ').');
        }
        return ['url' => $link, 'id' => (string) ($res['json']['id'] ?? '')];
    }
}
