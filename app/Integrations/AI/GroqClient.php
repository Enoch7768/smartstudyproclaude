<?php

declare(strict_types=1);

namespace App\Integrations\AI;

use App\Integrations\HttpClient;
use RuntimeException;

class GroqClient
{
    private const FALLBACK_MODEL = 'openai/gpt-oss-120b';

    public function configured(): bool
    {
        return (string) config('integrations.groq.api_key') !== '';
    }

    public function chat(array $messages): array
    {
        if (!$this->configured()) {
            throw new RuntimeException('not_configured');
        }
        $model = (string) config('integrations.groq.model');
        $headers = [
            'Authorization' => 'Bearer ' . config('integrations.groq.api_key'),
            'Content-Type' => 'application/json',
        ];
        $timeout = (int) config('integrations.groq.timeout');
        $res = $this->sendWithRetry($headers, $this->payload($model, $messages), $timeout);
        if (in_array($res['status'], [400, 404, 422], true) && $model !== self::FALLBACK_MODEL) {
            $model = self::FALLBACK_MODEL;
            $res = $this->sendWithRetry($headers, $this->payload($model, $messages), $timeout);
        }
        if ($res['status'] === 429) {
            throw new RuntimeException('rate_limited');
        }
        if ($res['status'] !== 200 || !isset($res['json']['choices'][0]['message']['content']) || trim((string) $res['json']['choices'][0]['message']['content']) === '') {
            $providerMessage = is_array($res['json'] ?? null) ? (string) ($res['json']['error']['message'] ?? '') : '';
            $providerMessage = trim(preg_replace('/[\\x00-\\x1F\\x7F]+/u', ' ', $providerMessage) ?? '');
            $providerMessage = mb_substr($providerMessage, 0, 240);
            throw new RuntimeException('provider_error:' . (int) $res['status'] . ($providerMessage !== '' ? ':' . $providerMessage : ''));
        }
        return [
            'content' => (string) $res['json']['choices'][0]['message']['content'],
            'input_tokens' => (int) ($res['json']['usage']['prompt_tokens'] ?? 0),
            'output_tokens' => (int) ($res['json']['usage']['completion_tokens'] ?? 0),
            'model' => (string) ($res['json']['model'] ?? $model),
        ];
    }

    private function sendWithRetry(array $headers, array $payload, int $timeout): array
    {
        $attempt = 0;
        do {
            $response = $this->sendRequest($headers, $payload, $timeout);
            if (!in_array((int) ($response['status'] ?? 0), [408, 502, 503, 504], true) || $attempt >= 2) {
                return $response;
            }
            $attempt++;
            usleep(250000 * $attempt);
        } while (true);
    }

    protected function sendRequest(array $headers, array $payload, int $timeout): array
    {
        return HttpClient::request(
            'POST',
            'https://api.groq.com/openai/v1/chat/completions',
            $headers,
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            $timeout
        );
    }

    private function payload(string $model, array $messages): array
    {
        $payload = [
            'model' => $model,
            'messages' => $messages,
            'max_completion_tokens' => (int) config('integrations.groq.max_output_tokens'),
        ];
        if (!str_starts_with($model, 'openai/gpt-oss-')) {
            $payload['temperature'] = 0.3;
        }
        return $payload;
    }
}
